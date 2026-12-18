<div class="mt-1" x-data x-on:editar-comentario.window="if ($event.detail === {{ $comment->comment_id }}) $wire.startEditing()">
    @if ($editing)
        <form wire:submit="save" class="space-y-2">
            <label for="edit-comment-{{ $comment->comment_id }}" class="sr-only">Editar comentario</label>
            <textarea id="edit-comment-{{ $comment->comment_id }}" wire:model="form.content" rows="3"
                class="w-full resize-y"></textarea>
            <x-input-error for="form.content" />
            <div class="flex gap-2">
                <x-button type="submit" class="btn-sm" wire:loading.attr="disabled">{{ __('Guardar') }}</x-button>
                <x-secondary-button type="button" class="btn-sm" wire:click="cancel">{{ __('Cancelar') }}</x-secondary-button>
            </div>
        </form>
    @else
        {{-- Texto plano escapado; solo se añaden los enlaces de las @menciones (App\Support\Menciones) --}}
        <p class="text-ink leading-relaxed whitespace-pre-line break-words">{{ App\Support\Menciones::enlazarTexto($comment->content, $menciones) }}</p>
        @if ($comment->edited_at)
            <p class="mt-0.5 text-xs text-muted" title="Editado el {{ $comment->edited_at->format('d/m/Y H:i') }}">(editado)</p>
        @endif
    @endif
</div>
