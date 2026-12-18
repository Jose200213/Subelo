@php
    $totalComments = $post->comments->count();
    $minutos = App\Support\Markdown::readingMinutes($post->content);
    $copyLabel = $post->kind === App\Models\Post::DEFAULT_KIND ? 'Copiar el enlace de esta crónica' : 'Copiar el enlace de este post';
    $emptyCommentsText = match ($post->kind) {
        'debate' => 'Todavía nadie ha entrado al debate. Sé el primero en dar tu opinión.',
        'faltan-jugadores' => 'Nadie ha preguntado aún por el partido. Si tienes dudas de hora, nivel o pista, escríbelo aquí.',
        'busco-rival' => 'Aún no hay respuestas al reto. Propón día, pista o condiciones para jugar.',
        default => 'Todavía nadie ha comentado esta crónica. Abre tú la conversación.',
    };
@endphp

<x-app-layout>
    <x-slot name="title">{{ $post->title }}</x-slot>
    <x-slot name="description">{{ App\Support\Markdown::excerpt($post->content, 160) }}</x-slot>
    <x-slot name="ogType">article</x-slot>
    @if ($cover = App\Support\Markdown::coverImage($post->content))
        <x-slot name="ogImage">{{ $cover }}</x-slot>
    @endif

    {{-- .reading-scope + .reading-target: la raya de arriba crece según se lee la crónica
         (animación ligada al scroll, solo CSS; app.css, .reading-progress) --}}
    <div class="reading-scope max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-6">
        <div class="reading-progress" aria-hidden="true"></div>

        <a href="{{ route('homepage') }}" class="link inline-flex items-center gap-2 mx-4 sm:mx-0 min-h-11 sm:min-h-0">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Volver al inicio
        </a>

        {{-- La crónica --}}
        {{-- data-shortcut-scope: los atajos V y S actúan sobre esta crónica (resources/js/atajos.js) --}}
        <article class="reading-target px-4 sm:px-0" aria-labelledby="post-titulo" data-shortcut-scope="post">
            <header>
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2 text-sm text-muted flex-1 min-w-0 min-h-9">
                        <x-category-chip :category="$post->category" />
                        <x-kind-chip :post="$post" :plazas="false" />
                        @if ($post->kind === App\Models\Post::DEFAULT_KIND)
                            <x-verified-badge :post="$post" live />
                        @endif
                    </div>

                    <x-post-actions :post="$post" class="-mt-1 -me-2" />
                </div>

                {{-- Mismo nombre de transición que su fila en las listas: el título viaja hasta aquí --}}
                <h1 id="post-titulo" class="display text-[2rem] sm:text-5xl text-ink mt-2.5 leading-[1.08]"
                    style="view-transition-name: post-{{ $post->post_id }}; view-transition-class: post-title">{{ $post->title }}</h1>

                <div class="mt-4 pb-5 border-b border-line flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <a href="{{ route('users.show', $post->user->username) }}"
                            class="inline-flex items-center gap-2.5 min-h-11 sm:min-h-0 font-semibold text-ink hover:underline">
                            <x-avatar :user="$post->user" size="size-9" data-author-avatar />
                            {{ $post->user->username }}
                        </a>
                        <x-level-badge :nivel="$nivelAutor" />
                        @if (! $post->user->is_banned_flag && (! Auth::check() || Auth::id() !== $post->user_id))
                            <livewire:start-conversation-button :target-user-id="$post->user_id"
                                :target-username="$post->user->username" :post-id="$post->post_id"
                                variant="post" :key="'msg-post-'.$post->post_id" />
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-sm text-muted">
                        <span class="whitespace-nowrap">
                            <time datetime="{{ $post->creation_date->toIso8601String() }}"
                                title="{{ $post->creation_date->format('d/m/Y H:i') }}">{{ $post->creation_date->diffForHumans() }}</time>
                            @if ($post->edited_at)
                                <span title="Editado el {{ $post->edited_at->format('d/m/Y H:i') }}">(editado)</span>
                            @endif
                        </span>
                        <span aria-hidden="true">·</span>
                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fa-regular fa-clock" aria-hidden="true"></i>
                            {{ $minutos }} min de lectura
                        </span>
                        {{-- Provincia del post (de la lista en caché: sin consultas) y su hoja en el mapa --}}
                        @if ($provincia = $post->provincia())
                            <span aria-hidden="true">·</span>
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap">
                                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                <span><span class="sr-only">Provincia: </span>{{ $provincia->name }}</span>
                                <a class="link" href="{{ $provincia->urlMapa() }}">Ver en el mapa</a>
                            </span>
                        @endif
                    </div>
                </div>
            </header>

            {{-- Los títulos de dentro (# y ##) salen como h2/h3 y más pequeños que el título del post --}}
            <div class="post-content mt-6">
                {!! App\Support\Markdown::toHtml($post->content, $menciones) !!}
            </div>

            {{-- Encuesta (en cualquier tipo): llega cargada con sus recuentos desde PostController --}}
            @if ($post->has_poll && $post->poll)
                <livewire:poll-card :poll="$post->poll" :author-id="$post->user_id" :key="'poll-post-' . $post->post_id" />
            @endif

            {{-- «Faltan jugadores»: la convocatoria, con sus plazas (los apuntados llegan cargados) --}}
            @if ($post->acceptsSignups())
                <livewire:signup-roster :post="$post" :key="'roster-post-' . $post->post_id" />
            @endif

            <footer class="mt-8 pt-5 border-t border-line flex flex-wrap items-center gap-x-1 sm:gap-x-3 gap-y-2">
                <livewire:vote-button :item="$post" :has-voted="(bool) $post->viewer_has_voted"
                    :count="(int) $post->votes_count" variant="wide" :key="'vote-post-' . $post->post_id" />

                <a href="#comentarios" class="presence-btn">
                    <i class="fa-regular fa-comment" aria-hidden="true"></i>
                    <span><span class="tabular-nums">{{ $totalComments }}</span> {{ $totalComments === 1 ? 'comentario' : 'comentarios' }}</span>
                </a>

                {{-- «Estuve allí»: con tres confirmaciones, el sello de arriba se enciende. Solo en
                     crónicas: un debate o una convocatoria no cuentan un partido que confirmar --}}
                @if ($post->kind === App\Models\Post::DEFAULT_KIND)
                    <livewire:confirm-presence :post-id="$post->post_id" :author-id="$post->user_id"
                        :confirmed="(bool) $post->viewer_has_confirmed" :count="(int) $post->confirmations_count"
                        :key="'presence-post-' . $post->post_id" />
                @endif

                <span class="ms-auto inline-flex items-center gap-0.5 sm:gap-1 shrink-0">
                    {{-- Copiar el enlace del post (resources/js/interacciones.js, data-copy-link) --}}
                    <button type="button" class="bookmark-btn" data-copy-link="{{ route('post.show', $post->post_id) }}"
                        title="{{ $copyLabel }}" aria-label="{{ $copyLabel }}">
                        <i class="fa-solid fa-link" aria-hidden="true"></i>
                    </button>

                    <livewire:bookmark-button :post-id="$post->post_id" :title="$post->title"
                        :bookmarked="(bool) $post->viewer_has_bookmarked" :key="'bookmark-post-' . $post->post_id" />
                </span>
            </footer>
        </article>

        {{-- Comentarios: una sola sección con el formulario y la lista --}}
        <section id="comentarios" class="px-4 sm:px-0 pt-8 border-t-2 border-line-strong scroll-mt-24"
            aria-labelledby="comentarios-titulo">
            <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3">
                <h2 id="comentarios-titulo" class="display text-3xl text-ink">
                    @if ($totalComments === 0)
                        Comentarios
                    @else
                        <span class="tabular-nums">{{ $totalComments }}</span> {{ $totalComments === 1 ? 'comentario' : 'comentarios' }}
                    @endif
                </h2>

                @if ($hilos->count() >= 2)
                    <nav class="segmented segmented-links segmented-3 max-sm:w-full" aria-label="Ordenar comentarios">
                        @foreach (App\Support\OrdenComentarios::opciones() as $clave => $etiqueta)
                            <a href="{{ request()->fullUrlWithQuery(['orden' => $clave]) }}#comentarios"
                                @if ($ordenComentarios === $clave) aria-current="page" @endif>{{ $etiqueta }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>

            <div class="mt-4">
                @auth
                    @can('create', App\Models\Comment::class)
                        <livewire:send-comment :post="$post" />
                    @else
                        <p class="notice notice-warn">No puedes comentar mientras tu cuenta esté suspendida.</p>
                    @endcan
                @else
                    {{-- Visitante: puede leer, pero para comentar tiene que iniciar sesión --}}
                    <p class="notice">
                        <span>
                            <a href="{{ route('login') }}" class="link">Inicia sesión</a>
                            o
                            <a href="{{ route('register') }}" class="link">regístrate</a>
                            para votar y unirte a la conversación.
                        </span>
                    </p>
                @endauth
            </div>

            @if ($totalComments === 0)
                <p class="mt-6 py-6 px-4 rounded-card border border-dashed border-line-strong text-center text-sm text-muted">
                    {{ $emptyCommentsText }}
                </p>
            @else
                {{-- Hilos: comentarios de primer nivel y sus respuestas (Comment::hilos, sin consultas).
                     data-comentarios-lista: contenedor que sustituye interacciones.js al cambiar de orden sin recargar. --}}
                <div data-comentarios-lista>
                    <ol class="mt-2 divide-y divide-line">
                        @foreach ($hilos as $comment)
                            <x-comment-item :comment="$comment" :menciones="$menciones" />
                        @endforeach
                    </ol>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
