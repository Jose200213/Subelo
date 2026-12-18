<x-app-layout>
    <x-slot name="description">La clasificación del deporte de barrio: crónicas de fútbol, baloncesto, tenis, pádel, running y más deportes, ordenadas por los votos de la comunidad. Lee, vota y publica la tuya.</x-slot>

    @php
        // «Jornada»: la semana del año, como en una liga. Solo una fecha, no consulta nada.
        $jornada = now()->isoWeek;
    @endphp

    @guest
        {{-- Visitante: el campo, que se traza al cargar (.pitch-draw), y la invitación a entrar --}}
        <section class="pitch pitch-draw" aria-labelledby="portada-titulo">
            <x-pitch-lines />
            <div @class([
                'hero-enter max-w-7xl mx-auto px-4 sm:px-6 py-10 sm:py-12 lg:py-14',
                'pitch-grid' => $liderTemporada !== null,
            ])>
                <div class="min-w-0">
                    <h1 id="portada-titulo" class="display text-[2.6rem] sm:text-6xl text-white max-w-3xl">
                        El deporte de tu barrio también tiene clasificación.
                    </h1>
                    <p class="mt-5 max-w-xl text-lg text-white/85">
                        Crónicas de fútbol, baloncesto, pádel, running y mucho más, escritas por quien estuvo allí.
                        Lee lo que quieras; para votar, comentar o publicar la tuya, entra al campo.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn !bg-mint !text-mint-ink hover:!bg-white !px-6 !min-h-12 text-base">
                            Crear cuenta gratis
                        </a>
                        <a href="{{ route('login') }}" class="btn !border-white/50 !text-white hover:!bg-white/10 !px-6 !min-h-12 text-base">
                            Ya tengo cuenta
                        </a>
                    </div>
                </div>

                @if ($liderTemporada)
                    <div class="pitch-leader-wrap">
                        <x-season-leader-card
                            :user="$liderTemporada['usuario']"
                            :temporada="$liderTemporada['temporada']"
                            :dias="$liderTemporada['dias']" />
                    </div>
                @endif
            </div>
        </section>
    @endguest

    <div class="max-w-7xl mx-auto sm:px-6 py-5 sm:py-6 lg:py-10 grid gap-5 lg:gap-x-10 lg:gap-y-6 lg:grid-cols-[minmax(0,1fr)_19rem]">
        <div class="px-4 sm:px-0 flex flex-wrap items-end justify-between gap-x-4 gap-y-3 lg:col-start-1">
            <div>
                @guest
                    <h2 class="display text-4xl text-ink">La clasificación</h2>
                @else
                    <h1 class="display text-4xl sm:text-5xl text-ink">La clasificación</h1>
                @endguest
                <p class="mt-1 text-sm sm:text-base text-muted">Lo que más ha subido la comunidad, primero.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 max-sm:w-full">
                {{-- «Jornada»: la semana del año. Se explica en un globo (sirve también en móvil y con teclado) --}}
                <div class="relative" x-data="{ info: false }" x-on:click.outside="info = false"
                    x-on:keydown.escape="info = false">
                    <button type="button" class="matchday" x-on:click="info = ! info" aria-expanded="false"
                        x-bind:aria-expanded="info.toString()" aria-controls="jornada-info">
                        Jornada <span class="score">{{ $jornada }}</span>
                    </button>
                    <p id="jornada-info" class="matchday-pop" x-show="info" x-cloak role="note">
                        Es la semana {{ $jornada }} del año. El MVP no va por jornadas: lo deciden los votos de
                        los últimos 7 días, así que puede cambiar cada día.
                    </p>
                </div>

                {{-- Resumen de la jornada: portada de los últimos 7 días; solo consulta al abrirlo --}}
                <livewire:matchday-summary />

                {{-- Densidad de la lista: se guarda en el navegador (setDensity en resources/js/app.js) --}}
                <div class="segmented segmented-icons max-sm:ms-auto" role="group" aria-label="Densidad de la lista"
                    x-data="{ density: listDensity() }" x-on:density-changed.window="density = $event.detail.density">
                    <button type="button" x-on:click="setDensity('comfortable')" aria-pressed="false"
                        x-bind:aria-pressed="(density === 'comfortable').toString()" aria-label="Vista cómoda"
                        title="Vista cómoda: con extracto e imagen">
                        <i class="fa-solid fa-table-list" aria-hidden="true"></i>
                    </button>
                    <button type="button" x-on:click="setDensity('compact')" aria-pressed="false"
                        x-bind:aria-pressed="(density === 'compact').toString()" aria-label="Vista compacta"
                        title="Vista compacta: solo títulos (D)">
                        <i class="fa-solid fa-bars" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
        </div>

        <aside @class(['px-4 sm:px-0 lg:col-start-2 lg:row-start-1 lg:row-span-2 lg:sticky lg:top-24 lg:self-start space-y-6', 'max-lg:hidden' => auth()->guest()])
            aria-label="Publicar y cómo funciona">
            <livewire:send-post />

            <div class="hidden lg:block">
                <h2 class="display text-xl text-ink">Así se juega</h2>
                <ul class="mt-3 space-y-3 text-[0.9375rem] text-muted">
                    <li class="flex gap-3">
                        <i class="fa-solid fa-pen-nib mt-1 w-4 text-ink" aria-hidden="true"></i>
                        <span>Cuenta tu partido, tu torneo o tu entreno. Se escribe en Markdown, con fotos y tablas.</span>
                    </li>
                    <li class="flex gap-3">
                        <i class="fa-solid fa-caret-up mt-1 w-4 text-ink" aria-hidden="true"></i>
                        <span>Si una crónica te gusta, súbela: cada voto suma en su marcador.</span>
                    </li>
                    <li class="flex gap-3">
                        <i class="fa-solid fa-ranking-star mt-1 w-4 text-ink" aria-hidden="true"></i>
                        <span>Las más votadas encabezan la clasificación. Fíltrala por deporte o por fecha.</span>
                    </li>
                    <li class="flex gap-3">
                        <i class="fa-solid fa-keyboard mt-1 w-4 text-ink" aria-hidden="true"></i>
                        <span>
                            Con teclado vas más rápido: <kbd class="kbd">J</kbd> <kbd class="kbd">K</kbd> para moverte,
                            <kbd class="kbd">V</kbd> para votar y <kbd class="kbd">?</kbd> para verlos todos.
                        </span>
                    </li>
                </ul>
            </div>
        </aside>

        <div class="min-w-0 space-y-5 lg:col-start-1">
            {{-- Subida de nivel sin leer: se felicita una vez (HomeController la marca leída) --}}
            @if ($levelUp ?? null)
                <x-level-up-card :aviso="$levelUp" class="mx-4 sm:mx-0" />
            @endif

            <livewire:post-filters />

            <livewire:post-list />
        </div>
    </div>
</x-app-layout>
