@php
    $menuClasses = 'flex items-center gap-2.5 w-full min-h-11 sm:min-h-10 px-4 py-2 text-start text-[0.9375rem] text-ink hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-offset-[-2px] cursor-pointer transition-colors duration-150 disabled:text-muted disabled:cursor-not-allowed disabled:hover:bg-transparent';
    $textClasses = 'comment-action';
@endphp

<div class="{{ $variant === 'menu' ? 'block' : 'inline-flex' }}">
    @if ($reported)
        {{-- Ya reportado: no se puede repetir mientras el reporte siga pendiente --}}
        @if ($variant === 'msg')
            <button type="button" disabled title="Ya lo has reportado" aria-label="Ya lo has reportado"
                class="msg-meta-btn !text-warn-text">
                <i class="fa-solid fa-flag" aria-hidden="true"></i>
            </button>
        @elseif ($variant === 'icon')
            <button type="button" disabled title="Ya lo has reportado" aria-label="Ya lo has reportado"
                class="icon-btn !text-warn-text">
                <i class="fa-solid fa-flag" aria-hidden="true"></i>
            </button>
        @else
            <button type="button" disabled class="{{ $variant === 'menu' ? $menuClasses : $textClasses }}">
                <i class="fa-solid fa-flag {{ $variant === 'menu' ? 'w-4' : '' }}" aria-hidden="true"></i>
                Ya lo has reportado
            </button>
        @endif
    @elseif ($variant === 'msg')
        <button type="button" wire:click="$set('reporting', true)" wire:loading.attr="disabled"
            title="Reportar mensaje" aria-label="Reportar mensaje" class="msg-meta-btn">
            <i class="fa-regular fa-flag" aria-hidden="true"></i>
        </button>
    @elseif ($variant === 'icon')
        <button type="button" wire:click="$set('reporting', true)" wire:loading.attr="disabled" title="Reportar"
            aria-label="Reportar" class="icon-btn">
            <i class="fa-solid fa-flag" aria-hidden="true"></i>
        </button>
    @else
        <button type="button" wire:click="$set('reporting', true)" wire:loading.attr="disabled"
            class="{{ $variant === 'menu' ? $menuClasses : $textClasses }}">
            <i class="fa-solid fa-flag {{ $variant === 'menu' ? 'w-4 text-muted' : '' }}" aria-hidden="true"></i>
            Reportar
        </button>
    @endif

    <x-dialog-modal wire:model="reporting" maxWidth="lg">
        <x-slot name="title">
            {{ match ($type) {
                'comment' => '¿Reportar este comentario?',
                'message' => '¿Reportar este mensaje?',
                default => '¿Reportar este post?',
            } }}
        </x-slot>

        <x-slot name="content">
            @if ($type === 'message')
                <p class="notice notice-warn" role="note">
                    <i class="fa-solid fa-shield-halved mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>El equipo de moderación verá este mensaje y los dos anteriores.</span>
                </p>
            @endif
            <p class="text-muted">
                Cuéntale al equipo de moderación qué problema tiene (spam, insultos, contenido falso…).
            </p>
            <div>
                <x-label for="reason-{{ $type }}-{{ $itemId }}" value="Motivo" />
                <textarea id="reason-{{ $type }}-{{ $itemId }}" wire:model="reason" maxlength="255" rows="3"
                    class="mt-1 w-full" placeholder="Por ejemplo: es publicidad y no tiene que ver con el deporte"></textarea>
                <x-input-error for="reason" class="mt-1" />
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('reporting', false)">
                {{ __('Cancelar') }}
            </x-secondary-button>
            <x-button type="button" wire:click="report" wire:loading.attr="disabled">
                <i class="fa-solid fa-flag" aria-hidden="true"></i>
                {{ __('Reportar') }}
            </x-button>
        </x-slot>
    </x-dialog-modal>
</div>
