<div class="inline-flex flex-col items-start gap-1">
    @auth
        @if (Auth::id() !== $targetUserId)
            @if ($variant === 'post')
                <button type="button" wire:click="start" wire:loading.attr="disabled"
                    class="msg-post-trigger"
                    title="Enviar mensaje a {{ $targetUsername }} sobre este post"
                    aria-label="Enviar mensaje a {{ $targetUsername }}">
                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                    <span>Mensaje</span>
                </button>
            @else
                <button type="button" wire:click="start" wire:loading.attr="disabled"
                    class="album-action-btn"
                    title="Enviar mensaje a {{ $targetUsername }}"
                    aria-label="Enviar mensaje a {{ $targetUsername }}">
                    <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                    <span>Enviar mensaje</span>
                </button>
            @endif
        @endif
    @else
        @if ($variant === 'post')
            <a href="{{ route('login') }}" class="msg-post-trigger"
                title="Inicia sesión para enviar un mensaje a {{ $targetUsername }}"
                aria-label="Inicia sesión para enviar un mensaje a {{ $targetUsername }}">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <span>Mensaje</span>
            </a>
        @else
            <a href="{{ route('login') }}" class="album-action-btn"
                title="Inicia sesión para enviar un mensaje a {{ $targetUsername }}"
                aria-label="Inicia sesión para enviar un mensaje a {{ $targetUsername }}">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <span>Enviar mensaje</span>
            </a>
        @endif
    @endauth

    @if ($errorNotice)
        <p class="text-xs text-danger-text" role="alert">{{ $errorNotice }}</p>
    @endif
</div>
