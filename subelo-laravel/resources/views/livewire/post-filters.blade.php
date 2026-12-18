@php
    $hasDates = $dateFrom !== '' || $dateTo !== '';
    $activeKind = App\Models\Post::KINDS[$kind] ?? null;
    $hasAny = $search !== '' || $category !== '' || $kind !== '' || $hasDates || $sort !== 'votes';
    $feedActivo = App\Support\ParaTi::normalizarFeed($feed, auth()->check());
@endphp

{{-- Filtros de la portada, siempre a la vista: orden como pestañas, búsqueda, tipo, fechas y deportes.
     Cada cambio avisa a PostList (evento filter-changed) y queda en la URL. --}}
<section aria-labelledby="filtros-titulo" class="space-y-3 px-4 sm:px-0"
    x-data="{
        dates: $wire.dateFrom !== '' || $wire.dateTo !== '',
        kindOpen: false,
        focusKindOption(index = null) {
            const items = [...this.$refs.kindMenu.querySelectorAll('[role=menuitemradio]')];
            if (!items.length) return;
            if (index === null) {
                const current = this.$refs.kindMenu.querySelector('[aria-checked=true]');
                (current || items[0]).focus();
                return;
            }
            items[(index + items.length) % items.length].focus();
        },
        moveKind(step) {
            const items = [...this.$refs.kindMenu.querySelectorAll('[role=menuitemradio]')];
            if (!items.length) return;
            const idx = items.indexOf(document.activeElement);
            const next = idx === -1 ? (step > 0 ? 0 : items.length - 1) : (idx + step + items.length) % items.length;
            items[next].focus();
        },
        selectKind(val) {
            this.$wire.set('kind', val);
            this.kindOpen = false;
            this.$refs.kindTrigger?.focus();
        },
    }">
    <h2 id="filtros-titulo" class="sr-only">Filtros</h2>

    {{-- Pestañas «Todos» / «Para ti» / «Cerca de ti» / «Siguiendo»: solo con sesión --}}
    @auth
        <div class="feed-tabs" role="group" aria-label="Qué crónicas ver">
            <button type="button" class="feed-tab" data-feed-tab="1" wire:click="setFeed('')" aria-pressed="{{ $feedActivo === '' ? 'true' : 'false' }}">
                <i class="fa-solid fa-ranking-star" aria-hidden="true"></i>
                Todos
            </button>
            <button type="button" class="feed-tab" data-feed-tab="2" wire:click="setFeed('para-ti')" aria-pressed="{{ $feedActivo === 'para-ti' ? 'true' : 'false' }}"
                title="Publicaciones de los deportes con los que interactúas y de la gente que sigues (atajo 2)">
                <i class="fa-solid fa-compass" aria-hidden="true"></i>
                Para ti
            </button>
            <button type="button" class="feed-tab" data-feed-tab="3" wire:click="setFeed('cerca')" aria-pressed="{{ $feedActivo === 'cerca' ? 'true' : 'false' }}"
                title="Lo que se publica en tu provincia (atajo 3)">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                Cerca de ti
            </button>
            <button type="button" class="feed-tab" data-feed-tab="4" wire:click="setFeed('following')" aria-pressed="{{ $feedActivo === 'following' ? 'true' : 'false' }}"
                title="Solo las crónicas de quien sigues (atajo 4)">
                <i class="fa-solid fa-user-group" aria-hidden="true"></i>
                Siguiendo
            </button>
        </div>
    @endauth

    <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
        {{-- Orden: en móvil ocupa toda la fila bajo el buscador --}}
        <div class="segmented max-sm:w-full" role="group" aria-label="Ordenar por">
            <button type="button" wire:click="$set('sort', 'votes')" aria-pressed="{{ $sort === 'votes' ? 'true' : 'false' }}">
                Más votados
            </button>
            <button type="button" wire:click="$set('sort', 'recent')" aria-pressed="{{ $sort === 'recent' ? 'true' : 'false' }}">
                Más recientes
            </button>
        </div>

        {{-- Búsqueda: en móvil ocupa su propia fila arriba para que el texto se lea entero --}}
        <div class="relative flex-1 min-w-56 sm:min-w-64 max-sm:basis-full max-sm:order-first">
            <label for="search" class="sr-only">Buscar posts</label>
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-muted pointer-events-none" aria-hidden="true"></i>
            <input wire:model.live.debounce.300ms="search" type="search" id="search" placeholder="Buscar por título, crónica o autor"
                class="w-full !pl-10 !rounded-full" />
        </div>

        {{-- En móvil, «Tipo» y «Fechas» forman una fila de dos botones iguales con texto; en escritorio siguen en la fila general --}}
        <div class="max-sm:w-full max-sm:grid max-sm:grid-cols-2 max-sm:gap-2.5 sm:contents">
            {{-- Desplegable «Tipo»: lista Todo y los cuatro tipos de Post::KINDS con icono y frase corta --}}
            <div class="relative" x-on:click.outside="kindOpen = false"
                x-on:keydown.escape.stop="if (kindOpen) { kindOpen = false; $refs.kindTrigger?.focus(); }">
                <button type="button" x-ref="kindTrigger" class="filter-trigger max-sm:w-full" @if ($activeKind) data-active @endif
                    aria-haspopup="menu" aria-expanded="false" x-bind:aria-expanded="kindOpen.toString()"
                    aria-controls="filtro-tipo-menu" title="Filtrar por tipo de post"
                    x-on:click="kindOpen = ! kindOpen; if (kindOpen) $nextTick(() => focusKindOption())"
                    x-on:keydown.arrow-down.prevent="kindOpen = true; $nextTick(() => focusKindOption())"
                    x-on:keydown.arrow-up.prevent="kindOpen = true; $nextTick(() => focusKindOption(-1))">
                    <i class="fa-solid {{ $activeKind['icono'] ?? 'fa-layer-group' }}" aria-hidden="true"></i>
                    <span class="truncate">{{ $activeKind['plural'] ?? 'Tipo' }}</span>
                    <i class="fa-solid fa-chevron-down text-xs opacity-70" aria-hidden="true"></i>
                </button>

                <div id="filtro-tipo-menu" x-ref="kindMenu" x-show="kindOpen" x-cloak role="menu"
                    aria-label="Filtrar por tipo de post" class="kind-menu"
                    x-on:keydown.arrow-down.prevent="moveKind(1)"
                    x-on:keydown.arrow-up.prevent="moveKind(-1)"
                    x-on:keydown.home.prevent="focusKindOption(0)"
                    x-on:keydown.end.prevent="focusKindOption(-1)"
                    x-on:keydown.tab="kindOpen = false">
                    @php($todoActivo = $activeKind === null)
                    <button type="button" role="menuitemradio" aria-checked="{{ $todoActivo ? 'true' : 'false' }}"
                        class="kind-menu-item" x-on:click="selectKind('')">
                        <span class="kind-menu-icon" aria-hidden="true">
                            <i class="fa-solid fa-layer-group"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="kind-menu-title">Todo</span>
                            <span class="kind-menu-desc">Crónicas, debates y convocatorias</span>
                        </span>
                        <i class="fa-solid fa-check kind-menu-check" aria-hidden="true"></i>
                    </button>

                    @foreach (App\Models\Post::KINDS as $valor => $tipo)
                        @php($esActivo = $kind === $valor)
                        <button type="button" role="menuitemradio" aria-checked="{{ $esActivo ? 'true' : 'false' }}"
                            class="kind-menu-item" x-on:click="selectKind('{{ $valor }}')">
                            <span class="kind-menu-icon" aria-hidden="true">
                                <i class="fa-solid {{ $tipo['icono'] }}"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="kind-menu-title">{{ $tipo['plural'] }}</span>
                                <span class="kind-menu-desc">{{ $tipo['descripcion'] }}</span>
                            </span>
                            <i class="fa-solid fa-check kind-menu-check" aria-hidden="true"></i>
                        </button>
                    @endforeach
                </div>
            </div>

            <button type="button" class="filter-trigger max-sm:w-full" @if ($hasDates) data-active @endif
                x-on:click="dates = ! dates" x-bind:aria-expanded="dates.toString()" aria-controls="filtros-fechas"
                aria-label="{{ $hasDates ? 'Fechas (filtro activo)' : 'Fechas' }}" title="Filtrar por fechas">
                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                <span>Fechas</span>
            </button>
        </div>
    </div>

    {{-- Fechas (plegable) --}}
    <div id="filtros-fechas" x-show="dates" x-cloak class="flex flex-wrap items-end gap-3">
        <div>
            <x-label for="dateFrom" value="Desde" />
            <x-input wire:model.live="dateFrom" type="date" id="dateFrom" class="mt-1" />
        </div>
        <div>
            <x-label for="dateTo" value="Hasta" />
            <x-input wire:model.live="dateTo" type="date" id="dateTo" class="mt-1" />
        </div>
    </div>

    {{-- Deportes --}}
    <div class="flex items-center gap-2">
        <div class="sport-strip flex-1 min-w-0 flex items-center gap-1 overflow-x-auto sm:flex-wrap pb-1 no-scrollbar"
            role="group" aria-label="Filtrar por deporte">
            <button type="button" class="filter-chip is-all" wire:click="$set('category', '')"
                aria-pressed="{{ $category === '' || $category === null ? 'true' : 'false' }}">
                Todos
            </button>
            @foreach ($categories as $item)
                <button type="button" class="filter-chip cat cat-{{ $item->slug() }}"
                    wire:click="$set('category', '{{ $item->category_id }}')"
                    aria-pressed="{{ (string) $category === (string) $item->category_id ? 'true' : 'false' }}">
                    <i class="fa-solid {{ $item->icono() }} filter-chip-icon" aria-hidden="true"></i>
                    {{ ucfirst($item->name) }}
                </button>
            @endforeach
        </div>

        @if ($hasAny)
            <button type="button" class="btn btn-ghost btn-sm shrink-0" wire:click="resetFilters"
                x-on:click="dates = false; kindOpen = false">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                <span>Limpiar<span class="max-sm:hidden"> filtros</span></span>
            </button>
        @endif
    </div>
</section>
