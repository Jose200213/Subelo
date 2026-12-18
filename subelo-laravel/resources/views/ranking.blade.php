<x-app-layout>
    <x-slot name="title">{{ $historico ? 'Ranking histórico' : 'Ranking' }}</x-slot>
    <x-slot name="description">Ranking de Súbelo: {{ $historico
        ? 'los '.App\Http\Controllers\RankingController::PUESTOS.' usuarios con más reputación del foro, con su nivel y sus puntos.'
        : 'quién lleva más puntos en la '.$temporada->nombreCompleto().'. Cada mes empieza una temporada nueva.' }}</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-6">
        <div class="px-4 sm:px-0">
            <h1 class="display text-4xl sm:text-5xl text-ink">Ranking</h1>
            <p class="mt-1 text-muted">
                @if ($historico)
                    Quién lleva más puntos en el foro. Cada voto de otra persona a un post o un comentario suma uno.
                @else
                    Cada mes es una temporada: suman los votos de otras personas recibidos este mes. Los tres primeros se llevan trofeo.
                @endif
            </p>

            {{-- Temporada / Histórico: dos enlaces (cada vista tiene su URL); la pastilla marca la actual --}}
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-2">
                <nav class="segmented segmented-links" aria-label="Vista del ranking">
                    <a href="{{ route('ranking') }}" @if (! $historico) aria-current="page" @endif>
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i> Temporada
                    </a>
                    <a href="{{ route('ranking', ['vista' => App\Http\Controllers\RankingController::VISTA_HISTORICO]) }}" @if ($historico) aria-current="page" @endif>
                        <i class="fa-solid fa-landmark" aria-hidden="true"></i> Histórico
                    </a>
                </nav>
                <a href="{{ route('seasons.index') }}" class="link inline-flex items-center gap-1.5 min-h-11 sm:min-h-0 text-sm">
                    <i class="fa-solid fa-trophy" aria-hidden="true"></i> Temporadas pasadas
                </a>
            </div>

            @unless ($historico)
                <p class="season-clock mt-4">
                    <span class="display text-2xl text-ink">{{ $temporada->nombre() }}</span>
                    <span class="season-countdown">
                        <i class="fa-regular fa-hourglass-half" aria-hidden="true"></i>
                        @if ($quedan <= 1)
                            Último día
                        @else
                            Quedan <span class="score text-ink">{{ $quedan }}</span> días
                        @endif
                    </span>
                </p>
            @endunless
        </div>

        @if ($jugadores->isEmpty())
            @if ($historico)
                <x-empty-state icon="fa-people-group" title="El ranking está por formar">
                    Todavía nadie ha recibido votos. Publica una crónica: el primer voto ya te pone en la lista.
                    <x-slot name="action">
                        <a href="{{ route('homepage') }}" class="btn btn-primary">Volver al inicio</a>
                    </x-slot>
                </x-empty-state>
            @else
                <x-empty-state icon="fa-flag-checkered" title="La temporada acaba de empezar">
                    Aún nadie ha recibido votos este mes. Publica una crónica: el primer voto ya te pone en la tabla.
                    <x-slot name="action">
                        <a href="{{ route('homepage') }}" class="btn btn-primary">Volver al inicio</a>
                    </x-slot>
                </x-empty-state>
            @endif
        @else
            <x-ranking-rows :jugadores="$jugadores" :puntos-del-lider="$puntosDelLider"
                :nivel-con="$historico ? 'puntos' : 'puntos_globales'" />
        @endif

        {{-- Los niveles y los puntos con los que se entra en cada uno --}}
        <section class="card p-5 sm:p-6 mx-4 sm:mx-0" aria-labelledby="niveles-titulo">
            <h2 id="niveles-titulo" class="display text-2xl text-ink">Cómo se sube de nivel</h2>
            @unless ($historico)
                <p class="mt-1 text-sm text-muted">El nivel sale de todos tus puntos, no solo de los de esta temporada.</p>
            @endunless
            <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-3 text-sm text-muted">
                @foreach ($niveles as $nivel)
                    <li class="flex items-center gap-2">
                        <x-level-badge :nivel="$nivel" />
                        <span>{{ $nivel['minimo'] === 0 ? 'al empezar' : 'desde '.$nivel['minimo'].' puntos' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-app-layout>
