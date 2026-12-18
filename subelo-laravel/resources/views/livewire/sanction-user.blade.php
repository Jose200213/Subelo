<div class="inline-flex">
    <button type="button" wire:click="$set('sanctioning', true)" wire:loading.attr="disabled" title="Sancionar"
        aria-label="Sancionar a {{ $username }}" class="icon-btn icon-btn-warn">
        <i class="fa-solid fa-gavel" aria-hidden="true"></i>
    </button>

    <x-dialog-modal wire:model="sanctioning" maxWidth="lg">
        <x-slot name="title">Sancionar a {{ $username }}</x-slot>

        <x-slot name="content">
            <x-sanction-fields model="form" :type="$form->type" :uid="'sancion-'.$userId" />
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('sanctioning', false)">{{ __('Cancelar') }}</x-secondary-button>
            <button type="button" class="btn btn-warn" wire:click="sanction" wire:loading.attr="disabled">
                Aplicar sanción
            </button>
        </x-slot>
    </x-dialog-modal>
</div>
