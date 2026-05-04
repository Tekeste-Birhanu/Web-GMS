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

                    @if (auth()->user()->role !== 'customer')
                        @php
                            $hasNewCustomerOldValues = old('new_customer_name') || old('new_customer_phone') || old('new_customer_email') || old('new_customer_address');
                            $defaultMode = old('customer_mode', old('customer_id') ? 'existing' : ($hasNewCustomerOldValues ? 'new' : 'existing'));
                        @endphp

                        <div class="mb-6 rounded-lg border border-gray-200 p-4">
                            <h3 class="text-sm font-semibold text-gray-900">{{ __('Customer Information') }}</h3>
                            <p class="mt-1 text-xs text-gray-600">{{ __('Choose whether this request is for an existing customer or a new walk-in customer.') }}</p>

                            <div class="mt-4 grid gap-3 md:grid-cols-2">
                                <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3">
                                    <input
                                        type="radio"
                                        name="customer_mode"
                                        value="existing"
                                        form="service-request-form"
                                        class="mt-1 text-teal-600 focus:ring-teal-500"
                                        @checked($defaultMode === 'existing')
                                    >
                                    <span>
                                        <span class="block text-sm font-semibold text-gray-900">{{ __('Use Existing Customer') }}</span>
                                        <span class="block text-xs text-gray-600">{{ __('Search and select an existing customer.') }}</span>
                                    </span>
                                </label>

                                <label class="flex cursor-pointer items-start gap-3 rounded-md border p-3">
                                    <input
                                        type="radio"
                                        name="customer_mode"
                                        value="new"
                                        form="service-request-form"
                                        class="mt-1 text-teal-600 focus:ring-teal-500"
                                        @checked($defaultMode === 'new')
                                    >
                                    <span>
                                        <span class="block text-sm font-semibold text-gray-900">{{ __('Create New Customer') }}</span>
                                        <span class="block text-xs text-gray-600">{{ __('Register a new walk-in customer.') }}</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div id="existing-customer-search-section" class="mb-6 rounded-lg border border-gray-200 p-4">
                            <h3 class="text-sm font-semibold text-gray-900">{{ __('Existing Customer Search') }}</h3>
                            <p class="mt-1 text-xs text-gray-600">{{ __('Search by phone, email, or name, then select from the list in the request form.') }}</p>

                            <form id="customer-search-form" method="GET" action="{{ route('service-requests.create') }}" class="mt-3">
                                <div class="flex items-center gap-2">
                                    <x-text-input
                                        id="customer_search"
                                        name="customer_search"
                                        type="text"
                                        class="block w-full"
                                        :value="$customerSearch"
                                        :placeholder="__('Start typing (phone, email, or name)')"
                                    />
                                    <x-primary-button type="submit" class="hidden">{{ __('Search') }}</x-primary-button>
                                    @if ($customerSearch !== '')
                                        <a href="{{ route('service-requests.create') }}" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">{{ __('Clear') }}</a>
                                    @endif
                                </div>
                            </form>

                            <div id="selected-customer" class="mt-3 hidden rounded-md border border-teal-200 bg-teal-50 px-3 py-2 text-sm text-teal-900">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-semibold text-teal-800">{{ __('Selected customer') }}</div>
                                        <div id="selected-customer-label" class="font-semibold"></div>
                                    </div>
                                    <button type="button" id="clear-selected-customer" class="rounded-md bg-white px-3 py-1.5 text-xs font-semibold text-teal-700 shadow-sm ring-1 ring-inset ring-teal-200 hover:bg-teal-100">
                                        {{ __('Change') }}
                                    </button>
                                </div>
                            </div>

                            <div
                                id="customer-search-i18n"
                                class="hidden"
                                data-type-more="{{ __('Type at least 2 characters to search.') }}"
                                data-searching="{{ __('Searching…') }}"
                                data-no-matches="{{ __('No matches') }}"
                                data-search-failed="{{ __('Search failed. Please try again.') }}"
                                data-selected-fallback="{{ __('Customer selected') }}"
                            ></div>

                            <div id="customer-search-status" class="mt-2 hidden text-xs text-gray-600"></div>
                            <div id="customer-search-results" class="mt-3 hidden max-h-64 overflow-auto rounded-md border border-gray-200 bg-white shadow-sm"></div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('service-requests.store') }}" class="space-y-5" id="service-request-form">
                        @csrf

                        @if (auth()->user()->role === 'customer')
                            <div>
                                <div class="flex items-center justify-between">
                                    <x-input-label for="vehicle_id" :value="__('Select Vehicle')" />
                                    <a href="{{ route('vehicles.create') }}" class="text-sm font-semibold text-teal-600 hover:text-teal-800">{{ __('Add vehicle') }}</a>
                                </div>
                                <select id="vehicle_id" name="vehicle_id" class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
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
                            <div id="existing-customer-section" class="rounded-lg border border-gray-200 p-4">
                                <h4 class="text-sm font-semibold text-gray-900">{{ __('Existing Customer') }}</h4>
                                <input type="hidden" id="customer_id" name="customer_id" value="{{ old('customer_id') }}">
                                <x-input-error class="mt-2" :messages="$errors->get('customer_id')" />

                                <p class="mt-2 text-sm text-gray-600">{{ __('Use the search above to select an existing customer.') }}</p>
                            </div>

                            <div id="new-customer-section" class="rounded-lg border border-gray-200 p-4">
                                <h4 class="text-sm font-semibold text-gray-900">{{ __('New Customer') }}</h4>
                                <p class="mt-1 text-xs text-gray-600">{{ __('Fill all fields below for a walk-in customer not already in the system.') }}</p>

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
                                <select id="source" name="source" class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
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
                            <textarea id="issue_description" name="issue_description" rows="5" class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required placeholder="{{ __('Describe what is happening, when it started, and any warning signs.') }}">{{ old('issue_description') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('issue_description')" />
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('service-requests.index') }}" class="text-sm text-gray-600 hover:text-gray-900">{{ __('Cancel') }}</a>
                            <x-primary-button :disabled="auth()->user()->role === 'customer' && $vehicles->isEmpty()">{{ __('Create Request') }}</x-primary-button>
                        </div>
                    </form>

                    @if (auth()->user()->role !== 'customer')
                        <script>
                            (function () {
                                const modeInputs = Array.from(document.querySelectorAll('input[name="customer_mode"]'));
                                const searchSection = document.getElementById('existing-customer-search-section');
                                const existingSection = document.getElementById('existing-customer-section');
                                const newSection = document.getElementById('new-customer-section');
                                const customerId = document.getElementById('customer_id');
                                const searchForm = document.getElementById('customer-search-form');
                                const searchInput = document.getElementById('customer_search');
                                const i18nNode = document.getElementById('customer-search-i18n');
                                const searchResults = document.getElementById('customer-search-results');
                                const selectedCustomer = document.getElementById('selected-customer');
                                const selectedCustomerLabel = document.getElementById('selected-customer-label');
                                const clearSelectedCustomerBtn = document.getElementById('clear-selected-customer');
                                const newName = document.getElementById('new_customer_name');
                                const newPhone = document.getElementById('new_customer_phone');
                                const newEmail = document.getElementById('new_customer_email');
                                const newAddress = document.getElementById('new_customer_address');

                                if (!modeInputs.length || !existingSection || !newSection) {
                                    return;
                                }

                                const setSectionState = (section, enabled) => {
                                    section.classList.toggle('hidden', !enabled);
                                };

                                const renderSearchResults = (rows) => {
                                    if (!searchResults) {
                                        return;
                                    }
                                    if (!rows || rows.length === 0) {
                                        searchResults.innerHTML = '';
                                        searchResults.classList.add('hidden');
                                        return;
                                    }

                                    searchResults.classList.remove('hidden');
                                    searchResults.innerHTML = rows.map((c) => {
                                        const safe = (v) => (v === null || v === undefined) ? '' : String(v);
                                        const secondary = [safe(c.phone), safe(c.email)].filter(Boolean).join(' • ');
                                        const addr = safe(c.address);
                                        return `
                                            <button type="button"
                                                class="w-full px-3 py-2 text-left hover:bg-gray-50 focus:bg-gray-50 focus:outline-none"
                                                data-customer-id="${safe(c.id)}"
                                                data-customer-name="${safe(c.name)}"
                                                data-customer-phone="${safe(c.phone)}"
                                            >
                                                <div class="text-sm font-semibold text-gray-900">${safe(c.name)}</div>
                                                ${secondary ? `<div class="text-xs text-gray-600">${secondary}</div>` : ''}
                                                ${addr ? `<div class="text-xs text-gray-500">${addr}</div>` : ''}
                                            </button>
                                        `;
                                    }).join('');
                                };

                                const renderDropdownMessage = (messageHtml) => {
                                    if (!searchResults) {
                                        return;
                                    }
                                    searchResults.classList.remove('hidden');
                                    searchResults.innerHTML = `
                                        <div class="px-3 py-2 text-sm text-gray-700">
                                            ${messageHtml}
                                        </div>
                                    `;
                                };

                                const selectCustomer = (id, label) => {
                                    if (!customerId) {
                                        return;
                                    }

                                    const idStr = String(id);
                                    customerId.value = idStr;

                                    if (selectedCustomer && selectedCustomerLabel) {
                                        selectedCustomerLabel.textContent = label;
                                        selectedCustomer.classList.remove('hidden');
                                    }

                                    renderSearchResults([]);
                                };

                                const clearSelectedCustomer = () => {
                                    if (customerId) {
                                        customerId.value = '';
                                    }
                                    if (selectedCustomer && selectedCustomerLabel) {
                                        selectedCustomerLabel.textContent = '';
                                        selectedCustomer.classList.add('hidden');
                                    }
                                    if (searchInput) {
                                        searchInput.focus();
                                    }
                                };

                                const getSelectedMode = () => {
                                    const selected = modeInputs.find((input) => input.checked);
                                    return selected ? selected.value : 'existing';
                                };

                                const applyMode = () => {
                                    const mode = getSelectedMode();
                                    const existingEnabled = mode === 'existing';

                                    if (searchSection) {
                                        setSectionState(searchSection, existingEnabled);
                                    }
                                    setSectionState(existingSection, existingEnabled);
                                    setSectionState(newSection, !existingEnabled);

                                    if (customerId) {
                                        customerId.disabled = !existingEnabled;
                                    }

                                    [newName, newPhone, newEmail, newAddress].forEach((field) => {
                                        if (field) {
                                            field.disabled = existingEnabled;
                                        }
                                    });
                                };

                                modeInputs.forEach((input) => input.addEventListener('change', applyMode));
                                applyMode();

                                if (searchForm) {
                                    searchForm.addEventListener('submit', function (e) {
                                        e.preventDefault();
                                    });
                                }

                                let debounceTimer = null;
                                let lastAbortController = null;
                                const MSG_TYPE_MORE = i18nNode ? (i18nNode.dataset.typeMore || '') : '';
                                const MSG_SEARCHING = i18nNode ? (i18nNode.dataset.searching || 'Searching...') : 'Searching...';
                                const MSG_NONE = i18nNode ? (i18nNode.dataset.noMatches || 'No matches') : 'No matches';
                                const MSG_FAILED = i18nNode ? (i18nNode.dataset.searchFailed || 'Search failed') : 'Search failed';
                                const MSG_SELECTED_FALLBACK = i18nNode ? (i18nNode.dataset.selectedFallback || 'Customer selected') : 'Customer selected';

                                const SPINNER_HTML = `
                                    <span class="inline-flex items-center gap-2">
                                        <svg class="h-4 w-4 animate-spin text-teal-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                                        </svg>
                                        <span>${MSG_SEARCHING}</span>
                                    </span>
                                `;

                                const runSearch = async () => {
                                    if (!searchInput || !searchResults) {
                                        return;
                                    }
                                    if (getSelectedMode() !== 'existing') {
                                        renderSearchResults([]);
                                        return;
                                    }

                                    const q = (searchInput.value || '').trim();
                                    if (q.length < 2) {
                                        renderSearchResults([]);
                                        return;
                                    }

                                    if (lastAbortController) {
                                        lastAbortController.abort();
                                    }
                                    lastAbortController = new AbortController();

                                    renderDropdownMessage(SPINNER_HTML);

                                    try {
                                        const url = new URL("{{ route('service-requests.customer-search') }}", window.location.origin);
                                        url.searchParams.set('q', q);

                                        const res = await fetch(url.toString(), {
                                            method: 'GET',
                                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                                            signal: lastAbortController.signal
                                        });

                                        if (!res.ok) {
                                            throw new Error('Request failed');
                                        }

                                        const payload = await res.json();
                                        const rows = payload && payload.data ? payload.data : [];

                                        if (rows.length === 0) {
                                            renderDropdownMessage(MSG_NONE);
                                            return;
                                        }

                                        renderSearchResults(rows);
                                    } catch (err) {
                                        if (err && err.name === 'AbortError') {
                                            return;
                                        }
                                        renderDropdownMessage(MSG_FAILED);
                                    }
                                };

                                if (searchInput) {
                                    searchInput.setAttribute('autocomplete', 'off');
                                    searchInput.addEventListener('input', function () {
                                        if (debounceTimer) {
                                            clearTimeout(debounceTimer);
                                        }
                                        debounceTimer = setTimeout(runSearch, 250);
                                    });
                                }

                                if (searchResults) {
                                    searchResults.addEventListener('click', function (e) {
                                        const target = e.target.closest('button[data-customer-id]');
                                        if (!target) {
                                            return;
                                        }

                                        const id = target.getAttribute('data-customer-id');
                                        const name = target.getAttribute('data-customer-name') || '';
                                        const phone = target.getAttribute('data-customer-phone') || '';
                                        const label = phone ? `${name} (${phone})` : name;

                                        selectCustomer(id, label);
                                    });
                                }

                                if (clearSelectedCustomerBtn) {
                                    clearSelectedCustomerBtn.addEventListener('click', function () {
                                        clearSelectedCustomer();
                                    });
                                }

                                if (customerId && customerId.value && selectedCustomer && selectedCustomerLabel) {
                                    const existingId = String(customerId.value);
                                    const fromOptions = null;
                                    if (fromOptions) {
                                        selectedCustomerLabel.textContent = fromOptions.textContent || '';
                                    } else {
                                        selectedCustomerLabel.textContent = MSG_SELECTED_FALLBACK;
                                    }
                                    selectedCustomer.classList.remove('hidden');
                                }
                            })();
                        </script>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
