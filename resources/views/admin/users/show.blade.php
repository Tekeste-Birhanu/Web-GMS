<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('User Details') }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('admin.users.print', $user) }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                    {{ __('Print') }}
                </a>
                <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-teal-600 hover:text-teal-800">{{ __('Back to users') }}</a>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="{ confirmOpen: false }">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 md:p-8 text-gray-900">
                    <div class="grid gap-6 md:grid-cols-[220px_1fr]">
                        <div>
                            @if ($user->profile_photo_path)
                                <a href="{{ asset('storage/'.$user->profile_photo_path) }}" target="_blank" rel="noopener" class="block">
                                    <div class="h-52 w-52 rounded-md border border-gray-200 bg-gray-50 p-1">
                                        <img src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-full w-full rounded object-contain">
                                    </div>
                                </a>
                                <p class="mt-2 text-xs text-gray-500">{{ __('Click photo to open full size') }}</p>
                            @else
                                <div class="h-52 w-52 rounded-md bg-gray-100 border border-gray-200 flex items-center justify-center text-5xl font-semibold text-gray-500">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Name') }}</p>
                                <p class="mt-1 text-lg font-semibold">{{ $user->name }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Email') }}</p>
                                <p class="mt-1">{{ $user->email }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Phone') }}</p>
                                <p class="mt-1">{{ $user->phone ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Role') }}</p>
                                <p class="mt-1">{{ str_replace('_', ' ', ucfirst($user->role)) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Status') }}</p>
                                <p class="mt-1">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $user->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Address') }}</p>
                                <p class="mt-1">{{ $user->address ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Created') }}</p>
                                <p class="mt-1">{{ optional($user->created_at)->format('Y-m-d H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">{{ __('Last Updated') }}</p>
                                <p class="mt-1">{{ optional($user->updated_at)->format('Y-m-d H:i') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-end gap-3">
                        @if ($user->role !== 'customer')
                            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                                {{ __('Edit Staff') }}
                            </a>
                        @endif

                        <button
                            type="button"
                            @click="confirmOpen = true"
                            class="inline-flex items-center rounded-md px-4 py-2 text-sm font-semibold {{ $user->is_active ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-green-600 text-white hover:bg-green-700' }}"
                        >
                            {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                        </button>

                        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            {{ __('Back') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div
            x-show="confirmOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 px-4"
            @keydown.escape.window="confirmOpen = false"
        >
            <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl">
                <h3 class="text-lg font-semibold text-gray-900">{{ $user->is_active ? __('Deactivate User') : __('Activate User') }}</h3>
                <p class="mt-2 text-sm text-gray-600">
                    {{ $user->is_active ? __('Are you sure you want to deactivate this user account?') : __('Are you sure you want to activate this user account?') }}
                </p>
                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="button" @click="confirmOpen = false" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        {{ __('Cancel') }}
                    </button>
                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                        @csrf
                        @method('PATCH')
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-md px-4 py-2 text-sm font-semibold {{ $user->is_active ? 'bg-red-600 text-white hover:bg-red-700' : 'bg-green-600 text-white hover:bg-green-700' }}"
                        >
                            {{ $user->is_active ? __('Deactivate') : __('Activate') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

