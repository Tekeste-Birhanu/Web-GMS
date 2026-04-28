<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Service Requests') }}</h2>
            @if (in_array(auth()->user()->role, ['customer', 'receptionist', 'chief_mechanic'], true))
                <a href="{{ route('service-requests.create') }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('New Request') }}</a>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @php
                        $statusClasses = [
                            'pending' => 'bg-amber-100 text-amber-800',
                                'awaiting_dropoff' => 'bg-amber-100 text-amber-800',
                            'vehicle_received' => 'bg-slate-200 text-slate-800',
                                'assigned' => 'bg-teal-100 text-teal-800',
                            'in_progress' => 'bg-teal-100 text-teal-800',
                            'pending_approval' => 'bg-yellow-100 text-yellow-800',
                            'changes_required' => 'bg-rose-100 text-rose-700',
                            'closed' => 'bg-gray-200 text-gray-700',
                            'cancelled' => 'bg-rose-100 text-rose-700',
                        ];

                        $statusLabels = [
                            'pending' => __('Pending'),
                            'awaiting_dropoff' => __('Awaiting Drop-off'),
                            'assigned' => __('Assigned'),
                            'in_progress' => __('In Progress'),
                            'pending_approval' => __('Pending Approval'),
                            'changes_required' => __('Changes Required'),
                            'closed' => __('Closed'),
                            'cancelled' => __('Cancelled'),
                        ];
                    @endphp

                    <form method="GET" action="{{ route('service-requests.index') }}" class="mb-5 flex items-center gap-2">
                        <x-text-input type="text" name="search" :value="$search" class="w-full md:w-96" :placeholder="__('Search by vehicle, issue, customer')" />
                        <x-primary-button>{{ __('Search') }}</x-primary-button>
                        @if ($search !== '')
                            <a href="{{ route('service-requests.index') }}" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">{{ __('Clear') }}</a>
                        @endif
                    </form>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('ID') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Customer') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Vehicle') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Mechanic') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Created') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($serviceRequests as $request)
                                    <tr
                                        class="cursor-pointer hover:bg-gray-50"
                                        tabindex="0"
                                        role="link"
                                        aria-label="{{ __('Open request #:id', ['id' => $request->id]) }}"
                                        data-request-url="{{ route('service-requests.show', $request) }}"
                                        onclick="window.location=this.dataset.requestUrl;"
                                        onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); window.location=this.dataset.requestUrl; }"
                                    >
                                        <td class="px-4 py-3">#{{ $request->id }}</td>
                                        <td class="px-4 py-3">{{ $request->customer?->name }}</td>
                                        <td class="px-4 py-3">{{ $request->vehicle_plate }} @if($request->vehicle_model)<span class="text-gray-500">({{ $request->vehicle_model }})</span>@endif</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusClasses[$request->status] ?? 'bg-gray-100 text-gray-700' }}">{{ $statusLabels[$request->status] ?? \Illuminate\Support\Str::headline($request->status) }}</span>
                                        </td>
                                        <td class="px-4 py-3">{{ $request->mechanic?->name ?? '-' }}</td>
                                        <td class="px-4 py-3 text-sm text-gray-600">{{ $request->created_at?->format('Y-m-d H:i') }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a class="text-sm font-semibold text-teal-600 hover:text-teal-800" href="{{ route('service-requests.show', $request) }}">{{ __('View') }}</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-6 text-center text-sm text-gray-500">{{ __('No requests found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $serviceRequests->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>








