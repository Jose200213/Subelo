@props(['class' => 'size-4'])

{{-- Emblema geométrico de destellos del asistente (sin siglas «IA») --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
    <path d="M9.5 1.8c.2 3.8 1.5 5.1 5.3 5.3-3.8.2-5.1 1.5-5.3 5.3-.2-3.8-1.5-5.1-5.3-5.3 3.8-.2 5.1-1.5 5.3-5.3Z" />
    <path d="M15.2 11.4c.1 1.8.7 2.4 2.5 2.5-1.8.1-2.4.7-2.5 2.5-.1-1.8-.7-2.4-2.5-2.5 1.8-.1 2.4-.7 2.5-2.5Z" />
</svg>
