<div class="mt-2">
    @if ($appeal)
        {{-- Ya apelada: una sola apelación por sanción --}}
        <p class="flex items-start gap-2" data-appeal-status="{{ $appeal->status }}">
            <i class="fa-solid fa-scale-balanced mt-1" aria-hidden="true"></i>
            <span>
                @if ($appeal->isPending())
                    <strong>Apelación enviada {{ $appeal->created_at->diffForHumans() }}.</strong>
                    El equipo de moderación la está revisando; te avisaremos con una notificación.
                @elseif ($appeal->status === 'ACCEPTED')
                    {{-- Aceptarla levanta la suspensión, así que este aviso no debería seguir: por si acaso --}}
                    <strong>Tu apelación fue aceptada.</strong>
                    Tu suspensión queda levantada; si todavía ves este aviso, recarga la página.
                @else
                    <strong>Tu apelación fue rechazada.</strong>
                    La suspensión sigue en vigor y no se puede apelar otra vez.
                @endif
                @if (! $appeal->isPending() && $appeal->resolution_note)
                    Nota del equipo: «{{ $appeal->resolution_note }}»
                @endif
            </span>
        </p>
    @else
        <button type="button" class="btn btn-secondary btn-sm" wire:click="$set('appealing', true)" wire:loading.attr="disabled">
            <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
            Apelar la suspensión
        </button>
    @endif

    <x-dialog-modal wire:model="appealing" maxWidth="lg">
        <x-slot name="title">Apelar la suspensión</x-slot>

        <x-slot name="content">
            <p class="text-muted">
                Explica por qué crees que la suspensión no es justa. La revisará una persona del equipo
                distinta de quien te sancionó. Solo puedes apelar una vez.
            </p>
            <div>
                <x-label for="appeal-message-{{ $sanctionId }}" value="Tu mensaje" />
                <textarea id="appeal-message-{{ $sanctionId }}" wire:model="message" rows="5"
                    minlength="{{ App\Models\Appeal::MESSAGE_MIN }}" maxlength="{{ App\Models\Appeal::MESSAGE_MAX }}"
                    aria-describedby="appeal-help-{{ $sanctionId }}" class="mt-1 w-full"
                    placeholder="Por ejemplo: el comentario era una cita de otro usuario, no un insulto mío"></textarea>
                <p id="appeal-help-{{ $sanctionId }}" class="mt-1 text-sm text-muted">
                    Entre {{ App\Models\Appeal::MESSAGE_MIN }} y {{ App\Models\Appeal::MESSAGE_MAX }} caracteres.
                </p>
                <x-input-error for="message" class="mt-1" />
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('appealing', false)">
                {{ __('Cancelar') }}
            </x-secondary-button>
            <button type="button" class="btn btn-neutral" wire:click="submit" wire:loading.attr="disabled">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                Enviar apelación
            </button>
        </x-slot>
    </x-dialog-modal>
</div>
