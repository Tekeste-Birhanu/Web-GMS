<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Pending Part Requests') }}</h2>
            <a href="{{ route('inventory.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">{{ __('Open inventory') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="rounded-md bg-green-50 p-3 text-sm text-green-700">{{ str_replace('-', ' ', session('status')) }}</div>
            @endif

            @if ($errors->has('part_request'))
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('part_request') }}</div>
            @endif

            @if ($errors->any() && ! $errors->has('part_request'))
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">{{ __('Please fix the highlighted fields.') }}</p>
                    <ul class="mt-2 list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="font-semibold text-gray-800">{{ __('Pending Part Requests') }}</h3>
                    <p class="mt-1 text-xs text-gray-500">{{ __('Issue parts to mechanics or deny with a reason.') }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Request') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Part') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Requested Qty') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Stock') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('By') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Note') }}</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($pendingPartRequests as $partRequest)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <span class="font-semibold text-gray-900">#{{ $partRequest->service_request_id }}</span>
                                        <p class="text-xs text-gray-500 mt-1">{{ $partRequest->serviceRequest?->customer?->name }} - {{ $partRequest->serviceRequest?->vehicle_plate }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <p class="font-semibold text-gray-900">{{ $partRequest->part?->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $partRequest->part?->sku }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->quantity_requested }} {{ $partRequest->part?->unit }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->part?->quantity_on_hand }} {{ $partRequest->part?->unit }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->requester?->name }} <span class="text-xs text-gray-500">({{ str_replace('_', ' ', $partRequest->requester?->role ?? '') }})</span></td>
                                    <td class="px-4 py-3 text-sm text-gray-700 whitespace-pre-wrap">{{ $partRequest->note ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="space-y-3 min-w-64">
                                            <form method="POST" action="{{ route('inventory.part-requests.issue', $partRequest) }}" class="space-y-2 rounded-md border border-gray-200 p-2">
                                                @csrf
                                                @method('PATCH')
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Issue Qty') }}</label>
                                                        <input type="number" min="1" name="quantity_issued" value="{{ $partRequest->quantity_requested }}" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-gray-500 mb-1">{{ __('Optional note') }}</label>
                                                        <input type="text" name="decision_note" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Issued from stock') }}">
                                                    </div>
                                                </div>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">{{ __('Issue Part') }}</button>
                                            </form>

                                            <form method="POST" action="{{ route('inventory.part-requests.deny', $partRequest) }}" class="space-y-2 rounded-md border border-red-200 p-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="block text-xs text-gray-500">{{ __('Reason (required)') }}</label>
                                                <input type="text" name="decision_note" class="block w-full rounded-md border-gray-300 text-sm focus:border-red-500 focus:ring-red-500" placeholder="{{ __('Out of stock / wrong part') }}" required>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">{{ __('Deny Request') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('No pending part requests.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="font-semibold text-gray-800">{{ __('Issued Awaiting Mechanic Receipt') }}</h3>
                    <p class="mt-1 text-xs text-gray-500">{{ __('These parts already left the store. Waiting for the requesting mechanic to confirm receipt.') }}</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Request') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Part') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Issued Qty') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Issued To') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Issued By') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Issued At') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($awaitingReceiptPartRequests as $partRequest)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <span class="font-semibold text-gray-900">#{{ $partRequest->service_request_id }}</span>
                                        <p class="mt-1 text-xs text-gray-500">{{ $partRequest->serviceRequest?->customer?->name }} - {{ $partRequest->serviceRequest?->vehicle_plate }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <p class="font-semibold text-gray-900">{{ $partRequest->part?->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $partRequest->part?->sku }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->quantity_issued }} {{ $partRequest->part?->unit }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->requester?->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->handler?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $partRequest->handled_at?->format('Y-m-d H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('No issued part handoffs are waiting for mechanic confirmation.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
