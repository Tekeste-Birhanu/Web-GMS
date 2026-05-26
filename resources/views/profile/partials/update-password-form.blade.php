<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-2 text-sm text-amber-800 bg-amber-50 border border-amber-100 rounded-md px-3 py-2">
            {{ __('When you change your password, every other device and browser session is signed out. This device stays signed in.') }}
        </p>
    </header>

    <form
        x-ref="form"
        method="post"
        action="{{ route('password.update') }}"
        class="mt-6 space-y-6"
        x-data="profilePasswordForm({
            fieldIds: {
                current: 'update_password_current_password',
                password: 'update_password_password',
                confirm: 'update_password_password_confirmation',
            },
            initialErrors: @js($errors->updatePassword->getMessages()),
        })"
        @submit.prevent="submit"
    >
        @csrf
        @method('put')

        <div>
            <x-input-label for="update_password_current_password" :value="__('Current Password')" />
            <x-text-input id="update_password_current_password" name="current_password" type="password" x-bind:type="showPasswords ? 'text' : 'password'" :password-toggle="false" class="mt-1 block w-full" autocomplete="current-password" />
            <x-profile-password-field-errors field="current_password" />
        </div>

        <div>
            <x-input-label for="update_password_password" :value="__('New Password')" />
            <div class="relative mt-1">
                <x-text-input id="update_password_password" name="password" type="password" x-bind:type="showPasswords ? 'text' : 'password'" :password-toggle="false" class="block w-full pr-10" autocomplete="new-password" />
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
            <x-password-strength input="update_password_password" compact />
            <x-profile-password-field-errors field="password" />
        </div>

        <div>
            <x-input-label for="update_password_password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="update_password_password_confirmation" name="password_confirmation" type="password" x-bind:type="showPasswords ? 'text' : 'password'" :password-toggle="false" class="mt-1 block w-full" autocomplete="new-password" />
            <x-password-match password-input="update_password_password" confirm-input="update_password_password_confirmation" />
            <x-profile-password-field-errors field="password_confirmation" />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button x-bind:disabled="submitting">
                <span x-show="!submitting">{{ __('Save') }}</span>
                <span x-show="submitting" x-cloak>{{ __('Saving...') }}</span>
            </x-primary-button>

            <div
                x-show="successMessage"
                x-cloak
                x-transition
                class="text-sm text-gray-600"
            >
                <p x-text="successMessage"></p>
                <p x-show="successGoogleNote" x-text="successGoogleNote"></p>
            </div>
        </div>
    </form>
</section>
