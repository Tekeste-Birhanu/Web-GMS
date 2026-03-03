<x-guest-layout>
    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
<<<<<<< Updated upstream
            <x-input-label for="login" :value="__('Email or Phone')" />
            <x-text-input id="login" class="block mt-1 w-full" type="text" name="login" :value="old('login')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('login')" class="mt-2" />
=======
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
>>>>>>> Stashed changes
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

<<<<<<< Updated upstream
            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />
=======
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
>>>>>>> Stashed changes

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Remember Me -->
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

                <x-primary-button class="ms-1">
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
