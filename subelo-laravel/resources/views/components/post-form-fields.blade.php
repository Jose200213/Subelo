@props(['categories', 'provincias' => [], 'content' => '', 'ayudante' => false])

{{-- Campos de un post (crear y editar). Se enlazan a la propiedad "form" (PostForm) del componente.
     El deporte se elige con fichas (radios con su icono y su color al marcarlas): se ven todos a la
     vez y en móvil pasan a la línea siguiente. --}}
<fieldset>
    <legend class="block font-medium text-sm text-ink">{{ __('Deporte') }}</legend>
    <div class="sport-picker mt-1.5">
        @foreach ($categories as $category)
            <label class="sport-option cat cat-{{ $category->slug() }}">
                <input type="radio" class="sr-only" name="postCategory" value="{{ $category->category_id }}"
                    wire:model="form.category_id">
                <i class="fa-solid {{ $category->icono() }}" aria-hidden="true"></i>
                <span>{{ ucfirst($category->name) }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error for="form.category_id" class="mt-1" />
</fieldset>

{{-- «¿Qué quieres publicar?»: el tipo de post (Post::KINDS). Fichas neutras con frase corta que se rellenan de tinta al marcarlas --}}
<fieldset>
    <legend class="block font-medium text-sm text-ink">{{ __('¿Qué quieres publicar?') }}</legend>
    <div class="kind-picker mt-1.5">
        @foreach (App\Models\Post::KINDS as $valor => $tipo)
            <label class="kind-card">
                <input type="radio" class="sr-only" name="postKind" value="{{ $valor }}" wire:model="form.kind">
                <span class="kind-card-head">
                    <i class="fa-solid {{ $tipo['icono'] }}" aria-hidden="true"></i>
                    <span>{{ $tipo['nombre'] }}</span>
                </span>
                <span class="kind-card-desc">{{ $tipo['descripcion'] }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error for="form.kind" class="mt-1" />

    {{-- Plazas: solo para «Faltan jugadores» (Alpine lee la elección sin ir al servidor) --}}
    <div class="mt-3" x-show="$wire.form.kind === @js(App\Models\Post::KIND_SIGNUPS)" x-cloak>
        <x-label for="postSlots" value="{{ __('¿Cuántos jugadores te faltan?') }}" />
        <div class="mt-1 flex items-center gap-3">
            <x-input id="postSlots" type="number" inputmode="numeric" class="w-24 score text-lg"
                min="{{ App\Models\Post::MIN_SLOTS }}" max="{{ App\Models\Post::MAX_SLOTS }}" wire:model="form.slots"
                aria-describedby="postSlotsHelp" />
            <p id="postSlotsHelp" class="text-sm text-muted">
                Entre {{ App\Models\Post::MIN_SLOTS }} y {{ App\Models\Post::MAX_SLOTS }}. Tú no cuentas: son las plazas que se pueden apuntar.
            </p>
        </div>
        <x-input-error for="form.slots" class="mt-1" />

        {{-- Cuándo y dónde: obligatorios al convocar (las convocatorias antiguas pueden dejarlos vacíos).
             Hora de España peninsular: el servidor la interpreta en Europe/Madrid. Sin `min`: lo
             valida el servidor (al editar un partido ya jugado, la fecha guardada está en el pasado) --}}
        <div class="match-fields mt-3">
            <div>
                <x-label for="postMatchAt" value="{{ __('Día y hora del partido') }}" />
                <x-input id="postMatchAt" type="datetime-local" class="mt-1 w-full" wire:model="form.match_at"
                    aria-describedby="postMatchAtHelp" />
                <p id="postMatchAtHelp" class="mt-1 text-sm text-muted">Hora de España peninsular.</p>
                <x-input-error for="form.match_at" class="mt-1" />
            </div>
            <div>
                <x-label for="postLocation" value="{{ __('Lugar') }}" />
                <x-input id="postLocation" type="text" class="mt-1 w-full" wire:model="form.location"
                    maxlength="{{ App\Models\Post::LOCATION_MAX }}" autocomplete="off"
                    placeholder="Polideportivo, pista o pueblo" />
                <x-input-error for="form.location" class="mt-1" />
            </div>
        </div>
    </div>
</fieldset>

{{-- Provincia (todos los tipos; obligatoria en «Faltan jugadores» y «Busco rival»): así sale en el mapa y en
     «Cerca de ti». Lista nativa en orden alfabético: se salta a una provincia escribiendo su nombre --}}
<div class="post-province">
    <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
        <x-label for="postProvince" value="{{ __('Provincia') }}" />
    </div>
    <select id="postProvince" class="mt-1 w-full" wire:model="form.province_id">
        <option value="">Toda España / sin lugar concreto</option>
        @foreach ($provincias as $id => $nombre)
            <option value="{{ $id }}">{{ $nombre }}</option>
        @endforeach
    </select>
    @if (auth()->check() && auth()->user()->province_id === null)
        <p class="mt-1.5 text-sm text-muted">
            <i class="fa-solid fa-location-dot text-muted mr-1" aria-hidden="true"></i>
            Si eliges tu provincia en <a href="{{ route('profile.show') }}#provincia" class="link">Ajustes</a>, se rellenará sola cada vez que publiques.
        </p>
    @endif
    <x-input-error for="form.province_id" class="mt-1" />
</div>

<div>
    <x-label for="postTitle" value="{{ __('Título') }}" />
    <x-input id="postTitle" class="mt-1 w-full" type="text" wire:model="form.title" maxlength="{{ App\Livewire\Forms\PostForm::MAX_TITLE }}"
        placeholder="Escribe algo que llame la atención..." />
    <x-input-error for="form.title" class="mt-1" />
</div>

{{-- Ayudante de crónica (opcional): solo con clave (o modo falso en local). Quien lo pinta ya sabe si la
     persona puede participar (SendPost: el mismo permiso que «Crear post»; EditPost: la policy update),
     así no se repiten las consultas de sanciones. El servidor lo vuelve a autorizar al generar. --}}
@if ($ayudante && App\Support\Asistente\Ayudante::activo())
    <livewire:ayudante-borrador editor="postContent" :key="'ayudante-borrador'" />
@endif

<div>
    <x-label for="postContent" value="{{ __('Contenido') }}" />
    <p class="text-sm text-muted">Se escribe en Markdown: usa la barra para negritas, listas, enlaces, imágenes y tablas.</p>
    {{-- El editor Markdown (resources/js/easymde.js) sincroniza su texto con form.content --}}
    <div wire:ignore class="mt-1">
        <textarea id="postContent" data-markdown-editor="form.content">{{ $content }}</textarea>
    </div>
    <x-input-error for="form.content" class="mt-1" />
</div>
