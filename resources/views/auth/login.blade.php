<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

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

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email or Phone')" />
            <x-text-input
                id="email"
                class="block mt-1 w-full"
                type="text"
                name="email"
                value=""
                required
                autocomplete="username"
                autocapitalize="none"
                autocorrect="off"
                spellcheck="false"
                readonly
                onpointerdown="window.unlockLoginFields && window.unlockLoginFields();"
                onkeydown="window.unlockLoginFields && window.unlockLoginFields();"
            />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input
                id="password"
                class="block mt-1 w-full"
                type="password"
                name="password"
                value=""
                required
                autocomplete="current-password"
                readonly
                onpointerdown="window.unlockLoginFields && window.unlockLoginFields();"
                onkeydown="window.unlockLoginFields && window.unlockLoginFields();"
            />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-between mt-4 gap-3">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @else
                <span></span>
            @endif

            <div class="flex items-center gap-3">
                @if (Route::has('register'))
                    <a class="underline text-base font-semibold text-gray-700 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('register') }}">
                        {{ __('Register') }}
                    </a>
                @endif

                <x-primary-button class="ms-1 whitespace-nowrap">
                    {{ __('Log in') }}
                </x-primary-button>
            </div>
        </div>
    </form>

    <script>
        window.unlockLoginFields = function () {
            const email = document.getElementById('email');
            const password = document.getElementById('password');

            if (email) {
                email.removeAttribute('readonly');
            }

            if (password) {
                password.removeAttribute('readonly');
            }
        };
    </script>
</x-guest-layout>
