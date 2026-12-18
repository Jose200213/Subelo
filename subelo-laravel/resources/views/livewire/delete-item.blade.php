@php
    $what = match ($type) {
        'comment' => 'el comentario',
        'user' => 'el usuario',
        default => 'el post',
    };
@endphp

{{-- Borrar: el botón es discreto (gris, rojo solo al pasar por encima) y siempre pide confirmación --}}
<div class="{{ $variant === 'menu' ? 'block' : 'inline-flex' }}">
    @if ($variant === 'menu')
        <button type="button" wire:click="$set('deleting', true)" wire:loading.attr="disabled"
            class="flex items-center gap-2.5 w-full min-h-11 sm:min-h-10 px-4 py-2 text-start text-[0.9375rem] text-danger-text hover:bg-danger-soft focus-visible:bg-danger-soft focus-visible:outline-offset-[-2px] cursor-pointer transition-colors duration-150">
            <i class="fa-solid fa-trash-can w-4" aria-hidden="true"></i>
            Eliminar
        </button>
    @elseif ($variant === 'text')
        <button type="button" wire:click="$set('deleting', true)" wire:loading.attr="disabled"
            class="comment-action comment-action-danger">
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            <span>Eliminar</span>
        </button>
    @else
        <button type="button" wire:click="$set('deleting', true)" wire:loading.attr="disabled" title="Eliminar"
            aria-label="Eliminar {{ $what }}{{ $label ? ' '.$label : '' }}"
            class="icon-btn icon-btn-danger">
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
        </button>
    @endif

    <x-confirmation-modal wire:model="deleting">
        <x-slot name="title">
            @if ($type === 'post')
                ¿Eliminar el post?
            @elseif ($type === 'comment')
                ¿Eliminar el comentario?
            @elseif ($type === 'user')
                ¿Eliminar el usuario "{{ $label }}"?
            @endif
        </x-slot>

        <x-slot name="content">
            @if ($type === 'user')
                Se borrarán también sus posts, comentarios y votos. Esta acción no se puede deshacer.
            @elseif ($type === 'post')
                Se borrarán también sus comentarios y votos. Esta acción no se puede deshacer.
            @elseif ($replies > 0)
                {{ $replies === 1 ? 'Se borrará también su respuesta.' : "Se borrarán también sus {$replies} respuestas." }}
                Esta acción no se puede deshacer.
            @else
                Esta acción no se puede deshacer.
            @endif
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('deleting', false)">
                {{ __('Cancelar') }}
            </x-secondary-button>
            <x-danger-button wire:click="deleteItem" wire:loading.attr="disabled">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                {{ __('Eliminar') }}
            </x-danger-button>
        </x-slot>
    </x-confirmation-modal>
</div>
