@auth
    @if (Auth::id() !== $targetUserId)
        @if ($blocked)
            <button type="button" wire:key="profile-unblock-{{ $targetUserId }}" wire:click="toggle" wire:loading.attr="disabled"
                class="album-action-btn" aria-pressed="true"
                title="Desbloquear a {{ $targetUsername }}">
                <i class="fa-solid fa-unlock" aria-hidden="true"></i>
                <span>Desbloquear</span>
            </button>
        @else
            <button type="button" wire:key="profile-block-{{ $targetUserId }}" wire:click="toggle" wire:loading.attr="disabled"
                wire:confirm="¿Bloquear a {{ $targetUsername }}? Dejaréis de poder enviaros mensajes nuevos."
                class="album-action-btn" aria-pressed="false"
                title="Bloquear mensajes de {{ $targetUsername }}">
                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                <span>Bloquear</span>
            </button>
        @endif
    @endif
@endauth
