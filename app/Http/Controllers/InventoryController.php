<?php

namespace App\Http\Controllers;

use App\Models\Part;
use App\Models\PartRequest;
use App\Models\ServiceRequestHistory;
use App\Notifications\ServiceRequestUpdatedNotification;
use App\Support\AuditLogger;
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

        $parts = Part::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('sku', 'like', '%'.$search.'%')
                        ->orWhere('category', 'like', '%'.$search.'%');
                });
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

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

        return view('inventory.index', [
            'parts' => $parts,
            'search' => $search,
            'pendingPartRequests' => $pendingPartRequests,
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

        $this->auditLogger->log($request, 'part.created', $part, [
            'name' => $part->name,
            'sku' => $part->sku,
            'category' => $part->category,
            'quantity_on_hand' => $part->quantity_on_hand,
        ]);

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

        $part->update($validated);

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

            if (! $part->is_active) {
                throw ValidationException::withMessages([
                    'part_request' => 'The selected part is inactive and cannot be issued.',
                ]);
            }

            if ($part->quantity_on_hand < $quantityIssued) {
                throw ValidationException::withMessages([
                    'part_request' => $part->name.' has only '.$part->quantity_on_hand.' '.$part->unit.' in stock.',
                ]);
            }

            $part->decrement('quantity_on_hand', $quantityIssued);

            $lockedRequest->update([
                'status' => 'issued',
                'quantity_issued' => $quantityIssued,
                'handled_by' => $request->user()->id,
                'handled_at' => now(),
                'decision_note' => $validated['decision_note'] ?? null,
            ]);

            ServiceRequestHistory::create([
                'service_request_id' => $lockedRequest->service_request_id,
                'user_id' => $request->user()->id,
                'action' => 'part-issued',
                'from_status' => null,
                'to_status' => null,
                'note' => 'Issued '.$quantityIssued.' '.$part->unit.' of '.$part->name.($validated['decision_note'] ? "\n".$validated['decision_note'] : ''),
            ]);

            $lockedRequest->loadMissing(['serviceRequest', 'requester', 'serviceRequest.mechanic']);

            $recipients = collect([$lockedRequest->requester]);
            if ($lockedRequest->serviceRequest?->mechanic && $lockedRequest->serviceRequest->mechanic->id !== $lockedRequest->requested_by) {
                $recipients->push($lockedRequest->serviceRequest->mechanic);
            }

            Notification::send($recipients->filter()->unique('id'), new ServiceRequestUpdatedNotification(
                $lockedRequest->service_request_id,
                'Part Issued from Inventory',
                'Inventory issued '.$quantityIssued.' '.$part->unit.' of '.$part->name.' for request #'.$lockedRequest->service_request_id.'.'
            ));
        });

        $partRequest->refresh();

        $this->auditLogger->log($request, 'part_request.issued', $partRequest, [
            'service_request_id' => $partRequest->service_request_id,
            'part_id' => $partRequest->part_id,
            'requested_quantity' => $partRequest->quantity_requested,
            'issued_quantity' => $partRequest->quantity_issued,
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

        Notification::send($recipients->filter()->unique('id'), new ServiceRequestUpdatedNotification(
            $partRequest->service_request_id,
            'Part Request Denied',
            'Inventory denied a part request for request #'.$partRequest->service_request_id.'. See note for details.'
        ));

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
}
