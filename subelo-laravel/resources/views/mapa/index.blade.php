<x-app-layout>
    <x-slot name="title">Mapa</x-slot>
    <x-slot name="description">Dónde se juega en España: convocatorias con plazas libres, retos y crónicas por comunidad y provincia.</x-slot>

    @push('head')
        @vite('resources/css/mapa.css')
    @endpush

    {{-- La maqueta de España (resources/js/mapa): el JS se carga solo en esta página (data-mapa) y
         Three.js solo si hay WebGL; sin él, el mapa plano en SVG. Solo cifras por provincia. --}}
    <div class="mapa" data-mapa
        data-url-provincia="{{ route('mapa.provincia', '__provincia__') }}"
        data-url-publicar="{{ auth()->check() ? route('homepage', ['publicar' => '__tipo__', 'provincia' => '__provincia__']) : route('login') }}">
        <script type="application/json" id="mapa-datos">@json($datos)</script>

        <div class="mapa-lienzo"></div>

        <div class="hud">
            <nav class="ruta" id="ruta" aria-label="Ruta" hidden><ol></ol></nav>
            <h1 id="titulo" class="display" tabindex="-1"><span class="titulo-marco">Dónde se juega</span></h1>
            <div id="resumen" aria-live="polite">
                <noscript>El mapa necesita JavaScript. Mientras, mira lo que hay cerca en
                    <a class="link" href="{{ route('homepage', ['feed' => 'cerca']) }}">«Cerca de ti»</a>.</noscript>
            </div>
            <div class="tira" id="deportes" role="group" aria-label="Deporte"></div>
            <div class="acciones">
                <div class="buscador">
                    <label class="buscador-campo">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Ir a una provincia</span>
                        <input id="buscar" name="provincia" type="search" spellcheck="false" placeholder="Provincia, isla o ciudad…" autocomplete="off"
                            role="combobox" aria-expanded="false" aria-controls="buscar-lista" aria-autocomplete="list">
                    </label>
                    <ul class="buscador-lista" id="buscar-lista" role="listbox" aria-label="Provincias" hidden></ul>
                </div>
                @auth
                    @if ($miProvincia)
                        <button class="btn btn-secondary btn-sm" id="mi-provincia" type="button" title="Tu provincia del perfil: {{ $miProvincia->name }}">
                            <i class="fa-solid fa-house" aria-hidden="true"></i><span>Mi provincia</span>
                        </button>
                    @else
                        <a class="btn btn-secondary btn-sm" href="{{ route('profile.show') }}#provincia" title="Elige tu provincia en los ajustes">
                            <i class="fa-solid fa-house" aria-hidden="true"></i><span>Elegir mi provincia</span>
                        </a>
                    @endif
                @endauth
            </div>
        </div>

        {{-- Después del texto: con el tabulador se llega antes al título, los filtros y el buscador --}}
        <div class="marcadores" role="group" aria-label="Comunidades y provincias en el mapa"></div>

        <button class="btn btn-ghost btn-sm pie-hud" id="ver-lista" type="button" aria-pressed="false" aria-controls="lista">
            <i class="fa-solid fa-list" aria-hidden="true"></i><span>Ver lista</span>
        </button>

        <section class="lista" id="lista" aria-label="Lista de comunidades y provincias" hidden></section>
        <p class="fuente">Límites: © Instituto Geográfico Nacional (<a href="https://creativecommons.org/licenses/by/4.0/deed.es" target="_blank" rel="noopener noreferrer">CC BY 4.0</a>), contornos simplificados</p>

        <aside class="hoja" id="hoja" aria-labelledby="hoja-titulo" aria-hidden="true" inert></aside>
    </div>
</x-app-layout>
