@props(['icon' => 'fa-inbox', 'title'])

{{-- Estado vacío: dice qué pasa y qué se puede hacer. El icono va en el círculo central
     de un campo, con su línea de medio campo (app.css, .empty-state) --}}
<div {{ $attributes->merge(['class' => 'empty-state']) }}>
    <span class="empty-mark" aria-hidden="true">
        <i class="fa-solid {{ $icon }}"></i>
    </span>
    <h2 class="display text-2xl text-ink mt-5">{{ $title }}</h2>
    <p class="mt-2 text-muted max-w-md mx-auto">{{ $slot }}</p>
    @isset($action)
        <div class="mt-5">{{ $action }}</div>
    @endisset
</div>
