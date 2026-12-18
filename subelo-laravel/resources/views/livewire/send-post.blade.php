<div>
    @once
        @vite(['resources/js/easymde.js'])
    @endonce

    {{-- Una sola comprobación de sanciones: sirve para el botón y para el ayudante del formulario --}}
    @php($puedePublicar = auth()->user()?->can('create', App\Models\Post::class) ?? false)

    @guest
        {{-- Visitante: puede leer la portada; para publicar tiene que iniciar sesión --}}
        <a href="{{ route('login') }}" class="btn btn-primary w-full !min-h-12 text-base">
            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
            {{ __('Inicia sesión para publicar') }}
        </a>
    @elseif ($puedePublicar)
        {{-- data-new-post: el atajo «N» pulsa este botón (resources/js/atajos.js) --}}
        <x-button type="button" wire:click="$set('sendingPost', true)" wire:loading.attr="disabled" data-new-post
            class="w-full !min-h-12 text-base">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            {{ __('Crear post') }}
        </x-button>
    @else
        {{-- Suspendido: el botón se ve, pero desactivado (el servidor también lo impide) --}}
        <x-button type="button" disabled class="w-full !min-h-12 text-base" title="Tu cuenta está suspendida">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
            {{ __('Crear post') }}
        </x-button>
        <p class="mt-2 text-sm text-muted">No puedes publicar mientras tu cuenta esté suspendida.</p>
    @endguest

    <x-dialog-modal wire:model="sendingPost">
        <x-slot name="title">
            {{ __('Crear post') }}
        </x-slot>

        <x-slot name="content">
            <form wire:submit.prevent="sendPost" id="postForm" class="space-y-4">
                <x-post-form-fields :categories="$categories" :provincias="$provincias" :ayudante="$puedePublicar" />
                <x-poll-form-fields :poll="$poll" />
            </form>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('sendingPost', false)" type="button">
                {{ __('Cancelar') }}
            </x-secondary-button>
            <x-button type="submit" form="postForm" wire:loading.attr="disabled" wire:target="sendPost">
                <span wire:loading.remove wire:target="sendPost">{{ __('Enviar') }}</span>
                <span wire:loading wire:target="sendPost">Publicando…</span>
            </x-button>
        </x-slot>
    </x-dialog-modal>
</div>
