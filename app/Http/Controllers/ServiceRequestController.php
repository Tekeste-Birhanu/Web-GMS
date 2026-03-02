<?php

namespace App\Http\Controllers;

use App\Models\ServiceRequest;
use App\Models\ServiceRequestHistory;
use App\Models\User;
use App\Notifications\ServiceRequestUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));

        $query = ServiceRequest::query()
            ->with(['customer', 'mechanic', 'creator'])
            ->orderByDesc('created_at');

        if ($user->role === 'customer') {
            $query->where('customer_id', $user->id);
        } elseif ($user->role === 'mechanic') {
            $query->where('assigned_mechanic_id', $user->id);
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

        $customers = collect();
        if (in_array($user->role, ['admin', 'receptionist'], true)) {
            $customers = User::query()
                ->where('role', 'customer')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone', 'email']);
        }

        return view('service-requests.create', [
            'customers' => $customers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $commonRules = [
            'vehicle_plate' => ['required', 'string', 'max:30'],
            'vehicle_model' => ['nullable', 'string', 'max:120'],
            'issue_description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
        ];

        if ($user->role === 'customer') {
            $validated = $request->validate($commonRules);

            $serviceRequest = ServiceRequest::create([
                ...$validated,
                'customer_id' => $user->id,
                'created_by' => $user->id,
                'source' => 'online',
                'status' => 'pending',
            ]);
        } else {
            $validated = $request->validate([
                ...$commonRules,
                'customer_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'customer'))],
                'source' => ['required', Rule::in(['online', 'walk_in'])],
            ]);

            $serviceRequest = ServiceRequest::create([
                ...$validated,
                'created_by' => $user->id,
                'status' => 'pending',
            ]);
        }

        $this->addHistory($serviceRequest->id, $user->id, 'created', null, 'pending', 'Service request created');

        $this->notifyRoleUsers(
            ['admin', 'receptionist'],
            'New Service Request',
            'A new service request has been created for '.$serviceRequest->vehicle_plate.'.',
            $serviceRequest,
            [$user->id]
        );

        return redirect()->route('service-requests.show', $serviceRequest)->with('status', 'request-created');
    }

    public function show(Request $request, ServiceRequest $serviceRequest): View
    {
        $user = $request->user();

        if (! $this->canView($user, $serviceRequest)) {
            abort(403);
        }

        $serviceRequest->load([
            'customer',
            'creator',
            'mechanic',
            'histories.user',
        ]);

        $mechanics = collect();
        if (in_array($user->role, ['admin', 'receptionist'], true)) {
            $mechanics = User::query()
                ->where('role', 'mechanic')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'phone']);
        }

        return view('service-requests.show', [
            'serviceRequest' => $serviceRequest,
            'mechanics' => $mechanics,
        ]);
    }

    public function assign(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        if (! in_array($user->role, ['admin', 'receptionist'], true)) {
            abort(403);
        }

        $validated = $request->validate([
            'assigned_mechanic_id' => [
                'required',
                Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'mechanic')->where('is_active', true)),
            ],
        ]);

        $previousStatus = $serviceRequest->status;

        $serviceRequest->update([
            'assigned_mechanic_id' => $validated['assigned_mechanic_id'],
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        $mechanic = User::query()->findOrFail($validated['assigned_mechanic_id']);

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'assigned',
            $previousStatus,
            'assigned',
            'Request assigned to '.$mechanic->name
        );

        Notification::send($mechanic, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            'New Assigned Job',
            'You have been assigned request #'.$serviceRequest->id.'.'
        ));

        Notification::send($serviceRequest->customer, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            'Request Assigned',
            'Your request #'.$serviceRequest->id.' has been assigned to a mechanic.'
        ));

        return back()->with('status', 'request-assigned');
    }

    public function updateStatus(Request $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'completed', 'closed'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $targetStatus = $validated['status'];
        $currentStatus = $serviceRequest->status;

        $isAssignedMechanic = $user->role === 'mechanic' && (int) $serviceRequest->assigned_mechanic_id === (int) $user->id;
        $isManager = in_array($user->role, ['admin', 'receptionist'], true);

        $allowed = false;

        if ($isAssignedMechanic && $targetStatus === 'in_progress' && $currentStatus === 'assigned') {
            $allowed = true;
        }

        if ($isAssignedMechanic && $targetStatus === 'completed' && $currentStatus === 'in_progress') {
            $allowed = true;
        }

        if ($isManager && $targetStatus === 'closed' && $currentStatus === 'completed') {
            $allowed = true;
        }

        if (! $allowed) {
            abort(403);
        }

        $updatePayload = ['status' => $targetStatus];

        if ($targetStatus === 'in_progress') {
            $updatePayload['started_at'] = now();
            if (! empty($validated['note'])) {
                $updatePayload['diagnosis_notes'] = $validated['note'];
            }
        }

        if ($targetStatus === 'completed') {
            $updatePayload['completed_at'] = now();
            if (! empty($validated['note'])) {
                $updatePayload['completion_notes'] = $validated['note'];
            }
        }

        if ($targetStatus === 'closed') {
            $updatePayload['closed_at'] = now();
        }

        $serviceRequest->update($updatePayload);

        $this->addHistory(
            $serviceRequest->id,
            $user->id,
            'status-updated',
            $currentStatus,
            $targetStatus,
            $validated['note'] ?? null
        );

        $this->notifyStatusChange($serviceRequest, $currentStatus, $targetStatus);

        return back()->with('status', 'status-updated');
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

    private function notifyRoleUsers(array $roles, string $title, string $message, ServiceRequest $serviceRequest, array $excludeUserIds = []): void
    {
        $recipients = User::query()
            ->whereIn('role', $roles)
            ->where('is_active', true)
            ->when($excludeUserIds !== [], fn ($q) => $q->whereNotIn('id', $excludeUserIds))
            ->get();

        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new ServiceRequestUpdatedNotification(
                $serviceRequest->id,
                $title,
                $message
            ));
        }
    }

    private function notifyStatusChange(ServiceRequest $serviceRequest, string $fromStatus, string $toStatus): void
    {
        $serviceRequest->loadMissing(['customer', 'mechanic']);

        $title = 'Request Status Updated';
        $message = 'Request #'.$serviceRequest->id.' moved from '.str_replace('_', ' ', $fromStatus).' to '.str_replace('_', ' ', $toStatus).'.';

        Notification::send($serviceRequest->customer, new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            $title,
            $message
        ));

        $staffRecipients = User::query()
            ->whereIn('role', ['admin', 'receptionist'])
            ->where('is_active', true)
            ->get();

        if ($serviceRequest->mechanic) {
            $staffRecipients->push($serviceRequest->mechanic);
        }

        Notification::send($staffRecipients->unique('id'), new ServiceRequestUpdatedNotification(
            $serviceRequest->id,
            $title,
            $message
        ));
    }

    private function canView(User $user, ServiceRequest $serviceRequest): bool
    {
        if (in_array($user->role, ['admin', 'receptionist'], true)) {
            return true;
        }

        if ($user->role === 'customer') {
            return (int) $serviceRequest->customer_id === (int) $user->id;
        }

        if ($user->role === 'mechanic') {
            return (int) $serviceRequest->assigned_mechanic_id === (int) $user->id;
        }

        return false;
    }
}

