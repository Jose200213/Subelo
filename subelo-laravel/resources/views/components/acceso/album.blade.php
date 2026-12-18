@props(['modo' => 'sencillo', 'usuario' => '', 'entrada' => true])

{{-- Página del álbum de las pantallas de acceso. Decorativa (aria-hidden, nada se enfoca): el
     formulario de la izquierda es lo importante. Los demás cromos son ficticios y fijos
     (App\Support\AlbumAcceso, sin consultas); el tuyo solo lleva tu nombre de usuario, nunca el
     nombre real. Modos: login (tu cromo boca abajo), register (tu cromo en vivo, protagonista)
     y sencillo (recuperar contraseña, 2FA…: solo el dorso, sin álbum alrededor).
     Estilos: .acceso-album* en app.css; movimiento y respuesta al formulario: resources/js/acceso.js --}}
@php
    use App\Support\AlbumAcceso;
    use App\Support\Temporada;

    $cromos = $modo === 'sencillo' ? [] : AlbumAcceso::cromos();
    $nivel = AlbumAcceso::nivelInicial();
    $nombre = trim((string) $usuario);
    preg_match('/[A-Za-z0-9]/', $nombre, $letra);
    $inicial = strtoupper($letra[0] ?? '?');
    $edicion = Temporada::actual()->año;
    $frases = [
        'login' => 'Tu cromo sigue en su sitio.',
        'register' => 'Hay un hueco con tu nombre.',
    ];
@endphp

<aside class="acceso-album-col" aria-hidden="true">
    <div class="acceso-album" data-acceso-album data-modo="{{ $modo }}" @if ($entrada) data-entrada @endif>
        <x-acceso.simbolo />

        {{-- Papel del álbum: la «S!» de la marca en marca de agua, que se desliza muy despacio --}}
        <svg class="acceso-papel" focusable="false">
            <defs>
                <pattern id="acceso-papel-trama" width="72" height="72" patternUnits="userSpaceOnUse">
                    <use href="#acceso-marca" x="4" y="4" width="26" height="26" transform="rotate(-12 17 17)" />
                    <use href="#acceso-marca" x="40" y="40" width="26" height="26" transform="rotate(-12 53 53)" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#acceso-papel-trama)" />
        </svg>

        @if ($modo !== 'sencillo')
            <p class="acceso-album-temporada">{{ AlbumAcceso::temporada() }}</p>
        @endif

        <div class="acceso-album-escena">
            <div class="acceso-album-rejilla">
                @foreach ($cromos as $i => $cromo)
                    {{-- --c4/--c6: columna en la rejilla de 4 y en la de 6; data-ancho: solo en la de 6 --}}
                    <div @class(['acceso-hueco', 'acceso-hueco-vacio' => ! $cromo['usuario']])
                        style="--c4: {{ $cromo['columna'] }}; --c6: {{ $cromo['columnaAncha'] }}; --f: {{ $cromo['fila'] }}; --d: {{ $cromo['retraso'] }}ms; @if ($cromo['movil']) --movil: {{ $cromo['movil'] }}; @endif"
                        @if ($cromo['movil']) data-movil @endif @if ($cromo['ancho']) data-ancho @endif>
                        @if ($cromo['usuario'])
                            <div class="acceso-mini" data-nivel="{{ $cromo['nivel'] }}"
                                style="--r: {{ $cromo['giro'] }}deg; --z: {{ 5 + ($i % 3) * 4 }};">
                                <span class="acceso-mini-banda">{{ $cromo['nombreNivel'] }}</span>
                                <span class="acceso-mini-retrato">
                                    <span class="acceso-mini-inicial cat cat-{{ $cromo['deporte'] }}">{{ $cromo['inicial'] }}</span>
                                </span>
                                <span class="acceso-mini-pie">
                                    <span class="acceso-mini-nombre">{{ $cromo['usuario'] }}</span>
                                    <span class="acceso-mini-deporte">{{ $cromo['nombreDeporte'] }}</span>
                                </span>
                            </div>
                        @else
                            <svg viewBox="0 0 64 64" focusable="false"><use href="#acceso-marca" /></svg>
                        @endif
                    </div>
                @endforeach

                {{-- Tu hueco. data-cara: frente/dorso; acceso.js añade data-vivo, data-listo y data-enviando --}}
                <div class="acceso-hueco acceso-hueco-tuyo" data-acceso-tuyo
                    data-cara="{{ $modo === 'register' ? 'frente' : 'dorso' }}">
                    <div class="acceso-cromo">
                        <div class="acceso-cromo-giro" data-acceso-giro>
                            <div class="acceso-cromo-alza">
                                <div class="acceso-cromo-volteo">
                                    @if ($modo === 'register')
                                        <div class="acceso-cromo-cara acceso-cromo-frente">
                                            <span class="acceso-cromo-banda">
                                                <span><i class="fa-solid {{ $nivel['icono'] }}"></i>{{ $nivel['nombre'] }}</span>
                                                <span class="acceso-cromo-edicion">{{ $edicion }}</span>
                                            </span>
                                            <span class="acceso-cromo-retrato">
                                                <span class="acceso-cromo-inicial" data-acceso-inicial>{{ $inicial }}</span>
                                            </span>
                                            <span class="acceso-cromo-pie">
                                                <span @class(['acceso-cromo-nombre', 'is-vacio' => $nombre === ''])
                                                    data-acceso-nombre style="--largo: {{ max(mb_strlen($nombre), 1) }}">{{ $nombre !== '' ? $nombre : 'tu_usuario' }}</span>
                                                <span class="acceso-cromo-puntos"><span class="score">0</span> puntos</span>
                                            </span>
                                            <ol class="acceso-cromo-progreso" data-acceso-progreso>
                                                @foreach (['name', 'username', 'email', 'password', 'password_confirmation'] as $campo)
                                                    <li data-campo="{{ $campo }}"></li>
                                                @endforeach
                                            </ol>
                                        </div>
                                    @elseif ($modo === 'login')
                                        {{-- La cara que aparece al darle la vuelta al enviar: neutra (aún no se sabe
                                             si los datos son buenos; si no, la página vuelve con el dorso) --}}
                                        <div class="acceso-cromo-cara acceso-cromo-frente acceso-cromo-dentro">
                                            <span class="acceso-cromo-banda">
                                                <span><i class="fa-solid fa-person-running"></i>De vuelta</span>
                                                <span class="acceso-cromo-edicion">{{ $edicion }}</span>
                                            </span>
                                            <span class="acceso-cromo-retrato">
                                                <span class="acceso-cromo-inicial"><i class="fa-solid fa-right-to-bracket"></i></span>
                                            </span>
                                            <span class="acceso-cromo-pie">
                                                <span class="acceso-cromo-nombre" style="--largo: 9">Entrando…</span>
                                                <span class="acceso-cromo-puntos">Un momento</span>
                                            </span>
                                        </div>
                                    @endif

                                    <div class="acceso-cromo-cara acceso-cromo-dorso">
                                        <svg class="acceso-cromo-trama" focusable="false">
                                            <defs>
                                                <pattern id="acceso-dorso-trama" width="30" height="30" patternUnits="userSpaceOnUse" patternTransform="rotate(-14)">
                                                    <use href="#acceso-marca" x="5" y="5" width="18" height="18" />
                                                </pattern>
                                            </defs>
                                            <rect width="100%" height="100%" fill="url(#acceso-dorso-trama)" />
                                        </svg>
                                        <svg class="acceso-cromo-marca" viewBox="0 0 64 64" focusable="false"><use href="#acceso-marca" /></svg>
                                        <span class="acceso-cromo-palabra">Súbelo</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($modo === 'register')
                        <span class="acceso-sello"><i class="fa-solid fa-check"></i></span>
                    @endif
                </div>
            </div>
        </div>

        @isset($frases[$modo])
            <p class="acceso-album-frase">
                <span class="acceso-album-frase-base">{{ $frases[$modo] }}</span>
                @if ($modo === 'register')
                    <span class="acceso-album-frase-listo">Listo para pegarlo.</span>
                @endif
            </p>
        @endisset
    </div>
</aside>
