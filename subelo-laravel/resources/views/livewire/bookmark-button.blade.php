@php
    $icono = $bookmarked ? 'fa-solid' : 'fa-regular';
@endphp

{{-- Guardar un post (solo icono, con title y aria-label). $bookmarked llega cargado desde Post::forCards():
     aquí no se consulta la base de datos. Al guardar o quitar emite `bookmark-changed` (interacciones.js). --}}
<div class="inline-flex" x-data x-on:bookmark-changed="bookmarkChanged($el, $event.detail.saved)"
    @auth data-saved-url="{{ route('bookmarks.index') }}" @endauth>
    @auth
        @can('create', App\Models\Bookmark::class)
            <button type="button" class="bookmark-btn" wire:click="toggle" wire:loading.attr="disabled"
                aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                title="{{ $bookmarked ? 'Quitar de guardados' : 'Guardar para después' }}"
                aria-label="{{ $bookmarked ? 'Quitar de guardados' : 'Guardar' }}: {{ $title }}">
                <i class="{{ $icono }} fa-bookmark" aria-hidden="true"></i>
            </button>
        @else
            {{-- Suspendido: ve si lo tiene guardado, pero no puede cambiarlo (el servidor también lo impide) --}}
            <button type="button" class="bookmark-btn" disabled aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                title="Tu cuenta está suspendida" aria-label="No puedes guardar posts: tu cuenta está suspendida">
                <i class="{{ $icono }} fa-bookmark" aria-hidden="true"></i>
            </button>
        @endcan
    @else
        {{-- Visitante: guardar lleva al login --}}
        <a href="{{ route('login') }}" class="bookmark-btn" title="Inicia sesión para guardar"
            aria-label="Inicia sesión para guardar: {{ $title }}">
            <i class="fa-regular fa-bookmark" aria-hidden="true"></i>
        </a>
    @endauth
</div>
