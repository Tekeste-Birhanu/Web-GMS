<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Stock Card') }}</h2>
                <p class="text-sm text-gray-600 mt-1">{{ $part->name }} ({{ $part->sku }})</p>
            </div>
            <a href="{{ route('inventory.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ __('Back to Inventory') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500">{{ __('On Hand') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($part->quantity_on_hand) }} {{ $part->unit }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500">{{ __('Reorder Level') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ number_format($part->reorder_level) }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500">{{ __('Category') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">{{ $part->category }}</p>
                </div>
                <div class="bg-white shadow-sm sm:rounded-lg p-4">
                    <p class="text-xs uppercase tracking-wider text-gray-500">{{ __('Unit Cost') }}</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900">ETB {{ number_format((float) $part->unit_cost, 2) }}</p>
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Time') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Type') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Change') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Before') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('After') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Request') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('By') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Reason') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($movements as $movement)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ str_replace('_', ' ', $movement->movement_type) }}</td>
                                    <td class="px-4 py-3 text-sm font-semibold {{ $movement->quantity_change >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        {{ $movement->quantity_change >= 0 ? '+' : '' }}{{ $movement->quantity_change }}
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->quantity_before }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->quantity_after }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        @if ($movement->service_request_id)
                                            <a href="{{ route('service-requests.show', $movement->service_request_id) }}" class="font-semibold text-teal-600 hover:text-teal-800">#{{ $movement->service_request_id }}</a>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->user?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $movement->reason ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('No stock movement entries yet.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-3">
                    {{ $movements->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
