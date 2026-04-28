@php
    use App\Support\MarketingIcon;

    $variant = ($variant ?? 'service') === 'contact' ? 'contact' : 'service';
    $defaultSlug = $variant === 'contact' ? 'mail' : 'build';
    $slug = isset($slug) && is_string($slug) && $slug !== '' ? $slug : $defaultSlug;
    $editable = (bool) ($editable ?? false);
    $previewClass = $variant === 'contact' ? 'contact-icon-preview' : 'icon-preview';
    $spanClass = $variant === 'contact' ? 'text-3xl' : 'text-[24px]';
    $imgClass = $variant === 'contact' ? 'h-8 w-8 object-contain' : 'h-6 w-6 object-contain';
    $url = MarketingIcon::brandSvgUrl($slug);
@endphp
<span class="inline-flex items-center justify-center @if ($editable) {{ $previewClass }} @endif">
    @if ($url)
        <img src="{{ $url }}" alt="" class="{{ $imgClass }}" width="24" height="24" loading="lazy" decoding="async" />
    @else
        <span class="material-symbols-outlined {{ $spanClass }}" aria-hidden="true">{{ $slug }}</span>
    @endif
</span>
