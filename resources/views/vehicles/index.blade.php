<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('My Vehicles') }}</h2>
            <a href="{{ route('vehicles.create') }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">{{ __('Add Vehicle') }}</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 3000)" class="rounded-md bg-green-50 p-3 text-sm text-green-700">{{ str_replace('-', ' ', session('status')) }}</div>
            @endif

            @if ($errors->has('vehicle'))
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('vehicle') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Plate') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Make') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Model') }}</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Year') }}</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @forelse ($vehicles as $vehicle)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold">{{ $vehicle->plate_number }}</td>
                                        <td class="px-4 py-3">{{ $vehicle->make }}</td>
                                        <td class="px-4 py-3">{{ $vehicle->model }}</td>
                                        <td class="px-4 py-3">{{ $vehicle->year ?? '-' }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <a href="{{ route('vehicles.edit', $vehicle) }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Edit') }}</a>
                                            <form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" class="inline-block ms-3" onsubmit="return confirm('{{ __('Delete this vehicle?') }}');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">{{ __('Delete') }}</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-sm text-gray-500">{{ __('No vehicles added yet.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $vehicles->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

