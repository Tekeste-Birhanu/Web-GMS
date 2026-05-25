@php
    $name = $name ?? '';
    $selected = is_array($selected) ? '' : (string) ($selected ?? 'build');
    $selectClass = $selectClass ?? '';
    $id = $id ?? null;
    $variant = $variant ?? 'service';
    $icons = $variant === 'contact'
        ? config('marketing_icons.contact_icons', [])
        : config('marketing_icons.service_icons', []);
    if ($icons === []) {
        $icons = ['build' => 'Default'];
    }
    $defaultSlug = array_key_first($icons) ?: ($variant === 'contact' ? 'mail' : 'build');
    if ($selected === '' || ! array_key_exists($selected, $icons)) {
        $selected = $defaultSlug;
    }
    $baseClass = 'rounded-md border border-slate-300 bg-white text-sm shadow-sm focus:border-teal-500 focus:ring-teal-500';
@endphp
<select name="{{ $name }}" data-icon-variant="{{ $variant }}" @if ($id) id="{{ $id }}" @endif class="{{ $baseClass }} {{ $selectClass }}">
    @foreach ($icons as $slug => $label)
        <option value="{{ $slug }}" @selected($selected === $slug)>{{ __($label) }}</option>
    @endforeach
</select>
