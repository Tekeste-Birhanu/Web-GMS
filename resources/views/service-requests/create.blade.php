<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Create Service Request') }}</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if ($errors->any())
                        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                            {{ __('Please fix the highlighted fields and submit again.') }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('service-requests.store') }}" class="space-y-5">
                        @csrf

                        @if (auth()->user()->role === 'customer')
                            <div>
                                <div class="flex items-center justify-between">
                                    <x-input-label for="vehicle_id" :value="__('Select Vehicle')" />
                                    <a href="{{ route('vehicles.create') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">{{ __('Add vehicle') }}</a>
                                </div>
                                <select id="vehicle_id" name="vehicle_id" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="">{{ __('Choose your vehicle') }}</option>
                                    @foreach ($vehicles as $vehicle)
                                        <option value="{{ $vehicle->id }}" @selected(old('vehicle_id') == $vehicle->id)>
                                            {{ $vehicle->plate_number }} - {{ $vehicle->make }} {{ $vehicle->model }}{{ $vehicle->year ? ' ('.$vehicle->year.')' : '' }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('vehicle_id')" />

                                @if ($vehicles->isEmpty())
                                    <p class="mt-2 text-sm text-amber-700">{{ __('You need to add a vehicle first before creating a request.') }}</p>
                                @endif
                            </div>
                        @else
                            <div>
                                <x-input-label for="customer_search" :value="__('Find Existing Customer (Phone/Email/Name)')" />
                                <div class="mt-1 flex items-center gap-2">
                                    <x-text-input id="customer_search" name="customer_search" type="text" class="block w-full" :value="$customerSearch" form="customer-search-form" :placeholder="__('Search by phone, email, or name')" />
                                    <x-primary-button form="customer-search-form" type="submit">{{ __('Search') }}</x-primary-button>
                                    @if ($customerSearch !== '')
                                        <a href="{{ route('service-requests.create') }}" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">{{ __('Clear') }}</a>
                                    @endif
                                </div>
                                <form id="customer-search-form" method="GET" action="{{ route('service-requests.create') }}"></form>
                            </div>

                            <div>
                                <x-input-label for="customer_id" :value="__('Customer (Select if existing)')" />
                                <select id="customer_id" name="customer_id" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">{{ __('Customer not in list (create new below)') }}</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}" @selected(old('customer_id') == $customer->id)>
                                            {{ $customer->name }} ({{ $customer->phone }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('customer_id')" />

                                @if ($customers->isEmpty())
                                    <p class="mt-2 text-sm text-amber-700">{{ __('No matching active customer found. Register a new customer below.') }}</p>
                                @endif
                            </div>

                            <div class="rounded-md border border-gray-200 p-4">
                                <p class="text-sm font-semibold text-gray-800">{{ __('New Customer (if not found above)') }}</p>
                                <p class="mt-1 text-xs text-gray-600">{{ __('Fill all fields below only when the customer does not already exist.') }}</p>

                                <div class="mt-3 grid gap-4 md:grid-cols-2">
                                    <div class="md:col-span-2">
                                        <x-input-label for="new_customer_name" :value="__('Customer Name')" />
                                        <x-text-input id="new_customer_name" name="new_customer_name" type="text" class="mt-1 block w-full" :value="old('new_customer_name')" :placeholder="__('Full name')" />
                                        <x-input-error class="mt-2" :messages="$errors->get('new_customer_name')" />
                                    </div>

                                    <div>
                                        <x-input-label for="new_customer_phone" :value="__('Phone (+251...)')" />
                                        <x-text-input id="new_customer_phone" name="new_customer_phone" type="tel" class="mt-1 block w-full" :value="old('new_customer_phone')" :placeholder="__('e.g. 0911234567')" />
                                        <x-input-error class="mt-2" :messages="$errors->get('new_customer_phone')" />
                                    </div>

                                    <div>
                                        <x-input-label for="new_customer_email" :value="__('Email')" />
                                        <x-text-input id="new_customer_email" name="new_customer_email" type="email" class="mt-1 block w-full" :value="old('new_customer_email')" :placeholder="__('e.g. customer@example.com')" />
                                        <x-input-error class="mt-2" :messages="$errors->get('new_customer_email')" />
                                    </div>

                                    <div class="md:col-span-2">
                                        <x-input-label for="new_customer_address" :value="__('Address')" />
                                        <x-text-input id="new_customer_address" name="new_customer_address" type="text" class="mt-1 block w-full" :value="old('new_customer_address')" :placeholder="__('e.g. Addis Ababa, Bole')" />
                                        <x-input-error class="mt-2" :messages="$errors->get('new_customer_address')" />
                                    </div>
                                </div>
                            </div>

                            <div>
                                <x-input-label for="source" :value="__('Source')" />
                                <select id="source" name="source" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required>
                                    <option value="walk_in" @selected(old('source') === 'walk_in')>{{ __('Walk In') }}</option>
                                    <option value="online" @selected(old('source') === 'online')>{{ __('Online') }}</option>
                                </select>
                                <x-input-error class="mt-2" :messages="$errors->get('source')" />
                            </div>

                            <div>
                                <x-input-label for="vehicle_plate" :value="__('Vehicle Plate')" />
                                <x-text-input id="vehicle_plate" name="vehicle_plate" type="text" class="mt-1 block w-full" :value="old('vehicle_plate')" required :placeholder="__('e.g. AA-12345')" />
                                <x-input-error class="mt-2" :messages="$errors->get('vehicle_plate')" />
                            </div>

                            <div>
                                <x-input-label for="vehicle_model" :value="__('Vehicle Model')" />
                                <x-text-input id="vehicle_model" name="vehicle_model" type="text" class="mt-1 block w-full" :value="old('vehicle_model')" :placeholder="__('e.g. Toyota Corolla 2018')" />
                                <x-input-error class="mt-2" :messages="$errors->get('vehicle_model')" />
                            </div>
                        @endif

                        <div>
                            <x-input-label for="issue_description" :value="__('Issue Description')" />
                            <textarea id="issue_description" name="issue_description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500" required placeholder="{{ __('Describe what is happening, when it started, and any warning signs.') }}">{{ old('issue_description') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('issue_description')" />
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('service-requests.index') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Cancel') }}</a>
                            <x-primary-button :disabled="auth()->user()->role === 'customer' && $vehicles->isEmpty()">{{ __('Create Request') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
