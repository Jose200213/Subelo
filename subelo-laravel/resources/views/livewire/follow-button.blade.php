@php
    $seguidores = $followers === 1 ? '1 seguidor' : "{$followers} seguidores";
@endphp

{{-- Seguidores, seguidos y el botón «Seguir / Siguiendo» (sobre el césped del perfil). Al pulsar,
     el componente emite `follow-changed` y sale un aviso con enlace a la pestaña Siguiendo
     (followChanged en resources/js/interacciones.js). --}}
<div class="follow-bar" x-data x-on:follow-changed="followChanged($el, $event.detail.following, $event.detail.username)"
    @auth data-feed-url="{{ route('homepage', ['feed' => 'following']) }}" @endauth>
    <dl class="follow-counts">
        <div>
            <dt>{{ $followers === 1 ? 'seguidor' : 'seguidores' }}</dt>
            <dd class="score" aria-live="polite">{{ $followers }}</dd>
        </div>
        <div>
            <dt>siguiendo</dt>
            <dd class="score">{{ $followingCount }}</dd>
        </div>
    </dl>

    @auth
        @if ($isSelf)
            {{-- En tu propio perfil no hay botón --}}
        @elseif ($following)
            {{-- Dejar de seguir siempre se puede (FollowPolicy::delete) --}}
            <button type="button" class="follow-btn" wire:click="toggle" wire:loading.attr="disabled" aria-pressed="true"
                title="Dejar de seguir a {{ $username }}" aria-label="Siguiendo a {{ $username }}. Pulsa para dejar de seguir ({{ $seguidores }})">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span>Siguiendo</span>
            </button>
        @elseif ($canFollow)
            <button type="button" class="follow-btn" wire:click="toggle" wire:loading.attr="disabled" aria-pressed="false"
                title="Sus crónicas saldrán en tu pestaña Siguiendo" aria-label="Seguir a {{ $username }} ({{ $seguidores }})">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Seguir</span>
            </button>
        @else
            {{-- Suspendido (o una cuenta que no se puede seguir): el servidor también lo impide --}}
            <button type="button" class="follow-btn" disabled aria-pressed="false"
                title="Ahora no puedes seguir a esta cuenta" aria-label="Ahora no puedes seguir a {{ $username }}">
                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                <span>Seguir</span>
            </button>
        @endif
    @else
        <a href="{{ route('login') }}" class="follow-btn" title="Inicia sesión para seguir a {{ $username }}"
            aria-label="Inicia sesión para seguir a {{ $username }}">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            <span>Seguir</span>
        </a>
    @endauth
</div>
