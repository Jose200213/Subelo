<x-app-layout>
    <x-slot name="title">{{ $pageTitle }}</x-slot>
    <x-slot name="description">Conversación privada en Súbelo.</x-slot>

    <div class="max-w-6xl mx-auto sm:px-6 py-4 sm:py-6">
        <div class="msg-shell">
            {{-- Lista lateral: oculta en móvil (pantallas separadas a 390 px), visible en escritorio --}}
            <aside class="msg-sidebar hidden md:flex" aria-label="Tus conversaciones">
                <div class="msg-sidebar-head">
                    <p class="display text-2xl text-ink">Mensajes</p>
                </div>

                <livewire:conversation-list :active-conversation-id="$conversation->id" />
            </aside>

            {{-- Conversación activa (en móvil ocupa todo el ancho) --}}
            <section class="msg-main flex flex-col min-w-0" aria-label="Conversación activa">
                <livewire:conversation-view
                    :conversation-id="$conversation->id"
                    :context-post-id="$contextPost?->post_id"
                    :key="'conv-view-'.$conversation->id" />
            </section>
        </div>
    </div>
</x-app-layout>
