<div class="inline-flex">
    @if ($variant === 'on-dark')
        {{-- Sobre la cabecera verde del perfil público --}}
        <button type="button" wire:click="$set('showing', true)" wire:loading.attr="disabled" title="Historial de sanciones"
            class="btn btn-sm !border-white/40 !text-white hover:!bg-white/10">
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
            Historial de sanciones
            @if ($sanctionsCount)
                <span class="score text-base">{{ $sanctionsCount }}</span>
            @endif
        </button>
    @else
        <button type="button" wire:click="$set('showing', true)" wire:loading.attr="disabled" title="Historial de sanciones"
            aria-label="Historial de sanciones de {{ $username }}{{ $sanctionsCount ? ' ('.$sanctionsCount.')' : '' }}"
            class="icon-btn !w-auto min-w-11 sm:min-w-10 px-2 gap-1.5">
            <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
            @if ($sanctionsCount)
                <span class="score text-base text-ink">{{ $sanctionsCount }}</span>
            @endif
        </button>
    @endif

    <x-dialog-modal wire:model="showing" maxWidth="2xl">
        <x-slot name="title">Sanciones de {{ $username }}</x-slot>

        <x-slot name="content">
            <ul class="divide-y divide-line">
                @forelse ($sanctions as $sanction)
                    @php
                        // Tarjeta del árbitro: amarilla (aviso/suspensión) o roja (baneo); gris si ya no está en vigor
                        $live = $sanction->isActive() && $sanction->sanction_type !== 'WARNING';
                        $cardColor = match (true) {
                            ! $live && $sanction->sanction_type !== 'WARNING' => 'bg-line-strong',
                            $sanction->sanction_type === 'BAN' => 'bg-danger',
                            default => 'bg-warn',
                        };
                    @endphp
                    <li wire:key="sanction-{{ $sanction->id }}" class="flex items-start justify-between gap-4 py-4 first:pt-0 last:pb-0">
                        <div class="flex gap-3 min-w-0">
                            <span class="mt-1 inline-block w-3.5 h-5 rounded-[3px] shrink-0 {{ $cardColor }}" aria-hidden="true"></span>
                            <div class="min-w-0">
                                <p class="font-semibold text-ink">
                                    {{ $sanction->label() }}
                                    <span class="ms-2 text-sm font-medium text-muted">{{ $sanction->statusLabel() }}</span>
                                </p>
                                <p class="text-ink break-words">{{ $sanction->reason }}</p>
                                <p class="text-sm text-muted mt-1">
                                    {{ $sanction->created_at?->format('d/m/Y H:i') }}
                                    · por {{ $sanction->moderator?->username ?? 'usuario eliminado' }}
                                    @if ($sanction->expires_at)
                                        · hasta el {{ $sanction->expires_at->format('d/m/Y H:i') }}
                                    @endif
                                    @if ($sanction->revoked_at)
                                        · levantada el {{ $sanction->revoked_at->format('d/m/Y H:i') }}
                                        por {{ $sanction->revoker?->username ?? 'usuario eliminado' }}
                                    @endif
                                </p>
                                @if ($appeal = $sanction->appeal)
                                    <p class="text-sm text-muted mt-1">
                                        <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i>
                                        Apelación {{ mb_strtolower($appeal->statusLabel()) }}
                                        @unless ($appeal->isPending())
                                            por {{ $appeal->resolver?->username ?? 'usuario eliminado' }}
                                            el {{ $appeal->resolved_at?->format('d/m/Y H:i') }}
                                            @if ($appeal->resolution_note)
                                                · «{{ $appeal->resolution_note }}»
                                            @endif
                                        @endunless
                                    </p>
                                @endif
                            </div>
                        </div>

                        @can('revoke', $sanction)
                            <x-secondary-button class="btn-sm shrink-0" wire:click="revoke({{ $sanction->id }})" wire:loading.attr="disabled">
                                Levantar
                            </x-secondary-button>
                        @endcan
                    </li>
                @empty
                    {{-- Mientras se abre el modal todavía no se ha cargado el historial --}}
                    <li wire:loading.remove wire:target="showing" class="text-muted">Este usuario no tiene sanciones.</li>
                    <li wire:loading wire:target="showing" class="w-full space-y-2" aria-label="Cargando historial">
                        <span class="skeleton block h-4 w-1/3"></span>
                        <span class="skeleton block h-4 w-2/3"></span>
                        <span class="sr-only">Cargando historial…</span>
                    </li>
                @endforelse
            </ul>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('showing', false)">Cerrar</x-secondary-button>
        </x-slot>
    </x-dialog-modal>
</div>
