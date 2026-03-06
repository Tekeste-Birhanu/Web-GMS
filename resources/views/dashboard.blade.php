<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Dashboard</h2>
            <p class="text-sm text-gray-500 sm:text-right">Today at a glance</p>
        </div>
    </x-slot>

    <div class="py-5 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-5 sm:space-y-6">
            <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                    <p class="text-xs uppercase tracking-wide text-gray-500">{{ $isMechanicDashboard ? 'Assigned Today' : 'Requests Today' }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['requests_today']) }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                    <p class="text-xs uppercase tracking-wide text-gray-500">In Progress</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-700">{{ number_format($kpis['in_progress']) }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Pending Approval</p>
                    <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($kpis['pending_approval']) }}</p>
                </div>
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                    <p class="text-xs uppercase tracking-wide text-gray-500">Closed Today</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700">{{ number_format($kpis['closed_today']) }}</p>
                </div>
            </div>

            @unless($isMechanicDashboard)
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500">Invoices Issued Today</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['invoices_issued_today']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4" x-data="{ showAmount: false }">
                        <p class="text-xs uppercase tracking-wide text-gray-500">Payments Received</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($kpis['payments_received_today_count']) }}</p>
                        <div class="mt-1 flex items-center gap-2">
                            <p class="text-xs text-gray-500" x-show="showAmount">ETB {{ number_format($kpis['payments_received_today_amount'], 2) }}</p>
                            <p class="text-xs text-gray-400" x-show="!showAmount">ETB ******</p>
                            <button
                                type="button"
                                class="inline-flex h-6 w-6 items-center justify-center rounded-md text-indigo-600 hover:bg-indigo-50 hover:text-indigo-800"
                                @click="showAmount = !showAmount"
                                :title="showAmount ? 'Hide amount' : 'Show amount'"
                                :aria-label="showAmount ? 'Hide amount' : 'Show amount'"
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
                        <p class="text-xs uppercase tracking-wide text-gray-500">Low Stock Parts</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['low_stock_parts'] > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($kpis['low_stock_parts']) }}</p>
                    </div>
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-3 sm:p-4">
                        <p class="text-xs uppercase tracking-wide text-gray-500">Pending Part Requests</p>
                        <p class="mt-1 text-2xl font-bold {{ $kpis['pending_part_requests'] > 0 ? 'text-amber-700' : 'text-gray-900' }}">{{ number_format($kpis['pending_part_requests']) }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">Pending Approvals</h3>
                            @if (auth()->user()->role === 'receptionist')
                                <a href="{{ route('approvals.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Open approvals</a>
                            @endif
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($pendingApprovals as $requestItem)
                                <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-indigo-300 hover:bg-indigo-50/30">
                                    <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                    <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? 'Customer' }} | {{ $requestItem->vehicle_plate }}</p>
                                    <p class="text-xs text-gray-500">Mechanic: {{ $requestItem->mechanic?->name ?? 'Unassigned' }}</p>
                                </a>
                            @empty
                                <p class="text-sm text-gray-500 sm:text-right">No pending approvals.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                        <div class="flex items-center justify-between gap-3">
                            <h3 class="text-lg font-semibold text-gray-800">Pending Part Requests</h3>
                            @if (auth()->user()->role === 'inventory_manager')
                                <a href="{{ route('inventory.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Open inventory</a>
                            @endif
                        </div>
                        <div class="mt-4 space-y-3">
                            @forelse ($pendingPartRequests as $partRequest)
                                <a href="{{ route('service-requests.show', $partRequest->serviceRequest) }}" class="block rounded-md border border-gray-200 p-3 hover:border-indigo-300 hover:bg-indigo-50/30">
                                    <p class="font-semibold text-gray-900">Request #{{ $partRequest->service_request_id }} - {{ $partRequest->part?->name ?? 'Part' }}</p>
                                    <p class="text-sm text-gray-700">Qty: {{ $partRequest->quantity_requested }} {{ $partRequest->part?->unit ?? '' }}</p>
                                    <p class="text-xs text-gray-500">By: {{ $partRequest->requester?->name ?? 'Mechanic' }} @if($partRequest->requested_at) | {{ $partRequest->requested_at->format('Y-m-d H:i') }} @endif</p>
                                </a>
                            @empty
                                <p class="text-sm text-gray-500 sm:text-right">No pending part requests.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white shadow-sm rounded-xl sm:rounded-lg p-4 sm:p-6">
                    <div class="flex items-center justify-between gap-3">
                        <h3 class="text-lg font-semibold text-gray-800">My Current Jobs</h3>
                        <a href="{{ route('service-requests.index') }}" class="text-sm text-indigo-600 hover:text-indigo-800">Open my requests</a>
                    </div>
                    <div class="mt-4 space-y-3">
                        @forelse ($myRequests as $requestItem)
                            <a href="{{ route('service-requests.show', $requestItem) }}" class="block rounded-md border border-gray-200 p-3 hover:border-indigo-300 hover:bg-indigo-50/30">
                                <p class="font-semibold text-gray-900">Request #{{ $requestItem->id }}</p>
                                <p class="text-sm text-gray-700">{{ $requestItem->customer?->name ?? 'Customer' }} | {{ $requestItem->vehicle_plate }}</p>
                                <p class="text-xs text-gray-500">Status: {{ \Illuminate\Support\Str::headline($requestItem->status) }}</p>
                            </a>
                        @empty
                            <p class="text-sm text-gray-500 sm:text-right">No active jobs assigned to you.</p>
                        @endforelse
                    </div>
                </div>
            @endunless
        </div>
    </div>
</x-app-layout>


