<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Dashboard') }}</h2>
            <p class="text-sm text-gray-500 sm:text-right">
                {{ ($isCustomerDashboard ?? false) ? __('Track your current requests') : __('Today at a glance') }}
            </p>
        </div>
    </x-slot>

    <div class="py-5 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5 sm:space-y-6">
            @if ($isCustomerDashboard ?? false)
                @php
                    $statusLabels = [
                        'pending' => __('Pending'),
                        'awaiting_dropoff' => __('Awaiting Drop-off'),
                        'vehicle_received' => __('Vehicle Received'),
                        'assigned' => __('Assigned'),
                        'in_progress' => __('In Progress'),
                        'pending_approval' => __('Pending Approval'),
                        'changes_required' => __('Changes Required'),
                        'approved' => __('Ready for Pickup'),
                    ];

                    $nextStepLabels = [
                        'pending' => __('Your request is submitted. The team will review it soon.'),
                        'awaiting_dropoff' => __('Please bring your vehicle to the garage for intake.'),
                        'vehicle_received' => __('Vehicle intake completed. Assignment is in progress.'),
                        'assigned' => __('Your request has been assigned to a mechanic.'),
                        'in_progress' => __('Repair is in progress. You will be notified on updates.'),
                        'changes_required' => __('The team is revising work based on review feedback.'),
                        'pending_approval' => __('Work is complete and waiting final approval.'),
                        'approved' => __('Service is complete. Please proceed with pickup/payment.'),
                    ];

                    $statusProgress = [
                        'pending' => 10,
                        'awaiting_dropoff' => 25,
                        'vehicle_received' => 40,
                        'assigned' => 55,
                        'in_progress' => 70,
                        'changes_required' => 70,
                        'pending_approval' => 85,
                        'approved' => 100,
                    ];
                @endphp

                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-800">{{ __('Active Requests') }}</h3>
                        <a href="{{ route('service-requests.index') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('View all history') }}</a>
                    </div>

                    <div class="mt-4 space-y-3">
                        @forelse ($activeRequests as $requestItem)
                            @php
                                $progress = $statusProgress[$requestItem->status] ?? 0;
                                $statusLabel = $statusLabels[$requestItem->status] ?? \Illuminate\Support\Str::headline($requestItem->status);
                                $nextStep = $nextStepLabels[$requestItem->status] ?? __('Your request is being processed.');
                                $latestNote = trim((string) optional($requestItem->histories->first())->note);
                            @endphp
                            <div class="rounded-md border border-gray-200 p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="font-semibold text-gray-900">#{{ $requestItem->id }}</p>
                                    <span class="text-xs font-semibold uppercase tracking-wide text-teal-700">{{ $statusLabel }}</span>
                                </div>
                                <p class="mt-1 text-sm text-gray-600">
                                    {{ __('Updated') }}: {{ $requestItem->updated_at?->format('Y-m-d H:i') }}
                                </p>
                                <p class="mt-2 text-sm text-gray-700">
                                    <span class="font-semibold text-gray-800">{{ __('Next step') }}:</span>
                                    {{ $nextStep }}
                                </p>
                                @if ($latestNote !== '')
                                    <p class="mt-1 text-sm text-gray-600">
                                        <span class="font-semibold text-gray-700">{{ __('Latest note') }}:</span>
                                        {{ \Illuminate\Support\Str::limit($latestNote, 120) }}
                                    </p>
                                @endif
                                <div class="mt-3">
                                    <div class="mb-2 flex items-center justify-between text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                        <span>{{ __('Progress') }}</span>
                                        <span class="rounded-full bg-teal-50 px-2 py-0.5 text-teal-700 ring-1 ring-teal-100">{{ $progress }}%</span>
                                    </div>
                                    <div class="relative h-3 overflow-hidden rounded-full bg-gradient-to-r from-slate-200 via-slate-100 to-slate-200 ring-1 ring-slate-200/80">
                                        <div
                                            x-data
                                            x-init="$el.style.width = $el.dataset.progress + '%'"
                                            data-progress="{{ $progress }}"
                                            class="relative h-3 rounded-full bg-gradient-to-r from-slate-700 via-teal-500 to-amber-500 shadow-[0_0_14px_rgba(13,148,136,0.35)] transition-all duration-700"
                                        >
                                            <span class="absolute inset-0 animate-pulse bg-[linear-gradient(110deg,transparent,rgba(255,255,255,0.55),transparent)]"></span>
                                        </div>
                                        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_30%_50%,rgba(255,255,255,0.2),transparent_55%)]"></div>
                                    </div>
                                    <div class="mt-2 grid grid-cols-4 gap-2 text-[10px] font-semibold uppercase tracking-wide text-gray-400">
                                        <span class="{{ $progress >= 25 ? 'text-teal-600' : '' }}">{{ __('Intake') }}</span>
                                        <span class="{{ $progress >= 55 ? 'text-teal-600' : '' }}">{{ __('Assigned') }}</span>
                                        <span class="{{ $progress >= 70 ? 'text-teal-600' : '' }}">{{ __('Repair') }}</span>
                                        <span class="{{ $progress >= 100 ? 'text-emerald-600' : '' }}">{{ __('Ready') }}</span>
                                    </div>
                                </div>
                                <div class="mt-4 flex flex-wrap items-center gap-2">
                                    <a href="{{ route('service-requests.show', $requestItem) }}" class="inline-flex items-center rounded-md bg-gray-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-gray-700">
                                        {{ __('View Details') }}
                                    </a>

                                    @if (in_array($requestItem->status, ['pending', 'awaiting_dropoff'], true))
                                        <form method="POST" action="{{ route('service-requests.cancel', $requestItem) }}" data-confirm-message="{{ __('Cancel this request?') }}" onsubmit="return confirm(this.dataset.confirmMessage)">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="inline-flex items-center rounded-md border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                {{ __('Cancel Request') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="rounded-md border border-dashed border-gray-300 p-6 text-center">
                                <p class="text-sm text-gray-600">{{ __('No active requests right now.') }}</p>
                                <a href="{{ route('service-requests.index') }}" class="mt-2 inline-flex text-sm font-semibold text-teal-600 hover:text-teal-800">{{ __('Open request history') }}</a>
                            </div>
                        @endforelse
                    </div>
                </div>
            @elseif ($isInventoryDashboard ?? false)
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"></path><path d="M7 6v14"></path><path d="M17 6v14"></path><path d="M6 20h12"></path><rect x="9" y="10" width="6" height="5" rx="1"></rect></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Active Parts') }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['active_parts']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Low Stock Parts') }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['low_stock_parts'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ number_format($kpis['low_stock_parts']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Out of Stock') }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['out_of_stock_parts'] > 0 ? 'text-rose-700' : 'text-gray-900' }}">{{ number_format($kpis['out_of_stock_parts']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-teal-50 text-teal-600 ring-1 ring-teal-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3"></path><path d="M9 12h6"></path><path d="M9 16h6"></path></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Pending Part Requests') }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['pending_part_requests'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ number_format($kpis['pending_part_requests']) }}</p>
                    </div>
                </div>

                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-800">{{ __('Today Inventory Activity') }}</h3>
                        <a href="{{ route('inventory.requests') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Pending Part Requests') }}</a>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        <div class="rounded-md border border-gray-200 p-3">
                            <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Issued Awaiting Mechanic Receipt') }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['issued_awaiting_receipt']) }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Stock Movements Today') }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['stock_movements_today']) }}</p>
                        </div>
                        <div class="rounded-md border border-gray-200 p-3">
                            <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Parts Added Today') }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['parts_added_today']) }}</p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">{{ __('Pending Part Requests') }}</h3>
                            <a href="{{ route('inventory.requests') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Pending Part Requests') }}</a>
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($pendingPartRequests as $partRequest)
                                <a href="{{ route('service-requests.show', $partRequest->serviceRequest) }}" class="block rounded-md border border-gray-200 p-3 hover:border-teal-300 hover:bg-teal-50/30">
                                    <p class="font-semibold text-gray-900">Request #{{ $partRequest->service_request_id }} - {{ $partRequest->part?->name ?? __('Part') }}</p>
                                    <p class="text-sm text-gray-700">{{ __('Qty') }}: {{ $partRequest->quantity_requested }} {{ $partRequest->part?->unit ?? '' }}</p>
                                    <p class="text-xs text-gray-500">{{ __('By') }}: {{ $partRequest->requester?->name ?? __('Mechanic') }} @if($partRequest->requested_at) | {{ $partRequest->requested_at->format('Y-m-d H:i') }} @endif</p>
                                </a>
                            @empty
                                <p class="text-sm text-gray-500 sm:text-right">{{ __('No pending part requests.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">{{ __('Issued Awaiting Mechanic Receipt') }}</h3>
                            <a href="{{ route('inventory.requests') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Pending Part Requests') }}</a>
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($awaitingReceiptPartRequests as $partRequest)
                                <div class="rounded-md border border-gray-200 p-3">
                                    <p class="font-semibold text-gray-900">Request #{{ $partRequest->service_request_id }} - {{ $partRequest->part?->name ?? __('Part') }}</p>
                                    <p class="text-sm text-gray-700">{{ __('Qty') }}: {{ $partRequest->quantity_issued }} {{ $partRequest->part?->unit ?? '' }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Issued To') }}: {{ $partRequest->requester?->name ?? '-' }} | {{ __('Issued By') }}: {{ $partRequest->handler?->name ?? '-' }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-gray-500 sm:text-right">{{ __('No issued part handoffs are waiting for mechanic confirmation.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @elseif ($isChiefDashboard ?? false)
                {{-- Chief Mechanic dashboard: workshop oversight without financial data --}}

                {{-- Row 1: Operational KPIs --}}
                <div class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3"></path><path d="M9 12h6"></path><path d="M9 16h6"></path></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Requests Today') }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['requests_today']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('In Progress') }}</p>
                        <p class="mt-1 text-2xl font-bold text-teal-700">{{ number_format($kpis['in_progress']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-600 ring-1 ring-violet-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12"></path><path d="M6 22h12"></path><path d="M8 2v5a4 4 0 0 0 4 4 4 4 0 0 0 4-4V2"></path><path d="M16 22v-5a4 4 0 0 0-4-4 4 4 0 0 0-4 4v5"></path></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Pending Approval') }}</p>
                        <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($kpis['pending_approval']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12l2 2 4-4"></path><circle cx="12" cy="12" r="9"></circle></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Closed Today') }}</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($kpis['closed_today']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Low Stock Parts') }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['low_stock_parts'] > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($kpis['low_stock_parts']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-orange-50 text-orange-600 ring-1 ring-orange-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Unassigned Requests') }}</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['unassigned_requests'] > 0 ? 'text-orange-600' : 'text-gray-900' }}">{{ number_format($kpis['unassigned_requests']) }}</p>
                    </div>
                </div>

                {{-- Row 2: Pending approvals + My assigned jobs --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">{{ __('Pending Approvals') }}</h3>
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($pendingApprovals as $requestItem)
                                <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-teal-300 hover:bg-teal-50/30">
                                    <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                    <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? __('Customer') }} | {{ $requestItem->vehicle_plate }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Mechanic') }}: {{ $requestItem->mechanic?->name ?? __('Unassigned') }}</p>
                                </a>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No pending approvals.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">{{ __('My Current Jobs') }}</h3>
                            <a href="{{ route('service-requests.index') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Open my requests') }}</a>
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($myRequests as $requestItem)
                                <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-teal-300 hover:bg-teal-50/30">
                                    <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                    <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? __('Customer') }} | {{ $requestItem->vehicle_plate }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Status') }}: {{ \Illuminate\Support\Str::headline($requestItem->status) }}</p>
                                </a>
                            @empty
                                <p class="text-sm text-gray-500">{{ __('No active jobs assigned to you.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>

            @else
                {{-- Admin / Receptionist dashboard --}}
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"></rect><path d="M9 4H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-3"></path><path d="M9 12h6"></path><path d="M9 16h6"></path></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ $isMechanicDashboard ? __('Assigned Today') : __('Requests Today') }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['requests_today']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('In Progress') }}</p>
                        <p class="mt-1 text-2xl font-bold text-teal-700">{{ number_format($kpis['in_progress']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-violet-50 text-violet-600 ring-1 ring-violet-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2h12"></path><path d="M6 22h12"></path><path d="M8 2v5a4 4 0 0 0 4 4 4 4 0 0 0 4-4V2"></path><path d="M16 22v-5a4 4 0 0 0-4-4 4 4 0 0 0-4 4v5"></path></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Pending Approval') }}</p>
                        <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($kpis['pending_approval']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 12l2 2 4-4"></path><circle cx="12" cy="12" r="9"></circle></svg>
                        </div>
                        <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Closed Today') }}</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($kpis['closed_today']) }}</p>
                    </div>
                </div>

                @unless($isMechanicDashboard)
                    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                        <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                            <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-600 ring-1 ring-slate-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                            </div>
                            <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Invoices Issued Today') }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['invoices_issued_today']) }}</p>
                        </div>
                        <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4" x-data="{ showAmount: false }">
                            <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-teal-50 text-teal-600 ring-1 ring-teal-100">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                            </div>
                            <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Payments Received') }}</p>
                            <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['payments_received_today_count']) }}</p>
                            <div class="mt-1 flex items-center gap-2">
                                <p class="text-xs text-gray-500" x-show="showAmount">ETB {{ number_format($kpis['payments_received_today_amount'], 2) }}</p>
                                <p class="text-xs text-gray-400" x-show="!showAmount">ETB ******</p>
                                <button
                                    type="button"
                                    class="inline-flex h-6 w-6 items-center justify-center rounded-md text-teal-600 hover:bg-teal-50 hover:text-teal-800"
                                    @click="showAmount = !showAmount"
                                    :title="showAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                                    :aria-label="showAmount ? '{{ __('Hide amount') }}' : '{{ __('Show amount') }}'"
                                >
                                    <svg x-show="!showAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                    <svg x-show="showAmount" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M17.94 17.94A10.94 10.94 0 0 1 12 20c-7 0-11-8-11-8a21.77 21.77 0 0 1 5.06-5.94"></path>
                                        <path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 8 11 8a21.8 21.8 0 0 1-3.17 4.86"></path>
                                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                        <line x1="1" y1="1" x2="23" y2="23"></line>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                            <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-rose-50 text-rose-600 ring-1 ring-rose-100">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                            </div>
                            <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Low Stock Parts') }}</p>
                            <p class="mt-1 text-2xl font-bold {{ $kpis['low_stock_parts'] > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($kpis['low_stock_parts']) }}</p>
                        </div>
                        <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                            <div class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-orange-50 text-orange-600 ring-1 ring-orange-100">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                            </div>
                            <p class="mt-3 text-xs uppercase tracking-wide text-gray-500">{{ __('Unassigned Requests') }}</p>
                            <p class="mt-1 text-2xl font-bold {{ $kpis['unassigned_requests'] > 0 ? 'text-orange-600' : 'text-gray-900' }}">{{ number_format($kpis['unassigned_requests']) }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @if (auth()->user()->role === 'receptionist')
                        <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                            <div class="flex items-center justify-between gap-3">
                                <h3 class="text-lg font-semibold text-gray-800">{{ __('Pending Approvals') }}</h3>
                                <a href="{{ route('approvals.index') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Open approvals') }}</a>
                            </div>
                            <div class="mt-4 space-y-3">
                                @forelse ($pendingApprovals as $requestItem)
                                    <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-teal-300 hover:bg-teal-50/30">
                                        <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                        <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? __('Customer') }} | {{ $requestItem->vehicle_plate }}</p>
                                        <p class="text-xs text-gray-500">{{ __('Mechanic') }}: {{ $requestItem->mechanic?->name ?? __('Unassigned') }}</p>
                                    </a>
                                @empty
                                    <p class="text-sm text-gray-500 sm:text-right">{{ __('No pending approvals.') }}</p>
                                @endforelse
                            </div>
                        </div>
                        @endif
                    </div>
                @else
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-800">{{ __('My Current Jobs') }}</h3>
                        <a href="{{ route('service-requests.index') }}" class="text-sm text-teal-600 hover:text-teal-800">{{ __('Open my requests') }}</a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($myRequests as $requestItem)
                            <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-teal-300 hover:bg-teal-50/30">
                                <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? __('Customer') }} | {{ $requestItem->vehicle_plate }}</p>
                                <p class="text-xs text-gray-500">{{ __('Status') }}: {{ \Illuminate\Support\Str::headline($requestItem->status) }}</p>
                            </a>
                        @empty
                            <p class="text-sm text-gray-500 sm:text-right">{{ __('No active jobs assigned to you.') }}</p>
                        @endforelse
                    </div>
                </div>
                @endunless
            @endif
        </div>
    </div>
</x-app-layout>


