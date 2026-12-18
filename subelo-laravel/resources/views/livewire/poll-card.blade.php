{{-- Encuesta del post: grupo de radio nativo para votar (flechas para moverse, espacio para marcar)
     y, después, los resultados con barras (role="meter"). Al votar, el componente emite `poll-voted`
     y sale un aviso (toast). Sin caja: línea arriba, como la convocatoria. --}}
<section class="poll" aria-labelledby="encuesta-titulo-{{ $pollId }}"
    x-data
    x-on:poll-voted="$event.detail.closed
        ? toast('La encuesta ya está cerrada: no se puede votar.', { style: 'warning' })
        : toast($event.detail.changed ? 'Voto cambiado.' : '¡Voto contado!', { style: 'success' })"
    x-on:poll-vote-removed="$event.detail.closed
        ? toast('La encuesta ya está cerrada: no se puede quitar el voto.', { style: 'warning' })
        : ($event.detail.removed && toast('Has quitado tu voto.', { style: 'info' }))">
    <div class="poll-head">
        <h2 id="encuesta-titulo-{{ $pollId }}" class="display text-2xl text-ink">
            <i class="fa-solid fa-square-poll-horizontal text-muted text-xl" aria-hidden="true"></i>
            Encuesta
        </h2>

        <p class="poll-status">
            @if ($cerrada)
                <span class="match-played"><i class="fa-solid fa-lock" aria-hidden="true"></i> Cerrada</span>
            @elseif ($cierre)
                <span class="text-muted">
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    Cierra el <time datetime="{{ $cierre->toIso8601String() }}">{{ $cierre->format('d/m') }} a las {{ $cierre->format('H:i') }}</time>
                </span>
            @else
                <span class="text-muted">Abierta</span>
            @endif
        </p>
    </div>

    @if ($votando)
        @guest
            {{-- Visitante: ve las opciones; pulsar cualquiera lleva al login --}}
            <ul class="poll-options" aria-label="Opciones">
                @foreach ($resultados as $opcion)
                    <li wire:key="opcion-{{ $opcion['id'] }}">
                        <a href="{{ route('login') }}" class="poll-option">
                            <span class="poll-radio-mark" aria-hidden="true"></span>
                            <span class="poll-option-text">{{ $opcion['text'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="poll-note">
                <a href="{{ route('login') }}" class="link">Inicia sesión</a> para votar y ver los resultados.
            </p>
        @else
            <form wire:submit="vote">
                <fieldset>
                    <legend class="sr-only">Elige una opción</legend>
                    <div class="poll-options">
                        @foreach ($resultados as $opcion)
                            <label class="poll-option" wire:key="opcion-{{ $opcion['id'] }}">
                                <input type="radio" class="poll-radio" name="encuesta-{{ $pollId }}" value="{{ $opcion['id'] }}"
                                    wire:model="selected" @disabled(! $puedeVotar)>
                                <span class="poll-option-text">{{ $opcion['text'] }}</span>
                                @if ($opcion['mine'])
                                    <span class="poll-mine"><i class="fa-solid fa-check" aria-hidden="true"></i> Tu voto</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-input-error for="selected" class="mt-2" />

                <div class="poll-actions">
                    @if ($puedeVotar)
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="vote">
                            <i class="fa-solid fa-check-to-slot" aria-hidden="true"></i>
                            {{ $changing ? 'Cambiar voto' : 'Votar' }}
                        </button>
                        @if ($changing)
                            <button type="button" class="btn btn-ghost" wire:click="cancelChange">Cancelar</button>
                        @endif
                    @else
                        {{-- Suspendido: el servidor también lo impide --}}
                        <button type="button" class="btn btn-primary" disabled title="Tu cuenta está suspendida">
                            <i class="fa-solid fa-check-to-slot" aria-hidden="true"></i>
                            Votar
                        </button>
                        <p class="text-sm text-muted">No puedes votar mientras tu cuenta esté suspendida.</p>
                    @endif
                </div>
            </form>
        @endguest
    @else
        <ol class="poll-results" aria-label="Resultados: {{ $total }} {{ $total === 1 ? 'voto' : 'votos' }}">
            @foreach ($resultados as $opcion)
                <li @class(['poll-result', 'is-leading' => $opcion['leading'], 'is-mine' => $opcion['mine']]) wire:key="resultado-{{ $opcion['id'] }}">
                    <div class="poll-result-line">
                        <span class="poll-result-text">
                            {{ $opcion['text'] }}
                            @if ($opcion['mine'])
                                <span class="poll-mine"><i class="fa-solid fa-check" aria-hidden="true"></i> Tu voto</span>
                            @endif
                        </span>
                        <span class="poll-result-figure">
                            <span class="score">{{ $opcion['percent'] }}&nbsp;%</span>
                            <span class="text-muted">· {{ $opcion['votes'] }}</span>
                        </span>
                    </div>
                    <div class="poll-bar" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $opcion['percent'] }}"
                        aria-valuetext="{{ $opcion['percent'] }} %, {{ $opcion['votes'] }} {{ $opcion['votes'] === 1 ? 'voto' : 'votos' }}"
                        aria-label="{{ $opcion['text'] }}">
                        <span class="poll-fill" style="--poll-share: {{ $opcion['percent'] / 100 }}"></span>
                    </div>
                </li>
            @endforeach
        </ol>

        <div class="poll-actions">
            <p class="poll-total" aria-live="polite">
                <span class="score text-ink">{{ $total }}</span> {{ $total === 1 ? 'voto' : 'votos' }}
                @if ($esAutor && $myOption === null && ! $cerrada)
                    <span class="text-muted">· Es tu encuesta: ves los resultados desde el principio.</span>
                @endif
            </p>

            @if (! $cerrada && $puedeVotar && ($myOption !== null || $esAutor))
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" class="btn btn-secondary btn-sm" wire:click="changeVote">
                        <i class="fa-solid {{ $myOption !== null ? 'fa-rotate' : 'fa-check-to-slot' }}" aria-hidden="true"></i>
                        {{ $myOption !== null ? 'Cambiar mi voto' : 'Votar' }}
                    </button>
                    @if ($myOption !== null)
                        <button type="button" class="btn btn-ghost btn-sm" wire:click="removeVote"
                            wire:loading.attr="disabled" wire:target="removeVote">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            Quitar mi voto
                        </button>
                    @endif
                </div>
            @endif
        </div>
    @endif
</section>
