@php
    $websiteContent = \App\Support\WebsiteContent::get();
    $logoUrl = $websiteContent['app_logo_url'] ?? asset('images/logo.png');
@endphp
<img src="{{ $logoUrl }}" alt="{{ $brandName }}" {{ $attributes->class(['object-contain', 'select-none']) }}>
