<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Add Staff Member') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-4 sm:p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-5" autocomplete="off" enctype="multipart/form-data">
                        @csrf

                        <div>
                            <x-input-label for="name" :value="__('Name')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" autocomplete="off" required />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <div>
                            <x-input-label for="email" :value="__('Email')" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" autocomplete="off" required />
                            <x-input-error class="mt-2" :messages="$errors->get('email')" />
                        </div>

                        <div>
                            <x-input-label for="phone" :value="__('Phone (+251...)')" />
                            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone')" autocomplete="off" required />
                            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                        </div>

                        <div>
                            <x-input-label for="address" :value="__('Address')" />
                            <x-text-input id="address" name="address" type="text" class="mt-1 block w-full" :value="old('address')" autocomplete="off" required />
                            <x-input-error class="mt-2" :messages="$errors->get('address')" />
                        </div>

                        <div>
                            <x-input-label for="profile_photo" :value="__('Profile Photo')" />
                            <div class="mt-2 flex items-center gap-4">
                                <img id="create-profile-photo-preview" src="" alt="{{ __('Selected profile photo') }}" class="hidden h-24 w-24 rounded-md border border-gray-200 object-cover">
                                <div id="create-profile-photo-placeholder" class="h-24 w-24 rounded-md bg-gray-100 border border-gray-200 flex items-center justify-center text-2xl font-semibold text-gray-500">
                                    ?
                                </div>
                            </div>
                            <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only" required />
                            <label for="profile_photo" class="mt-2 inline-flex cursor-pointer items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                                {{ __('Choose Photo') }}
                            </label>
                            <p class="mt-1 text-xs text-gray-500">JPG, PNG, WEBP up to 5MB</p>
                            <x-input-error class="mt-2" :messages="$errors->get('profile_photo')" />
                        </div>

                        <div>
                            <x-input-label for="role" :value="__('Role')" />
                            <select id="role" name="role" class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500" required>
                                <option value="">Select role</option>
                                @foreach ($roles as $role)
                                    <option value="{{ $role }}" @selected(old('role') === $role)>
                                        {{ str_replace('_', ' ', ucfirst($role)) }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('role')" />
                        </div>

                        <div class="rounded-md border border-teal-100 bg-teal-50 px-4 py-3 text-sm text-teal-900">
                            {{ __('After you click Create, a secure password setup link will be emailed to this staff member.') }}
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                            <a href="{{ route('admin.users.index') }}" class="w-full sm:w-auto text-center text-sm text-gray-600 hover:text-gray-900">Cancel</a>
                            <x-primary-button class="w-full sm:w-auto">{{ __('Create') }}</x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        (() => {
            const photoInput = document.getElementById('profile_photo');
            const photoPreview = document.getElementById('create-profile-photo-preview');
            const photoPlaceholder = document.getElementById('create-profile-photo-placeholder');
            let objectUrl = null;

            if (!photoInput || !photoPreview || !photoPlaceholder) {
                return;
            }

            photoInput.addEventListener('change', () => {
                const file = photoInput.files && photoInput.files[0];

                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }

                if (!file) {
                    photoPreview.src = '';
                    photoPreview.classList.add('hidden');
                    photoPlaceholder.classList.remove('hidden');

                    return;
                }

                objectUrl = URL.createObjectURL(file);
                photoPreview.src = objectUrl;
                photoPreview.classList.remove('hidden');
                photoPlaceholder.classList.add('hidden');
            });
        })();
    </script>
</x-app-layout>
