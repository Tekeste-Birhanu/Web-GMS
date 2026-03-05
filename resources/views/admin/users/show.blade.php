<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">User Details</h2>
            <a href="{{ route('admin.users.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">Back to users</a>
        </div>
    </x-slot>

    <div class="py-8">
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
                                <p class="mt-2 text-xs text-gray-500">Click photo to open full size</p>
                            @else
                                <div class="h-52 w-52 rounded-md bg-gray-100 border border-gray-200 flex items-center justify-center text-5xl font-semibold text-gray-500">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide text-gray-500">Name</p>
                                <p class="mt-1 text-lg font-semibold">{{ $user->name }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Email</p>
                                <p class="mt-1">{{ $user->email }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Phone</p>
                                <p class="mt-1">{{ $user->phone ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Role</p>
                                <p class="mt-1">{{ str_replace('_', ' ', ucfirst($user->role)) }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Status</p>
                                <p class="mt-1">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $user->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-xs uppercase tracking-wide text-gray-500">Address</p>
                                <p class="mt-1">{{ $user->address ?: '-' }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Created</p>
                                <p class="mt-1">{{ optional($user->created_at)->format('Y-m-d H:i') }}</p>
                            </div>
                            <div>
                                <p class="text-xs uppercase tracking-wide text-gray-500">Last Updated</p>
                                <p class="mt-1">{{ optional($user->updated_at)->format('Y-m-d H:i') }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex items-center justify-end gap-3">
                        @if ($user->role !== 'customer')
                            <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center rounded-md bg-gray-900 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                                Edit Staff
                            </a>
                        @endif
                        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center rounded-md border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Back
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
