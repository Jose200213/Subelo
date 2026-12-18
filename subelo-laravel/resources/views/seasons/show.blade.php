<x-app-layout>
    <x-slot name="title">{{ $temporada->nombreCompleto() }}</x-slot>
    <x-slot name="description">Podio y clasificación de la {{ $temporada->nombreCompleto() }} en Súbelo: quién sumó más votos de otras personas ese mes.</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-6">
        <div class="px-4 sm:px-0">
            <a href="{{ route('seasons.index') }}" class="link inline-flex items-center gap-2 min-h-11 sm:min-h-0 text-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Temporadas pasadas
            </a>
            <h1 class="display text-4xl sm:text-5xl text-ink mt-3">{{ $temporada->nombre() }}</h1>
            <p class="mt-1 text-muted">
                {{ ucfirst($temporada->mesNombre()) }} de {{ $temporada->año }} · Cerrada.
                Sumaron los votos de otras personas recibidos ese mes.
            </p>
        </div>

        @if ($podio->isEmpty() && $resto->isEmpty())
            <x-empty-state icon="fa-flag-checkered" title="Sin podio">
                Nadie recibió votos ese mes, así que no hubo trofeos.
                <x-slot name="action">
                    <a href="{{ route('ranking') }}" class="btn btn-primary">Ver la temporada en curso</a>
                </x-slot>
            </x-empty-state>
        @else
            @if ($podio->isNotEmpty())
                {{-- Podio guardado al cerrar (no cambia aunque luego se borren votos). Entra con una
                     animación corta de transform/opacity, solo sin movimiento reducido (.season-podium) --}}
                <section aria-labelledby="podio-titulo">
                    <h2 id="podio-titulo" class="sr-only">Podio</h2>
                    <ol class="standings is-ranked has-podium season-podium">
                        @foreach ($podio as $resultado)
                            @php($perfil = route('users.show', $resultado->user->username))
                            <li class="squad-row is-podium" data-puesto="{{ $resultado->position }}">
                                <span class="rank is-podium">{{ $resultado->position }}<span class="sr-only">.º</span></span>

                                <a href="{{ $perfil }}" class="shrink-0" tabindex="-1" aria-hidden="true">
                                    <x-avatar :user="$resultado->user" size="size-12 sm:size-16" data-author-avatar />
                                </a>

                                <div class="min-w-0 flex-1">
                                    <a href="{{ $perfil }}"
                                        class="inline-flex items-center max-w-full min-h-11 sm:min-h-0 display text-xl sm:text-[1.625rem] text-ink hover:text-brand-text transition-colors duration-150">
                                        <span class="truncate">{{ $resultado->user->username }}</span>
                                    </a>
                                    <div class="sm:mt-1">
                                        <x-trophy :position="$resultado->position" />
                                        <span class="text-sm text-muted">{{ App\Models\SeasonResult::TROFEOS[$resultado->position]['nombre'] }}</span>
                                    </div>
                                </div>

                                <p class="squad-points">
                                    <span class="score text-ink text-4xl sm:text-5xl">{{ $resultado->points }}</span>
                                    <span class="text-sm text-muted">{{ $resultado->points === 1 ? 'punto' : 'puntos' }}</span>
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($resto->isNotEmpty())
                <section class="space-y-3" aria-labelledby="resto-titulo">
                    <h2 id="resto-titulo" class="display text-2xl text-ink px-4 sm:px-0">El resto de la tabla</h2>
                    <p class="text-sm text-muted px-4 sm:px-0">Recalculado con los votos de ese mes que siguen existiendo.</p>
                    <x-ranking-rows :jugadores="$resto" :puntos-del-lider="$puntosDelLider" :desde="4"
                        :podio="false" :nivel-con="false" />
                </section>
            @endif
        @endif

        {{-- Temporada anterior y siguiente (solo las cerradas) --}}
        <nav class="season-pager px-4 sm:px-0" aria-label="Otras temporadas">
            @if ($anterior)
                <a href="{{ route('seasons.show', $anterior->temporada()->slug()) }}" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i> {{ $anterior->temporada()->nombreCompleto() }}
                </a>
            @endif
            @if ($siguiente)
                <a href="{{ route('seasons.show', $siguiente->temporada()->slug()) }}" class="btn btn-secondary btn-sm ms-auto">
                    {{ $siguiente->temporada()->nombreCompleto() }} <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            @else
                <a href="{{ route('ranking') }}" class="btn btn-secondary btn-sm ms-auto">
                    Temporada en curso <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                </a>
            @endif
        </nav>
    </div>
</x-app-layout>
