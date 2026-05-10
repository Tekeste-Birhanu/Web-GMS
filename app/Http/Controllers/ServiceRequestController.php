<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Part;
use App\Models\PartRequest;
use App\Models\PartStockMovement;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestFeedback;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Models\Vehicle;
use App\Notifications\CustomerAccountActivationNotification;
use App\Notifications\ServiceCompletedEmailNotification;
use App\Support\AuditLogger;
use App\Support\NotificationHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ServiceRequestController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));

        $query = ServiceRequest::query()
            ->with(['customer', 'vehicle', 'mechanic', 'creator'])
            ->orderByDesc('created_at');

        if ($user->role === 'customer') {
            $query->where('customer_id', $user->id);
        } elseif ($user->role === 'mechanic') {
            $query->whereHas('assignedMechanics', fn ($q) => $q->where('users.id', $user->id));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('vehicle_plate', 'like', '%'.$search.'%')
                    ->orWhere('vehicle_model', 'like', '%'.$search.'%')
                    ->orWhere('issue_description', 'like', '%'.$search.'%')
                    ->orWhereHas('customer', function ($subQ) use ($search) {
                        $subQ->where('name', 'like', '%'.$search.'%')
                            ->orWhere('phone', 'like', '%'.$search.'%');
                    });
            });
        }

        $serviceRequests = $query->paginate(12)->withQueryString();

        return view('service-requests.index', [
            'serviceRequests' => $serviceRequests,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $customerSearch = trim((string) $request->query('customer_search', ''));

        $customers = collect();
        $vehicles = collect();

        if (in_array($user->role, ['receptionist', 'chief_mechanic'], true)) {
            $customers = User::query()
                ->where('role', 'customer')
                ->where('is_active', true)
                ->when($customerSearch !== '', function ($query) use ($customerSearch) {
                    $query->where(function ($subQuery) use ($customerSearch) {
                        $subQuery->where('name', 'like', '%'.$customerSearch.'%')
                            ->orWhere('phone', 'like', '%'.$customerSearch.'%')
                            ->orWhere('email', 'like', '%'.$customerSearch.'%');
                    });
                })
                ->orderBy('name')
                ->limit(50)
                ->get(['id', 'name', 'phone', 'email', 'address']);
        }

        if ($user->role === 'customer') {
            $vehicles = Vehicle::query()
                ->where('user_id', $user->id)
                ->orderBy('plate_number')
                ->get(['id', 'plate_number', 'make', 'model', 'year']);
        }

        return view('service-requests.create', [
            'customers' => $customers,
            'vehicles' => $vehicles,
            'customerSearch' => $customerSearch,
        ]);
    }

    public function customerSearch(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['receptionist', 'chief_mechanic'], true)) {
            abort(403);
        }

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json([
                'data' => [],
            ]);
        }

        $customers = User::query()
            ->where('role', 'customer')
            ->where('is_active', true)
            ->where(function ($subQuery) use ($q) {
                $subQuery->where('name', 'like', '%'.$q.'%')
                    ->orWhere('phone', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            })
            ->orderBy('name')
            ->limit(12)
            ->get(['id', 'name', 'phone', 'email', 'address']);

        return response()->json([
            'data' => $customers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $activationEmailNotice = null;
        $activationEmailAddress = null;
        $activeStatuses = [
            'pending',
            'awaiting_dropoff',
            'vehicle_received',
            'assigned',
            'in_progress',
            'pending_approval',
            'changes_required',
            'approved',
        ];

        $commonRules = [
            'issue_description' => ['required', 'string', 'max:2000'],
        ];

        if ($user->role === 'customer') {
            $validated = $request->validate([
                ...$commonRules,
                'vehicle_id' => [
                    'required',
                    Rule::exists('vehicles', 'id')->where(fn ($q) => $q->where('user_id', $user->id)),
                ],
            ]);

            $vehicle = Vehicle::query()->findOrFail($validated['vehicle_id']);

            $existingActiveRequest = ServiceRequest::query()
                ->where('customer_id', $user->id)
                ->where('vehicle_id', $vehicle->id)
                ->whereIn('status', $activeStatuses)
                ->latest('created_at')
                ->first();

            if ($existingActiveRequest) {
                throw ValidationException::withMessages([
                    'vehicle_id' => __('You already have an active request (#:id) for this vehicle. Please wait for it to finish or cancel it first.', [
                        'id' => $existingActiveRequest->id,
                    ]),
                ]);
            }

            $serviceRequest = ServiceRequest::create([
                ...$validated,
                'customer_id' => $user->id,
                'created_by' => $user->id,
                'source' => 'online',
                'status' => 'pending',
                'vehicle_plate' => $vehicle->plate_number,
                'vehicle_model' => trim($vehicle->make.' '.$vehicle->model.' '.($vehicle->year ?? '')),
            ]);

            $this->notifyRoleUsers(
                ['receptionist', 'chief_mechanic'],
                'service_request.created',
                'New Service Request',
                'A new online request #'.$serviceRequest->id.' has been submitted.',
                $serviceRequest,
                [$user->id]
            );
        } else {
            $request->merge([
                'new_customer_phone' => $this->normalizePhone($request->input('new_customer_phone')),
            ]);

            $validated = $request->validate([
                ...$commonRules,
                'customer_id' => ['nullable', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'customer'))],
                'new_customer_name' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
                'new_customer_phone' => ['required_without:customer_id', 'nullable', 'regex:/^\+251[79]\d{8}$/', Rule::unique('users', 'phone')],
                'new_customer_address' => ['required_without:customer_id', 'nullable', 'string', 'max:255'],
                'new_customer_email' => ['required_without:customer_id', 'nullable', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
                'source' => ['required', Rule::in(['online', 'walk_in'])],
                'vehicle_plate' => ['required', 'string', 'max:30'],
                'vehicle_model' => ['nullable', 'string', 'max:120'],
            ]);

            $customerId = $validated['customer_id'] ?? null;

            if ($customerId === null) {
                $newCustomer = User::create([
                    'name' => $validated['new_customer_name'],
                    'phone' => $validated['new_customer_phone'],
                    'address' => $validated['new_customer_address'],
                    'email' => $validated['new_customer_email'],
                    'role' => 'customer',
                    'is_active' => true,
                    'password' => Hash::make(Str::random(32)),
                    'password_set_at' => null,
                ]);

                $activationEmailAddress = $newCustomer->email;
                try {
                    $token = Password::broker()->createToken($newCustomer);
                    Notification::send($newCustomer, new CustomerAccountActivationNotification($token));
                    $activationEmailNotice = 'sent';
                } catch (Throwable $exception) {
                    report($exception);
                    logger()->warning('Failed to send customer account activation email', [
                        'customer_id' => $newCustomer->id ?? null,
                        'email' => $activationEmailAddress,
                    ]);
                    $activationEmailNotice = 'failed';
                }

                $customerId = $newCustomer->id;
            }

            $serviceRequest = ServiceRequest::create([
                'customer_id' => $customerId,
                'source' => $validated['source'],
                'vehicle_plate' => $validated['vehicle_plate'],
                'vehicle_model' => $validated['vehicle_model'] ?? null,
                'issue_description' => $validated['issue_description'],
                'created_by' => $user->id,
                'status' => 'pending',
                'dropped_off_at' => ($validated['source'] ?? null) === 'walk_in' ? now() : null,
            ]);

            $this->notifyRoleUsers(
                ['chief_mechanic'],
                'service_request.review_needed',
                'New Request Needs Review',
                'Request #'.$serviceRequest->id.' is ready for assignment.',
                $serviceRequest,
                [$user->id]
            );

            $this->addHistory(
                $serviceRequest->id,
                $user->id,
                'forwarded',
                'pending',
                'pending',
                'Forwarded to chief mechanic for assignment'
            );
        }

        $this->addHistory($serviceRequest->id, $user->id, 'created', null, $serviceRequest->status, 'Service request created');

        $this->auditLogger->log($request, 'service_request.created', $serviceRequest, [
            'status' => $serviceRequest->status,
            'source' => $serviceRequest->source,
            'customer_id' => $serviceRequest->customer_id,
            'created_by' => $serviceRequest->created_by,
        ]);

        $redirect = redirect()
            ->route('service-requests.show', $serviceRequest)
            ->with('status', 'request-created');

        if ($activationEmailNotice !== null) {
            $redirect = $redirect
                ->with('activation_email_notice', $activationEmailNotice)
                ->with('activation_email_address', $activationEmailAddress);
        }

        return $redirect;
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $user = $request->user();

        if (! $this->canView($user, $serviceRequest)) {
            abort(403);
        }

        $serviceRequest->load([
            'customer',
            'vehicle',
            'creator',
            'mechanic',
            'histories.user',
            'parts',
            'partRequests.part',
            'partRequests.requester',
            'partRequests.handler',
            'partRequests.receiver',
            'invoice.issuer',
            'invoice.paymentReceiver',
            'assignedMechanics',
            'feedback.customer',
        ]);

        $mechanics = collect();
        if (in_array($user->role, ['receptionist', 'chief_mechanic'], true)) {
            $openStatuses = ['assigned', 'in_progress', 'pending_approval', 'changes_required', 'approved'];

            $mechanics = User::query()
                ->whereIn('role', ['mechanic', 'chief_mechanic'])
                ->where('is_active', true)
                ->select(['id', 'name', 'phone'])
                ->selectSub(
                    ServiceRequest::query()
                        ->selectRaw('count(*)')
                        ->join('service_request_mechanics', 'service_request_mechanics.service_request_id', '=', 'service_requests.id')
                        ->whereColumn('service_request_mechanics.user_id', 'users.id')
                        ->whereIn('status', $openStatuses),
                    'open_tasks_count'
                )
                ->orderBy('open_tasks_count')
                ->orderBy('name')
                ->get();
        }

        $partsForUsage = collect();
        $partsForRequest = collect();
        $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true)
            && $serviceRequest->assignedMechanics->contains(fn (User $mechanic) => (int) $mechanic->id === (int) $user->id);

        if ($isAssignedMechanic && in_array($serviceRequest->status, ['in_progress', 'changes_required'], true)) {
            $partsForRequest = Part::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'unit', 'quantity_on_hand']);
        }

        if ($isAssignedMechanic && $serviceRequest->status === 'in_progress') {
            $partsForUsage = $partsForRequest;
        }

        if (
            $user->role === 'customer'
            && (int) $serviceRequest->customer_id === (int) $user->id
            && $serviceRequest->invoice
            && $serviceRequest->invoice->status === 'issued'
        ) {
            $serviceRequest->invoice->forceFill([
                'chapa_tx_ref' => 'INV-'.$serviceRequest->invoice->id.'-'.now()->format('YmdHis').'-'.str()->lower(str()->random(6)),
            ])->save();
            $serviceRequest->setRelation('invoice', $serviceRequest->invoice->fresh(['issuer', 'paymentReceiver']));
        }

        return view('service-requests.show', [
            'serviceRequest' => $serviceRequest,
            'mechanics' => $mechanics,
            'partsForUsage' => $partsForUsage,
            'partsForRequest' => $partsForRequest,
        ]);
    }

    public function requestPart(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true)
            && $serviceRequest->assignedMechanics->contains(fn (User $mechanic) => (int) $mechanic->id === (int) $user->id);

        if (! $isAssignedMechanic) {
            abort(403);
        }

        if (! in_array($serviceRequest->status, ['in_progress', 'changes_required'], true)) {
            throw ValidationException::withMessages([
                'part_request' => 'Parts can only be requested while work is in progress.',
            ]);
        }

        $validated = $request->validate([
            'part_id' => ['required', Rule::exists('parts', 'id')->where(fn ($q) => $q->where('is_active', true))],
            'quantity_requested' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $part = Part::query()->findOrFail((int) $validated['part_id']);

        PartRequest::create([
            'service_request_id' => $serviceRequest->id,
            'part_id' => $part->id,
            'requested_by' => $user->id,
            'quantity_requested' => (int) $validated['quantity_requested'],
            'status' => 'pending',
            'note' => $validated['note'] ?? null,
            'requested_at' => now(),
        ]);

        $note = 'Requested '.$validated['quantity_requested'].' '.$part->unit.' of '.$part->name;
        if (! empty($validated['note'])) {
            $note .= "\n".$validated['note'];
        }

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'part-requested',
            $serviceRequest->status,
            $serviceRequest->status,
            $note
        );

        $this->auditLogger->log($request, 'service_request.part_requested', $serviceRequest, [
            'part_id' => $part->id,
            'quantity_requested' => (int) $validated['quantity_requested'],
            'note' => $validated['note'] ?? null,
        ]);

        return back()->with('status', 'part-requested');
    }

    public function receivePartRequest(Request $request, PartRequest $partRequest): RedirectResponse
    {
        $user = $request->user();

        $partRequest->loadMissing([
            'part',
            'serviceRequest.assignedMechanics',
            'requester',
            'handler',
        ]);

        $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true)
            && $partRequest->serviceRequest
            && $partRequest->serviceRequest->assignedMechanics->contains(fn (User $mechanic) => (int) $mechanic->id === (int) $user->id);

        if (! $isAssignedMechanic || (int) $partRequest->requested_by !== (int) $user->id) {
            abort(403);
        }

        if ($partRequest->status !== 'issued') {
            throw ValidationException::withMessages([
                'part_request' => 'Only issued parts can be confirmed as received.',
            ]);
        }

        $validated = $request->validate([
            'receipt_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $receivedAt = now();

        $partRequest->update([
            'status' => 'received',
            'received_by' => $user->id,
            'received_at' => $receivedAt,
            'receipt_note' => $validated['receipt_note'] ?? null,
        ]);

        $partName = $partRequest->part?->name ?? 'part';
        $partUnit = $partRequest->part?->unit ?? 'unit';
        $issuedBy = $partRequest->handler?->name ?? 'Inventory manager';

        $historyNote = 'Mechanic received '
            .$partRequest->quantity_issued.' '.$partUnit.' of '.$partName
            .' from inventory (issued by '.$issuedBy.') at '.$receivedAt->format('Y-m-d H:i');

        if (! empty($validated['receipt_note'])) {
            $historyNote .= '
'.$validated['receipt_note'];
        }

        $this->addHistory(
            $partRequest->service_request_id,
            $user->id,
            'part-received',
            $partRequest->serviceRequest?->status,
            $partRequest->serviceRequest?->status,
            $historyNote
        );

        $this->notifyRoleUsers(
            ['inventory_manager'],
            'part_request.received',
            'Part Receipt Confirmed',
            $user->name.' confirmed receipt of '.$partRequest->quantity_issued.' '.$partUnit.' of '.$partName.' for request #'.$partRequest->service_request_id.'.',
            $partRequest->serviceRequest
        );

        $this->auditLogger->log($request, 'part_request.received', $partRequest, [
            'service_request_id' => $partRequest->service_request_id,
            'part_id' => $partRequest->part_id,
            'issued_quantity' => $partRequest->quantity_issued,
            'received_by_user_id' => $user->id,
            'received_by_name' => $user->name,
            'received_at' => $receivedAt->toDateTimeString(),
            'receipt_note' => $validated['receipt_note'] ?? null,
        ]);

        return back()->with('status', 'part-received');
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'customer') {
            abort(403);
        }

        if ((int) $serviceRequest->customer_id !== (int) $user->id) {
            abort(403);
        }

        if (! in_array($serviceRequest->status, ['pending', 'awaiting_dropoff'], true)) {
            return back()->withErrors([
                'cancel' => __('Request can only be canceled while pending or awaiting drop-off. Current status: :status.', [
                    'status' => Str::headline($serviceRequest->status),
                ]),
            ]);
        }

        $validated = $request->validate([
            'cancel_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $fromStatus = $serviceRequest->status;

        $serviceRequest->update([
            'status' => 'cancelled',
            'closed_at' => now(),
        ]);

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'cancelled',
            $fromStatus,
            'cancelled',
            $validated['cancel_note'] ?? 'Request canceled by customer'
        );

        $this->notifyRoleUsers(
            ['receptionist', 'chief_mechanic'],
            'service_request.cancelled',
            'Request Cancelled',
            'Customer cancelled request #'.$serviceRequest->id.'.',
            $serviceRequest,
            [$user->id]
        );

        $this->auditLogger->log($request, 'service_request.cancelled', $serviceRequest, [
            'from_status' => $fromStatus,
            'to_status' => 'cancelled',
            'note' => $validated['cancel_note'] ?? null,
        ]);

        return back()->with('status', 'request-cancelled');
    }

    public function assign(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->role, ['receptionist', 'chief_mechanic'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_mechanic_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['mechanic', 'chief_mechanic'])->where('is_active', true)),
            ],
            'assigned_mechanic_ids' => ['nullable', 'array', 'min:1'],
            'assigned_mechanic_ids.*' => [
                'integer',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['mechanic', 'chief_mechanic'])->where('is_active', true)),
            ],
            'lead_mechanic_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($q) => $q->whereIn('role', ['mechanic', 'chief_mechanic'])->where('is_active', true)),
            ],
        ]);

        $teamIds = collect($validated['assigned_mechanic_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($teamIds->isEmpty() && ! empty($validated['assigned_mechanic_id'])) {
            $teamIds = collect([(int) $validated['assigned_mechanic_id']]);
        }

        if ($teamIds->isEmpty()) {
            throw ValidationException::withMessages([
                'assigned_mechanic_ids' => 'Select at least one mechanic.',
            ]);
        }

        $leadMechanicId = (int) ($validated['lead_mechanic_id'] ?? $validated['assigned_mechanic_id'] ?? 0);
        if ($leadMechanicId <= 0) {
            $leadMechanicId = (int) $teamIds->first();
        }

        if (! $teamIds->contains($leadMechanicId)) {
            throw ValidationException::withMessages([
                'lead_mechanic_id' => 'Lead mechanic must be included in the assigned team.',
            ]);
        }

        $previousStatus = $serviceRequest->status;

        if (! in_array($previousStatus, ['pending', 'vehicle_received', 'assigned'], true)) {
            return back()->withErrors([
                'assigned_mechanic_ids' => 'This request cannot be assigned at the current status.',
            ]);
        }

        if ($serviceRequest->source === 'online' && $previousStatus === 'pending') {
            return back()->withErrors([
                'assigned_mechanic_ids' => 'Notify the customer to bring the vehicle first.',
            ]);
        }

        $assignPayload = [
            'assigned_mechanic_id' => $leadMechanicId,
            'status' => 'assigned',
            'assigned_at' => now(),
        ];

        if ($previousStatus === 'vehicle_received' && $serviceRequest->dropped_off_at === null) {
            $assignPayload['dropped_off_at'] = now();
        }

        DB::transaction(function () use ($serviceRequest, $assignPayload, $teamIds, $leadMechanicId, $user): void {
            $serviceRequest->update($assignPayload);

            $syncData = $teamIds->mapWithKeys(fn ($mechanicId) => [
                $mechanicId => [
                    'assigned_by' => $user->id,
                    'is_lead' => (int) $mechanicId === (int) $leadMechanicId,
                    'assigned_at' => now(),
                ],
            ])->all();

            $serviceRequest->assignedMechanics()->sync($syncData);
        });

        $teamMembers = User::query()
            ->whereIn('id', $teamIds->all())
            ->orderBy('name')
            ->get(['id', 'name']);

        $leadMechanic = $teamMembers->firstWhere('id', $leadMechanicId);
        $teamNames = $teamMembers->pluck('name')->implode(', ');

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'assigned',
            $previousStatus,
            'assigned',
            'Assigned team: '.$teamNames.' | Lead: '.($leadMechanic?->name ?? 'Unknown')
        );

        NotificationHelper::sendServiceUpdate(
            $teamMembers,
            $serviceRequest->id,
            'service_request.assigned.team',
            'New Assigned Job',
            'You have been assigned to request #'.$serviceRequest->id.'. Lead: '.($leadMechanic?->name ?? 'Not set').'.'
        );

        if ($user->role === 'receptionist') {
            $this->notifyRoleUsers(
                ['chief_mechanic'],
                'service_request.assigned.forwarded',
                'Request Forwarded to Team',
                'Request #'.$serviceRequest->id.' assigned. Lead: '.($leadMechanic?->name ?? 'Not set').'.',
                $serviceRequest,
                [$user->id]
            );

            $this->addHistory(
                $serviceRequest->id,
                $user->id,
                'forwarded',
                $previousStatus,
                'assigned',
                'Forwarded to chief mechanic and assigned team'
            );
        }

        NotificationHelper::sendServiceUpdate(
            [$serviceRequest->customer],
            $serviceRequest->id,
            'service_request.assigned.customer',
            'Request Assigned',
            'Your request #'.$serviceRequest->id.' has been assigned. Lead mechanic: '.($leadMechanic?->name ?? 'Not set').'.'
        );

        $this->auditLogger->log($request, 'service_request.assigned', $serviceRequest, [
            'from_status' => $previousStatus,
            'to_status' => 'assigned',
            'lead_mechanic_id' => $leadMechanicId,
            'lead_mechanic_name' => $leadMechanic?->name,
            'assigned_mechanic_ids' => $teamIds->all(),
            'assigned_mechanic_names' => $teamMembers->pluck('name')->values()->all(),
        ]);

        return back()->with('status', 'request-assigned');
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(['awaiting_dropoff', 'vehicle_received', 'in_progress', 'pending_approval', 'approved', 'changes_required', 'closed'])],
            'note' => ['nullable', 'string', 'max:2000'],
            'labor_amount' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'invoice_notes' => ['nullable', 'string', 'max:2000'],
            'part_usages' => ['nullable', 'array'],
            'part_usages.*.part_id' => ['nullable', 'integer'],
            'part_usages.*.quantity' => ['nullable', 'integer', 'min:1'],
        ]);

        $targetStatus = $validated['status'];
        $currentStatus = $serviceRequest->status;

        if ($targetStatus === 'changes_required' && (! isset($validated['note']) || trim((string) $validated['note']) === '')) {
            throw ValidationException::withMessages([
                'note' => 'A note is required when requesting changes.',
            ]);
        }

        $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true)
            && $serviceRequest->assignedMechanics()->where('users.id', $user->id)->exists();
        $isLeadMechanic = $isAssignedMechanic
            && (int) $serviceRequest->assigned_mechanic_id === (int) $user->id;
        $isApprovalReviewer = $user->role === 'receptionist';

        $allowed = false;

        if ($isLeadMechanic && $targetStatus === 'in_progress' && in_array($currentStatus, ['assigned', 'changes_required'], true)) {
            $allowed = true;
        }

        if ($isLeadMechanic && $targetStatus === 'pending_approval' && $currentStatus === 'in_progress') {
            $allowed = true;
        }

        if ($isApprovalReviewer && in_array($targetStatus, ['approved', 'changes_required'], true) && $currentStatus === 'pending_approval') {
            $allowed = true;
        }

        if ($isApprovalReviewer && $targetStatus === 'awaiting_dropoff' && $currentStatus === 'pending' && $serviceRequest->source === 'online') {
            $allowed = true;
        }

        if ($isApprovalReviewer && $targetStatus === 'vehicle_received' && $currentStatus === 'awaiting_dropoff' && $serviceRequest->source === 'online') {
            $allowed = true;
        }

        if ($isApprovalReviewer && $targetStatus === 'closed' && $currentStatus === 'approved') {
            $allowed = true;
        }

        if (! $allowed) {
            abort(403);
        }

        $shouldIssueInvoiceOnApproval = $isApprovalReviewer
            && $targetStatus === 'approved'
            && $currentStatus === 'pending_approval';

        if ($shouldIssueInvoiceOnApproval) {
            $approvalInvoiceData = $request->validate([
                'labor_amount' => ['required', 'numeric', 'min:0'],
                'other_charges' => ['nullable', 'numeric', 'min:0'],
                'invoice_notes' => ['nullable', 'string', 'max:2000'],
            ]);

            $validated = array_merge($validated, $approvalInvoiceData);

            $existingInvoice = $serviceRequest->invoice;
            if ($existingInvoice && $existingInvoice->status === 'paid') {
                throw ValidationException::withMessages([
                    'invoice' => 'Paid invoice cannot be modified.',
                ]);
            }
        }

        $updatePayload = ['status' => $targetStatus];

        if ($targetStatus === 'in_progress') {
            $updatePayload['started_at'] = now();
            if (! empty($validated['note'])) {
                $updatePayload['diagnosis_notes'] = $validated['note'];
            }
        }

        if ($targetStatus === 'pending_approval') {
            $updatePayload['completed_at'] = now();
            if (! empty($validated['note'])) {
                $updatePayload['completion_notes'] = $validated['note'];
            }
        }

        if ($targetStatus === 'vehicle_received' && $serviceRequest->dropped_off_at === null) {
            $updatePayload['dropped_off_at'] = now();
        }

        if ($targetStatus === 'closed') {
            $invoice = $serviceRequest->invoice;
            if (! $invoice || $invoice->status !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => 'Request can be closed only after invoice is paid and customer picks up the vehicle.',
                ]);
            }

            $updatePayload['closed_at'] = now();
        }

        $partsToUse = collect($validated['part_usages'] ?? [])
            ->map(function ($entry) {
                $partId = isset($entry['part_id']) ? (int) $entry['part_id'] : 0;
                $quantity = isset($entry['quantity']) ? (int) $entry['quantity'] : 0;

                if ($partId <= 0 && $quantity <= 0) {
                    return null;
                }

                if ($partId <= 0 || $quantity <= 0) {
                    throw ValidationException::withMessages([
                        'part_usages' => 'Each used part row needs both part and quantity.',
                    ]);
                }

                return ['part_id' => $partId, 'quantity' => $quantity];
            })
            ->filter()
            ->values();

        if ($partsToUse->pluck('part_id')->count() !== $partsToUse->pluck('part_id')->unique()->count()) {
            throw ValidationException::withMessages([
                'part_usages' => 'Each part can only be added once.',
            ]);
        }

        $partsToUse = $partsToUse->mapWithKeys(fn ($entry) => [$entry['part_id'] => $entry['quantity']]);

        $historyNote = $validated['note'] ?? null;
        $issuedInvoice = null;

        DB::transaction(function () use (
            $targetStatus,
            $partsToUse,
            $serviceRequest,
            $updatePayload,
            $user,
            $currentStatus,
            $validated,
            $shouldIssueInvoiceOnApproval,
            &$historyNote,
            &$issuedInvoice
        ): void {
            if ($targetStatus === 'pending_approval') {
                $existingUsage = $serviceRequest->parts()
                    ->pluck('part_service_request.quantity_used', 'parts.id')
                    ->map(fn ($quantity) => (int) $quantity);

                $selectedPartIds = $partsToUse->keys()
                    ->map(fn ($partId) => (int) $partId)
                    ->values();

                $allAffectedPartIds = $selectedPartIds
                    ->merge($existingUsage->keys()->map(fn ($partId) => (int) $partId))
                    ->unique()
                    ->values();

                $syncData = [];
                $partSummary = [];

                if ($allAffectedPartIds->isNotEmpty()) {
                    $parts = Part::query()
                        ->whereIn('id', $allAffectedPartIds->all())
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($selectedPartIds as $partId) {
                        $part = $parts->get($partId);

                        if (! $part || ! $part->is_active) {
                            throw ValidationException::withMessages([
                                'part_usages' => 'One or more selected parts are invalid or inactive.',
                            ]);
                        }
                    }

                    foreach ($allAffectedPartIds as $partId) {
                        $part = $parts->get($partId);

                        if (! $part) {
                            continue;
                        }

                        $previousQuantity = (int) ($existingUsage->get($partId) ?? 0);
                        $newQuantity = (int) ($partsToUse->get($partId) ?? 0);
                        $quantityDelta = $newQuantity - $previousQuantity;

                        if ($quantityDelta === 0) {
                            continue;
                        }

                        $quantityBefore = (int) $part->quantity_on_hand;

                        if ($quantityDelta > 0 && $quantityBefore < $quantityDelta) {
                            throw ValidationException::withMessages([
                                'part_usages' => $part->name.' needs '.$quantityDelta.' more '.$part->unit.', but only '.$quantityBefore.' available.',
                            ]);
                        }

                        if ($quantityDelta > 0) {
                            $part->decrement('quantity_on_hand', $quantityDelta);
                        } else {
                            $part->increment('quantity_on_hand', abs($quantityDelta));
                        }

                        $part->refresh();

                        PartStockMovement::create([
                            'part_id' => $part->id,
                            'service_request_id' => $serviceRequest->id,
                            'user_id' => $user->id,
                            'movement_type' => $quantityDelta > 0 ? 'used_in_job' : 'job_usage_adjustment',
                            'quantity_change' => (int) $part->quantity_on_hand - $quantityBefore,
                            'quantity_before' => $quantityBefore,
                            'quantity_after' => (int) $part->quantity_on_hand,
                            'reason' => $quantityDelta > 0
                                ? 'Part usage submitted by mechanic'
                                : 'Part usage adjusted after review',
                            'meta' => [
                                'submitted_status' => 'pending_approval',
                                'previous_quantity' => $previousQuantity,
                                'new_quantity' => $newQuantity,
                            ],
                        ]);
                    }

                    foreach ($selectedPartIds as $partId) {
                        $part = $parts->get($partId);
                        if (! $part) {
                            continue;
                        }

                        $quantityUsed = (int) ($partsToUse->get($partId) ?? 0);
                        $syncData[$partId] = [
                            'quantity_used' => $quantityUsed,
                            'unit_cost_snapshot' => $part->unit_cost,
                            'used_at' => now(),
                        ];

                        $partSummary[] = $part->name.' x'.$quantityUsed;
                    }
                }

                $serviceRequest->parts()->sync($syncData);

                if ($partSummary !== []) {
                    $partsLine = 'Parts used: '.implode(', ', $partSummary);
                    $historyNote = $historyNote !== null && trim($historyNote) !== ''
                        ? trim($historyNote)."\n".$partsLine
                        : $partsLine;
                }
            }

            $serviceRequest->update($updatePayload);

            $this->addHistory(
                $serviceRequest->id,
                $user->id,
                'status-updated',
                $currentStatus,
                $targetStatus,
                $historyNote
            );

            if ($shouldIssueInvoiceOnApproval) {
                $issuedInvoice = $this->upsertIssuedInvoice(
                    $serviceRequest,
                    $user->id,
                    (float) $validated['labor_amount'],
                    (float) ($validated['other_charges'] ?? 0),
                    $validated['invoice_notes'] ?? null
                );
            }
        });

        $this->notifyStatusChange($request, $serviceRequest, $currentStatus, $targetStatus);

        if ($issuedInvoice) {
            NotificationHelper::sendServiceUpdate(
                [$serviceRequest->customer],
                $serviceRequest->id,
                'invoice.issued',
                'Invoice Issued',
                'Invoice for request #'.$serviceRequest->id.' is ready. Total: ETB '.number_format((float) $issuedInvoice->total_amount, 2)
            );

            $this->auditLogger->log($request, 'invoice.issued', $issuedInvoice, [
                'service_request_id' => $serviceRequest->id,
                'parts_subtotal' => (float) $issuedInvoice->parts_subtotal,
                'labor_amount' => (float) $issuedInvoice->labor_amount,
                'other_charges' => (float) $issuedInvoice->other_charges,
                'total_amount' => (float) $issuedInvoice->total_amount,
            ]);
        }

        $this->auditLogger->log($request, 'service_request.status_updated', $serviceRequest, [
            'from_status' => $currentStatus,
            'to_status' => $targetStatus,
            'note' => $validated['note'] ?? null,
            'parts_used_count' => $partsToUse->count(),
        ]);

        return back()->with('status', 'status-updated');
    }

    public function submitFeedback(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if ($user->role !== 'customer' || (int) $serviceRequest->customer_id !== (int) $user->id) {
            abort(403);
        }

        if ($serviceRequest->status !== 'closed') {
            throw ValidationException::withMessages([
                'feedback' => 'Feedback can be submitted only after the request is closed.',
            ]);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        $feedbackExists = ServiceRequestFeedback::query()
            ->where('service_request_id', $serviceRequest->id)
            ->exists();

        $feedback = ServiceRequestFeedback::query()->updateOrCreate(
            ['service_request_id' => $serviceRequest->id],
            [
                'customer_id' => $user->id,
                'rating' => (int) $validated['rating'],
                'comment' => $validated['comment'] ?? null,
                'submitted_at' => now(),
                'is_homepage_approved' => false,
                'homepage_approved_at' => null,
                'homepage_approved_by' => null,
            ]
        );

        $notificationKey = $feedbackExists
            ? 'service_request.feedback_updated'
            : 'service_request.feedback_received';
        $notificationTitle = $feedbackExists
            ? 'Customer Feedback Updated'
            : 'Customer Feedback Received';
        $notificationMessage = $feedbackExists
            ? 'Customer updated feedback for request #'.$serviceRequest->id.' (Rating: '.$feedback->rating.'/5).'
            : 'Customer submitted feedback for request #'.$serviceRequest->id.' (Rating: '.$feedback->rating.'/5).';

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'feedback-submitted',
            $serviceRequest->status,
            $serviceRequest->status,
            'Customer feedback: '.$feedback->rating.'/5'.(! empty($feedback->comment) ? "\n".$feedback->comment : '')
        );

        $this->notifyRoleUsers(
            ['admin'],
            $notificationKey,
            $notificationTitle,
            $notificationMessage,
            $serviceRequest,
            [],
            route('admin.testimonials.index')
        );

        $this->auditLogger->log($request, 'service_request.feedback_submitted', $serviceRequest, [
            'feedback_id' => $feedback->id,
            'rating' => $feedback->rating,
            'has_comment' => ! empty($feedback->comment),
            'is_update' => $feedbackExists,
        ]);

        return back()->with('status', 'feedback-submitted');
    }

    private function addHistory(
        int $requestId,
        ?int $userId,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $note = null,
    ): void {
        ServiceRequestHistory::create([
            'service_request_id' => $requestId,
            'user_id' => $userId,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
        ]);
    }

    private function notifyRoleUsers(
        array $roles,
        string $key,
        string $title,
        string $message,
        ServiceRequest $serviceRequest,
        array $excludeUserIds = [],
        ?string $url = null
    ): void {
        $recipients = User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->when($excludeUserIds !== [], fn ($q) => $q->whereNotIn('id', $excludeUserIds))
            ->get();

        if ($recipients->isNotEmpty()) {
            NotificationHelper::sendServiceUpdate(
                $recipients,
                $serviceRequest->id,
                $key,
                $title,
                $message,
                5,
                $url
            );
        }
    }

    private function upsertIssuedInvoice(
        ServiceRequest $serviceRequest,
        int $issuerId,
        float $laborAmount,
        float $otherCharges,
        ?string $notes = null,
    ): Invoice {
        $partsSubtotal = (float) $serviceRequest->parts()->get()->sum(function ($part) {
            $unitCost = (float) ($part->pivot->unit_cost_snapshot ?? $part->unit_cost ?? 0);

            return $unitCost * (int) $part->pivot->quantity_used;
        });

        $totalAmount = $partsSubtotal + $laborAmount + $otherCharges;

        return Invoice::query()->updateOrCreate(
            ['service_request_id' => $serviceRequest->id],
            [
                'parts_subtotal' => $partsSubtotal,
                'labor_amount' => $laborAmount,
                'other_charges' => $otherCharges,
                'total_amount' => $totalAmount,
                'status' => 'issued',
                'issued_by' => $issuerId,
                'issued_at' => now(),
                'notes' => $notes,
            ]
        );
    }

    private function notifyStatusChange(Request $request, ServiceRequest $serviceRequest, string $fromStatus, string $toStatus): void
    {
        $serviceRequest->loadMissing(['customer', 'mechanic', 'assignedMechanics']);

        if ($toStatus === 'changes_required') {
            $chiefs = User::query()
                ->where('role', 'chief_mechanic')
                ->where('is_active', true)
                ->get();

            $recipients = $chiefs;
            if ($serviceRequest->assignedMechanics->isNotEmpty()) {
                $recipients = $recipients->merge($serviceRequest->assignedMechanics);
            }

            NotificationHelper::sendServiceUpdate(
                $recipients->unique('id'),
                $serviceRequest->id,
                'service_request.changes_required',
                'Changes Required',
                'Request #'.$serviceRequest->id.' needs changes before approval. Check receptionist note.'
            );

            return;
        }

        if ($toStatus === 'awaiting_dropoff') {
            NotificationHelper::sendServiceUpdate(
                [$serviceRequest->customer],
                $serviceRequest->id,
                'service_request.awaiting_dropoff',
                'Bring Vehicle to Garage',
                'Request #'.$serviceRequest->id.' has been accepted. Please bring your vehicle to the garage so work can start.'
            );

            return;
        }

        if ($toStatus === 'vehicle_received') {
            NotificationHelper::sendServiceUpdate(
                [$serviceRequest->customer],
                $serviceRequest->id,
                'service_request.vehicle_received',
                'Vehicle Received',
                'Your vehicle has been received by the garage. Assignment to mechanic is now in progress.'
            );

            return;
        }

        if ($toStatus === 'approved') {
            NotificationHelper::sendServiceUpdate(
                [$serviceRequest->customer],
                $serviceRequest->id,
                'service_request.approved',
                'Service Completed and Ready',
                'Your service request #'.$serviceRequest->id.' is approved and ready for payment/pickup.'
            );

            try {
                Notification::send($serviceRequest->customer, new ServiceCompletedEmailNotification(
                    $serviceRequest->id,
                    $serviceRequest->vehicle_plate,
                    $serviceRequest->vehicle_model,
                ));
            } catch (Throwable $exception) {
                report($exception);
                logger()->warning('Failed to send service completion email', [
                    'service_request_id' => $serviceRequest->id,
                    'customer_id' => $serviceRequest->customer_id,
                    'customer_email' => $serviceRequest->customer?->email,
                ]);
                $this->auditLogger->log($request, 'service_request.notification_failed', $serviceRequest, [
                    'notification' => 'service_completed_email',
                    'service_request_id' => $serviceRequest->id,
                    'customer_id' => $serviceRequest->customer_id,
                    'customer_email' => $serviceRequest->customer?->email,
                    'error' => $exception->getMessage(),
                ]);
            }

            return;
        }

        if ($toStatus === 'closed') {
            NotificationHelper::sendServiceUpdate(
                [$serviceRequest->customer],
                $serviceRequest->id,
                'service_request.closed',
                'Vehicle Picked Up',
                'Request #'.$serviceRequest->id.' has been closed after pickup. Thank you.'
            );

            return;
        }

        $title = 'Request Status Updated';
        $message = 'Request #'.$serviceRequest->id.' moved from '.str_replace('_', ' ', $fromStatus).' to '.str_replace('_', ' ', $toStatus).'.';

        NotificationHelper::sendServiceUpdate(
            [$serviceRequest->customer],
            $serviceRequest->id,
            'service_request.status_updated',
            $title,
            $message
        );

        $staffRecipients = User::query()
            ->whereIn('role', ['receptionist', 'chief_mechanic'])
            ->where('is_active', true)
            ->get();

        if ($serviceRequest->assignedMechanics->isNotEmpty()) {
            $staffRecipients = $staffRecipients->merge($serviceRequest->assignedMechanics);
        }

        NotificationHelper::sendServiceUpdate(
            $staffRecipients->unique('id'),
            $serviceRequest->id,
            'service_request.status_updated.staff',
            $title,
            $message
        );
    }

    private function canView(User $user, ServiceRequest $serviceRequest): bool
    {
        if (in_array($user->role, ['receptionist', 'chief_mechanic'], true)) {
            return true;
        }

        if ($user->role === 'customer') {
            return (int) $serviceRequest->customer_id === (int) $user->id;
        }

        if ($user->role === 'mechanic') {
            return $serviceRequest->assignedMechanics()->where('users.id', $user->id)->exists();
        }

        return false;
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $normalized = preg_replace('/[\s\-\(\)\.]/', '', trim($phone));

        if (str_starts_with($normalized, '0')) {
            return '+251'.substr($normalized, 1);
        }

        if (str_starts_with($normalized, '251')) {
            return '+'.$normalized;
        }

        return $normalized;
    }
}
