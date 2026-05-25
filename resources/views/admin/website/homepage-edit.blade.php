@push('styles')
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <h2 class="text-xl font-semibold text-slate-800">{{ __('Website') }}</h2>
                <p class="mt-1 text-sm text-slate-500">{{ __('Manage your public-facing content and payment accounts.') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('homepage') }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    {{ __('View live site') }}
                </a>
            </div>
        </div>
        <nav class="mt-3 flex flex-wrap gap-2" aria-label="{{ __('Website sections') }}">
            <a href="{{ route('admin.website.homepage.edit', ['tab' => 'homepage']) }}"
               class="inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition {{ $tab === 'homepage' ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-teal-300' }}">
                {{ __('Homepage') }}
            </a>
            <a href="{{ route('admin.website.homepage.edit', ['tab' => 'payment-accounts']) }}"
               class="inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition {{ $tab === 'payment-accounts' ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-teal-300' }}">
                {{ __('Payment Accounts') }}
            </a>
            <a href="{{ route('admin.website.homepage.edit', ['tab' => 'settings']) }}"
               class="inline-flex items-center rounded-full px-4 py-2 text-sm font-semibold transition {{ $tab === 'settings' ? 'bg-teal-600 text-white shadow-md shadow-teal-600/25' : 'border border-slate-200 bg-white text-slate-700 hover:border-teal-300' }}">
                {{ __('Settings') }}
            </a>
        </nav>
    </x-slot>

    <div class="pb-10">
        <div class="mx-auto max-w-[100rem] px-4 sm:px-6 lg:px-8">

            @if (session('status') === 'website-content-updated')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ __('Website content saved.') }}
                </div>
            @endif

            @if (session('status') === 'payment-methods-updated')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ __('Payment accounts updated.') }}
                </div>
            @endif

            @if (session('status') === 'app-settings-updated')
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ __('Application settings updated successfully.') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-4 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="font-semibold">{{ __('Please fix the errors highlighted on the page.') }}</p>
                </div>
            @endif

            @if ($tab === 'payment-accounts')
                {{-- Payment Accounts tab --}}
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm ring-1 ring-slate-900/5">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-teal-50/80 to-white px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ __('Payout details') }}</h3>
                                <p class="text-xs text-slate-500">{{ __('These accounts are shown to customers on the payment page.') }}</p>
                            </div>
                        </div>
                        <button type="button" id="add-account-card" class="inline-flex items-center gap-2 rounded-lg border border-dashed border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 hover:border-teal-400 hover:text-teal-700 transition">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            {{ __('Add account') }}
                        </button>
                    </div>

                    <form id="payment-accounts-form" method="post" action="{{ route('admin.transactions.payment-methods.update') }}" class="p-5 sm:p-6">
                        @csrf
                        @method('PUT')

                        <div id="account-cards" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($methods as $i => $method)
                                <div class="relative rounded-xl border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-slate-900/5 transition hover:border-teal-200/60" data-account-card>
                                    <button type="button" data-remove-account class="absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700">{{ __('Remove') }}</button>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 mt-4">
                                        <div class="sm:col-span-2">
                                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Name') }}</label>
                                            <input name="accounts[{{ $i }}][label]" type="text" value="{{ old('accounts.'.$i.'.label', $method['label']) }}" required placeholder="e.g. CBE" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Type') }}</label>
                                            <input name="accounts[{{ $i }}][type]" type="text" value="{{ old('accounts.'.$i.'.type', $method['type']) }}" required placeholder="e.g. Bank Transfer" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Icon') }}</label>
                                            <select name="accounts[{{ $i }}][icon]" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                                <option value="bank" @selected(old('accounts.'.$i.'.icon', $method['icon'] ?? 'bank') === 'bank')>{{ __('Bank') }}</option>
                                                <option value="phone" @selected(old('accounts.'.$i.'.icon', $method['icon'] ?? 'bank') === 'phone')>{{ __('Mobile') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Acct. name') }}</label>
                                            <input name="accounts[{{ $i }}][account_name]" type="text" value="{{ old('accounts.'.$i.'.account_name', $method['account_name'] ?? '') }}" placeholder="e.g. Rohobot Garage" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Number') }}</label>
                                            <input name="accounts[{{ $i }}][account_number]" type="text" value="{{ old('accounts.'.$i.'.account_number', $method['account_number'] ?? '') }}" placeholder="e.g. 1000123456789" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="mt-8 flex justify-end border-t border-slate-100 pt-6">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-teal-600/20 transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg>
                                {{ __('Save accounts') }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Account card template --}}
                <template id="account-card-template">
                    <div class="relative rounded-xl border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-slate-900/5 transition hover:border-teal-200/60" data-account-card>
                        <button type="button" data-remove-account class="absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700">{{ __('Remove') }}</button>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 mt-4">
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Name') }}</label>
                                <input name="accounts[__INDEX__][label]" type="text" value="" required placeholder="e.g. CBE" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Type') }}</label>
                                <input name="accounts[__INDEX__][type]" type="text" value="" required placeholder="e.g. Bank Transfer" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Icon') }}</label>
                                <select name="accounts[__INDEX__][icon]" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                                    <option value="bank">{{ __('Bank') }}</option>
                                    <option value="phone">{{ __('Mobile') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Acct. name') }}</label>
                                <input name="accounts[__INDEX__][account_name]" type="text" value="" placeholder="e.g. Rohobot Garage" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">{{ __('Number') }}</label>
                                <input name="accounts[__INDEX__][account_number]" type="text" value="" placeholder="e.g. 1000123456789" class="block w-full rounded-lg border-slate-200 text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                            </div>
                        </div>
                    </div>
                </template>

            @elseif ($tab === 'settings')
                {{-- Settings tab --}}
                <div class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm ring-1 ring-slate-900/5">
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-teal-50/80 to-white px-5 py-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm" aria-hidden="true">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">{{ __('Application Settings') }}</h3>
                                <p class="text-xs text-slate-500">{{ __('Configure app name, logo, and branding.') }}</p>
                            </div>
                        </div>
                    </div>

                    <form method="post" action="{{ route('admin.website.settings.update') }}" class="p-5 sm:p-6">
                        @csrf
                        @method('PUT')

                        <div class="space-y-6">
                            {{-- App Name --}}
                            <div>
                                <label for="app_name" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Application Name') }}
                                    <span class="text-rose-500">*</span>
                                </label>
                                <p class="mt-1 text-xs text-slate-500">{{ __('This name appears throughout the application, in emails, and on receipts.') }}</p>
                                <input 
                                    type="text" 
                                    name="app_name" 
                                    id="app_name" 
                                    value="{{ old('app_name', $appSettings['app_name']) }}" 
                                    required
                                    maxlength="100"
                                    class="mt-2 block w-full max-w-xl rounded-lg border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"
                                    placeholder="e.g. Rohobot Garage"
                                >
                                @error('app_name')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- App Logo URL --}}
                            <div>
                                <label for="app_logo_url" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Logo URL') }}
                                </label>
                                <p class="mt-1 text-xs text-slate-500">{{ __('Full URL to your logo image (PNG, SVG, or JPG). Leave empty to use default.') }}</p>
                                <input 
                                    type="url" 
                                    name="app_logo_url" 
                                    id="app_logo_url" 
                                    value="{{ old('app_logo_url', $appSettings['app_logo_url']) }}"
                                    maxlength="500"
                                    class="mt-2 block w-full max-w-xl rounded-lg border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"
                                    placeholder="https://example.com/logo.png"
                                >
                                @error('app_logo_url')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                                @if($appSettings['app_logo_url'])
                                    <div class="mt-3">
                                        <p class="text-xs font-medium text-slate-600 mb-2">{{ __('Current logo:') }}</p>
                                        <img src="{{ $appSettings['app_logo_url'] }}" alt="App Logo" class="h-16 w-auto rounded border border-slate-200 bg-white p-2">
                                    </div>
                                @endif
                            </div>

                            {{-- Favicon URL --}}
                            <div>
                                <label for="app_favicon_url" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Favicon URL') }}
                                </label>
                                <p class="mt-1 text-xs text-slate-500">{{ __('Full URL to your favicon (ICO or PNG, 32x32 or 64x64). Leave empty to use default.') }}</p>
                                <input 
                                    type="url" 
                                    name="app_favicon_url" 
                                    id="app_favicon_url" 
                                    value="{{ old('app_favicon_url', $appSettings['app_favicon_url']) }}"
                                    maxlength="500"
                                    class="mt-2 block w-full max-w-xl rounded-lg border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"
                                    placeholder="https://example.com/favicon.ico"
                                >
                                @error('app_favicon_url')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                                @if($appSettings['app_favicon_url'])
                                    <div class="mt-3">
                                        <p class="text-xs font-medium text-slate-600 mb-2">{{ __('Current favicon:') }}</p>
                                        <img src="{{ $appSettings['app_favicon_url'] }}" alt="Favicon" class="h-8 w-8 rounded border border-slate-200 bg-white p-1">
                                    </div>
                                @endif
                            </div>

                            {{-- Contact Email --}}
                            <div>
                                <label for="contact_email" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Contact Email') }}
                                    <span class="text-rose-500">*</span>
                                </label>
                                <p class="mt-1 text-xs text-slate-500">{{ __('This email is used as the "from" address for system emails.') }}</p>
                                <input 
                                    type="email" 
                                    name="contact_email" 
                                    id="contact_email" 
                                    value="{{ old('contact_email', $appSettings['contact_email']) }}"
                                    required
                                    maxlength="255"
                                    class="mt-2 block w-full max-w-xl rounded-lg border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm"
                                    placeholder="contact@example.com"
                                >
                                @error('contact_email')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- Primary Color --}}
                            <div>
                                <label for="primary_color" class="block text-sm font-semibold text-slate-700">
                                    {{ __('Primary Brand Color') }}
                                </label>
                                <p class="mt-1 text-xs text-slate-500">{{ __('Hex color code for your brand (e.g., #008080). Used for accents and buttons.') }}</p>
                                <div class="mt-2 flex items-center gap-3">
                                    <input 
                                        type="color" 
                                        name="primary_color" 
                                        id="primary_color" 
                                        value="{{ old('primary_color', $appSettings['primary_color']) }}"
                                        class="h-10 w-20 rounded border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500"
                                    >
                                    <input 
                                        type="text" 
                                        id="primary_color_text"
                                        value="{{ old('primary_color', $appSettings['primary_color']) }}"
                                        pattern="^#[0-9A-Fa-f]{6}$"
                                        maxlength="7"
                                        class="block w-32 rounded-lg border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500 sm:text-sm font-mono"
                                        placeholder="#008080"
                                    >
                                </div>
                                @error('primary_color')
                                    <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-8 flex justify-end border-t border-slate-100 pt-6">
                            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-teal-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-teal-600/20 transition hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                </svg>
                                {{ __('Save settings') }}
                            </button>
                        </div>
                    </form>
                </div>

                <script>
                    // Sync color picker with text input
                    (() => {
                        const colorPicker = document.getElementById('primary_color');
                        const colorText = document.getElementById('primary_color_text');
                        
                        if (colorPicker && colorText) {
                            colorPicker.addEventListener('input', (e) => {
                                colorText.value = e.target.value;
                            });
                            
                            colorText.addEventListener('input', (e) => {
                                if (/^#[0-9A-Fa-f]{6}$/.test(e.target.value)) {
                                    colorPicker.value = e.target.value;
                                }
                            });
                        }
                    })();
                </script>

            @else
                {{-- Homepage tab --}}
                <form id="website-content-form" method="post" action="{{ route('admin.website.homepage.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm ring-1 ring-slate-200">
                    <h3 class="text-sm font-semibold text-slate-800">{{ __('Page setup') }}</h3>
                    <p class="mt-2 text-xs text-slate-500">{{ __('Marketing homepage tab title. Brand name is used across the dashboard, login, receipts, and public site.') }}</p>
                    <label class="mt-3 block text-sm font-medium text-slate-700" for="page_title">{{ __('Page title') }}</label>
                    <input id="page_title" name="page_title" type="text" value="{{ old('page_title', $content['page_title']) }}" required
                        class="mt-1 block w-full max-w-xl rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    @error('page_title') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <label class="mt-4 block text-sm font-medium text-slate-700" for="brand_name">{{ __('Brand name') }}</label>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Application-wide name next to the logo and in titles where the product brand appears.') }}</p>
                    <input id="brand_name" name="brand_name" type="text" value="{{ old('brand_name', data_get($content, 'brand_name')) }}" required
                        class="mt-1 block w-full max-w-xl rounded-md border-slate-300 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    @error('brand_name') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="overflow-hidden rounded-xl border-2 border-dashed border-teal-200 bg-[#f6faf9] shadow-inner" style="font-family: 'Inter', sans-serif;">
                    @include('website.partials.landing-content', ['c' => $content, 'editable' => true])
            </div>

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-slate-200 pt-6">
                    <a href="{{ route('dashboard') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">{{ __('Cancel') }}</a>
                    <button type="submit" class="w-full sm:w-auto inline-flex items-center justify-center rounded-md bg-teal-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-teal-700 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">
                        {{ __('Save changes') }}
                    </button>
                </div>
            </form>

            @endif {{-- end tab --}}

            <template id="service-card-template">
                <article class="group relative w-full shrink-0 rounded-xl border border-slate-200 bg-white p-8 ring-1 ring-teal-100 transition-all hover:border-[#008080] sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]" data-service-card-row>
                    <button type="button" class="remove-service-card absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-service-card>{{ __('Remove') }}</button>
                    <div class="mb-6 flex h-12 w-12 items-center justify-center rounded-lg bg-slate-50 text-[#006565] transition-all group-hover:bg-[#008080] group-hover:text-white">
                        <span class="inline-flex items-center justify-center icon-preview"><span class="material-symbols-outlined text-[24px]" aria-hidden="true">build</span></span>
                    </div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __('Icon') }}</label>
                    <select name="services[cards][__INDEX__][icon]" required class="service-card-icon-select mb-4 block w-full rounded-md border border-slate-300 bg-white text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        @foreach (config('marketing_icons.service_icons', []) as $slug => $label)
                            <option value="{{ $slug }}" @selected($slug === 'build')>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                    <input name="services[cards][__INDEX__][title]" type="text" value="" required
                        class="mb-4 block w-full rounded-md border border-slate-300 text-xl font-semibold text-slate-900 shadow-sm focus:border-teal-500 focus:ring-teal-500">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Bullets (one per line)') }}</label>
                    <textarea name="services[cards][__INDEX__][bullets]" rows="6" placeholder="{{ __('One bullet per line') }}"
                        class="block w-full rounded-md border border-slate-300 font-mono text-sm text-slate-700 shadow-sm focus:border-teal-500 focus:ring-teal-500"></textarea>
                </article>
            </template>

            <template id="contact-card-template">
                <div class="relative w-full shrink-0 rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm ring-1 ring-teal-100 sm:w-[calc((100%-1.5rem)/2)] lg:w-[calc((100%-3rem)/3)]" data-contact-card-row>
                    <button type="button" class="absolute right-3 top-3 text-xs font-bold uppercase tracking-wide text-rose-600 hover:text-rose-700" data-remove-contact-card>{{ __('Remove') }}</button>
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-teal-50 text-[#008080]">
                        <span class="inline-flex items-center justify-center contact-icon-preview"><span class="material-symbols-outlined text-3xl" aria-hidden="true">mail</span></span>
                    </div>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Icon') }}</label>
                    <select name="contact[cards][__INDEX__][icon]" required class="contact-card-icon-select mb-3 w-full rounded-md border border-slate-300 bg-white text-center text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500">
                        @foreach (config('marketing_icons.contact_icons', []) as $slug => $label)
                            <option value="{{ $slug }}" @selected($slug === 'mail')>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Card title') }}</label>
                    <input type="text" name="contact[cards][__INDEX__][title]" value="" required
                        class="mb-3 w-full rounded-md border border-slate-300 text-center text-xl font-semibold text-slate-900 focus:border-teal-500 focus:ring-teal-500">
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Text') }}</label>
                    <textarea name="contact[cards][__INDEX__][body]" rows="3" required
                        class="mb-3 w-full rounded-md border border-slate-300 text-center text-sm text-slate-600 focus:border-teal-500 focus:ring-teal-500"></textarea>
                    <label class="mb-1 block text-xs font-semibold text-slate-500">{{ __('Link (optional)') }}</label>
                    <input type="text" name="contact[cards][__INDEX__][href]" value="" placeholder="mailto:… tel:… https://…"
                        class="w-full rounded-md border border-slate-200 text-center text-xs text-slate-600 focus:border-teal-500 focus:ring-teal-500">
                    </div>
            </template>
        </div>
    </div>

    <script type="application/json" id="marketing-brand-svg-urls">{!! json_encode(\App\Support\MarketingIcon::brandSvgUrlMap()) !!}</script>
    <script>
        (() => {
            const brandSvgUrls = JSON.parse(document.getElementById('marketing-brand-svg-urls')?.textContent || '{}');

            const escapeHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');

            const container = document.getElementById('service-cards');
            const template = document.getElementById('service-card-template');
            const addBtn = document.getElementById('add-service-card');
            const form = document.getElementById('website-content-form');

            const reindexServiceCards = () => {
                if (!container) return;
                container.querySelectorAll('[data-service-card-row]').forEach((row, index) => {
                    row.querySelectorAll('[name^="services[cards]"]').forEach((el) => {
                        el.name = el.name.replace(/services\[cards\]\[\d+]/, `services[cards][${index}]`);
                    });
                });
            };

            const syncIconPreview = (row) => {
                const sel = row.querySelector('select.service-card-icon-select');
                const preview = row.querySelector('.icon-preview');
                if (!sel || !preview) return;
                const sync = () => {
                    const v = (sel.value || 'build').trim() || 'build';
                    const url = brandSvgUrls[v];
                    if (url) {
                        preview.innerHTML = `<img src="${escapeHtml(url)}" alt="" class="h-6 w-6 object-contain" width="24" height="24" loading="lazy" decoding="async" />`;
                    } else {
                        preview.innerHTML = `<span class="material-symbols-outlined text-[24px]" aria-hidden="true">${escapeHtml(v)}</span>`;
                    }
                };
                sel.removeEventListener('change', sel._iconSync);
                sel.removeEventListener('input', sel._iconSync);
                sel._iconSync = sync;
                sel.addEventListener('change', sync);
                sel.addEventListener('input', sync);
                sync();
            };

            const bindServiceRow = (row) => {
                row.querySelector('[data-remove-service-card]')?.addEventListener('click', () => {
                    row.remove();
                    reindexServiceCards();
                });
                syncIconPreview(row);
            };

            container?.querySelectorAll('[data-service-card-row]').forEach(bindServiceRow);

            addBtn?.addEventListener('click', () => {
                if (!template || !container) return;
                const idx = container.querySelectorAll('[data-service-card-row]').length;
                const html = template.innerHTML.replace(/__INDEX__/g, String(idx));
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const row = wrap.firstElementChild;
                if (!row) return;
                container.appendChild(row);
                bindServiceRow(row);
                reindexServiceCards();
            });

            const contactContainer = document.getElementById('contact-cards');
            const contactTemplate = document.getElementById('contact-card-template');
            const addContactBtn = document.getElementById('add-contact-card');

            const reindexContactCards = () => {
                if (!contactContainer) return;
                contactContainer.querySelectorAll('[data-contact-card-row]').forEach((row, index) => {
                    row.querySelectorAll('[name^="contact[cards]"]').forEach((el) => {
                        el.name = el.name.replace(/contact\[cards\]\[\d+]/, `contact[cards][${index}]`);
                    });
                });
            };

            const syncContactIconPreview = (row) => {
                const sel = row.querySelector('select.contact-card-icon-select');
                const preview = row.querySelector('.contact-icon-preview');
                if (!sel || !preview) return;
                const sync = () => {
                    const v = (sel.value || 'mail').trim() || 'mail';
                    const url = brandSvgUrls[v];
                    if (url) {
                        preview.innerHTML = `<img src="${escapeHtml(url)}" alt="" class="h-8 w-8 object-contain" width="24" height="24" loading="lazy" decoding="async" />`;
                    } else {
                        preview.innerHTML = `<span class="material-symbols-outlined text-3xl" aria-hidden="true">${escapeHtml(v)}</span>`;
                    }
                };
                sel.removeEventListener('change', sel._contactIconSync);
                sel.removeEventListener('input', sel._contactIconSync);
                sel._contactIconSync = sync;
                sel.addEventListener('change', sync);
                sel.addEventListener('input', sync);
                sync();
            };

            const bindContactRow = (row) => {
                row.querySelector('[data-remove-contact-card]')?.addEventListener('click', () => {
                    row.remove();
                    reindexContactCards();
                });
                syncContactIconPreview(row);
            };

            contactContainer?.querySelectorAll('[data-contact-card-row]').forEach(bindContactRow);

            addContactBtn?.addEventListener('click', () => {
                if (!contactTemplate || !contactContainer) return;
                const idx = contactContainer.querySelectorAll('[data-contact-card-row]').length;
                const html = contactTemplate.innerHTML.replace(/__INDEX__/g, String(idx));
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const row = wrap.firstElementChild;
                if (!row) return;
                contactContainer.appendChild(row);
                bindContactRow(row);
                reindexContactCards();
            });

            form?.addEventListener('submit', () => {
                reindexServiceCards();
                reindexContactCards();
            });
        })();
    </script>

    <script>
        // Payment account cards (add/remove/reindex)
        (() => {
            const container = document.getElementById('account-cards');
            const template = document.getElementById('account-card-template');
            const addBtn = document.getElementById('add-account-card');
            const form = document.getElementById('payment-accounts-form');

            if (!container || !template || !addBtn || !form) return;

            const reindex = () => {
                container.querySelectorAll('[data-account-card]').forEach((card, i) => {
                    card.querySelectorAll('[name^="accounts["]').forEach((el) => {
                        el.name = el.name.replace(/accounts\[\d+\]/, `accounts[${i}]`);
                    });
                });
            };

            const bindCard = (card) => {
                card.querySelector('[data-remove-account]')?.addEventListener('click', () => {
                    card.remove();
                    reindex();
                });
            };

            container.querySelectorAll('[data-account-card]').forEach(bindCard);

            addBtn.addEventListener('click', () => {
                const idx = container.querySelectorAll('[data-account-card]').length;
                const html = template.innerHTML.replace(/__INDEX__/g, String(idx));
                const wrap = document.createElement('div');
                wrap.innerHTML = html.trim();
                const card = wrap.firstElementChild;
                if (!card) return;
                container.appendChild(card);
                bindCard(card);
                reindex();
            });

            form.addEventListener('submit', reindex);
        })();
    </script>
</x-app-layout>
