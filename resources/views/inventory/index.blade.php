<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inventory</h2>
            <a href="{{ route('inventory.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Add Part</a>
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
                    <p class="font-semibold">Please fix the highlighted fields.</p>
                    <ul class="mt-2 list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500">Active Parts</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($parts->total()) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-amber-600">Low Stock</p>
                    <p class="mt-1 text-2xl font-bold text-amber-700">{{ number_format($lowStockCount) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-rose-600">Out of Stock</p>
                    <p class="mt-1 text-2xl font-bold text-rose-700">{{ number_format($outOfStockCount) }}</p>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="w-full sm:max-w-md">
                        <x-input-label for="search" :value="__('Search name, category, or SKU')" />
                        <x-text-input id="search" name="search" type="text" class="mt-1 block w-full" :value="$search" placeholder="Brake pad, Brake, BRA-00001..." />
                    </div>
                    <div class="flex gap-2">
                        <x-primary-button>Search</x-primary-button>
                        <a
                            href="{{ $stockFilter ? route('inventory.index', array_filter(['search' => $search])) : route('inventory.index', array_filter(['search' => $search, 'low_stock' => 1])) }}"
                            class="inline-flex items-center rounded-md border px-4 py-2 text-sm font-semibold {{ $stockFilter ? 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}"
                        >
                            {{ $stockFilter ? 'Showing Low Stock' : 'Low Stock Only' }}
                        </a>
                        @if ($search !== '' || $stockFilter)
                            <a href="{{ route('inventory.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Clear</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="font-semibold text-gray-800">Pending Part Requests</h3>
                    <p class="mt-1 text-xs text-gray-500">Issue parts to mechanics or deny with a reason.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Request</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Part</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Requested Qty</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stock</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">By</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Note</th>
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
                                                        <label class="block text-xs text-gray-500 mb-1">Issue Qty</label>
                                                        <input type="number" min="1" name="quantity_issued" value="{{ $partRequest->quantity_requested }}" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                                    </div>
                                                    <div>
                                                        <label class="block text-xs text-gray-500 mb-1">Optional note</label>
                                                        <input type="text" name="decision_note" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Issued from stock">
                                                    </div>
                                                </div>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">Issue Part</button>
                                            </form>

                                            <form method="POST" action="{{ route('inventory.part-requests.deny', $partRequest) }}" class="space-y-2 rounded-md border border-red-200 p-2">
                                                @csrf
                                                @method('PATCH')
                                                <label class="block text-xs text-gray-500">Reason (required)</label>
                                                <input type="text" name="decision_note" class="block w-full rounded-md border-gray-300 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Out of stock / wrong part" required>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-red-600 px-3 py-2 text-xs font-semibold text-white hover:bg-red-700">Deny Request</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-500">No pending part requests.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="border-b border-gray-200 px-6 py-4">
                    <h3 class="font-semibold text-gray-800">Issued Awaiting Mechanic Receipt</h3>
                    <p class="mt-1 text-xs text-gray-500">These parts already left the store. Waiting for the requesting mechanic to confirm receipt.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Request</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Part</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Issued Qty</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Issued To</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Issued By</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Issued At</th>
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
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">No issued part handoffs are waiting for mechanic confirmation.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Part</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Category</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">SKU</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Unit</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Stock</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Reorder</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Unit Cost</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($parts as $part)
                                @php
                                    $isOut = (int) $part->quantity_on_hand === 0;
                                    $isLow = ! $isOut && (int) $part->quantity_on_hand <= (int) $part->reorder_level;
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $part->name }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $part->category }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $part->sku }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $part->unit }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        {{ number_format($part->quantity_on_hand) }}
                                        @if ($isOut)
                                            <span class="ml-2 inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">Out</span>
                                        @elseif ($isLow)
                                            <span class="ml-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">Low</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format($part->reorder_level) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $part->unit_cost, 2) }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if ($part->is_active)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Active</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-700">Inactive</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('inventory.ledger', $part) }}" class="font-semibold text-slate-600 hover:text-slate-800">Ledger</a>
                                            <a href="{{ route('inventory.edit', $part) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">Edit</a>
                                            <form method="POST" action="{{ route('inventory.toggle-status', $part) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-semibold text-gray-700 hover:text-gray-900">{{ $part->is_active ? 'Deactivate' : 'Activate' }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500">No parts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-3">
                    {{ $parts->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>




