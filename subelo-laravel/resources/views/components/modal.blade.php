@props(['id', 'maxWidth'])

@php
    $id = $id ?? md5($attributes->wire('model'));

    $maxWidth = [
        'sm' => 'sm:max-w-sm',
        'md' => 'sm:max-w-md',
        'lg' => 'sm:max-w-lg',
        'xl' => 'sm:max-w-xl',
        '2xl' => 'sm:max-w-2xl',
    ][$maxWidth ?? '2xl'];
@endphp

{{-- Modal: foco atrapado dentro (x-trap), se cierra con Esc o pulsando fuera, y bloquea el scroll del fondo.
     Se teletransporta a <body> para no quedar recortado ni oculto por su contenedor (menús, tablas, cabecera). --}}
<template x-teleport="body">
<div x-data="{ show: @entangle($attributes->wire('model')) }" x-on:close.stop="show = false" x-on:keydown.escape.window="show = false" x-show="show"
    id="{{ $id }}" class="fixed inset-0 overflow-y-auto px-4 py-6 sm:py-12 z-100" style="display: none;">
    {{-- Fondo --}}
    <div x-show="show" class="fixed inset-0 bg-overlay" x-on:click="show = false" aria-hidden="true"
        x-transition:enter="transition-opacity ease-out duration-200" x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-out duration-150"
        x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    {{-- Contenido: nace un poco más pequeño y sale más rápido de lo que entra --}}
    <div x-show="show" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
        class="relative mb-6 bg-raised text-ink border border-line rounded-card overflow-hidden shadow-pop w-full {{ $maxWidth }} sm:mx-auto motion-reduce:transition-opacity"
        x-trap.inert.noscroll="show"
        x-transition:enter="transition-[opacity,transform] ease-out-strong duration-200"
        x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-[0.96]"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition-[opacity,transform] ease-out duration-150"
        x-transition:leave-start="opacity-100 sm:scale-100" x-transition:leave-end="opacity-0 sm:scale-[0.98]">
        {{ $slot }}
    </div>
</div>
</template>
