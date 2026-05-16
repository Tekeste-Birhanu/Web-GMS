<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            @if ($user->isCustomer())
                {{ __("Update your account's profile information, phone number, city, kebele, and email.") }}
            @elseif ($user->role === 'admin')
                {{ __('Update your profile photo, phone number, email, and email language. Your name and address are managed in user management.') }}
            @else
                {{ __('Update your profile photo, phone number, email, and email language. Your name is managed by an administrator.') }}
            @endif
        </p>
    </header>

    @php
        $rawAddress = (string) old('address', $user->address ?? '');
        $addressParts = array_map('trim', explode(',', $rawAddress, 2));
        $defaultCity = $addressParts[0] ?? '';
        $defaultKebele = $addressParts[1] ?? '';
    @endphp

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label :value="__('Profile Photo')" />
            <div class="mt-2 flex items-center gap-4">
                @if ($user->profile_photo_path)
                    <img id="profile-photo-preview" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="{{ $user->name }}" class="h-16 w-16 rounded-full object-cover border border-gray-200">
                @else
                    <img id="profile-photo-preview" src="" alt="{{ $user->name }}" class="hidden h-16 w-16 rounded-full object-cover border border-gray-200">
                    <div id="profile-photo-placeholder" class="h-16 w-16 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-500">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                @if ($user->profile_photo_path)
                    <div id="profile-photo-placeholder" class="hidden h-16 w-16 rounded-full bg-gray-100 border border-gray-200 flex items-center justify-center text-xs font-semibold text-gray-500">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="space-y-2">
                    <input type="hidden" name="remove_profile_photo" id="remove_profile_photo" value="0">
                    <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="sr-only">
                    <label for="profile_photo" class="inline-flex cursor-pointer items-center rounded-md border border-gray-300 px-3 py-1.5 text-xs font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                        {{ __('Choose Photo') }}
                    </label>
                    <x-input-error class="mt-1" :messages="$errors->get('profile_photo')" />

                    @if ($user->profile_photo_path)
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                id="remove-photo-btn"
                                class="inline-flex items-center rounded-md border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                            >
                                {{ __('Remove Photo') }}
                            </button>
                            <span id="remove-photo-state" class="hidden text-xs font-semibold text-rose-700">{{ __('Photo will be removed on Save.') }}</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($user->isCustomer())
            <div>
                <x-input-label for="name" :value="__('Name')" />
                <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
                <x-input-error class="mt-2" :messages="$errors->get('name')" />
            </div>
        @else
            <div>
                <x-input-label :value="__('Name')" />
                <p class="mt-1 text-sm text-gray-900">{{ $user->name }}</p>
            </div>
        @endif

        @php
            $phoneValue = old('phone', $user->phone ?? '');
        @endphp

        <div>
            <x-input-label for="phone" :value="__('Phone Number')" />
            @if ($user->isCustomer())
                <x-text-input
                    id="phone"
                    name="phone"
                    type="tel"
                    class="mt-1 block w-full"
                    value="{{ $phoneValue }}"
                    autocomplete="tel"
                    placeholder="{{ __('e.g. +251911234567') }}"
                />
            @else
                <x-text-input
                    id="phone"
                    name="phone"
                    type="tel"
                    class="mt-1 block w-full"
                    value="{{ $phoneValue }}"
                    autocomplete="tel"
                    autofocus
                    placeholder="{{ __('e.g. +251911234567') }}"
                />
                @if (blank($phoneValue))
                    <p class="mt-1 text-xs text-amber-700">
                        {{ __('No phone number on file yet. Enter your number and save.') }}
                    </p>
                @endif
            @endif
            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
        </div>

        @if ($user->isCustomer())
            <div>
                <x-input-label :value="__('Address')" />
                <div class="mt-1 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <x-text-input id="city" name="city" type="text" class="block w-full" :value="old('city', $defaultCity)" autocomplete="address-level2" :placeholder="__('City')" />
                        <x-input-error class="mt-2" :messages="$errors->get('city')" />
                    </div>
                    <div>
                        <x-text-input id="kebele" name="kebele" type="text" class="block w-full" :value="old('kebele', $defaultKebele)" autocomplete="off" :placeholder="__('Kebele')" />
                        <x-input-error class="mt-2" :messages="$errors->get('kebele')" />
                    </div>
                </div>
            </div>
        @elseif ($user->role === 'admin')
            <div>
                <x-input-label :value="__('Address')" />
                <p class="mt-1 text-sm text-gray-900">{{ $user->address ?: '—' }}</p>
            </div>
        @endif

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input
                id="email"
                name="email"
                type="email"
                class="mt-1 block w-full"
                :value="old('email', $user->email)"
                required
                autocomplete="username"
                data-original-email="{{ $user->email }}"
            />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user->mustConfirmEmailChangeWithGoogle())
                <p id="google-email-change-hint" class="mt-2 hidden text-sm text-gray-600">
                    {{ __('Changing your email requires confirming with Google. Other changes save normally.') }}
                </p>
            @elseif ($user->password_set_at !== null)
                <div id="email-change-password-field" class="mt-3 hidden">
                    <x-input-label for="current_password" :value="__('Current password to change email')" />
                    <x-text-input
                        id="current_password"
                        name="current_password"
                        type="password"
                        class="mt-1 block w-full"
                        autocomplete="current-password"
                    />
                    <x-input-error class="mt-2" :messages="$errors->get('current_password')" />
                </div>
            @endif

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        @php
            $supportedLocales = config('app.supported_locales', ['en', 'am']);
            $emailLocale = old('email_locale', $user->email_locale ?? $user->locale);
        @endphp

        <div>
            <x-input-label for="email_locale" :value="__('Email language')" />
            <select
                id="email_locale"
                name="email_locale"
                class="mt-1 block w-full rounded-md border-gray-300 focus:border-teal-500 focus:ring-teal-500"
                required
            >
                @foreach ($supportedLocales as $loc)
                    <option value="{{ $loc }}" @selected($emailLocale === $loc)>
                        {{ $loc === 'am' ? __('Amharic') : __('English') }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-sm text-gray-600">
                {{ __('Emails from Rohobot Garage will use this language.') }}
            </p>
            <x-input-error class="mt-2" :messages="$errors->get('email_locale')" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>

    <script>
        (() => {
            const removeInput = document.getElementById('remove_profile_photo');
            const removeButton = document.getElementById('remove-photo-btn');
            const removeState = document.getElementById('remove-photo-state');
            const photoInput = document.getElementById('profile_photo');
            const photoPreview = document.getElementById('profile-photo-preview');
            const photoPlaceholder = document.getElementById('profile-photo-placeholder');
            let objectUrl = null;

            if (!photoInput || !photoPreview || !photoPlaceholder) {
                return;
            }

            const hasRemoveControls = removeInput && removeButton && removeState;

            const renderRemoveState = () => {
                if (!hasRemoveControls) {
                    return;
                }

                const removing = removeInput.value === '1';
                removeButton.textContent = removing ? 'Undo Remove' : 'Remove Photo';
                removeButton.classList.toggle('border-emerald-300', removing);
                removeButton.classList.toggle('text-emerald-700', removing);
                removeButton.classList.toggle('hover:bg-emerald-50', removing);
                removeButton.classList.toggle('border-rose-300', !removing);
                removeButton.classList.toggle('text-rose-700', !removing);
                removeButton.classList.toggle('hover:bg-rose-50', !removing);
                removeState.classList.toggle('hidden', !removing);
            };

            const renderPhotoSelection = () => {
                const file = photoInput.files && photoInput.files[0];

                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }

                if (file) {
                    objectUrl = URL.createObjectURL(file);
                    photoPreview.src = objectUrl;
                    photoPreview.classList.remove('hidden');
                    photoPlaceholder.classList.add('hidden');

                    if (hasRemoveControls) {
                        removeInput.value = '0';
                        renderRemoveState();
                    }

                    return;
                }

                photoPreview.src = '';
                photoPreview.classList.add('hidden');
                photoPlaceholder.classList.remove('hidden');
            };

            if (hasRemoveControls) {
                removeButton.addEventListener('click', () => {
                    removeInput.value = removeInput.value === '1' ? '0' : '1';
                    renderRemoveState();
                });

                renderRemoveState();
            }

            photoInput.addEventListener('change', renderPhotoSelection);

            const emailInput = document.getElementById('email');
            const passwordField = document.getElementById('email-change-password-field');
            const googleHint = document.getElementById('google-email-change-hint');

            const syncEmailChangeUi = () => {
                if (!emailInput) {
                    return;
                }

                const original = (emailInput.dataset.originalEmail || '').trim().toLowerCase();
                const current = (emailInput.value || '').trim().toLowerCase();
                const changed = original !== '' && current !== original;

                if (passwordField) {
                    passwordField.classList.toggle('hidden', !changed);
                }

                if (googleHint) {
                    googleHint.classList.toggle('hidden', !changed);
                }
            };

            if (emailInput) {
                emailInput.addEventListener('input', syncEmailChangeUi);
                emailInput.addEventListener('change', syncEmailChangeUi);
                syncEmailChangeUi();
            }
        })();
    </script>
</section>
