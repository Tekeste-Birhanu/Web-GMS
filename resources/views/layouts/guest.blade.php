<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus+jakarta+sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-900">
        <div class="min-h-screen flex flex-col items-center justify-center px-4 py-8 sm:px-6 bg-transparent">
            <div class="w-full max-w-md px-6 mb-3">
                <div class="flex items-center justify-end">
                    <div class="lang-switch">
                    <form method="POST" action="{{ route('locale.switch') }}">
                        @csrf
                        <input type="hidden" name="locale" value="en">
                        <button type="submit" class="lang-btn {{ app()->getLocale() === 'en' ? 'is-active' : '' }}">EN</button>
                    </form>
                    <form method="POST" action="{{ route('locale.switch') }}">
                        @csrf
                        <input type="hidden" name="locale" value="am">
                        <button type="submit" class="lang-btn {{ app()->getLocale() === 'am' ? 'is-active' : '' }}">አማ</button>
                    </form>
                    </div>
                </div>
            </div>

            <div class="w-full sm:max-w-md mt-4 px-7 py-7 bg-white/95 border border-slate-200 shadow-[0_14px_36px_rgba(15,23,42,0.08)] overflow-hidden sm:rounded-xl">
                <div class="mb-5 text-center">
                    <a href="/" class="text-xl font-bold tracking-tight text-slate-900">
                        Rohobot Garage
                    </a>
                    <p class="mt-1 text-xs uppercase tracking-[0.2em] text-slate-500">Garage Management System</p>
                </div>
                {{ $slot }}
            </div>
        </div>
    </body>
</html>


