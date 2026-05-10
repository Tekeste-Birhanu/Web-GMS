<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Complete Your Profile') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="p-6 bg-white shadow sm:rounded-lg">
                <p class="text-sm text-gray-600 mb-6">
                    {{ __('We need your phone number and address before continuing.') }}
                </p>

                <form method="POST" action="{{ route('profile.complete.update') }}" class="space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="phone" :value="__('Phone Number')" />
                        <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" :value="old('phone', $user->phone)" required autocomplete="tel" />
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="city" :value="__('City')" />
                            <x-text-input id="city" class="block mt-1 w-full" type="text" name="city" :value="old('city')" required autocomplete="address-level2" />
                            <x-input-error :messages="$errors->get('city')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="kebele" :value="__('Kebele')" />
                            <x-text-input id="kebele" class="block mt-1 w-full" type="text" name="kebele" :value="old('kebele')" required autocomplete="off" />
                            <x-input-error :messages="$errors->get('kebele')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-2">
                        <a href="{{ route('logout') }}"
                           class="underline text-sm text-gray-600 hover:text-gray-900"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            {{ __('Sign out') }}
                        </a>

                        <x-primary-button>
                            {{ __('Save and Continue') }}
                        </x-primary-button>
                    </div>
                </form>

                <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                    @csrf
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
