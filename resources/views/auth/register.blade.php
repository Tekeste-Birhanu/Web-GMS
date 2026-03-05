<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="phone" :value="__('Phone Number')" />
            <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone')" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="address" :value="__('Address')" />
            <x-text-input id="address" class="block mt-1 w-full" type="text" name="address" :value="old('address')" required autocomplete="street-address" />
            <x-input-error :messages="$errors->get('address')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="profile_photo" :value="__('Profile Photo (Optional)')" />
            <input id="profile_photo" name="profile_photo" type="file" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <p class="mt-1 text-xs text-gray-500">JPG, PNG, WEBP up to 5MB</p>
            <x-input-error :messages="$errors->get('profile_photo')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div x-data="{ showPasswords: false }">
            <div class="mt-4">
                <x-input-label for="password" :value="__('Password')" />

                <div class="relative mt-1">
                    <x-text-input id="password" class="block w-full pr-10"
                                    type="password"
                                    x-bind:type="showPasswords ? 'text' : 'password'"
                                    :password-toggle="false"
                                    name="password"
                                    required autocomplete="new-password" />
                    <button
                        type="button"
                        @click="showPasswords = !showPasswords"
                        class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-500 hover:text-gray-700 focus:outline-none"
                        x-bind:aria-label="showPasswords ? 'Hide passwords' : 'Show passwords'"
                        x-bind:title="showPasswords ? 'Hide passwords' : 'Show passwords'"
                    >
                        <svg x-show="!showPasswords" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 4C5 4 1.73 7.11.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16s8.27-3.11 9.54-5.84a.72.72 0 000-.32C18.27 7.11 15 4 10 4zm0 10c-3.98 0-6.68-2.25-7.94-4 1.26-1.75 3.96-4 7.94-4s6.68 2.25 7.94 4c-1.26 1.75-3.96 4-7.94 4zm0-6a2 2 0 100 4 2 2 0 000-4z" />
                        </svg>
                        <svg x-show="showPasswords" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M3.28 2.22a.75.75 0 10-1.06 1.06l1.93 1.93C2.6 6.31 1.36 7.89.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16c1.94 0 3.62-.47 5.04-1.2l1.68 1.68a.75.75 0 101.06-1.06L3.28 2.22zm11.08 10.02A8.95 8.95 0 0110 14.5c-3.98 0-6.68-2.25-7.94-4A11.95 11.95 0 015.27 6.7l1.55 1.55A2.99 2.99 0 0010 13a3 3 0 002.75-1.82l1.61 1.06zM10 5.5c3.98 0 6.68 2.25 7.94 4-.55.76-1.36 1.74-2.45 2.58l-1.6-1.6A3 3 0 0010 7c-.31 0-.61.05-.9.14L7.8 5.84c.67-.23 1.41-.34 2.2-.34z" />
                        </svg>
                    </button>
                </div>

                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

                <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                type="password"
                                x-bind:type="showPasswords ? 'text' : 'password'"
                                :password-toggle="false"
                                name="password_confirmation" required autocomplete="new-password" />

                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>

