<x-guest-layout>
    <a href="{{ route('google.redirect') }}"
       class="mb-4 inline-flex w-full items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
        <svg class="me-2 h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.9-5.5 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.2.8 3.9 1.5l2.7-2.6C16.8 3.2 14.6 2.3 12 2.3 6.8 2.3 2.6 6.5 2.6 11.7S6.8 21.1 12 21.1c6.9 0 9.1-4.8 9.1-7.2 0-.5 0-.9-.1-1.3H12z"/>
            <path fill="#34A853" d="M2.6 11.7c0 1.8.6 3.5 1.7 4.9l3-2.3c-.4-.7-.7-1.6-.7-2.6s.2-1.9.7-2.6l-3-2.3c-1.1 1.4-1.7 3.1-1.7 4.9z"/>
            <path fill="#FBBC05" d="M12 21.1c2.6 0 4.8-.9 6.4-2.5l-3.1-2.4c-.8.6-1.9 1-3.3 1-2.5 0-4.6-1.7-5.3-4l-3 2.3c1.6 3.3 4.9 5.6 8.3 5.6z"/>
            <path fill="#4285F4" d="M18.4 18.6c1.8-1.7 2.7-4.1 2.7-6.9 0-.5 0-.9-.1-1.3H12v3.9h5.5c-.3 1.5-1.1 2.9-2.2 3.9l3.1 2.4z"/>
        </svg>
        {{ __('Continue with Google') }}
    </a>

    <form method="POST" action="{{ route('register') }}">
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
            <x-input-label :value="__('Address')" />
            <div class="mt-1 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <x-text-input id="city" class="block w-full" type="text" name="city" :value="old('city')" required autocomplete="address-level2" :placeholder="__('City')" />
                    <x-input-error :messages="$errors->get('city')" class="mt-2" />
                </div>
                <div>
                    <x-text-input id="kebele" class="block w-full" type="text" name="kebele" :value="old('kebele')" required autocomplete="off" :placeholder="__('Kebele')" />
                    <x-input-error :messages="$errors->get('kebele')" class="mt-2" />
                </div>
            </div>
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
                        x-bind:aria-label="showPasswords ? '{{ __('Hide passwords') }}' : '{{ __('Show passwords') }}'"
                        x-bind:title="showPasswords ? '{{ __('Hide passwords') }}' : '{{ __('Show passwords') }}'"
                    >
                        <svg x-show="!showPasswords" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M10 4C5 4 1.73 7.11.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16s8.27-3.11 9.54-5.84a.72.72 0 000-.32C18.27 7.11 15 4 10 4zm0 10c-3.98 0-6.68-2.25-7.94-4 1.26-1.75 3.96-4 7.94-4s6.68 2.25 7.94 4c-1.26 1.75-3.96 4-7.94 4zm0-6a2 2 0 100 4 2 2 0 000-4z" />
                        </svg>
                        <svg x-show="showPasswords" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                            <path d="M3.28 2.22a.75.75 0 10-1.06 1.06l1.93 1.93C2.6 6.31 1.36 7.89.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16c1.94 0 3.62-.47 5.04-1.2l1.68 1.68a.75.75 0 101.06-1.06L3.28 2.22zm11.08 10.02A8.95 8.95 0 0110 14.5c-3.98 0-6.68-2.25-7.94-4A11.95 11.95 0 015.27 6.7l1.55 1.55A2.99 2.99 0 0010 13a3 3 0 002.75-1.82l1.61 1.06zM10 5.5c3.98 0 6.68 2.25 7.94 4-.55.76-1.36 1.74-2.45 2.58l-1.6-1.6A3 3 0 0010 7c-.31 0-.61.05-.9.14L7.8 5.84c.67-.23 1.41-.34 2.2-.34z" />
                        </svg>
                    </button>
                </div>

                <x-password-strength input="password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            <div class="mt-4">
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

                <x-text-input id="password_confirmation" class="block mt-1 w-full"
                                type="password"
                                x-bind:type="showPasswords ? 'text' : 'password'"
                                :password-toggle="false"
                                name="password_confirmation" required autocomplete="new-password" />

                <x-password-match />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
