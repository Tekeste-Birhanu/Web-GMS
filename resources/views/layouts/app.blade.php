<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $brandName }}</title>
        @php
            $faviconUrl = \App\Support\WebsiteContent::get()['app_favicon_url'] ?? asset('images/logo.png');
        @endphp
        <link rel="icon" type="image/png" href="{{ $faviconUrl }}">

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus+jakarta+sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        @stack('styles')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-900 print:bg-white">
        <div class="min-h-screen print:bg-white">
            <div class="print:hidden">
                @include('layouts.navigation')
            </div>

            <div class="pt-16 lg:pt-0 lg:pl-64">
                @isset($header)
                    <header class="shell-surface border-b border-slate-200/90 backdrop-blur supports-[backdrop-filter]:bg-white/70 print:hidden">
                        <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 w-full sm:flex-1">
                                    {{ $header }}
                                </div>
                                <div class="hidden lg:flex lg:items-center lg:gap-3">
                                    @include('components.lang-switch')
                                </div>
                            </div>
                        </div>
                    </header>
                @endisset

                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
