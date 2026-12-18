@php
    // Secciones a las que se puede ir. `go` es la letra del atajo «G + letra» (resources/js/atajos.js)
    $destinos = [
        ['label' => 'Inicio', 'pistas' => 'clasificación posts crónicas', 'icon' => 'fa-ranking-star', 'href' => route('homepage'), 'go' => 'i'],
        ['label' => 'Mapa', 'pistas' => 'españa provincias comunidades cerca convocatorias dónde se juega', 'icon' => 'fa-map-location-dot', 'href' => route('mapa'), 'go' => 'e'],
        ['label' => 'Ranking', 'pistas' => 'reputación puntos niveles podio', 'icon' => 'fa-people-group', 'href' => route('ranking'), 'go' => 'r'],
    ];

    if ($usuario = Auth::user()) {
        $destinos[] = ['label' => 'Mis posts', 'pistas' => 'mis crónicas publicadas', 'icon' => 'fa-pen-nib', 'href' => route('posts.mine'), 'go' => 'm'];
        if (App\Support\Asistente\Ayudante::activo()) {
            $destinos[] = ['label' => 'Pregunta a Súbelo', 'pistas' => 'ia asistente dudas preguntar foro fuentes', 'icon' => 'fa-wand-magic-sparkles', 'href' => route('pregunta.index'), 'go' => null];
        }
        $destinos[] = ['label' => 'Guardados', 'pistas' => 'banquillo marcadores para después', 'icon' => 'fa-bookmark', 'href' => route('bookmarks.index'), 'go' => 'g'];
        $destinos[] = ['label' => 'Mensajes', 'pistas' => 'chat conversaciones privados directos equipo', 'icon' => 'fa-envelope', 'href' => route('messages.index'), 'go' => 'c'];
        $destinos[] = ['label' => 'Notificaciones', 'pistas' => 'avisos campana votos comentarios', 'icon' => 'fa-bell', 'href' => route('notifications.index'), 'go' => 'n'];
        $destinos[] = ['label' => 'Mi perfil público', 'pistas' => 'reputación medallas actividad', 'icon' => 'fa-id-badge', 'href' => route('users.show', $usuario->username), 'go' => 'p'];
        $destinos[] = ['label' => 'Ajustes de la cuenta', 'pistas' => 'perfil contraseña foto correo', 'icon' => 'fa-gear', 'href' => route('profile.show'), 'go' => null];

        if ($usuario->role === 'ADMIN') {
            $destinos[] = ['label' => 'Panel de administración', 'pistas' => 'reportes apelaciones usuarios sanciones', 'icon' => 'fa-shield-halved', 'href' => route('admin-panel'), 'go' => null];
        }
        if ($usuario->role === 'MODERATOR') {
            $destinos[] = ['label' => 'Panel de moderación', 'pistas' => 'reportes apelaciones usuarios sanciones', 'icon' => 'fa-shield-halved', 'href' => route('moderation-panel'), 'go' => null];
        }
    } else {
        $destinos[] = ['label' => 'Iniciar sesión', 'pistas' => 'entrar login acceder', 'icon' => 'fa-right-to-bracket', 'href' => route('login'), 'go' => null];
        $destinos[] = ['label' => 'Crear cuenta', 'pistas' => 'registrarse registro alta', 'icon' => 'fa-user-plus', 'href' => route('register'), 'go' => null];
    }

    // Atajos de una tecla que explica la ayuda: [lo que hace, teclas]
    $atajos = [
        ['Búsqueda rápida', ['/']],
        ['Fila siguiente', ['J']],
        ['Fila anterior', ['K']],
        ['Votar la fila señalada', ['V']],
        ['Guardar la fila señalada', ['S']],
        ['Escribir un comentario', ['C']],
        ['Crear un post', ['N']],
        ['Cambiar de tema', ['T']],
        ['Vista compacta o cómoda', ['D']],
        ['Ir al inicio', ['G', 'I']],
        ['Ir al mapa', ['G', 'E']],
        ['Ir al ranking', ['G', 'R']],
    ];

    if (Auth::check()) {
        array_push(
            $atajos,
            ['Cambiar pestaña en Inicio', ['1', '4']],
            ['Ir a mis posts', ['G', 'M']],
            ['Ir a guardados', ['G', 'G']],
            ['Ir a mensajes', ['G', 'C']],
            ['Ir a notificaciones', ['G', 'N']],
            ['Ir a mi perfil', ['G', 'P']],
        );
        if (App\Support\Asistente\Ayudante::activo()) {
            $atajos[] = ['Abrir o cerrar el asistente', ['B']];
        }
    }
@endphp

{{-- Búsqueda rápida (Ctrl K o /) y ayuda de atajos (?). La parte de navegador está en
     resources/js/atajos.js (Alpine `palette`); los resultados los pinta QuickSearch al escribir.
     Se abre sin animación a propósito: es una acción de teclado que se repite mucho. --}}
<div x-data="palette" x-on:open-palette.window="show()" x-on:open-shortcuts.window="showHelp()"
    x-on:keydown.escape.window="close()">
    <div class="palette-backdrop" x-show="open || help" x-cloak x-on:click="close()" aria-hidden="true"></div>

    <div class="palette" x-show="open" x-cloak role="dialog" aria-modal="true" aria-label="Búsqueda rápida"
        x-trap.inert.noscroll="open">
        <div class="palette-head">
            <i class="fa-solid fa-magnifying-glass text-muted" aria-hidden="true"></i>
            <input x-ref="input" type="text" class="palette-input" x-model="query" wire:model.live.debounce.250ms="q"
                role="combobox" aria-expanded="true" aria-controls="palette-list" aria-autocomplete="list"
                aria-label="Buscar crónicas, provincias, usuarios o acciones" placeholder="Busca crónicas, provincias, gente o acciones"
                autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="{{ App\Livewire\QuickSearch::MAX }}"
                x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
                x-on:keydown.enter.prevent="run()" />
            <i class="fa-solid fa-circle-notch fa-spin text-muted" wire:loading aria-hidden="true"></i>
            <button type="button" class="icon-btn" x-on:click="close()" aria-label="Cerrar la búsqueda" title="Cerrar (Esc)">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="palette-list" id="palette-list" x-ref="list" role="listbox" aria-label="Resultados">
            {{-- Resultados del servidor: solo con dos letras o más. El x-show los oculta en cuanto se
                 borra lo escrito (o al reabrir), sin esperar a que Livewire responda. --}}
            <div x-show="query.trim().length >= {{ App\Livewire\QuickSearch::MIN }}">
            @if ($searching)
                <div class="palette-group" aria-hidden="true">Crónicas</div>
                @forelse ($posts as $post)
                    <a role="option" aria-selected="false" id="palette-post-{{ $post->post_id }}" class="palette-item"
                        href="{{ route('post.show', $post->post_id) }}" wire:key="palette-post-{{ $post->post_id }}"
                        x-on:mousemove="hover($el)">
                        <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-newspaper"></i></span>
                        <span class="min-w-0 flex-1 truncate">{{ $post->title }}</span>
                        <span class="palette-meta">
                            <span class="max-sm:hidden truncate max-w-32">{{ $post->user->username }}</span>
                            <x-category-chip :category="$post->category" />
                        </span>
                    </a>
                @empty
                    <p class="px-3 py-1.5 text-sm text-muted">Ninguna crónica lleva «{{ $term }}» en el título.</p>
                @endforelse

                <a role="option" aria-selected="false" id="palette-buscar-texto" class="palette-item"
                    href="{{ route('homepage', ['search' => $term]) }}" wire:key="palette-buscar-texto" x-on:mousemove="hover($el)">
                    <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <span class="min-w-0 flex-1 truncate">Buscar «{{ $term }}» también dentro de las crónicas</span>
                </a>

                @if ($provinces->isNotEmpty())
                    <div class="palette-group" aria-hidden="true">Provincias (Mapa)</div>
                    @foreach ($provinces as $item)
                        @php($prov = $item['provincia'])
                        <a role="option" aria-selected="false" id="palette-provincia-{{ $prov->slug }}" class="palette-item"
                            href="{{ $prov->urlMapa() }}" wire:key="palette-provincia-{{ $prov->slug }}"
                            x-on:click="close()" x-on:mousemove="hover($el)">
                            <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-map-location-dot"></i></span>
                            <span class="min-w-0 flex-1 truncate">{{ $prov->name }}</span>
                            <span class="palette-meta">{{ $item['pista'] }}</span>
                        </a>
                    @endforeach
                @endif

                @if ($users->isNotEmpty())
                    <div class="palette-group" aria-hidden="true">Gente</div>
                    @foreach ($users as $user)
                        <a role="option" aria-selected="false" id="palette-user-{{ $user->id }}" class="palette-item"
                            href="{{ route('users.show', $user->username) }}" wire:key="palette-user-{{ $user->id }}"
                            x-on:mousemove="hover($el)">
                            <x-avatar :user="$user" size="size-7" />
                            <span class="min-w-0 flex-1 truncate">{{ $user->username }}</span>
                            <span class="palette-meta">Ver perfil</span>
                        </a>
                    @endforeach
                @endif
            @endif
            </div>

            {{-- Órdenes fijas: se filtran en el navegador según lo escrito --}}
            <div class="palette-group" x-show="query === ''" aria-hidden="true">Ir a</div>
            @foreach ($destinos as $destino)
                <a role="option" aria-selected="false" id="palette-ir-{{ $loop->index }}" class="palette-item"
                    href="{{ $destino['href'] }}" @if ($destino['go']) data-go="{{ $destino['go'] }}" @endif
                    x-show="matches(@js($destino['label'].' '.$destino['pistas']))" x-on:mousemove="hover($el)">
                    <span class="palette-icon" aria-hidden="true"><i class="fa-solid {{ $destino['icon'] }}"></i></span>
                    <span class="min-w-0 flex-1 truncate">{{ $destino['label'] }}</span>
                    @if ($destino['go'])
                        <span class="palette-meta max-sm:hidden" aria-hidden="true">
                            <kbd class="kbd">G</kbd><kbd class="kbd">{{ strtoupper($destino['go']) }}</kbd>
                        </span>
                    @endif
                </a>
            @endforeach

            <div class="palette-group" x-show="query === ''" aria-hidden="true">Ajustes</div>
            <button type="button" role="option" aria-selected="false" id="palette-tema" class="palette-item"
                x-show="matches('Cambiar de tema claro oscuro día noche apariencia')"
                x-on:click="toggleTheme(); close()" x-on:mousemove="hover($el)">
                <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-circle-half-stroke"></i></span>
                <span class="flex-1">Cambiar entre tema claro y oscuro</span>
                <span class="palette-meta max-sm:hidden" aria-hidden="true"><kbd class="kbd">T</kbd></span>
            </button>
            <button type="button" role="option" aria-selected="false" id="palette-densidad" class="palette-item"
                x-show="matches('Vista compacta cómoda densidad lista filas')"
                x-on:click="setDensity(listDensity() === 'compact' ? 'comfortable' : 'compact'); close()" x-on:mousemove="hover($el)">
                <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-bars-staggered"></i></span>
                <span class="flex-1">Cambiar entre vista compacta y cómoda</span>
                <span class="palette-meta max-sm:hidden" aria-hidden="true"><kbd class="kbd">D</kbd></span>
            </button>
            <button type="button" role="option" aria-selected="false" id="palette-atajos" class="palette-item"
                x-show="matches('Atajos de teclado ayuda teclas')" x-on:click="showHelp()" x-on:mousemove="hover($el)">
                <span class="palette-icon" aria-hidden="true"><i class="fa-solid fa-keyboard"></i></span>
                <span class="flex-1">Ver los atajos de teclado</span>
                <span class="palette-meta max-sm:hidden" aria-hidden="true"><kbd class="kbd">?</kbd></span>
            </button>
        </div>

        <div class="palette-foot" aria-hidden="true">
            <span><kbd class="kbd">↑</kbd><kbd class="kbd">↓</kbd> moverse</span>
            <span><kbd class="kbd">↵</kbd> abrir</span>
            <span><kbd class="kbd">Esc</kbd> cerrar</span>
        </div>
    </div>

    {{-- Ayuda de atajos --}}
    <div class="palette" x-show="help" x-cloak role="dialog" aria-modal="true" aria-labelledby="atajos-titulo"
        x-trap.inert.noscroll="help">
        <div class="palette-head !py-2">
            <h2 id="atajos-titulo" class="display text-2xl text-ink flex-1">Atajos de teclado</h2>
            <button type="button" class="icon-btn" x-on:click="close()" aria-label="Cerrar la ayuda" title="Cerrar (Esc)">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="overflow-y-auto">
            <p class="px-5 pt-4 text-[0.9375rem] text-muted">
                Para moverte sin soltar el teclado. <kbd class="kbd">Ctrl</kbd> <kbd class="kbd">K</kbd> abre la búsqueda
                desde cualquier sitio, también mientras escribes.
            </p>

            <dl class="shortcut-list">
                @foreach ($atajos as [$accion, $teclas])
                    <div>
                        <dt>{{ $accion }}</dt>
                        <dd>
                            @foreach ($teclas as $tecla)
                                <kbd class="kbd">{{ $tecla }}</kbd>
                            @endforeach
                        </dd>
                    </div>
                @endforeach
            </dl>
        </div>

        <div class="flex items-center justify-between gap-4 px-5 py-3 border-t border-line bg-sunken">
            <p class="text-sm text-muted">
                Si las teclas sueltas te estorban (por ejemplo, con un lector de pantalla), apágalas.
            </p>
            <button type="button" class="btn btn-secondary btn-sm shrink-0" x-on:click="toggleShortcuts()"
                x-bind:aria-pressed="shortcuts.toString()" aria-pressed="true">
                <span x-text="shortcuts ? 'Atajos encendidos' : 'Atajos apagados'">Atajos encendidos</span>
            </button>
        </div>
    </div>
</div>
