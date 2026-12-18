<x-app-layout>
    <x-slot name="title">Mensajes</x-slot>
    <x-slot name="description">Tus conversaciones directas y chats de convocatorias en Súbelo.</x-slot>

    <div class="max-w-6xl mx-auto sm:px-6 py-4 sm:py-6">
        <div class="msg-shell">
            {{-- Columna izquierda (en móvil ocupa toda la pantalla) --}}
            <section class="msg-sidebar" aria-labelledby="mensajes-titulo">
                <header class="msg-sidebar-head">
                    <h1 id="mensajes-titulo" class="display text-2xl sm:text-3xl text-ink">Mensajes</h1>
                </header>

                <livewire:conversation-list />
            </section>

            {{-- Columna derecha: visible solo en escritorio cuando aún no hay ninguna abierta --}}
            <section class="msg-main hidden md:flex items-center justify-center p-8" aria-label="Conversación">
                <x-empty-state icon="fa-envelope-open" title="Elige una conversación">
                    Selecciona una conversación de la izquierda o entra en el perfil de alguien para enviarle un mensaje.
                </x-empty-state>
            </section>
        </div>
    </div>
</x-app-layout>
