@props(['active'])

{{-- Enlace del menú principal (estilos en app.css: .nav-link; el activo lleva la raya de marca) --}}
<a {{ $attributes->merge(['class' => 'nav-link']) }} @if ($active ?? false) aria-current="page" @endif>
    {{ $slot }}
</a>
