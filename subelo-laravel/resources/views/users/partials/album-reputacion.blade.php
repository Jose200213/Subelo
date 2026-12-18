{{-- Página 03 del álbum: reputación, barra de progreso y escalera de niveles --}}
<section id="reputacion" class="book-page book-page-left scroll-mt-24" aria-labelledby="reputacion-titulo">
    <div class="page-running-head medals-title-row">
        <h2 id="reputacion-titulo" class="display">Reputación</h2>
        <span class="medals-count tabular-nums">
            @if ($siguiente)
                {{ $reputacion->progreso() }}&nbsp;% hacia {{ $siguiente['nombre'] }}
            @else
                Nivel máximo
            @endif
        </span>
    </div>

    <div class="page-rep-main">
        <div class="rep-hero-row">
            <span class="rep-level-emblem" data-level-tier="{{ $nivel['slug'] }}" aria-hidden="true">
                <i class="fa-solid {{ $nivel['icono'] }}"></i>
            </span>
            <div class="min-w-0">
                <p class="page-kicker">Nivel actual</p>
                <p class="display rep-level-name">{{ $nivel['nombre'] }}</p>
            </div>
        </div>

        <div class="rep-progress-block">
            <div class="level-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"
                aria-valuenow="{{ $reputacion->progreso() }}"
                @if ($siguiente)
                    aria-label="Progreso hasta el nivel {{ $siguiente['nombre'] }}"
                    aria-valuetext="{{ $reputacion->puntos }} de {{ $siguiente['minimo'] }} puntos"
                @else
                    aria-label="Progreso de nivel" aria-valuetext="Nivel máximo"
                @endif>
                <div class="level-progress-fill" style="width: {{ $reputacion->progreso() }}%"></div>
            </div>

            <p class="rep-progress-note">
                @if ($siguiente)
                    {{ $reputacion->puntosParaSiguiente() === 1 ? 'Falta 1 punto' : 'Faltan '.$reputacion->puntosParaSiguiente().' puntos' }}
                    para el nivel <strong class="font-semibold text-ink">{{ $siguiente['nombre'] }}</strong>.
                @else
                    Ha llegado al nivel más alto.
                @endif
                Cada voto de otra persona en un post o en un comentario suma un punto.
            </p>
        </div>

        {{-- Escalera completa de los 5 niveles --}}
        <ol class="level-steps" aria-label="Escalera de niveles">
            @foreach (App\Support\Reputacion::NIVELES as $paso)
                @php
                    $alcanzado = $reputacion->puntos >= $paso['minimo'];
                @endphp
                <li @class(['level-step', 'is-reached' => $alcanzado, 'is-current' => $paso['slug'] === $nivel['slug']])>
                    <span class="level-step-icon" aria-hidden="true"><i class="fa-solid {{ $paso['icono'] }}"></i></span>
                    <span>{{ $paso['nombre'] }}<span class="sr-only">{{ $alcanzado ? ' (alcanzado)' : ' (por alcanzar)' }}</span></span>
                    <small>{{ $paso['minimo'] }} pts</small>
                </li>
            @endforeach
        </ol>

        <p class="rep-album-tip">
            Cada nivel desbloquea un acabado distinto para el cromo de la primera página.
        </p>
    </div>

    <div class="page-folio">
        <span class="page-num score">Pág. 03</span>
        <span>Escalera de Súbelo</span>
    </div>

    {{-- Esquina inferior izquierda clicable para volver a la doble página 1 --}}
    <button type="button" class="page-corner-btn is-prev" data-album-prev
        aria-label="Volver a las páginas 1 y 2" title="Página anterior (1–2)">
        <span class="page-corner-fold" aria-hidden="true"></span>
        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
    </button>
</section>
