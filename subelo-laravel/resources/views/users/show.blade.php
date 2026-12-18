<x-app-layout>
    <x-slot name="title">{{ $user->username }}</x-slot>
    <x-slot name="description">Perfil de {{ $user->username }} en Súbelo: {{ $postsCount }} {{ $postsCount === 1 ? 'post' : 'posts' }} y {{ $votesReceived }} votos recibidos.</x-slot>
    <x-slot name="ogType">profile</x-slot>

    @php
        $nivel = $reputacion->nivel();
        $siguiente = $reputacion->siguienteNivel();
        $medallas = $reputacion->medallas();
        $medallasOk = $reputacion->medallasObtenidas();
        $altaAnio = $user->registration_date?->format('Y') ?? now()->format('Y');
        $inclinaciones = ['-1.2deg', '1.1deg', '-0.8deg', '1.3deg', '-1deg', '0.9deg'];
        $inclinacionesTrofeo = ['-0.9deg', '0.8deg', '-0.6deg', '0.9deg'];
    @endphp

    <div class="album-page-wrap">
        {{-- Álbum abierto de 2 dobles páginas: en escritorio gira en 3D; en móvil y sin JS se apila --}}
        <section class="spread-shell" aria-label="Álbum de {{ $user->username }}"
            data-album data-album-user="{{ $user->username }}" data-album-level="{{ $nivel['slug'] }}">

            <div class="album-book-frame">
                <div class="album-stage">
                    {{-- Doble página 1: Cromo protagonista | 6 medallas --}}
                    <div class="album-spread" data-spread="1">
                        @include('users.partials.album-cromo')
                        <div class="book-crease" aria-hidden="true"></div>
                        @include('users.partials.album-medallas')
                    </div>

                    {{-- Doble página 2: Reputación y escalera | Su mejor post --}}
                    <div class="album-spread" data-spread="2">
                        @include('users.partials.album-reputacion')
                        <div class="book-crease" aria-hidden="true"></div>
                        @include('users.partials.album-mejor-post')
                    </div>
                </div>
            </div>

            {{-- Navegación del álbum (solo escritorio con JS): Anterior · indicador · Siguiente --}}
            <nav class="album-pager" aria-label="Páginas del álbum" data-album-pager hidden>
                <button type="button" class="album-pager-btn" data-album-prev>
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Anterior</span>
                </button>

                <div class="album-pager-dots" role="group" aria-label="Elegir doble página">
                    <button type="button" class="album-pager-pill" data-album-goto="1" aria-current="page">
                        <span class="score">1–2</span>
                        <span class="album-pager-pill-label">Cromo y medallas</span>
                    </button>
                    <button type="button" class="album-pager-pill" data-album-goto="2">
                        <span class="score">3–4</span>
                        <span class="album-pager-pill-label">Nivel y mejor post</span>
                    </button>
                </div>

                <button type="button" class="album-pager-btn" data-album-next>
                    <span>Siguiente</span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            </nav>
        </section>

        {{-- Debajo del álbum: trofeos, actividad de 26 semanas y crónicas --}}
        <div class="album-below">
            @include('users.partials.trofeos')
            <x-activity-heatmap :actividad="$actividad" :username="$user->username" class="album-activity" data-reveal />
            @include('users.partials.publicaciones')
        </div>
    </div>
</x-app-layout>
