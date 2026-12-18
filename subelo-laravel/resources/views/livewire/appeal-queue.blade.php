<section id="apelaciones" class="panel-section" aria-labelledby="apelaciones-titulo">
    <div class="panel-section-head">
        <h2 id="apelaciones-titulo" class="display text-2xl text-ink">Apelaciones pendientes</h2>
        <p class="text-sm text-muted">Total: {{ $appeals->count() }} {{ $appeals->count() === 1 ? 'apelación' : 'apelaciones' }}</p>
    </div>

    @if ($appeals->isEmpty())
        <div class="px-4 sm:px-0 py-6 flex items-center gap-4 border-t border-line-strong">
            <span class="inline-grid place-items-center size-12 rounded-tile bg-brand-soft text-brand-text text-lg shrink-0" aria-hidden="true">
                <i class="fa-solid fa-check"></i>
            </span>
            <p class="text-muted"><strong class="text-ink">No hay apelaciones pendientes.</strong> Cuando un usuario suspendido apele su sanción aparecerá aquí.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Usuario</th>
                        <th scope="col">Suspensión</th>
                        <th scope="col">Apelación</th>
                        <th scope="col" class="!text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($appeals as $appeal)
                        @php($sanction = $appeal->sanction)
                        <tr wire:key="appeal-{{ $appeal->id }}">
                            <td class="whitespace-nowrap">
                                <x-persona :nombre="$appeal->user->username" :foto="$appeal->user->profile_photo_url"
                                    :url="route('users.show', $appeal->user->username)" />
                            </td>
                            <td class="max-w-xs min-w-48 break-words">
                                {{ $sanction->reason }}
                                <span class="block text-xs text-muted">
                                    Por {{ $sanction->moderator?->username ?? 'usuario eliminado' }}
                                    @if ($sanction->isActive())
                                        · hasta el {{ $sanction->expires_at->format('d/m/Y H:i') }}
                                    @else
                                        · ya terminada
                                    @endif
                                </span>
                            </td>
                            <td class="max-w-sm min-w-56 break-words">
                                {{ $appeal->message }}
                                <span class="block text-xs text-muted">{{ $appeal->created_at?->diffForHumans() }}</span>
                            </td>
                            <td class="whitespace-nowrap">
                                @can('resolve', $appeal)
                                    <div class="flex items-center justify-end gap-2">
                                        <x-secondary-button class="btn-sm" wire:click="open({{ $appeal->id }}, false)" wire:loading.attr="disabled">
                                            Rechazar
                                        </x-secondary-button>
                                        <x-secondary-button class="btn-sm" wire:click="open({{ $appeal->id }}, true)" wire:loading.attr="disabled">
                                            Aceptar
                                        </x-secondary-button>
                                    </div>
                                @else
                                    {{-- Imparcialidad: quien sancionó no resuelve su propia apelación --}}
                                    <p class="text-sm text-muted text-right whitespace-normal min-w-40">
                                        @if ($sanction->moderator_id === auth()->id())
                                            La sanción la pusiste tú: debe resolverla otra persona.
                                        @else
                                            No puedes resolverla.
                                        @endif
                                    </p>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-dialog-modal wire:model="resolving" maxWidth="lg">
        {{-- Con el modal cerrado no hay apelación elegida: ni título de decisión ni botón de resolver --}}
        <x-slot name="title">
            @if ($selected)
                {{ $accepting ? 'Aceptar la apelación' : 'Rechazar la apelación' }}
            @else
                Resolver la apelación
            @endif
        </x-slot>

        <x-slot name="content">
            @if ($selected)
                <p class="notice">
                    <span>
                        <strong>{{ $selected->user->username }}</strong> apela su suspensión
                        («{{ $selected->sanction->reason }}»): «{{ $selected->message }}»
                    </span>
                </p>

                <p class="text-muted">
                    @if ($accepting)
                        Se levantará la suspensión y {{ $selected->user->username }} podrá volver a participar.
                        La sanción queda en su historial como «Levantada».
                    @else
                        La suspensión seguirá como está y no se podrá apelar otra vez.
                    @endif
                </p>

                <div>
                    <x-label for="appeal-note" value="Nota para el usuario (opcional)" />
                    <textarea id="appeal-note" wire:model="note" maxlength="{{ App\Models\Appeal::NOTE_MAX }}" rows="3"
                        class="mt-1 w-full" placeholder="Se incluirá en el aviso que recibe"></textarea>
                    <x-input-error for="note" class="mt-1" />
                </div>
            @endif
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="$set('resolving', false)">{{ __('Cancelar') }}</x-secondary-button>
            @if ($selected)
                <button type="button" class="btn btn-neutral" wire:click="resolve" wire:loading.attr="disabled">
                    {{ $accepting ? 'Aceptar apelación' : 'Rechazar apelación' }}
                </button>
            @endif
        </x-slot>
    </x-dialog-modal>
</section>
