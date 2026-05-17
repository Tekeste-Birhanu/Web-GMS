<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\PartStockMovement;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Notifications\LowStockPartNotification;
use App\Support\AuditLogger;
use App\Support\NotificationHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    private const CATEGORIES = [
        'Engine',
        'Brake',
        'Electrical',
        'Suspension',
        'Transmission',
        'Body',
        'Fluids',
        'Tires',
        'General',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $stockFilter = (string) $request->query('low_stock', '') === '1';

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            })
            ->when($stockFilter, function ($query) {
                $query->where('is_active', true)->whereColumn('quantity_on_hand', '<=', 'reorder_level');
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activePartsCount = Part::query()
            ->where('is_active', true)
            ->count();

        $lowStockCount = Part::query()
            ->where('is_active', true)
            ->whereColumn('quantity_on_hand', '<=', 'reorder_level')
            ->count();

        $outOfStockCount = Part::query()
            ->where('is_active', true)
            ->where('quantity_on_hand', 0)
            ->count();

        return view('inventory.index', [
            'parts' => $parts,
            'activePartsCount' => $activePartsCount,
            'search' => $search,
            'stockFilter' => $stockFilter,
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
        ]);
    }

    public function requests(): View
    {
        $pendingPartRequests = PartRequest::query()
            ->with([
                'serviceRequest:id,customer_id,vehicle_plate,vehicle_model',
                'serviceRequest.customer:id,name',
                'part:id,name,sku,unit,quantity_on_hand',
                'requester:id,name,role',
            ])
            ->where('status', 'pending')
            ->latest()
            ->limit(20)
            ->get();

        $awaitingReceiptPartRequests = PartRequest::query()
            ->with([
                'serviceRequest:id,customer_id,vehicle_plate,vehicle_model',
                'serviceRequest.customer:id,name',
                'part:id,name,sku,unit',
                'requester:id,name',
                'handler:id,name',
            ])
            ->where('status', 'issued')
            ->latest('handled_at')
            ->limit(20)
            ->get();

        return view('inventory.requests', [
            'pendingPartRequests' => $pendingPartRequests,
            'awaitingReceiptPartRequests' => $awaitingReceiptPartRequests,
        ]);
    }

    public function ledger(Part $part): View
    {
        $part->load('stockMovements.user', 'stockMovements.serviceRequest');

        $movements = PartStockMovement::query()
            ->with(['user:id,name', 'serviceRequest:id'])
            ->where('part_id', $part->id)
            ->latest()
            ->paginate(20);

        return view('inventory.ledger', [
            'part' => $part,
            'movements' => $movements,
        ]);
    }

    public function create(): View
    {
        return view('inventory.create', [
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePart($request);

        $part = Part::create([
            ...$validated,
            'sku' => $this->generateSku($validated['category']),
        ]);

        if ((int) $part->quantity_on_hand > 0) {
            $this->recordStockMovement(
                part: $part,
                quantityBefore: 0,
                quantityAfter: (int) $part->quantity_on_hand,
                movementType: 'initial_stock',
                request: $request,
                reason: 'Initial stock set during part creation'
            );
        }

        $this->auditLogger->log($request, 'part.created', $part, [
            'name' => $part->name,
            'sku' => $part->sku,
            'category' => $part->category,
            'quantity_on_hand' => $part->quantity_on_hand,
        ]);

        $this->notifyLowStockTransition(
            part: $part,
            beforeQuantity: 0,
            beforeReorderLevel: (int) $part->reorder_level,
            beforeActive: false,
            request: $request,
            trigger: 'part.created',
        );

        return redirect()->route('inventory.index')->with('status', 'part-created');
    }

    public function edit(Part $part): View
    {
        return view('inventory.edit', [
            'part' => $part,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(Request $request, Part $part): RedirectResponse
    {
        $validated = $this->validatePart($request);

        $before = [
            'name' => $part->name,
            'category' => $part->category,
            'unit' => $part->unit,
            'quantity_on_hand' => $part->quantity_on_hand,
            'reorder_level' => $part->reorder_level,
            'unit_cost' => $part->unit_cost,
            'is_active' => $part->is_active,
        ];

        $quantityBefore = (int) $part->quantity_on_hand;

        $part->update($validated);

        $quantityAfter = (int) $part->quantity_on_hand;

        if ($quantityBefore !== $quantityAfter) {
            $this->recordStockMovement(
                part: $part,
                quantityBefore: $quantityBefore,
                quantityAfter: $quantityAfter,
                movementType: $quantityAfter > $quantityBefore ? 'restocked' : 'manual_adjustment',
                request: $request,
                reason: 'Stock adjusted from part edit form'
            );
        }

        $this->auditLogger->log($request, 'part.updated', $part, [
            'before' => $before,
            'after' => [
                'name' => $part->name,
                'category' => $part->category,
                'unit' => $part->unit,
                'quantity_on_hand' => $part->quantity_on_hand,
                'reorder_level' => $part->reorder_level,
                'unit_cost' => $part->unit_cost,
                'is_active' => $part->is_active,
            ],
        ]);

        $this->notifyLowStockTransition(
            part: $part,
            beforeQuantity: (int) $before['quantity_on_hand'],
            beforeReorderLevel: (int) $before['reorder_level'],
            beforeActive: (bool) $before['is_active'],
            request: $request,
            trigger: 'part.updated',
        );

        return redirect()->route('inventory.index')->with('status', 'part-updated');
    }

    public function toggleStatus(Request $request, Part $part): RedirectResponse
    {
        $part->update([
            'is_active' => ! $part->is_active,
        ]);

        $this->auditLogger->log($request, 'part.status_toggled', $part, [
            'is_active' => $part->is_active,
        ]);

        return back()->with('status', $part->is_active ? 'part-activated' : 'part-deactivated');
    }

    public function issuePartRequest(Request $request, PartRequest $partRequest): RedirectResponse
    {
        if ($partRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'part_request' => 'Only pending requests can be issued.',
            ]);
        }

        $validated = $request->validate([
            'quantity_issued' => ['required', 'integer', 'min:1'],
            'decision_note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $partRequest, $request): void {
            /** @var PartRequest $lockedRequest */
            $lockedRequest = PartRequest::query()->lockForUpdate()->findOrFail($partRequest->id);

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'part_request' => 'This request was already processed.',
                ]);
            }

            $part = Part::query()->lockForUpdate()->findOrFail($lockedRequest->part_id);
            $quantityIssued = (int) $validated['quantity_issued'];
            $issuer = $request->user();
            $issuedAt = now();

            if (! $part->is_active) {
                throw ValidationException::withMessages([
                    'part_request' => 'The selected part is inactive and cannot be issued.',
                ]);
            }

            if ($quantityIssued > (int) $lockedRequest->quantity_requested) {
                throw ValidationException::withMessages([
                    'part_request' => 'Issued quantity cannot exceed the requested quantity.',
                ]);
            }

            if ($part->quantity_on_hand < $quantityIssued) {
                throw ValidationException::withMessages([
                    'part_request' => $part->name.' has only '.$part->quantity_on_hand.' '.$part->unit.' in stock.',
                ]);
            }

            $quantityBefore = (int) $part->quantity_on_hand;
            $part->decrement('quantity_on_hand', $quantityIssued);
            $part->refresh();

            $decisionNote = $validated['decision_note'] ?? null;

            $lockedRequest->update([
                'status' => 'issued',
                'quantity_issued' => $quantityIssued,
                'unit_cost_snapshot' => $part->unit_cost,
                'handled_by' => $issuer->id,
                'handled_at' => $issuedAt,
                'decision_note' => $decisionNote,
            ]);

            $lockedRequest->loadMissing(['requester', 'serviceRequest.assignedMechanics', 'serviceRequest.mechanic']);

            $receiverName = $lockedRequest->requester?->name ?? 'Assigned mechanic';
            $issuerName = $issuer->name;

            $this->recordStockMovement(
                part: $part,
                quantityBefore: $quantityBefore,
                quantityAfter: (int) $part->quantity_on_hand,
                movementType: 'issued_to_job',
                request: $request,
                serviceRequestId: (int) $lockedRequest->service_request_id,
                partRequestId: (int) $lockedRequest->id,
                reason: 'Issued from inventory to mechanic request',
                meta: [
                    'quantity_issued' => $quantityIssued,
                    'issued_by_user_id' => $issuer->id,
                    'issued_by_name' => $issuerName,
                    'issued_to_user_id' => (int) $lockedRequest->requested_by,
                    'issued_to_name' => $receiverName,
                    'issued_at' => $issuedAt->toDateTimeString(),
                ],
            );

            ServiceRequestHistory::create([
                'service_request_id' => $lockedRequest->service_request_id,
                'user_id' => $issuer->id,
                'action' => 'part-issued',
                'from_status' => null,
                'to_status' => null,
                'note' => 'Inventory issued '.$quantityIssued.' '.$part->unit.' of '.$part->name
                    .' to '.$receiverName
                    .' (issued by '.$issuerName.' at '.$issuedAt->format('Y-m-d H:i').')'
                    .($decisionNote ? "\n".$decisionNote : ''),
            ]);

            $recipients = collect([$lockedRequest->requester]);
            if ($lockedRequest->serviceRequest?->assignedMechanics?->isNotEmpty()) {
                $recipients = $recipients->merge($lockedRequest->serviceRequest->assignedMechanics);
            } elseif ($lockedRequest->serviceRequest?->mechanic && $lockedRequest->serviceRequest->mechanic->id !== $lockedRequest->requested_by) {
                $recipients->push($lockedRequest->serviceRequest->mechanic);
            }

            NotificationHelper::sendServiceUpdate(
                $recipients->filter()->unique('id'),
                (int) $lockedRequest->service_request_id,
                'part_request.issued',
                'Part Issued from Inventory',
                'Inventory issued '.$quantityIssued.' '.$part->unit.' of '.$part->name
                    .' to '.$receiverName.' for request #'.$lockedRequest->service_request_id.'.'
            );

            $this->notifyLowStockTransition(
                part: $part,
                beforeQuantity: $quantityBefore,
                beforeReorderLevel: (int) $part->reorder_level,
                beforeActive: (bool) $part->is_active,
                request: $request,
                trigger: 'part_request.issued',
            );
        });

        $partRequest->refresh();
        $partRequest->loadMissing(['requester', 'handler']);

        $this->auditLogger->log($request, 'part_request.issued', $partRequest, [
            'service_request_id' => $partRequest->service_request_id,
            'part_id' => $partRequest->part_id,
            'requested_quantity' => $partRequest->quantity_requested,
            'issued_quantity' => $partRequest->quantity_issued,
            'issued_by_user_id' => $partRequest->handled_by,
            'issued_by_name' => $partRequest->handler?->name,
            'issued_to_user_id' => $partRequest->requested_by,
            'issued_to_name' => $partRequest->requester?->name,
            'issued_at' => optional($partRequest->handled_at)?->toDateTimeString(),
        ]);

        return back()->with('status', 'part-issued');
    }

    public function denyPartRequest(Request $request, PartRequest $partRequest): RedirectResponse
    {
        if ($partRequest->status !== 'pending') {
            throw ValidationException::withMessages([
                'part_request' => 'Only pending requests can be denied.',
            ]);
        }

        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'max:1000'],
        ]);

        $partRequest->update([
            'status' => 'denied',
            'quantity_issued' => 0,
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
            'decision_note' => $validated['decision_note'],
        ]);

        $partRequest->loadMissing(['part', 'serviceRequest', 'requester', 'serviceRequest.mechanic']);

        ServiceRequestHistory::create([
            'service_request_id' => $partRequest->service_request_id,
            'user_id' => $request->user()->id,
            'action' => 'part-denied',
            'from_status' => null,
            'to_status' => null,
            'note' => 'Denied part request for '.$partRequest->part?->name."\n".$validated['decision_note'],
        ]);

        $recipients = collect([$partRequest->requester]);
        if ($partRequest->serviceRequest?->mechanic && $partRequest->serviceRequest->mechanic->id !== $partRequest->requested_by) {
            $recipients->push($partRequest->serviceRequest->mechanic);
        }

        NotificationHelper::sendServiceUpdate(
            $recipients->filter()->unique('id'),
            (int) $partRequest->service_request_id,
            'part_request.denied',
            'Part Request Denied',
            'Inventory denied a part request for request #'.$partRequest->service_request_id.'. See note for details.'
        );

        $this->auditLogger->log($request, 'part_request.denied', $partRequest, [
            'service_request_id' => $partRequest->service_request_id,
            'part_id' => $partRequest->part_id,
            'requested_quantity' => $partRequest->quantity_requested,
            'decision_note' => $validated['decision_note'],
        ]);

        return back()->with('status', 'part-denied');
    }

    private function validatePart(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
            'unit' => ['required', 'string', 'max:20'],
            'quantity_on_hand' => ['required', 'integer', 'min:0'],
            'reorder_level' => ['required', 'integer', 'min:0'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    private function generateSku(string $category): string
    {
        $prefix = strtoupper((string) Str::of($category)->replace(' ', '')->substr(0, 3));

        $latestSku = Part::query()
            ->where('sku', 'like', $prefix.'-%')
            ->latest('id')
            ->value('sku');

        $nextNumber = 1;
        if (is_string($latestSku) && preg_match('/-(\d+)$/', $latestSku, $matches) === 1) {
            $nextNumber = ((int) $matches[1]) + 1;
        }

        return sprintf('%s-%05d', $prefix, $nextNumber);
    }

    private function recordStockMovement(
        Part $part,
        int $quantityBefore,
        int $quantityAfter,
        string $movementType,
        Request $request,
        ?int $serviceRequestId = null,
        ?int $partRequestId = null,
        ?string $reason = null,
        array $meta = [],
    ): void {
        PartStockMovement::create([
            'part_id' => $part->id,
            'service_request_id' => $serviceRequestId,
            'part_request_id' => $partRequestId,
            'user_id' => $request->user()?->id,
            'movement_type' => $movementType,
            'quantity_change' => $quantityAfter - $quantityBefore,
            'quantity_before' => $quantityBefore,
            'quantity_after' => $quantityAfter,
            'reason' => $reason,
            'meta' => $meta !== [] ? $meta : null,
        ]);
    }

    private function notifyLowStockTransition(
        Part $part,
        int $beforeQuantity,
        int $beforeReorderLevel,
        bool $beforeActive,
        Request $request,
        string $trigger,
    ): void {
        $wasLow = $this->isLowStock($beforeQuantity, $beforeReorderLevel, $beforeActive);
        $isLow = $this->isLowStock((int) $part->quantity_on_hand, (int) $part->reorder_level, (bool) $part->is_active);

        if (! $isLow || $wasLow) {
            return;
        }

        $recipients = User::query()
            ->where('role', 'inventory_manager')
            ->where('is_active', true)
            ->get();

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new LowStockPartNotification(
            partId: (int) $part->id,
            partName: (string) $part->name,
            sku: (string) $part->sku,
            unit: (string) $part->unit,
            quantityOnHand: (int) $part->quantity_on_hand,
            reorderLevel: (int) $part->reorder_level,
        ));

        $this->auditLogger->log($request, 'part.low_stock_alerted', $part, [
            'trigger' => $trigger,
            'quantity_on_hand' => (int) $part->quantity_on_hand,
            'reorder_level' => (int) $part->reorder_level,
            'notified_role' => 'inventory_manager',
            'notified_count' => $recipients->count(),
        ]);
    }

    private function isLowStock(int $quantityOnHand, int $reorderLevel, bool $isActive): bool
    {
        return $isActive && $quantityOnHand <= $reorderLevel;
    }
}








