{{-- Crónicas publicadas por el usuario con paginación --}}
<section class="album-section" aria-labelledby="cronicas-titulo">
    <div class="album-section-head">
        <h2 id="cronicas-titulo" class="display text-ink">Sus crónicas</h2>
        <span class="album-section-meta tabular-nums">{{ $postsCount }} {{ $postsCount === 1 ? 'publicada' : 'publicadas' }}</span>
    </div>

    <div @class(['mt-2', 'standings' => $posts->isNotEmpty()])>
        @forelse ($posts as $post)
            <x-post-card :post="$post" />
        @empty
            <x-empty-state icon="fa-pen-nib" title="Sin crónicas todavía" class="mt-4">
                {{ $user->username }} todavía no ha publicado ningún post.
            </x-empty-state>
        @endforelse
    </div>

    @if ($posts->hasPages())
        <div class="mt-4">
            {{ $posts->links() }}
        </div>
    @endif
</section>
