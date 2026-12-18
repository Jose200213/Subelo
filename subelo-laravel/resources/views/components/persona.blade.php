@props([
    'nombre',
    'foto' => null,
    'url' => null,
    'detalle' => null,
    'apagado' => false,
    'titulo' => null,
])

{{-- Persona del equipo en las tablas del panel: avatar + nombre (como «Gestionar usuarios»).
     Con enlace al perfil público si la cuenta existe; si no, el nombre guardado en gris y un hueco con icono. --}}
<div class="inline-flex items-center gap-2.5 min-w-0" @if ($titulo) title="{{ $titulo }}" @endif>
    @if ($foto)
        <img src="{{ $foto }}" alt="{{ $nombre }}" loading="lazy" decoding="async"
            class="size-8 rounded-full object-cover bg-sunken shrink-0 {{ $apagado ? 'opacity-70' : '' }}" />
    @else
        <span class="size-8 rounded-full bg-sunken text-muted shrink-0 inline-flex items-center justify-center" aria-hidden="true">
            <i class="fa-solid fa-user-slash text-xs"></i>
        </span>
    @endif

    <span class="flex flex-col min-w-0 leading-tight">
        @if ($url)
            <a href="{{ $url }}"
                class="inline-flex items-center min-h-11 sm:min-h-0 font-semibold hover:underline {{ $apagado ? 'text-muted' : 'text-ink' }}">{{ $nombre }}</a>
        @else
            <span class="font-semibold text-muted">{{ $nombre }}</span>
        @endif

        @if ($detalle)
            <span class="text-xs text-muted">{{ $detalle }}</span>
        @endif
    </span>
</div>
