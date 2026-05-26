@props(['disabled' => false, 'passwordToggle' => true])

@php
    $isPasswordInput = $attributes->get('type') === 'password' && $passwordToggle;
@endphp

@if ($isPasswordInput)
    <div x-data="{ showPassword: false }" class="relative">
        <input
            type="password"
            x-bind:type="showPassword ? 'text' : 'password'"
            @disabled($disabled)
            {{ $attributes->except('type')->merge(['class' => 'rounded-md border-slate-300 text-slate-900 shadow-sm pr-10 placeholder:text-slate-400 focus:border-teal-600 focus:ring-teal-500/20']) }}
        >

        <button
            type="button"
            @click="showPassword = !showPassword"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700 focus:outline-none"
            x-bind:aria-label="showPassword ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
            x-bind:title="showPassword ? '{{ __('Hide password') }}' : '{{ __('Show password') }}'"
        >
            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path d="M10 4C5 4 1.73 7.11.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16s8.27-3.11 9.54-5.84a.72.72 0 000-.32C18.27 7.11 15 4 10 4zm0 10c-3.98 0-6.68-2.25-7.94-4 1.26-1.75 3.96-4 7.94-4s6.68 2.25 7.94 4c-1.26 1.75-3.96 4-7.94 4zm0-6a2 2 0 100 4 2 2 0 000-4z" />
            </svg>
            <svg x-show="showPassword" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path d="M3.28 2.22a.75.75 0 10-1.06 1.06l1.93 1.93C2.6 6.31 1.36 7.89.46 9.84a.72.72 0 000 .32C1.73 12.89 5 16 10 16c1.94 0 3.62-.47 5.04-1.2l1.68 1.68a.75.75 0 101.06-1.06L3.28 2.22zm11.08 10.02A8.95 8.95 0 0110 14.5c-3.98 0-6.68-2.25-7.94-4A11.95 11.95 0 015.27 6.7l1.55 1.55A2.99 2.99 0 0010 13a3 3 0 002.75-1.82l1.61 1.06zM10 5.5c3.98 0 6.68 2.25 7.94 4-.55.76-1.36 1.74-2.45 2.58l-1.6-1.6A3 3 0 0010 7c-.31 0-.61.05-.9.14L7.8 5.84c.67-.23 1.41-.34 2.2-.34z" />
            </svg>
        </button>
    </div>
@else
    <input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-md border-slate-300 text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-teal-600 focus:ring-teal-500/20']) }}>
@endif
