@php
    // 'tile' (tarjetas), 'inline' (comentarios) o 'wide' (detalle del post, con la palabra «Súbelo»)
    $shape = match ($variant) {
        'inline' => 'scoreboard scoreboard-inline',
        'wide' => 'scoreboard scoreboard-inline scoreboard-wide',
        default => 'scoreboard',
    };
    $votos = $votesCount === 1 ? '1 voto' : "{$votesCount} votos";
@endphp

{{-- El marcador. $votesCount lo mantiene el componente: aquí no se cuenta nada en la base de datos.
     Al votar, el componente emite `vote-changed` y la cifra sube rodando (bumpScore en app.js). --}}
<div class="inline-flex" x-data x-on:vote-changed="bumpScore($el, $event.detail.up)">
    @auth
        @can('create', App\Models\Vote::class)
            <button type="button" class="{{ $shape }}" wire:click="voteItem" wire:loading.attr="disabled"
                aria-pressed="{{ $hasVoted ? 'true' : 'false' }}" title="{{ $hasVoted ? 'Quitar mi voto' : 'Votar' }}"
                aria-label="{{ $hasVoted ? 'Quitar mi voto' : 'Súbelo: votar' }} ({{ $votos }})">
                <i class="fa-solid fa-caret-up scoreboard-arrow" aria-hidden="true"></i>
                <span class="scoreboard-count">{{ $votesCount }}</span>
                @if ($variant === 'wide')
                    <span class="font-semibold">{{ $hasVoted ? 'Subido' : 'Súbelo' }}</span>
                @endif
            </button>
        @else
            {{-- Suspendido: ve los votos, pero no puede votar (el servidor también lo impide) --}}
            <button type="button" class="{{ $shape }}" disabled title="Tu cuenta está suspendida"
                aria-pressed="{{ $hasVoted ? 'true' : 'false' }}" aria-label="No puedes votar: tu cuenta está suspendida ({{ $votos }})">
                <i class="fa-solid fa-caret-up scoreboard-arrow" aria-hidden="true"></i>
                <span class="scoreboard-count">{{ $votesCount }}</span>
                @if ($variant === 'wide')
                    <span class="font-semibold">{{ $hasVoted ? 'Subido' : 'Súbelo' }}</span>
                @endif
            </button>
        @endcan
    @else
        {{-- Visitante: el voto lleva al login --}}
        <a href="{{ route('login') }}" class="{{ $shape }}" title="Inicia sesión para votar"
            aria-label="Inicia sesión para votar ({{ $votos }})">
            <i class="fa-solid fa-caret-up scoreboard-arrow" aria-hidden="true"></i>
            <span class="scoreboard-count">{{ $votesCount }}</span>
            @if ($variant === 'wide')
                <span class="font-semibold">Súbelo</span>
            @endif
        </a>
    @endauth
</div>
