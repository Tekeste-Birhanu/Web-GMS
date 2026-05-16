<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        @if (session('status') === 'email-changed-verification-required')
            {{ __('Your email address was updated. Enter the 6-digit OTP we sent to your new email to continue. If you did not receive it, you can resend a new code.') }}
        @else
            {{ __('Thanks for signing up! Enter the 6-digit OTP we emailed you to verify your account. If you did not receive it, you can resend a new code.') }}
        @endif
    </div>

    @if (session('status') === 'email-changed-verification-required')
        <div class="mb-4 font-medium text-sm text-teal-700">
            {{ __('You must verify your new email before using the app.') }}
        </div>
    @endif

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new verification code has been sent to your email address.') }}
        </div>
    @endif

    @if (session('verification_warning'))
        <div class="mb-4 font-medium text-sm text-amber-700">
            {{ session('verification_warning') }}
        </div>
    @endif

    <form method="POST" action="{{ route('verification.otp.verify') }}" class="mt-4">
        @csrf

        <div>
            <x-input-label for="otp" :value="__('Verification OTP')" />
            <x-text-input id="otp" class="block mt-1 w-full" type="text" name="otp" :value="old('otp')" required autocomplete="one-time-code" maxlength="6" />
            <x-input-error :messages="$errors->get('otp')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-primary-button>
                {{ __('Verify OTP') }}
            </x-primary-button>
        </div>
    </form>

    <div class="mt-6 flex items-center justify-between">
        <form
            method="POST"
            action="{{ route('verification.send') }}"
            x-data="{
                seconds: {{ (int) (session('resend_available_in', $resendAvailableIn ?? 0)) }},
                timer: null,
                tick() {
                    if (this.seconds <= 0) {
                        clearInterval(this.timer);
                        this.timer = null;
                        return;
                    }

                    this.seconds--;
                },
                start() {
                    if (this.seconds > 0) {
                        this.timer = setInterval(() => this.tick(), 1000);
                    }
                },
            }"
            x-init="start()"
            x-on:submit="if (seconds > 0) $event.preventDefault()"
        >
            @csrf

            <div>
                <x-secondary-button type="submit" x-bind:disabled="seconds > 0">
                    <span x-show="seconds <= 0">{{ __('Resend Verification OTP') }}</span>
                    <span x-show="seconds > 0" x-text="'{{ __('Resend in') }} ' + seconds + 's'"></span>
                </x-secondary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
