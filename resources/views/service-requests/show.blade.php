<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Request #{{ $serviceRequest->id }}</h2>
            <a href="{{ route('service-requests.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Back to list</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-3 text-sm text-green-700">{{ str_replace('-', ' ', session('status')) }}</div>
            @endif

            @php
                $user = auth()->user();
                $canManageAssignments = in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true);
                $canAssignNow = $canManageAssignments && in_array($serviceRequest->status, ['pending', 'assigned'], true);
                $canCancelNow = $user->role === 'customer' && (int) $serviceRequest->customer_id === (int) $user->id && $serviceRequest->status === 'pending';

                $statusClasses = [
                    'pending' => 'bg-amber-100 text-amber-800',
                    'assigned' => 'bg-blue-100 text-blue-800',
                    'in_progress' => 'bg-indigo-100 text-indigo-800',
                    'completed' => 'bg-emerald-100 text-emerald-800',
                    'closed' => 'bg-gray-200 text-gray-700',
                    'cancelled' => 'bg-rose-100 text-rose-700',
                ];

                $statusOptions = [];
                $isAssignedMechanic = in_array($user->role, ['mechanic', 'chief_mechanic'], true) && (int) $serviceRequest->assigned_mechanic_id === (int) $user->id;
                $isManager = in_array($user->role, ['admin', 'receptionist', 'chief_mechanic'], true);

                if ($isAssignedMechanic && $serviceRequest->status === 'assigned') {
                    $statusOptions['in_progress'] = 'In Progress';
                }

                if ($isAssignedMechanic && $serviceRequest->status === 'in_progress') {
                    $statusOptions['completed'] = 'Completed';
                }

                if ($isManager && $serviceRequest->status === 'completed') {
                    $statusOptions['closed'] = 'Closed';
                }

                $isChiefMechanic = $user->role === 'chief_mechanic';
                $assignHeading = $isChiefMechanic ? 'Re-Assign Mechanic' : 'Assign Mechanic';
                $assignDescription = $isChiefMechanic
                    ? 'Re-assign this request to the mechanic who should handle it.'
                    : 'Assign this request to an active mechanic.';
                $assignButtonText = $isChiefMechanic ? 'Re-Assign' : 'Assign';
            @endphp

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 space-y-4">
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div>
                                <p class="text-xs uppercase text-gray-500">Customer</p>
                                <p class="font-semibold">{{ $serviceRequest->customer?->name }}</p>
                                <p class="text-sm text-gray-600">{{ $serviceRequest->customer?->phone }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">Vehicle</p>
                                <p class="font-semibold">{{ $serviceRequest->vehicle_plate }}</p>
                                <p class="text-sm text-gray-600">{{ $serviceRequest->vehicle_model ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">Status</p>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$serviceRequest->status] ?? 'bg-gray-100 text-gray-700' }}">{{ str_replace('_', ' ', ucfirst($serviceRequest->status)) }}</span>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">Mechanic</p>
                                <p class="font-semibold">{{ $serviceRequest->mechanic?->name ?? '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase text-gray-500">Source</p>
                                <p class="font-semibold">{{ str_replace('_', ' ', ucfirst($serviceRequest->source)) }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs uppercase text-gray-500">Issue</p>
                            <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->issue_description }}</p>
                        </div>

                        @if ($serviceRequest->diagnosis_notes)
                            <div>
                                <p class="text-xs uppercase text-gray-500">Diagnosis Notes</p>
                                <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->diagnosis_notes }}</p>
                            </div>
                        @endif

                        @if ($serviceRequest->completion_notes)
                            <div>
                                <p class="text-xs uppercase text-gray-500">Completion Notes</p>
                                <p class="mt-1 text-gray-800 whitespace-pre-wrap">{{ $serviceRequest->completion_notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="space-y-6">
                    @if ($canCancelNow)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">Cancel Request</h3>
                                <p class="mt-1 text-xs text-gray-500">You can cancel only while the request is pending.</p>

                                @if ($errors->has('cancel'))
                                    <div class="mt-3 rounded-md bg-red-50 p-2 text-sm text-red-700">{{ $errors->first('cancel') }}</div>
                                @endif

                                <form method="POST" action="{{ route('service-requests.cancel', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="cancel_note" rows="3" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional reason for cancellation">{{ old('cancel_note') }}</textarea>
                                    <x-input-error class="mt-2" :messages="$errors->get('cancel_note')" />

                                    <button type="submit" class="inline-flex w-full justify-center rounded-md bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700" onclick="return confirm('Are you sure you want to cancel this request?')">
                                        Cancel Request
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($canAssignNow)
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">{{ $assignHeading }}</h3>
                                <p class="mt-1 text-xs text-gray-500">{{ $assignDescription }}</p>
                                <form method="POST" action="{{ route('service-requests.assign', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <select name="assigned_mechanic_id" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                        <option value="">Select mechanic</option>
                                        @foreach ($mechanics as $mechanic)
                                            <option value="{{ $mechanic->id }}" @selected(old('assigned_mechanic_id', $serviceRequest->assigned_mechanic_id) == $mechanic->id)>{{ $mechanic->name }} ({{ $mechanic->phone }})</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('assigned_mechanic_id')" />

                                    @if ($mechanics->isEmpty())
                                        <p class="text-xs text-amber-700">No active mechanics available. Ask admin to activate/add mechanic users.</p>
                                    @endif

                                    <x-primary-button class="w-full justify-center" :disabled="$mechanics->isEmpty()">{{ $assignButtonText }}</x-primary-button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($statusOptions !== [])
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">Update Status</h3>
                                <p class="mt-1 text-xs text-gray-500">Only valid next status values are shown.</p>
                                <form method="POST" action="{{ route('service-requests.update-status', $serviceRequest) }}" class="mt-4 space-y-3">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                        <option value="">Select new status</option>
                                        @foreach ($statusOptions as $value => $label)
                                            <option value="{{ $value }}" @selected(old('status') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error class="mt-2" :messages="$errors->get('status')" />

                                    <textarea name="note" rows="3" class="block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" placeholder="Optional note">{{ old('note') }}</textarea>
                                    <x-input-error class="mt-2" :messages="$errors->get('note')" />
                                    <x-primary-button class="w-full justify-center">Update</x-primary-button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if (! $canAssignNow && ! $canCancelNow && $statusOptions === [])
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                            <div class="p-6">
                                <h3 class="font-semibold text-gray-800">No Available Action</h3>
                                <p class="mt-2 text-sm text-gray-600">You can view request details and timeline, but no transition is available for your role at the current status.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="font-semibold text-gray-800">Timeline</h3>
                    <div class="mt-4 space-y-3">
                        @forelse ($serviceRequest->histories as $history)
                            <div class="rounded-md border border-gray-200 p-3">
                                <p class="text-sm font-semibold text-gray-800">{{ ucfirst(str_replace('-', ' ', $history->action)) }}</p>
                                <p class="text-xs text-gray-500">{{ $history->created_at?->format('Y-m-d H:i') }} @if($history->user) by {{ $history->user->name }} @endif</p>
                                @if($history->from_status || $history->to_status)
                                    <p class="text-sm text-gray-700 mt-1">{{ $history->from_status ? str_replace('_', ' ', $history->from_status) : '-' }} -> {{ $history->to_status ? str_replace('_', ' ', $history->to_status) : '-' }}</p>
                                @endif
                                @if($history->note)
                                    <p class="text-sm text-gray-700 mt-1 whitespace-pre-wrap">{{ $history->note }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No timeline events yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>



