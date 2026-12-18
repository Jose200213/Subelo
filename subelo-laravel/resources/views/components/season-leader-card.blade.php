@props(['user', 'temporada', 'dias'])

{{-- Ficha estilo cromo del líder de la temporada actual, sobre el lado derecho del campo de fútbol
     de la portada para visitantes. Recibe datos ya cargados por HomeController (sin consultas).
     Solo muestra el username público, nunca el nombre real. Estilos: .pitch-leader* en app.css --}}
@php
    $nivel = App\Support\Reputacion::nivelPara((int) $user->puntos_globales);
    $puntos = (int) $user->puntos;
    $etiquetaDias = $dias <= 1 ? 'Último día' : "Quedan {$dias} días";
@endphp

<article {{ $attributes->merge(['class' => 'pitch-leader-card']) }}
    aria-label="Líder actual de la {{ $temporada->nombre() }}">
    <div class="pitch-leader-top">
        <span class="pitch-leader-kicker">
            <i class="fa-solid fa-crown" aria-hidden="true"></i>
            <span>Líder · {{ $temporada->nombre() }}</span>
        </span>
        <span class="pitch-leader-days">{{ $etiquetaDias }}</span>
    </div>

    <div class="pitch-leader-body">
        <a href="{{ route('users.show', $user->username) }}" class="pitch-leader-profile">
            <x-avatar :user="$user" size="size-12" class="shrink-0 ring-2 ring-line" />
            <span class="min-w-0">
                <span class="pitch-leader-username display block truncate">{{ $user->username }}</span>
                <span class="mt-1 inline-flex">
                    <x-level-badge :nivel="$nivel" />
                </span>
            </span>
        </a>
    </div>

    <div class="pitch-leader-foot">
        <p class="pitch-leader-points">
            <span class="score pitch-leader-digits">{{ $puntos }}</span>
            <span>{{ $puntos === 1 ? 'punto este mes' : 'puntos este mes' }}</span>
        </p>

        <a href="{{ route('ranking') }}" class="pitch-leader-link">
            <span>Ver ranking</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
        </a>
    </div>
</article>
