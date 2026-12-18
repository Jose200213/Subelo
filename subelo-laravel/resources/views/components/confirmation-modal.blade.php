@props(['id' => null, 'maxWidth' => null])

@php
    // Id único por modal: el nombre del wire:model se repite en cada fila de una tabla,
    // así que se combina con el id del componente Livewire que lo contiene
    $modalId = $id ?? md5($attributes->wire('model').(isset($__livewire) ? $__livewire->getId() : ''));
@endphp

{{-- Confirmación de una acción delicada (tarjeta roja) --}}
<x-modal :id="$modalId" :maxWidth="$maxWidth ?? 'lg'" {{ $attributes }}>
    <div class="px-5 sm:px-6 pt-5 pb-5 flex gap-4 items-start">
        <span class="mt-1 inline-block w-5 h-7 rounded-[5px] bg-danger shrink-0 -rotate-6" aria-hidden="true"></span>

        <div class="min-w-0">
            <h2 id="{{ $modalId }}-title" class="display text-2xl text-ink">
                {{ $title }}
            </h2>

            <div class="mt-3 text-[0.9375rem] text-muted">
                {{ $content }}
            </div>
        </div>
    </div>

    <div class="flex flex-wrap justify-end gap-3 px-5 sm:px-6 py-4 bg-sunken border-t border-line">
        {{ $footer }}
    </div>
</x-modal>
