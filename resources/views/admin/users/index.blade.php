<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Users') }}
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center gap-2 rounded-md border border-transparent bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition duration-150 ease-in-out hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-400 focus:ring-offset-2 active:bg-teal-800">
                    {{ __('Add Staff') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-3">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @if (session('status'))
                        <div
                            x-data="{ show: true }"
                            x-show="show"
                            x-transition
                            x-init="setTimeout(() => show = false, 3000)"
                            class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700"
                        >
                            {{ __(str_replace('-', ' ', session('status'))) }}
                        </div>
                    @endif

                    @if ($errors->has('user'))
                        <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">
                            {{ $errors->first('user') }}
                        </div>
                    @endif

                    @php
    $initialView = $customerSearch !== '' && $staffSearch === '' ? 'customers' : 'staff';

    $maskEmail = static function (?string $email): string {
        if (! $email) {
            return '-';
        }

        $parts = explode('@', $email, 2);

        if (count($parts) !== 2) {
            return $email;
        }

        [$name, $domain] = $parts;

        if (strlen($name) <= 3) {
            return str_repeat('*', max(strlen($name), 1)).'@'.$domain;
        }

        return substr($name, 0, 3).str_repeat('*', max(strlen($name) - 3, 2)).'@'.$domain;
    };

    $maskPhone = static function (?string $phone): string {
        if (! $phone) {
            return '-';
        }

        $prefix = str_starts_with($phone, '+') ? '+' : '';
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) <= 5) {
            return $prefix.str_repeat('*', max(strlen($digits), 1));
        }

        $start = substr($digits, 0, 4);
        $end = substr($digits, -3);

        return $prefix.$start.str_repeat('*', max(strlen($digits) - 7, 3)).$end;
    };
@endphp

                    <div x-data="{ view: '{{ $initialView }}' }">
                        <div class="mb-5 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    @click="view = 'staff'"
                                    class="rounded-md px-4 py-2 text-sm font-semibold transition"
                                    :class="view === 'staff' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                >
                                    Staff
                                </button>
                                <button
                                    type="button"
                                    @click="view = 'customers'"
                                    class="rounded-md px-4 py-2 text-sm font-semibold transition"
                                    :class="view === 'customers' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                                >
                                    Customers
                                </button>
                            </div>

                            <form x-show="view === 'staff'" method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center md:w-auto">
                                <input type="hidden" name="customer_search" value="{{ $customerSearch }}">
                                <x-text-input
                                    type="text"
                                    name="staff_search"
                                    :value="$staffSearch"
                                    class="w-full md:w-80"
                                    placeholder="Search staff (name, email, phone, role)"
                                />
                                <div class="flex gap-2">
                                    <x-primary-button class="flex-1 md:flex-none">Search</x-primary-button>
                                    @if ($staffSearch !== '')
                                        <a href="{{ route('admin.users.index', ['customer_search' => $customerSearch]) }}" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                                            Clear
                                        </a>
                                    @endif
                                </div>
                            </form>

                            <form x-show="view === 'customers'" method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 md:flex-row md:items-center md:w-auto">
                                <input type="hidden" name="staff_search" value="{{ $staffSearch }}">
                                <x-text-input
                                    type="text"
                                    name="customer_search"
                                    :value="$customerSearch"
                                    class="w-full md:w-80"
                                    placeholder="Search customers (name, email, phone)"
                                />
                                <div class="flex gap-2">
                                    <x-primary-button class="flex-1 md:flex-none">Search</x-primary-button>
                                    @if ($customerSearch !== '')
                                        <a href="{{ route('admin.users.index', ['staff_search' => $staffSearch, 'customer_search' => null]) }}" class="rounded-md bg-gray-100 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-200">
                                            Clear
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>

                        <div>
                            <div x-show="view === 'staff'">
                                <h3 class="text-base font-semibold text-gray-800">Staff</h3>
                                <div class="mt-3 overflow-x-auto">
                                    <table class="min-w-[640px] w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Name</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Email</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Phone</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Role</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-600">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            @forelse ($staffUsers as $rowUser)
                                                <tr class="cursor-pointer hover:bg-gray-50" data-href="{{ route('admin.users.show', $rowUser) }}" onclick="window.location=this.dataset.href;">
                                                    <td class="px-4 py-3">
                                                        <div class="flex items-center gap-2">
                                                            @if ($rowUser->profile_photo_path)
                                                                <img src="{{ asset('storage/'.$rowUser->profile_photo_path) }}" alt="{{ $rowUser->name }}" class="h-8 w-8 rounded-full object-cover border border-gray-200">
                                                            @else
                                                                <div class="h-8 w-8 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-500">{{ strtoupper(substr($rowUser->name, 0, 1)) }}</div>
                                                            @endif
                                                            <span>{{ $rowUser->name }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">{{ $maskEmail($rowUser->email) }}</td>
                                                    <td class="px-4 py-3">{{ $maskPhone($rowUser->phone) }}</td>
                                                    <td class="px-4 py-3">{{ str_replace('_', ' ', ucfirst($rowUser->role)) }}</td>
                                                    <td class="px-4 py-3">
                                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $rowUser->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                                            {{ $rowUser->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 text-right" onclick="event.stopPropagation();">
                                                        <a href="{{ route('admin.users.edit', $rowUser) }}" class="text-sm font-semibold text-teal-600 hover:text-teal-800">
                                                            Edit
                                                        </a>

                                                        <form method="POST" action="{{ route('admin.users.toggle-status', $rowUser) }}" class="inline-block ms-3" onclick="event.stopPropagation();">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="text-sm font-semibold {{ $rowUser->is_active ? 'text-amber-600 hover:text-amber-700' : 'text-green-600 hover:text-green-700' }}">
                                                                {{ $rowUser->is_active ? 'Deactivate' : 'Activate' }}
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="6" class="px-4 py-6 text-center text-sm text-gray-500">
                                                        {{ __('No staff users found.') }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-4">
                                    {{ $staffUsers->links() }}
                                </div>
                            </div>

                            <div x-show="view === 'customers'">
                                <h3 class="text-base font-semibold text-gray-800">Customers</h3>
                                <div class="mt-3 overflow-x-auto">
                                    <table class="min-w-[480px] w-full divide-y divide-gray-200">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Name</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Email</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Phone</th>
                                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-600">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 bg-white">
                                            @forelse ($customers as $customer)
                                                <tr class="cursor-pointer hover:bg-gray-50" data-href="{{ route('admin.users.show', $customer) }}" onclick="window.location=this.dataset.href;">
                                                    <td class="px-4 py-3">
                                                        <div class="flex items-center gap-2">
                                                            @if ($customer->profile_photo_path)
                                                                <img src="{{ asset('storage/'.$customer->profile_photo_path) }}" alt="{{ $customer->name }}" class="h-8 w-8 rounded-full object-cover border border-gray-200">
                                                            @else
                                                                <div class="h-8 w-8 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-500">{{ strtoupper(substr($customer->name, 0, 1)) }}</div>
                                                            @endif
                                                            <span>{{ $customer->name }}</span>
                                                        </div>
                                                    </td>
                                                    <td class="px-4 py-3">{{ $maskEmail($customer->email) }}</td>
                                                    <td class="px-4 py-3">{{ $maskPhone($customer->phone) }}</td>
                                                    <td class="px-4 py-3">
                                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $customer->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                                            {{ $customer->is_active ? 'Active' : 'Inactive' }}
                                                        </span>
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500">
                                                        {{ __('No customers found.') }}
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                <div class="mt-4">
                                    {{ $customers->links() }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>



