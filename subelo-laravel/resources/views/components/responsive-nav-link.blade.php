@props(['active'])

@php
    $classes = ($active ?? false)
        ? 'flex items-center gap-3 w-full min-h-11 px-3 rounded-control text-base font-semibold text-ink bg-sunken'
        : 'flex items-center gap-3 w-full min-h-11 px-3 rounded-control text-base font-medium text-ink hover:bg-sunken transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
