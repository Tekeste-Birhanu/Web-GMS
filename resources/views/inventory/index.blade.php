<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Inventory') }}</h2>
            <a href="{{ route('inventory.create') }}" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">{{ __('Add Part') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="rounded-md bg-green-50 p-3 text-sm text-green-700">{{ str_replace('-', ' ', session('status')) }}</div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    <p class="font-semibold">{{ __('Please fix the highlighted fields.') }}</p>
                    <ul class="mt-2 list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="bg-white shadow-sm sm:rounded-lg p-6">
                <form method="GET" action="{{ route('inventory.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="w-full sm:max-w-md">
                        <x-input-label for="search" :value="__('Search name, category, or SKU')" />
                        <x-text-input id="search" name="search" type="text" class="mt-1 block w-full" :value="$search" :placeholder="__('Brake pad, Brake, BRA-00001...')" />
                    </div>
                    <div class="flex gap-2">
                        <x-primary-button>Search</x-primary-button>
                        <a
                            href="{{ $stockFilter ? route('inventory.index', array_filter(['search' => $search])) : route('inventory.index', array_filter(['search' => $search, 'low_stock' => 1])) }}"
                            class="inline-flex items-center rounded-md border px-4 py-2 text-sm font-semibold {{ $stockFilter ? 'border-amber-300 bg-amber-50 text-amber-700 hover:bg-amber-100' : 'border-gray-300 text-gray-700 hover:bg-gray-50' }}"
                        >
                            {{ $stockFilter ? __('Showing Low Stock') : __('Low Stock Only') }}
                        </a>
                        @if ($search !== '' || $stockFilter)
                            <a href="{{ route('inventory.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ __('Clear') }}</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Part') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Category') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('SKU') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Unit') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Stock') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Reorder') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Unit Cost') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Status') }}</th>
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
                                            <span class="ml-2 inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">{{ __('Out') }}</span>
                                        @elseif ($isLow)
                                            <span class="ml-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">{{ __('Low') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format($part->reorder_level) }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ number_format((float) $part->unit_cost, 2) }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        @if ($part->is_active)
                                            <span class="inline-flex rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">{{ __('Active') }}</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-gray-200 px-2 py-0.5 text-xs font-semibold text-gray-700">{{ __('Inactive') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="flex items-center justify-end gap-3">
                                            <a href="{{ route('inventory.ledger', $part) }}" class="font-semibold text-slate-600 hover:text-slate-800">{{ __('Ledger') }}</a>
                                            <a href="{{ route('inventory.edit', $part) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Edit') }}</a>
                                            <form method="POST" action="{{ route('inventory.toggle-status', $part) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="font-semibold text-gray-700 hover:text-gray-900">{{ $part->is_active ? __('Deactivate') : __('Activate') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('No parts found.') }}</td>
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




