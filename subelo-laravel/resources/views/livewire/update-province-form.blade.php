<x-form-section submit="guardar">
    <x-slot name="title">{{ __('Tu provincia') }}</x-slot>

    <x-slot name="description">
        {{ __('Solo la provincia, nunca tu pueblo ni tu dirección. Sale en tu perfil, es la que se pone por defecto en tus posts y con ella ves qué se juega en «Cerca de ti».') }}
    </x-slot>

    <x-slot name="form">
        <div class="col-span-6 sm:col-span-4">
            <x-label for="miProvincia" value="{{ __('Provincia') }}" />
            {{-- Lista nativa en orden alfabético: en el móvil abre el selector del sistema y con el
                 teclado se salta a una provincia escribiendo su nombre --}}
            <select id="miProvincia" class="mt-1 block w-full" wire:model="province_id" aria-describedby="miProvinciaAyuda">
                <option value="">Sin provincia</option>
                @foreach ($provincias as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            <p id="miProvinciaAyuda" class="mt-1 text-sm text-muted">Si vives en un pueblo, elige su provincia.</p>
            <x-input-error for="province_id" class="mt-2" />
        </div>
    </x-slot>

    <x-slot name="actions">
        <x-action-message class="me-3" on="saved">{{ __('Guardado.') }}</x-action-message>
        <x-button>{{ __('Guardar') }}</x-button>
    </x-slot>
</x-form-section>
