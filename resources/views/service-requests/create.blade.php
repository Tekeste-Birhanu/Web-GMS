<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Create Service Request</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('service-requests.store') }}" class="space-y-5">
                        @csrf

                        @if (in_array(auth()->user()->role, ['admin', 'receptionist'], true))
                            <div>
                                <x-input-label for="customer_id" :value="__('Customer')" />
                                <select id="customer_id" name="customer_id" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="">Select customer</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                            {{ $customer->name }} ({{ $customer->phone }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('customer_id')" />
                            </div>

                            <div>
                                <x-input-label for="source" :value="__('Source')" />
                                <select id="source" name="source" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="walk_in" @selected(old('source') === 'walk_in')>Walk In</option>
                                    <option value="online" @selected(old('source') === 'online')>Online</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('source')" />
                            </div>
                        @endif

                        <div>
                            <x-input-label for="vehicle_plate" :value="__('Vehicle Plate')" />
                            <x-text-input id="vehicle_plate" name="vehicle_plate" type="text" class="mt-1 block w-full" :value="old('vehicle_plate')" required />
                            <x-input-error class="mt-2" :messages="$errors->get('vehicle_plate')" />
                        </div>

                        <div>
                            <x-input-label for="vehicle_model" :value="__('Vehicle Model')" />
                            <x-text-input id="vehicle_model" name="vehicle_model" type="text" class="mt-1 block w-full" :value="old('vehicle_model')" />
                            <x-input-error class="mt-2" :messages="$errors->get('vehicle_model')" />
                        </div>

                        <div>
                            <x-input-label for="priority" :value="__('Priority')" />
                            <select id="priority" name="priority" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="low" @selected(old('priority') === 'low')>Low</option>
                                <option value="medium" @selected(old('priority', 'medium') === 'medium')>Medium</option>
                                <option value="high" @selected(old('priority') === 'high')>High</option>
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('priority')" />
                        </div>

                        <div>
                            <x-input-label for="issue_description" :value="__('Issue Description')" />
                            <textarea id="issue_description" name="issue_description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('issue_description') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('issue_description')" />
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('service-requests.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                            <x-primary-button>Create Request</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
