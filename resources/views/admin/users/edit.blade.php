<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Edit Staff Member') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-5" enctype="multipart/form-data">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-input-label :value="__('Current Photo')" />
                            <div class="mt-2 flex items-center gap-4">
                                @if ($user->profile_photo_path)
                                    <div id="edit-profile-photo-wrapper" class="h-28 w-28 rounded-md border border-gray-200 bg-gray-50 p-1">
                                        <img id="edit-profile-photo-preview" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-full w-full rounded object-contain">
                                        <span id="edit-profile-photo-placeholder" class="hidden h-full w-full items-center justify-center text-xl font-semibold text-gray-500">
                                            {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </span>
                                    </div>
                                @else
                                    <div id="edit-profile-photo-wrapper" class="h-28 w-28 rounded-md bg-gray-100 border border-gray-200 flex items-center justify-center text-xl font-semibold text-gray-500">
                                        <img id="edit-profile-photo-preview" src="" alt="{{ $user->name }}" class="hidden h-full w-full rounded object-cover">
                                        <span id="edit-profile-photo-placeholder">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                        </span>
                                    </div>
                                @endif
                                <div class="text-xs text-gray-500">JPG, PNG, WEBP up to 5MB</div>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="profile_photo" :value="__('Replace Photo')" />
                            <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" />
                            <label for="profile_photo" class="mt-1 inline-flex cursor-pointer items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                                {{ __('Choose Photo') }}
                            </label>
                            <x-input-error class="mt-2" :messages="$errors->get('profile_photo')" />
                        </div>

                        <div>
                            <x-input-label for="name" :value="__('Name')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('email')" />
                        </div>

                        <div>
                            <x-input-label for="phone" :value="__('Phone (+251...)')" />
                            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $user->phone)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                        </div>

                        <div>
                            <x-input-label for="address" :value="__('Address')" />
                            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address', $user->address)" required />
                            <x-input-error class="mt-2" :messages="$errors->get('address')" />
                        </div>

                        <div>
                            <x-input-label for="role" :value="__('Role')" />
                            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>
                                        {{ str_replace('_', ' ', ucfirst($role)) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('role')" />
                        </div>

                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('admin.users.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                            <x-primary-button>{{ __('Update') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const photoInput = document.getElementById('profile_photo');
            const photoWrapper = document.getElementById('edit-profile-photo-wrapper');
            const photoPreview = document.getElementById('edit-profile-photo-preview');
            const photoPlaceholder = document.getElementById('edit-profile-photo-placeholder');
            let objectUrl = null;

            if (!photoInput || !photoWrapper || !photoPreview || !photoPlaceholder) {
                return;
            }

            photoInput.addEventListener('change', () => {
                const file = photoInput.files && photoInput.files[0];

                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }

                if (!file) {
                    return;
                }

                objectUrl = URL.createObjectURL(file);
                photoPreview.src = objectUrl;
                photoPreview.classList.remove('hidden');
                photoPreview.classList.add('object-cover');
                photoPreview.classList.remove('object-contain');
                photoWrapper.classList.remove('bg-gray-100');
                photoWrapper.classList.add('bg-gray-50', 'p-1');
                photoPlaceholder.classList.add('hidden');
            });
        })();
    </script>
</x-app-layout>
