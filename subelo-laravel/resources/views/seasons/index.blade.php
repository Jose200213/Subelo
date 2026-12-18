<x-app-layout>
    <x-slot name="title">Temporadas pasadas</x-slot>
    <x-slot name="description">Archivo de temporadas de Súbelo: el podio de cada mes, con sus trofeos de oro, plata y bronce.</x-slot>

    <div class="max-w-3xl mx-auto sm:px-6 py-6 lg:py-10 space-y-6">
        <div class="px-4 sm:px-0">
            <a href="{{ route('ranking') }}" class="link inline-flex items-center gap-2 min-h-11 sm:min-h-0 text-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Ranking
            </a>
            <h1 class="display text-4xl sm:text-5xl text-ink mt-3">Temporadas pasadas</h1>
            <p class="mt-1 text-muted">Cada mes es una temporada. Al terminar, los tres primeros se llevan trofeo.</p>
        </div>

        @if ($temporadas->isEmpty())
            <x-empty-state icon="fa-trophy" title="Aún no ha terminado ninguna temporada">
                La primera se cierra el día 1 del mes que viene. Mientras, mira cómo va la de ahora.
                <x-slot name="action">
                    <a href="{{ route('ranking') }}" class="btn btn-primary">Ver la temporada en curso</a>
                </x-slot>
            </x-empty-state>
        @else
            {{-- Filas con línea, como el resto de listas: nombre de la temporada y su podio --}}
            <ol class="standings season-archive">
                @foreach ($temporadas as $season)
                    @php($temporada = $season->temporada())
                    <li class="season-row">
                        <div class="season-row-head">
                            <h2 class="display text-2xl text-ink">
                                <a href="{{ route('seasons.show', $temporada->slug()) }}" class="hover:text-brand-text">{{ $temporada->nombre() }}</a>
                            </h2>
                            <span class="text-sm text-muted">{{ $temporada->año }}</span>
                        </div>

                        @if ($season->results->isEmpty())
                            <p class="text-sm text-muted">Sin votos ese mes: sin podio.</p>
                        @else
                            <ul class="season-row-podium" aria-label="Podio">
                                @foreach ($season->results as $resultado)
                                    @if ($resultado->user)
                                        <li>
                                            <x-trophy :position="$resultado->position" size="sm" />
                                            <a href="{{ route('users.show', $resultado->user->username) }}" class="font-semibold text-ink hover:underline">{{ $resultado->user->username }}</a>
                                            <span class="text-muted tabular-nums">{{ $resultado->points }} pts</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif

                        <a href="{{ route('seasons.show', $temporada->slug()) }}" class="link text-sm inline-flex items-center gap-1.5 min-h-11 sm:min-h-0">
                            Ver la tabla <span class="sr-only">de la {{ $temporada->nombreCompleto() }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </li>
                @endforeach
            </ol>

            {{ $temporadas->links() }}
        @endif
    </div>
</x-app-layout>
