<x-app-layout>
    <x-slot name="title">Guardados</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-5">
        <div class="px-4 sm:px-0">
            <h1 class="display text-4xl sm:text-5xl text-ink">Guardados</h1>
            <p class="mt-1 text-muted">
                @if ($posts->total() === 0)
                    Las crónicas que guardes para después se quedan aquí. Solo las ves tú.
                @else
                    {{ $posts->total() === 1 ? '1 crónica guardada' : $posts->total().' crónicas guardadas' }}, de la última a la primera. Solo las ves tú.
                @endif
            </p>
        </div>

        <div @class(['standings' => $posts->isNotEmpty()])>
            @forelse ($posts as $post)
                <x-post-card :post="$post" />
            @empty
                <x-empty-state icon="fa-bookmark" title="El banquillo está vacío">
                    Todavía no has guardado ninguna crónica. Pulsa «Guardar» en cualquier post de la clasificación
                    y lo tendrás aquí cuando quieras volver a él.
                    <x-slot name="action">
                        <a href="{{ route('homepage') }}" class="btn btn-primary">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio
                        </a>
                    </x-slot>
                </x-empty-state>
            @endforelse
        </div>

        <div class="px-4 sm:px-0">
            {{ $posts->links() }}
        </div>
    </div>
</x-app-layout>
