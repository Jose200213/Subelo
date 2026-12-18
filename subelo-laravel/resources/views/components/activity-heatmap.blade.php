@props(['actividad', 'username'])

{{-- Mapa de actividad del perfil (posts + comentarios por día, últimas 26 semanas).
     $actividad es un App\Support\Actividad ya calculado: aquí no se consulta la base de datos.
     No depende solo del color: resumen en texto, `title` en cada día y leyenda. --}}
@php
    $semanas = $actividad->semanas();
    $mejor = $actividad->mejorDia();
@endphp

<section {{ $attributes->merge(['class' => 'album-section']) }} aria-labelledby="actividad-titulo">
    <div class="album-section-head">
        <h2 id="actividad-titulo" class="display text-ink">Actividad</h2>
        <span class="album-section-meta tabular-nums">
            @if ($actividad->total() > 0)
                {{ $actividad->diasActivos() === 1 ? '1 día activo' : $actividad->diasActivos().' días activos' }}
            @else
                Últimas 26 semanas
            @endif
        </span>
    </div>

    <p class="mt-3 text-muted" data-actividad-total="{{ $actividad->total() }}">
        <strong class="font-semibold text-ink">{{ $actividad->resumen() }}</strong>@if ($mejor),
            en {{ $actividad->diasActivos() === 1 ? '1 día' : $actividad->diasActivos().' días' }}.
            Su mejor día, el {{ $mejor['fecha']->translatedFormat('j \d\e F') }}:
            {{ mb_strtolower(App\Support\Actividad::contribuciones($mejor['total'])) }}.
        @else.
            Aquí aparecerán sus posts y comentarios, día a día.
        @endif
    </p>

    {{-- En pantallas estrechas el mapa se desplaza dentro de su bloque (nunca la página)
         y arranca por el final, que es lo más reciente; en escritorio queda centrado --}}
    <div @class(['heatmap-scroll mt-4', 'is-empty' => $actividad->total() === 0]) tabindex="0" role="group"
        aria-label="Mapa de actividad de {{ $username }}, desplazable en horizontal">
        <div class="heatmap" role="img" aria-label="{{ $actividad->resumen() }}">
            {{-- Meses, alineados con su primera semana --}}
            <div class="heatmap-months" aria-hidden="true">
                @foreach ($actividad->meses() as $columna => $mes)
                    <span style="grid-column: {{ $columna }}">{{ $mes }}</span>
                @endforeach
            </div>

            <div class="heatmap-days" aria-hidden="true">
                <span>L</span><span></span><span>X</span><span></span><span>V</span><span></span><span></span>
            </div>

            <div class="heatmap-grid">
                @foreach ($semanas as $col => $semana)
                    @foreach ($semana as $row => $dia)
                        @if ($dia)
                            <span class="heat heat-{{ $dia['nivel'] }}" title="{{ $dia['titulo'] }}"
                                data-fecha="{{ $dia['fecha']->toDateString() }}" data-total="{{ $dia['total'] }}"
                                style="--d: {{ $col * 12 + $row * 16 }}ms"></span>
                        @else
                            <span class="heat-empty"></span>
                        @endif
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>

    <p class="heatmap-legend mt-3 flex items-center gap-1.5 text-xs text-muted">
        <span class="me-1">Menos</span>
        @foreach (array_keys(App\Support\Actividad::NIVELES) as $nivel)
            <span class="heat heat-{{ $nivel }}" aria-hidden="true"></span>
        @endforeach
        <span class="ms-1">Más</span>
        <span class="sr-only">: cuanto más oscuro el cuadro, más posts y comentarios ese día.</span>
    </p>
</section>
