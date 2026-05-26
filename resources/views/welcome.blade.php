@php
    $c = $content ?? [];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ data_get($c, 'page_title', config('app.name', 'Rohobot Garage')) }}</title>
    @php
        $faviconUrl = \App\Support\WebsiteContent::get()['app_favicon_url'] ?? asset('images/logo.png');
    @endphp
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f6faf9] text-[#181c1c] selection:bg-[#008080] selection:text-white" style="font-family: 'Inter', sans-serif; scroll-padding-top: 4rem;">
    @include('website.partials.landing-content', ['c' => $c, 'editable' => false])
</body>
</html>
