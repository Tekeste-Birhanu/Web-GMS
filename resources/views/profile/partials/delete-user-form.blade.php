<section class="space-y-6">
    @if (auth()->user()->role === 'customer')
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete Account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Are you sure you want to delete your account?') }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                @if (auth()->user()->password_set_at !== null)
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                @else
                    {{ __("Once your account is deleted, all of its resources and data will be permanently deleted. Since you haven't set a password yet, type 'DELETE' exactly to delete your account.") }}
                @endif
            </p>

            <x-input-error :messages="$errors->userDeletion->get('account')" class="mt-3" />

            <div class="mt-6">
                @if (auth()->user()->password_set_at !== null)
                    <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                    <x-text-input
                        id="password"
                        name="password"
                        type="password"
                        class="mt-1 block w-3/4"
                        placeholder="{{ __('Password') }}"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
                @else
                    <x-input-label for="delete_confirmation" value="{{ __('Type DELETE to confirm') }}" class="sr-only" />

                    <x-text-input
                        id="delete_confirmation"
                        name="delete_confirmation"
                        type="text"
                        class="mt-1 block w-3/4"
                        placeholder="{{ __('Type DELETE to confirm') }}"
                        autocapitalize="characters"
                        autocomplete="off"
                    />

                    <x-input-error :messages="$errors->userDeletion->get('delete_confirmation')" class="mt-2" />
                @endif
            </div>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Delete Account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
    @endif
</section>
