@php
    $vecinos = $count === 1 ? '1 persona estuvo allí' : "{$count} personas estuvieron allí";
    $faltan = max(0, App\Models\Post::CONFIRMATIONS_TO_VERIFY - $count);
    // Una mano levantada («yo estuve»): la chincheta de mapa se reserva para ciudades y lugares
    $icono = $confirmed ? 'fa-circle-check' : 'fa-hand';
@endphp

{{-- «Estuve allí»: botón compacto (icono + contador; el texto largo va en el tooltip).
     Con tres confirmaciones la crónica es «Resultado verificado». No da puntos de reputación. --}}
<div class="inline-flex">
    @auth
        @if ($isAuthor)
            {{-- El autor no se confirma a sí mismo: ve cuántos lo han hecho --}}
            <p class="presence-btn is-static"
                title="{{ $count === 0 ? 'Nadie ha confirmado aún' : $vecinos }} ({{ $faltan > 0 ? 'con '.App\Models\Post::CONFIRMATIONS_TO_VERIFY.' confirmaciones será Resultado verificado' : 'Resultado verificado' }})">
                <i class="fa-solid {{ $count >= App\Models\Post::CONFIRMATIONS_TO_VERIFY ? 'fa-circle-check' : 'fa-hand' }}" aria-hidden="true"></i>
                <span class="presence-count">{{ $count }}</span>
                <span class="sr-only">{{ $count === 0 ? 'Nadie ha confirmado aún' : $vecinos }}</span>
            </p>
        @elsecan('create', [App\Models\PostConfirmation::class, App\Models\Post::make(['user_id' => $authorId])])
            <button type="button" class="presence-btn" wire:click="toggle" wire:loading.attr="disabled"
                aria-pressed="{{ $confirmed ? 'true' : 'false' }}"
                title="{{ $confirmed ? 'Quitar mi confirmación' : 'Confirma que viste este partido' }}"
                aria-label="{{ $confirmed ? 'Quitar «Estuve allí»' : 'Estuve allí' }} ({{ $vecinos }})">
                <i class="fa-solid {{ $icono }}" aria-hidden="true"></i>
                <span class="presence-count">{{ $count }}</span>
            </button>
        @else
            {{-- Suspendido: conserva su estado e icono, pero no puede cambiarlo (el servidor también lo impide) --}}
            <button type="button" class="presence-btn" disabled aria-pressed="{{ $confirmed ? 'true' : 'false' }}"
                title="Tu cuenta está suspendida"
                aria-label="No puedes confirmar «Estuve allí»: tu cuenta está suspendida ({{ $vecinos }})">
                <i class="fa-solid {{ $icono }}" aria-hidden="true"></i>
                <span class="presence-count">{{ $count }}</span>
            </button>
        @endif
    @else
        <a href="{{ route('login') }}" class="presence-btn" title="Confirma que viste este partido"
            aria-label="Inicia sesión para marcar «Estuve allí» ({{ $vecinos }})">
            <i class="fa-solid fa-hand" aria-hidden="true"></i>
            <span class="presence-count">{{ $count }}</span>
        </a>
    @endauth
</div>
