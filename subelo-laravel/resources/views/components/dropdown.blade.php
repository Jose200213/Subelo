@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'py-1.5', 'dropdownClasses' => ''])

@php
    // El menú nace desde la esquina de su botón (origen de la transformación)
    $alignmentClasses = match ($align) {
        'left' => 'origin-top-left start-0',
        'top' => 'origin-top',
        'none', 'false' => '',
        default => 'origin-top-right end-0',
    };

    $width = match ($width) {
        '48' => 'w-48',
        '56' => 'w-56',
        '60' => 'w-60',
        '80' => 'w-80',
        '100' => 'w-[min(24rem,calc(100vw-2rem))]',
        default => 'w-48',
    };
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false"
    @keydown.escape.stop="open = false">
    <div @click="open = ! open" x-bind:data-open="open">
        {{ $trigger }}
    </div>

    <div x-show="open" x-transition:enter="transition-[opacity,transform] ease-out-strong duration-150"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition-opacity ease-out duration-100" x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="absolute z-50 mt-2 {{ $width }} {{ $alignmentClasses }} {{ $dropdownClasses }}"
        style="display: none;">
        {{-- Al elegir una opción el menú se cierra (los modales que abra viven en <body>) --}}
        <div class="rounded-control border border-line bg-raised text-ink shadow-pop overflow-hidden {{ $contentClasses }}"
            @click="open = false">
            {{ $content }}
        </div>
    </div>
</div>
