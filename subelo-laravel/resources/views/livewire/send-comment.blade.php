{{--
    Comentar el post o responder a un comentario: un único formulario por página. El botón
    «Responder» de cada comentario lanza el evento `responder` ({ id, autor }); aquí se guarda
    `replyingTo` (lo comprueba el servidor) y el foco pasa al campo. Esc o «Cancelar» lo deshacen.
--}}
<form wire:submit.prevent="sendComment" id="commentForm" class="space-y-3"
    x-data="{
        autor: null,
        init() {
            this.$watch('$wire.replyingTo', (id) => {
                if (! id) {
                    this.autor = null;
                }
            });
        },
        enRespuesta() {
            return Boolean(this.autor && this.$wire.replyingTo);
        },
        responder(id, autor) {
            this.autor = autor;
            this.$wire.replyingTo = id;
            this.$nextTick(() => this.$refs.campo.focus());
        },
        cancelar() {
            this.autor = null;
            this.$wire.replyingTo = null;
            this.$refs.campo.focus();
        },
    }"
    x-on:responder.window="responder($event.detail.id, $event.detail.autor)"
    x-on:keydown.escape="if (enRespuesta()) { $event.stopPropagation(); cancelar(); }">
    <div>
        <x-label for="commentContent">
            <span x-text="enRespuesta() ? 'Tu respuesta' : 'Tu comentario'">Tu comentario</span>
        </x-label>
        <p class="reply-target" x-show="enRespuesta()" x-cloak role="status">
            <i class="fa-solid fa-reply" aria-hidden="true"></i>
            <span>Respondiendo a <strong x-text="'@' + autor"></strong></span>
            <span aria-hidden="true">·</span>
            <button type="button" class="link" x-on:click="cancelar()">Cancelar</button>
        </p>
        {{-- Ctrl + Intro (o ⌘ + Intro) envía sin soltar el teclado --}}
        <textarea id="commentContent" x-ref="campo" rows="3" class="mt-1 w-full resize-y" placeholder="¿Qué te ha parecido? Cuéntalo."
            x-bind:placeholder="enRespuesta() ? 'Escribe tu respuesta' : '¿Qué te ha parecido? Cuéntalo.'"
            wire:model="form.content" x-on:keydown.ctrl.enter.prevent="$wire.sendComment()"
            x-on:keydown.meta.enter.prevent="$wire.sendComment()" aria-describedby="commentHint"></textarea>
        <x-input-error for="form.content" class="mt-1" />
    </div>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2">
        <x-button type="submit" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="sendComment" x-text="enRespuesta() ? 'Responder' : 'Comentar'">Comentar</span>
            <span wire:loading wire:target="sendComment">Enviando…</span>
        </x-button>
        <p id="commentHint" class="text-sm text-muted max-sm:hidden">
            <kbd class="kbd">Ctrl</kbd> <kbd class="kbd">Intro</kbd> también lo envía.
        </p>
    </div>
</form>
