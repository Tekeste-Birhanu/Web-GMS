<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $brandName ?? config('app.name'))</title>
    @php
        $faviconUrl = \App\Support\WebsiteContent::get()['app_favicon_url'] ?? asset('images/logo.png');
    @endphp
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900" style="font-family: 'Inter', sans-serif;">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex h-16 max-w-4xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('homepage') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 transition-colors hover:text-[#008080]">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                </svg>
                {{ __('Back to home') }}
            </a>
            <a href="{{ route('homepage') }}" class="flex items-center gap-2">
                @php
                    $logoUrl = \App\Support\WebsiteContent::get()['app_logo_url'] ?? asset('images/logo.png');
                @endphp
                <img src="{{ $logoUrl }}" alt="" class="h-8 w-8 object-contain" width="32" height="32">
                <span class="hidden font-bold text-slate-900 sm:inline">{{ $brandName ?? config('app.name') }}</span>
            </a>
            @include('components.lang-switch')
        </div>
    </header>

    <main class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14">
        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-8">
        <div class="mx-auto flex max-w-4xl flex-col items-center justify-between gap-4 px-4 text-center text-sm text-slate-500 sm:flex-row sm:px-6 sm:text-start">
            <p>© {{ date('Y') }} {{ $brandName ?? config('app.name') }}</p>
            <nav class="flex flex-wrap items-center justify-center gap-x-4 gap-y-2">
                <a href="{{ route('legal.terms') }}" class="hover:text-[#008080]">{{ __('Terms of Service') }}</a>
                <a href="{{ route('legal.privacy') }}" class="hover:text-[#008080]">{{ __('Privacy Policy') }}</a>
                <a href="{{ route('legal.support') }}" class="hover:text-[#008080]">{{ __('Support') }}</a>
            </nav>
        </div>
    </footer>
</body>
</html>
