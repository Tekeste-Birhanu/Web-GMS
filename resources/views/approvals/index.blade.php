<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Approval Queue') }}</h2>
            <form method="GET" action="{{ route('approvals.index') }}" class="flex items-center gap-2">
                <x-text-input name="search" type="text" :value="$search" :placeholder="__('Request #, plate, customer')" class="w-56" />
                <x-primary-button>{{ __('Search') }}</x-primary-button>
                @if ($search !== '')
                    <a href="{{ route('approvals.index') }}" class="rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ __('Clear') }}</a>
                @endif
            </form>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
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

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Request') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Customer') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Vehicle') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Mechanic') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Submitted') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">{{ __('Actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse ($requests as $serviceRequest)
                                <tr class="align-top hover:bg-gray-50">
                                    <td class="px-4 py-3 text-sm">
                                        <a href="{{ route('service-requests.show', $serviceRequest) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">#{{ $serviceRequest->id }}</a>
                                        <p class="text-xs text-gray-500 mt-1">{{ \Illuminate\Support\Str::limit($serviceRequest->issue_description, 70) }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <p class="font-semibold text-gray-900">{{ $serviceRequest->customer?->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $serviceRequest->customer?->phone }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">
                                        <p class="font-semibold text-gray-900">{{ $serviceRequest->vehicle_plate }}</p>
                                        <p class="text-xs text-gray-500">{{ $serviceRequest->vehicle_model }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ $serviceRequest->mechanic?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700">{{ optional($serviceRequest->completed_at)->format('Y-m-d H:i') ?? optional($serviceRequest->updated_at)->format('Y-m-d H:i') }}</td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="min-w-[22rem] space-y-2">
                                            <form method="POST" action="{{ route('service-requests.update-status', $serviceRequest) }}" class="space-y-2 rounded-md border border-gray-200 p-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="approved">

                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ __('Labor (ETB) *') }}</label>
                                                        <input type="number" min="0" step="0.01" name="labor_amount" value="{{ old('labor_amount', 0) }}" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ __('Other (ETB)') }}</label>
                                                        <input type="number" min="0" step="0.01" name="other_charges" value="{{ old('other_charges', 0) }}" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                                    </div>
                                                </div>

                                                <textarea name="invoice_notes" rows="2" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Optional invoice note') }}">{{ old('invoice_notes') }}</textarea>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-emerald-600 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-700">{{ __('Approve & Issue Invoice') }}</button>
                                            </form>

                                            <form method="POST" action="{{ route('service-requests.update-status', $serviceRequest) }}" class="space-y-2 rounded-md border border-gray-200 p-2">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="changes_required">
                                                <textarea name="note" rows="2" class="block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Reason for requested changes') }}" required>{{ old('note') }}</textarea>
                                                <button type="submit" class="inline-flex w-full justify-center rounded-md bg-rose-600 px-3 py-2 text-xs font-semibold text-white hover:bg-rose-700">{{ __('Request Changes') }}</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-sm text-gray-500">{{ __('No requests pending approval.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-gray-200 px-4 py-3">
                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>


