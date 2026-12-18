<section class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-5" aria-labelledby="editar-titulo">
    @once
        @vite(['resources/js/easymde.js'])
    @endonce

    <div class="px-4 sm:px-0">
        <a href="{{ route('post.show', $form->post->post_id) }}" class="link inline-flex items-center gap-2 min-h-11 sm:min-h-0">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al post
        </a>
        <h1 id="editar-titulo" class="display text-4xl sm:text-5xl text-ink mt-3">Editar post</h1>
        <p class="mt-1 text-muted">Al guardar, la crónica mostrará la marca «(editado)».</p>
    </div>

    <x-card>
        <form wire:submit="save" id="editPostForm" class="space-y-4">
            {{-- El ayudante solo con el cuerpo vacío: nunca pisa contenido --}}
            <x-post-form-fields :categories="$categories" :provincias="$provincias" :content="$form->content" :ayudante="trim($form->content) === ''" />
            <x-poll-form-fields :poll="$poll" />

            <div class="flex flex-wrap justify-end gap-3 pt-2">
                <a href="{{ route('post.show', $form->post->post_id) }}" class="btn btn-secondary">{{ __('Cancelar') }}</a>
                <x-button type="submit" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="save">{{ __('Guardar cambios') }}</span>
                    <span wire:loading wire:target="save">Guardando…</span>
                </x-button>
            </div>
        </form>
    </x-card>
</section>
