<x-app-layout>
    <x-slot name="title">Mis posts</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-5">
        <div class="px-4 sm:px-0 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="display text-4xl sm:text-5xl text-ink">Mis posts</h1>
                <p class="mt-1 text-muted">
                    {{ $posts->total() === 1 ? '1 crónica publicada' : $posts->total().' crónicas publicadas' }}, de la más nueva a la más antigua.
                </p>
            </div>
            <a href="{{ route('homepage') }}" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio
            </a>
        </div>

        <div @class(["standings" => $posts->isNotEmpty()])>
            @forelse($posts as $post)
                <x-post-card :post="$post" />
            @empty
                <x-empty-state icon="fa-pen-nib" title="Aún no has publicado nada">
                    No has publicado ningún post aún. Cuenta tu último partido y mira cómo sube en la clasificación.
                    <x-slot name="action">
                        <a href="{{ route('homepage') }}" class="btn btn-primary">Ir al inicio y crear un post</a>
                    </x-slot>
                </x-empty-state>
            @endforelse
        </div>

        <div class="px-4 sm:px-0">
            {{ $posts->links() }}
        </div>
    </div>
</x-app-layout>
