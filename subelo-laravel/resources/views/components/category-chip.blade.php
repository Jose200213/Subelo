@props(['category' => null])

{{-- Ficha de deporte. Colores por categoría en app.css (.cat-futbol, .cat-baloncesto…) --}}
@php
    $name = $category?->name;
    $slug = App\Models\Category::slugDe($name);
    $icon = $name ? App\Models\Category::iconoDe($name) : null;
@endphp

<span {{ $attributes->merge(['class' => "chip cat cat-{$slug}"]) }}>
    @if ($icon)
        <i class="fa-solid {{ $icon }} text-[0.72rem]" aria-hidden="true"></i>
    @endif
    <span>{{ $name ? ucfirst($name) : 'Sin categoría' }}</span>
</span>
