@props(['poll'])

{{-- «Añadir encuesta» (opcional, en cualquier tipo de post). Se enlaza a la propiedad "poll"
     (PollForm) del componente: SendPost o EditPost. De 2 a 5 opciones y cierre opcional. Con votos,
     las opciones quedan fijas y solo se puede adelantar el cierre (lo vuelve a comprobar el servidor). --}}
@php
    $bloqueada = $poll->votes > 0;
    $cuantas = count($poll->options);
@endphp

<fieldset class="poll-editor">
    <legend class="sr-only">{{ __('Encuesta') }}</legend>

    <label class="poll-toggle">
        <input type="checkbox" wire:model.live="poll.enabled" @disabled($bloqueada) aria-describedby="pollToggleHelp">
        <span class="poll-toggle-text">
            <span class="font-semibold text-ink"><i class="fa-solid fa-square-poll-horizontal" aria-hidden="true"></i> Añadir encuesta</span>
            <span id="pollToggleHelp" class="block text-sm text-muted">Para que la gente vote entre 2 y {{ App\Models\Poll::MAX_OPTIONS }} opciones.</span>
        </span>
    </label>
    <x-input-error for="poll.enabled" class="mt-1" />

    @if ($poll->enabled)
        <div class="poll-editor-body">
            @if ($bloqueada)
                <p class="notice text-sm">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i>
                    Ya tiene {{ $poll->votes }} {{ $poll->votes === 1 ? 'voto' : 'votos' }}: las opciones quedan fijas y solo puedes adelantar el cierre.
                </p>
            @endif

            <ol class="poll-editor-options" aria-label="Opciones de la encuesta">
                @foreach ($poll->options as $i => $texto)
                    <li wire:key="poll-option-{{ $i }}">
                        <div class="poll-editor-option">
                        <label for="pollOption{{ $i }}" class="poll-editor-number" title="Opción {{ $i + 1 }}">
                            <span aria-hidden="true">{{ $i + 1 }}</span><span class="sr-only">Opción {{ $i + 1 }}</span>
                        </label>
                        <x-input id="pollOption{{ $i }}" type="text" class="w-full" wire:model="poll.options.{{ $i }}"
                            maxlength="{{ App\Models\Poll::OPTION_MAX }}" autocomplete="off" :readonly="$bloqueada"
                            placeholder="{{ $i === 0 ? 'Por ejemplo: Sí' : ($i === 1 ? 'Por ejemplo: No' : 'Otra opción') }}" />
                        @unless ($bloqueada)
                            <button type="button" class="icon-btn" wire:click="removePollOption({{ $i }})"
                                @disabled($cuantas <= App\Models\Poll::MIN_OPTIONS)
                                aria-label="Quitar la opción {{ $i + 1 }}" title="Quitar la opción {{ $i + 1 }}">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        @endunless
                        </div>
                        <x-input-error for="poll.options.{{ $i }}" class="poll-editor-error" />
                    </li>
                @endforeach
            </ol>
            <x-input-error for="poll.options" class="mt-1" />

            @unless ($bloqueada)
                <button type="button" class="btn btn-ghost btn-sm mt-2" wire:click="addPollOption"
                    @disabled($cuantas >= App\Models\Poll::MAX_OPTIONS)>
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    {{ $cuantas >= App\Models\Poll::MAX_OPTIONS ? 'Máximo '.App\Models\Poll::MAX_OPTIONS.' opciones' : 'Añadir opción' }}
                </button>
            @endunless

            <div class="mt-3 max-w-60">
                <x-label for="pollClosesAt" value="{{ __('Cierre (opcional)') }}" />
                <x-input id="pollClosesAt" type="datetime-local" class="mt-1 w-full" wire:model="poll.closes_at"
                    aria-describedby="pollClosesAtHelp" />
                <p id="pollClosesAtHelp" class="mt-1 text-sm text-muted">Sin fecha, queda abierta. Hora de España peninsular.</p>
                <x-input-error for="poll.closes_at" class="mt-1" />
            </div>
        </div>
    @endif
</fieldset>
