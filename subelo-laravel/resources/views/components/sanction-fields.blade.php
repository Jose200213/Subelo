@props(['model', 'type', 'uid' => null])

{{-- Campos de una sanción. $model: propiedad del SanctionForm ("form" o "sanctionForm").
     $uid hace únicos los id cuando hay un formulario por fila (tabla de usuarios). --}}
@php($uid = $uid ?? $model)
<div class="space-y-4">
    <div>
        <x-label for="{{ $uid }}-type" value="Tipo de sanción" />
        <select id="{{ $uid }}-type" wire:model.live="{{ $model }}.type" class="mt-1 w-full"
            aria-describedby="{{ $uid }}-type-help">
            @foreach (App\Models\Sanction::TYPES as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <p id="{{ $uid }}-type-help" class="mt-1.5 flex items-start gap-2 text-sm text-muted">
            <span class="mt-0.5 inline-block w-2.5 h-3.5 rounded-[2px] shrink-0 {{ $type === 'BAN' ? 'bg-danger' : 'bg-warn' }}" aria-hidden="true"></span>
            <span>
                @switch($type)
                    @case('SUSPENSION')
                        Podrá leer, pero no publicar, comentar, votar ni reportar hasta que termine.
                    @break

                    @case('BAN')
                        No podrá iniciar sesión hasta que un admin levante el baneo.
                    @break

                    @default
                        Solo se le avisa: puede seguir participando.
                @endswitch
            </span>
        </p>
        <x-input-error for="{{ $model }}.type" class="mt-1" />
    </div>

    @if ($type === 'SUSPENSION')
        <div>
            <x-label for="{{ $uid }}-days" value="Duración" />
            <select id="{{ $uid }}-days" wire:model="{{ $model }}.days" class="mt-1 w-full">
                <option value="">Elige la duración</option>
                @foreach (App\Models\Sanction::SUSPENSION_DAYS as $days)
                    <option value="{{ $days }}">{{ $days }} {{ $days === 1 ? 'día' : 'días' }}</option>
                @endforeach
            </select>
            <x-input-error for="{{ $model }}.days" class="mt-1" />
        </div>
    @endif

    <div>
        <x-label for="{{ $uid }}-reason" value="Motivo" />
        <textarea id="{{ $uid }}-reason" wire:model="{{ $model }}.reason" rows="2" maxlength="255"
            class="mt-1 w-full" placeholder="Lo verá el usuario sancionado"></textarea>
        <x-input-error for="{{ $model }}.reason" class="mt-1" />
    </div>
</div>
