{{-- Destacar un comentario (solo el autor del post). Botón de texto, como «Reportar» y «Borrar» --}}
<div class="inline-flex">
    <button type="button" wire:click="toggle" wire:loading.attr="disabled"
        class="comment-action"
        title="{{ $pinned ? 'Quitar el destacado' : 'Fijarlo arriba del todo, con la etiqueta «Destacado por el autor»' }}">
        <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
        <span>{{ $pinned ? 'Quitar destacado' : 'Destacar' }}</span>
    </button>
</div>
