@props(['field'])

<ul
    {{ $attributes->merge(['class' => 'mt-2 space-y-1 text-sm font-medium text-rose-600']) }}
    x-show="hasFieldError(@js($field))"
    x-cloak
    x-transition.opacity.duration.200
>
    <template x-for="(message, index) in fieldError(@js($field))" x-bind:key="index">
        <li x-text="message"></li>
    </template>
</ul>
