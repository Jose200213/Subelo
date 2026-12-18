{{-- Página 01 del álbum: nombre, provincia, cromo según nivel, seguimiento y controles --}}
<header class="book-page book-page-left">
    <div class="page-running-head">
        <span class="page-kicker">Álbum Súbelo · Ficha del jugador</span>
        <span class="page-kicker score">{{ $altaAnio }}</span>
    </div>

    <div class="page-left-main">
        <h1 class="cover-name display truncate" title="{{ $user->username }}">{{ $user->username }}</h1>
        @if ($provincia)
            {{-- Solo la provincia: nunca el pueblo ni la dirección --}}
            <p class="cover-city">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <span>{{ $provincia }}</span>
                @if ($deTuProvincia)
                    <span class="cover-city-near">De tu provincia</span>
                @endif
            </p>
        @elseif (auth()->id() === $user->id)
            {{-- Solo en tu propio perfil: el registro no obliga a elegirla --}}
            <p class="cover-city">
                <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                <a class="link" href="{{ route('profile.show') }}#provincia">Elige tu provincia</a>
            </p>
        @endif

        {{-- Escenario 3D del cromo: presentación (rig) + inclinación ratón (tilt) + giro 180° (flipper) --}}
        <div class="cromo-stage" data-cromo-stage data-tilt data-level-tier="{{ $nivel['slug'] }}">
            <span class="cromo-shockwave" aria-hidden="true"></span>
            <span class="cromo-shockwave cromo-shockwave-2" aria-hidden="true"></span>
            <div class="cromo-confetti-layer" aria-hidden="true"></div>

            <div class="cromo-reveal-rig" data-cromo-rig>
                <div class="cromo-tilt" data-cromo-tilt>
                    <div class="cromo-lift" data-cromo-lift>
                        <div class="cromo-flipper" data-cromo-flipper>
                            {{-- Cara A: estilo propio por nivel (Debutante / Suplente / Titular / Crack / Leyenda) --}}
                            <div class="cromo-face cromo-front" data-level-tier="{{ $nivel['slug'] }}" data-cromo-front>
                                <span class="cromo-sheen player-card-sheen" aria-hidden="true"></span>
                                <span class="cromo-flash" aria-hidden="true"></span>

                                <div class="cromo-inner">
                                    {{-- Banda superior del nivel (entra al final de la presentación) --}}
                                    <div class="cromo-header" data-cromo-level-banner>
                                        <span class="cromo-level" data-level="{{ $nivel['slug'] }}">
                                            <i class="fa-solid {{ $nivel['icono'] }}" aria-hidden="true"></i>
                                            <span><span class="sr-only">Nivel: </span>{{ $nivel['nombre'] }}</span>
                                        </span>
                                        <span class="cromo-edition score">{{ $altaAnio }}</span>
                                    </div>

                                    {{-- Cuerpo visual del cromo: trama geométrica plana por nivel, retrato y puntos --}}
                                    <div class="cromo-visual cromo-corners">
                                        @if ($nivel['slug'] === 'titular')
                                            <svg class="cromo-pattern" viewBox="0 0 280 320" preserveAspectRatio="none" aria-hidden="true">
                                                <polygon points="-20,76 300,26 300,66 -20,116" />
                                                <polygon points="-20,148 300,98 300,126 -20,176" />
                                                <polygon points="-20,224 300,174 300,206 -20,256" />
                                            </svg>
                                        @elseif ($nivel['slug'] === 'crack')
                                            <svg class="cromo-pattern" viewBox="0 0 280 320" aria-hidden="true">
                                                <polygon points="36,24 41,38 56,38 44,47 48,61 36,52 24,61 28,47 16,38 31,38" />
                                                <polygon points="244,46 248,57 260,57 250,64 254,75 244,68 234,75 238,64 228,57 240,57" />
                                                <polygon points="44,236 48,247 60,247 50,254 54,265 44,258 34,265 38,254 28,247 40,247" />
                                                <polygon points="236,222 242,238 258,238 245,248 250,264 236,254 222,264 227,248 214,238 230,238" />
                                                <polygon points="140,18 143,27 152,27 145,32 148,41 140,36 132,41 135,32 128,27 137,27" />
                                            </svg>
                                        @elseif ($nivel['slug'] === 'leyenda')
                                            <svg class="cromo-pattern" viewBox="0 0 280 320" aria-hidden="true">
                                                <rect x="14" y="14" width="252" height="292" rx="10" fill="none" stroke="currentColor" stroke-width="1.5" />
                                                <polygon points="140,22 149,38 164,28 158,48 122,48 116,28 131,38" />
                                                <line x1="32" y1="36" x2="104" y2="36" stroke="currentColor" stroke-width="1.5" />
                                                <line x1="176" y1="36" x2="248" y2="36" stroke="currentColor" stroke-width="1.5" />
                                                <polygon points="34,274 44,284 34,294 24,284" />
                                                <polygon points="246,274 256,284 246,294 236,284" />
                                                <line x1="56" y1="284" x2="224" y2="284" stroke="currentColor" stroke-width="1.5" />
                                            </svg>
                                        @endif

                                        @if ($nivel['slug'] === 'leyenda')
                                            <span class="cromo-crown-crest" aria-hidden="true">
                                                <i class="fa-solid fa-crown"></i>
                                            </span>
                                        @endif

                                        <div class="cromo-avatar-frame">
                                            <x-avatar :user="$user" size="size-28" class="cromo-avatar" />
                                        </div>

                                        <div class="cromo-rating-row" title="{{ $reputacion->puntos }} {{ $reputacion->puntos === 1 ? 'punto' : 'puntos' }} · nivel {{ $nivel['nombre'] }}">
                                            <x-count-up :value="$reputacion->puntos" class="cromo-points score" />
                                            <span class="cromo-pts-word">{{ $reputacion->puntos === 1 ? 'punto' : 'puntos' }}</span>
                                        </div>

                                        @if ($chapitas !== [])
                                            <ul class="cromo-chapitas" aria-label="Chapitas">
                                                @foreach ($chapitas as $chapita)
                                                    <li class="cromo-chapita" data-chapita="{{ $chapita['slug'] }}" title="{{ $chapita['titulo'] }}">
                                                        <i class="fa-solid {{ $chapita['icono'] }}" aria-hidden="true"></i>
                                                        <span>{{ $chapita['nombre'] }}</span>
                                                        <span class="sr-only">: {{ $chapita['titulo'] }}</span>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </div>

                                    <div class="cromo-strip">
                                        <span>Miembro desde {{ $user->registration_date?->translatedFormat('F \d\e Y') }}</span>
                                        <span class="score" aria-label="{{ $medallasOk }} de {{ count($medallas) }} medallas">{{ $medallasOk }}/{{ count($medallas) }}</span>
                                    </div>
                                </div>
                            </div>

                            {{-- Cara B: reverso de cartulina con las estadísticas reales --}}
                            <div class="cromo-face cromo-back" data-level-tier="{{ $nivel['slug'] }}" data-cromo-back aria-hidden="true">
                                <span class="cromo-sheen player-card-sheen" aria-hidden="true"></span>
                                <div class="cromo-back-inner">
                                    <div>
                                        <div class="back-title">
                                            <span class="display back-title-label">Reverso del cromo</span>
                                            <span class="score back-title-year">{{ $altaAnio }}</span>
                                        </div>

                                        <dl class="player-card-stats">
                                            <div>
                                                <dt>{{ $postsCount === 1 ? 'post' : 'posts' }}</dt>
                                                <dd class="score"><x-count-up :value="$postsCount" /></dd>
                                            </div>
                                            <div>
                                                <dt>{{ $reputacion->comentarios === 1 ? 'comentario' : 'comentarios' }}</dt>
                                                <dd class="score"><x-count-up :value="$reputacion->comentarios" /></dd>
                                            </div>
                                            <div title="Votos que ha dado a posts y comentarios de otros (y propios)">
                                                <dt>{{ (int) $user->votes_given === 1 ? 'voto dado' : 'votos dados' }}</dt>
                                                <dd class="score"><x-count-up :value="(int) $user->votes_given" /></dd>
                                            </div>
                                        </dl>

                                        <div class="back-meta-summary">
                                            <p>
                                                <span>Medallas pegadas</span>
                                                <strong class="score">{{ $medallasOk }} / {{ count($medallas) }}</strong>
                                            </p>
                                            <p>
                                                <span>Podios de temporada</span>
                                                <strong class="score">{{ $trofeos->count() }}</strong>
                                            </p>
                                            <p>
                                                <span>Días activos (26 sem.)</span>
                                                <strong class="score">{{ $actividad->diasActivos() }}</strong>
                                            </p>
                                        </div>
                                    </div>

                                    <p class="back-stamp">Súbelo · Álbum de barrio</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Seguir y contadores (Livewire aislado: no resetea el álbum ni gira el cromo) --}}
        <div class="album-follow-slot">
            <livewire:follow-button :user="$user" :following="(bool) $user->viewer_follows"
                :followers="$user->followers_count" :following-count="$user->following_count" :can-follow="$canFollow" />
        </div>

        {{-- Controles propios del cromo y acceso a mensaje directo / bloqueo --}}
        <div class="cover-actions">
            @if (! $targetIsBanned && (! Auth::check() || Auth::id() !== $user->id))
                <livewire:start-conversation-button :target-user-id="$user->id"
                    :target-username="$user->username" variant="profile"
                    :key="'msg-profile-'.$user->id" />
            @endif
            @if (! $targetIsBanned && Auth::check() && Auth::id() !== $user->id)
                <livewire:block-user-button :target-user-id="$user->id"
                    :target-username="$user->username" :blocked="$viewerHasBlocked"
                    :key="'block-profile-'.$user->id" />
            @endif
            <button type="button" class="album-action-btn" data-cromo-flip-btn aria-pressed="false">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i>
                <span>Girar cromo</span>
            </button>
            <button type="button" class="album-action-btn" data-cromo-replay-btn>
                <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
                <span>Ver presentación</span>
            </button>
        </div>

        @can('viewHistory', [App\Models\Sanction::class, $user])
            <div class="album-mod">
                <span>Moderación:</span>
                <livewire:user-sanctions :user-id="$user->id" :target="$user" />
            </div>
        @endcan
    </div>

    <div class="page-folio">
        <span class="page-num score">Pág. 01</span>
        <span class="page-hint">Toca el cromo para ver el reverso</span>
    </div>
</header>
