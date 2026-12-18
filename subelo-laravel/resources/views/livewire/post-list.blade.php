@php
    // La posición solo tiene sentido cuando se ordena por votos y con todos: es la clasificación
    $showRank = $sort !== 'recent' && ! $this->onFollowing() && ! $this->onForYou() && ! $this->onNearby();
@endphp

<div class="space-y-4" aria-live="polite">
    <p class="sr-only" role="status" wire:loading>Cargando posts…</p>

    {{-- Si el servidor tarda (más de 200 ms), la lista deja paso a un esqueleto con su misma forma.
         Con respuestas rápidas no llega a verse: no parpadea. --}}
    <div class="standings" wire:loading.delay.block style="display: none" aria-hidden="true">
        @foreach (range(1, 5) as $fila)
            <div class="skeleton-row">
                <div class="skeleton w-[3.25rem] h-16 shrink-0"></div>
                <div class="flex-1 space-y-3 py-1">
                    <div class="skeleton h-4 w-40"></div>
                    <div class="skeleton h-7 {{ $fila % 2 ? 'w-4/5' : 'w-3/5' }}"></div>
                    <div class="skeleton h-4 w-full"></div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="space-y-4" wire:loading.delay.remove>

    {{-- MVP de la semana: solo en la primera página y sin búsqueda ni filtros (PostList::showsMvp) --}}
    @if ($mvp)
        <x-mvp-card :post="$mvp" wire:key="mvp-{{ $mvp->post_id }}" />
    @endif

    {{-- Aviso de arranque en frío en «Para ti» (cuando aún no hay suficiente actividad ni seguidos) --}}
    @if ($paraTi && $paraTi['arranque_en_frio'])
        <p class="notice mx-4 sm:mx-0" role="status">
            <i class="fa-solid fa-compass text-muted shrink-0" aria-hidden="true"></i>
            <span>Aún no sabemos qué deportes te gustan. Vota, comenta o sigue a gente y esta pestaña se adaptará a ti.</span>
        </p>
    @endif

    {{-- «Cerca de ti» con provincia: de dónde sale la lista y cómo cambiarla --}}
    @if ($cerca && $cerca['provincia'])
        <p class="notice mx-4 sm:mx-0">
            <i class="fa-solid fa-location-dot text-muted shrink-0" aria-hidden="true"></i>
            <span>
                Lo que se publica en {{ $cerca['provincia'] }}.
                <a href="{{ route('profile.show') }}#provincia" class="link">Cambiar de provincia</a>
            </span>
        </p>
    @endif

    @if ($posts->isNotEmpty())
        {{-- La línea del podio (tras el 3.º) solo en la primera página de la clasificación --}}
        {{-- data-entering solo en la carga inicial: fundido escalonado de las filas (app.css, Movimiento) --}}
        <div @class(['standings', 'is-ranked' => $showRank && $posts->onFirstPage()]) @if ($entering) data-entering @endif>
            @foreach ($posts as $post)
                <x-post-card :post="$post" :rank="$showRank ? $posts->firstItem() + $loop->index : null"
                    wire:key="post-{{ $post->post_id }}" />
            @endforeach
        </div>
    @else
        @if ($cerca && ! $cerca['provincia'])
            <x-empty-state icon="fa-location-dot" title="Elige tu provincia">
                Dinos en qué provincia juegas y aquí verás las convocatorias y los posts que se publican en ella.
                Solo la provincia: nunca tu pueblo ni tu dirección.
                <x-slot name="action">
                    <a href="{{ route('profile.show') }}#provincia" class="btn btn-primary">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        Elegir mi provincia
                    </a>
                </x-slot>
            </x-empty-state>
        @elseif ($cerca && $this->hasFilters())
            <x-empty-state icon="fa-magnifying-glass" title="Ningún post encaja con esos filtros">
                No hay publicaciones en {{ $cerca['provincia'] }} con los filtros aplicados.
                <x-slot name="action">
                    <button type="button" class="btn btn-secondary" wire:click="$dispatch('reset-feed-filters')">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Limpiar filtros
                    </button>
                </x-slot>
            </x-empty-state>
        @elseif ($cerca)
            <x-empty-state icon="fa-location-dot" title="Todavía no hay nada en {{ $cerca['provincia'] }}">
                Nadie ha publicado aún en tu provincia. Abre una convocatoria y estrena la pestaña.
            </x-empty-state>
        @elseif ($this->onFollowing() && ! $followsAnyone)
            {{-- Siguiendo, pero aún no sigue a nadie: le enseñamos dónde encontrar a quién --}}
            <x-empty-state icon="fa-user-group" title="Aún no sigues a nadie">
                Sigue a quien escriba las crónicas que te gustan y aquí verás solo las suyas.
                Pulsa «Seguir» en su perfil.
                <x-slot name="action">
                    <a href="{{ route('ranking') }}" class="btn btn-primary">
                        <i class="fa-solid fa-ranking-star" aria-hidden="true"></i>
                        Buscar en el ranking
                    </a>
                </x-slot>
            </x-empty-state>
        @elseif ($this->onFollowing() && ! $this->hasFilters())
            <x-empty-state icon="fa-user-group" title="Sin crónicas de quien sigues">
                Las personas que sigues todavía no han publicado nada. Mientras tanto, la clasificación completa está en «Todos».
            </x-empty-state>
        @elseif ($this->onForYou() && $this->hasFilters())
            <x-empty-state icon="fa-magnifying-glass" title="Ningún post encaja con esos filtros">
                No se encontraron publicaciones de tus deportes con los filtros aplicados.
                <x-slot name="action">
                    <button type="button" class="btn btn-secondary" wire:click="$dispatch('reset-feed-filters')">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        Limpiar filtros
                    </button>
                </x-slot>
            </x-empty-state>
        @elseif ($this->onForYou())
            <x-empty-state icon="fa-compass" title="Todavía no hay nada nuevo de tus deportes">
                Cuando haya publicaciones nuevas de tus deportes o de la gente que sigues aparecerán aquí.
                <x-slot name="action">
                    <a href="{{ route('homepage') }}" class="btn btn-primary">
                        <i class="fa-solid fa-ranking-star" aria-hidden="true"></i>
                        Ver todos los posts
                    </a>
                </x-slot>
            </x-empty-state>
        @elseif ($this->hasFilters())
            {{-- Sin resultados con los filtros aplicados --}}
            <x-empty-state icon="fa-magnifying-glass" title="Ningún post encaja con esos filtros">
                No se encontraron posts con los filtros aplicados. Prueba con otro deporte, otras fechas u otra búsqueda.
            </x-empty-state>
        @else
            <x-empty-state icon="fa-flag-checkered" title="Aún no hay posts">
                La clasificación está vacía. Publica la primera crónica y estrena el marcador.
            </x-empty-state>
        @endif
    @endif

    {{-- Paginación: los filtros y el orden viajan en la URL (#[Url]) y se mantienen --}}
    @if ($posts->hasPages())
        <div class="px-4 sm:px-0 pt-2">
            {{ $posts->links() }}
        </div>
    @endif
    </div>
</div>
