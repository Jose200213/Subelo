@props(['aviso'])

{{-- Felicitación por subir de nivel (notificación LevelUp sin leer; ya se ha marcado leída). Sale
     una vez en el Inicio. Confeti ligero al aparecer (window.confetti, resources/js/interacciones.js),
     que no se lanza con movimiento reducido: entonces queda solo la tarjeta. --}}
@php
    $datos = $aviso->data;
    $nivel = collect(App\Support\Reputacion::NIVELES)->firstWhere('slug', $datos['level'] ?? null) ?? App\Support\Reputacion::NIVELES[0];
@endphp

<section {{ $attributes->merge(['class' => 'level-up']) }} role="status" aria-labelledby="level-up-titulo"
    x-data="{ open: true }" x-show="open" x-init="$nextTick(() => window.confetti?.($el))">
    <span class="level-up-icon" aria-hidden="true"><i class="fa-solid {{ $nivel['icono'] }}"></i></span>

    <div class="min-w-0 flex-1">
        <p class="level-up-kicker">Subes de nivel</p>
        <h2 id="level-up-titulo" class="display text-2xl sm:text-3xl text-ink">Ahora eres {{ $nivel['nombre'] }}</h2>
        <p class="mt-1 text-muted">
            Has llegado a {{ (int) ($datos['points'] ?? $nivel['minimo']) }} puntos: cada voto a tus crónicas y comentarios cuenta.
            <a href="{{ route('users.show', auth()->user()->username) }}#reputacion" class="link">Ver tu reputación</a>
        </p>
    </div>

    <button type="button" class="icon-btn shrink-0" x-on:click="open = false" aria-label="Cerrar la felicitación" title="Cerrar">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>
</section>
