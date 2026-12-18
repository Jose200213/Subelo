@props(['submit'])

{{-- Sección de formulario del perfil (Jetstream) con el aspecto del sistema de diseño --}}
<div {{ $attributes->merge(['class' => 'md:grid md:grid-cols-3 md:gap-8']) }}>
    <x-section-title>
        <x-slot name="title">{{ $title }}</x-slot>
        <x-slot name="description">{{ $description }}</x-slot>
    </x-section-title>

    <div class="mt-5 md:mt-0 md:col-span-2">
        <form wire:submit="{{ $submit }}" class="card overflow-hidden max-sm:rounded-none max-sm:border-x-0">
            <div class="px-4 py-5 sm:p-6">
                <div class="grid grid-cols-6 gap-6">
                    {{ $form }}
                </div>
            </div>

            @if (isset($actions))
                <div class="flex items-center justify-end gap-3 px-4 py-3 sm:px-6 bg-sunken border-t border-line">
                    {{ $actions }}
                </div>
            @endif
        </form>
    </div>
</div>
