@props(['post', 'rank' => null])

{{-- Fila de post (única): inicio, "Mis posts" y perfil público. Va dentro de una lista .standings,
     sin caja: las filas se separan con una línea, como una tabla de liga.
     El post llega cargado con Post::forCards(): aquí no se consulta la base de datos.
     A la izquierda la posición (si hay clasificación) y el marcador; a la derecha la crónica. --}}
@php
    $url = route('post.show', $post->post_id);
    $excerpt = App\Support\Markdown::excerpt($post->content);
    $cover = App\Support\Markdown::coverImage($post->content);
    $comments = (int) $post->comments_count;
@endphp

<article {{ $attributes->merge(['class' => 'post-row flex gap-3 sm:gap-5']) }}
    aria-labelledby="post-title-{{ $post->post_id }}">
    <div class="shrink-0 w-[3.25rem]">
        @if ($rank)
            <span class="rank {{ $rank <= 3 ? 'is-podium' : '' }}" title="Posición en la clasificación">{{ $rank }}<span class="sr-only">.º en la clasificación</span></span>
        @endif

        <livewire:vote-button :item="$post" :has-voted="(bool) $post->viewer_has_voted" :count="(int) $post->votes_count"
            :key="'vote-post-' . $post->post_id" />
    </div>

    <div class="min-w-0 flex-1">
        <div class="flex items-start gap-2">
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-muted min-w-0 flex-1 min-h-8">
                <x-category-chip :category="$post->category" />
                <x-kind-chip :post="$post" />
                <x-match-date :post="$post" />
                <x-verified-badge :post="$post" />

                <a href="{{ route('users.show', $post->user->username) }}"
                    class="post-author-link inline-flex items-center gap-1.5 font-semibold text-ink hover:underline min-w-0">
                    <x-avatar :user="$post->user" size="size-6" data-author-avatar />
                    <span class="truncate">{{ $post->user->username }}</span>
                </a>

                <span class="whitespace-nowrap">
                    <time datetime="{{ $post->creation_date->toIso8601String() }}"
                        title="{{ $post->creation_date->format('d/m/Y H:i') }}">{{ $post->creation_date->diffForHumans() }}</time>
                    @if ($post->edited_at)
                        <span title="Editado el {{ $post->edited_at->format('d/m/Y H:i') }}">(editado)</span>
                    @endif
                </span>
            </div>

            <x-post-actions :post="$post" class="-mt-1 -me-2" />
        </div>

        <div class="mt-2 flex flex-col sm:flex-row gap-3 sm:gap-5">
            <div class="min-w-0 flex-1">
                {{-- El título lleva un nombre de transición propio: al abrir el post viaja hasta su <h1>
                     (View Transitions entre páginas; tamaños y subrayado en app.css, .row-title) --}}
                <h2 id="post-title-{{ $post->post_id }}" @class(['row-title display text-ink', 'is-podium' => $rank && $rank <= 3])
                    style="view-transition-name: post-{{ $post->post_id }}; view-transition-class: post-title">
                    <a href="{{ $url }}" class="hover:text-brand-text">{{ $post->title }}</a>
                </h2>

                @if ($excerpt !== '')
                    <p class="row-excerpt mt-2 max-w-[65ch] text-[0.9375rem] leading-relaxed text-muted break-words">{{ $excerpt }}</p>
                @endif
            </div>

            @if ($cover)
                {{-- Imagen de portada: carga diferida y, si falla, desaparece sin romper la tarjeta --}}
                <a href="{{ $url }}" data-cover tabindex="-1" aria-hidden="true"
                    class="row-cover block shrink-0 self-start w-full sm:w-44 overflow-hidden rounded-control bg-sunken">
                    <img src="{{ $cover }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"
                        class="w-full h-40 sm:h-28 object-cover"
                        onerror="this.closest('[data-cover]').remove()" />
                </a>
            @endif
        </div>

        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
            <a href="{{ $url }}#comentarios" class="inline-flex items-center gap-2 min-h-11 sm:min-h-8 font-semibold text-muted hover:text-ink transition-colors duration-150">
                <i class="fa-regular fa-comment" aria-hidden="true"></i>
                <span><span class="tabular-nums">{{ $comments }}</span> {{ $comments === 1 ? 'comentario' : 'comentarios' }}</span>
            </a>

            <a href="{{ $url }}" class="link inline-flex items-center min-h-11 sm:min-h-8"
                aria-label="Leer más: {{ $post->title }}">Leer más</a>

            <span class="ms-auto">
                <livewire:bookmark-button :post-id="$post->post_id" :title="$post->title"
                    :bookmarked="(bool) $post->viewer_has_bookmarked" :key="'bookmark-post-' . $post->post_id" />
            </span>
        </div>
    </div>
</article>
