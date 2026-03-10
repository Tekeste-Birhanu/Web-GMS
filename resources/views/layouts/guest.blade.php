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
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-gray-100">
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

            <div class="w-full sm:max-w-md mt-6 px-6 py-5 bg-white shadow-md overflow-hidden sm:rounded-lg">
                <div class="mb-4 text-center">
                    <a href="/" class="text-xl font-semibold tracking-tight text-slate-900">
                        Rohobot Garage
                    </a>
                </div>
                {{ $slot }}
            </div>
        </div>
    </body>
</html>


