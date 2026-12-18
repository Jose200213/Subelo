@php
    // Enlaces principales (los mismos en escritorio y en el menú móvil)
    $links = [];
    $links[] = ['route' => 'homepage', 'label' => 'Inicio', 'icon' => 'fa-ranking-star'];
    $links[] = ['route' => 'mapa', 'label' => 'Mapa', 'icon' => 'fa-map-location-dot'];
    $links[] = ['route' => 'ranking', 'label' => 'Ranking', 'icon' => 'fa-people-group'];
    if (Auth::check()) {
        $links[] = ['route' => 'posts.mine', 'label' => 'Mis posts', 'icon' => 'fa-pen-nib'];
    }

    // El panel (solo administración o moderación) va en el menú del avatar y en el menú móvil
    $panel = match (Auth::user()?->role) {
        'ADMIN' => ['route' => 'admin-panel', 'label' => 'Panel de administración', 'icon' => 'fa-shield-halved'],
        'MODERATOR' => ['route' => 'moderation-panel', 'label' => 'Panel de moderación', 'icon' => 'fa-shield-halved'],
        default => null,
    };
@endphp

{{-- Estilos de la cabecera en app.css (.site-header). La barra de pestañas del móvil (.tabbar)
     va dentro, al final: es fija y comparte el contador de avisos del view composer. --}}
<header x-data="{ open: false }" x-on:keydown.escape.window="open = false" class="site-header">

    {{-- A todo el ancho, en tres zonas (.site-bar): logo y enlaces, buscador en el centro (desde 1024 px) y
         cuenta. El contenido de cada página sigue centrado --}}
    <nav aria-label="Principal" class="px-4 sm:px-6">
        <div class="site-bar">
            <div class="flex items-center gap-2 sm:gap-4 xl:gap-6 min-w-0">
                {{-- Logo --}}
                <a href="{{ route('homepage') }}" class="inline-flex items-center justify-center shrink-0 min-h-11 min-w-11 -ms-1.5 sm:min-h-0 sm:min-w-0 sm:ms-0 rounded-control"
                    aria-label="Súbelo, ir al inicio">
                    <x-application-mark class="block h-10 w-10" aria-hidden="true" />
                </a>

                {{-- Enlaces (escritorio) --}}
                <ul class="hidden md:flex items-center gap-1">
                    @foreach ($links as $link)
                        <li>
                            <x-nav-link href="{{ route($link['route']) }}" :active="request()->routeIs($link['route'])">
                                {{ $link['label'] }}
                            </x-nav-link>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Búsqueda rápida: campo ancho en el centro en pantallas anchas, solo icono en medianas
                 (en móvil está en la barra de pestañas) --}}
            <button type="button" class="search-trigger hidden lg:flex" x-on:click="$dispatch('open-palette')"
                aria-keyshortcuts="Control+K">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="search-trigger-text">Buscar crónicas, gente o acciones</span>
                <span class="flex gap-1" aria-hidden="true"><kbd class="kbd">Ctrl</kbd><kbd class="kbd">K</kbd></span>
            </button>

            <div class="flex items-center justify-end gap-1 sm:gap-2">
                <button type="button" class="icon-btn hidden md:inline-flex lg:hidden" x-on:click="$dispatch('open-palette')"
                    aria-label="Buscar" title="Buscar (Ctrl K)">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>

                <x-theme-toggle />

                @guest
                    {{-- Visitante: puede leer; para participar, entra o crea su cuenta --}}
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm text-ink">{{ __('Iniciar sesión') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('Crear cuenta') }}</a>
                @endguest

                @auth
                    <livewire:unread-messages-badge :initial-count="$unreadMessages" />

                    <div class="hidden md:flex items-center gap-2">
                        <livewire:notification-dropdown />

                        {{-- Menú de usuario --}}
                        <x-dropdown align="right" width="60">
                            <x-slot name="trigger">
                                <button type="button" class="flex rounded-full cursor-pointer" aria-haspopup="true"
                                    aria-label="Menú de {{ Auth::user()->username }}" title="Tu cuenta">
                                    <x-avatar :user="Auth::user()" size="size-10" class="ring-2 ring-line" />
                                </button>
                            </x-slot>

                            <x-slot name="content">
                                <div class="px-4 pt-3 pb-2">
                                    <p class="font-semibold text-ink truncate">{{ Auth::user()->username }}</p>
                                    <p class="text-xs text-muted truncate">{{ Auth::user()->email }}</p>
                                </div>
                                <div class="border-t border-line my-1"></div>

                                @if ($panel)
                                    <x-dropdown-link href="{{ route($panel['route']) }}">
                                        <i class="fa-solid {{ $panel['icon'] }} w-4 text-muted" aria-hidden="true"></i>
                                        {{ $panel['label'] }}
                                    </x-dropdown-link>
                                    <div class="border-t border-line my-1"></div>
                                @endif

                                <x-dropdown-link href="{{ route('users.show', Auth::user()->username) }}">
                                    <i class="fa-solid fa-id-badge w-4 text-muted" aria-hidden="true"></i>
                                    {{ __('Mi perfil público') }}
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('bookmarks.index') }}">
                                    <i class="fa-solid fa-bookmark w-4 text-muted" aria-hidden="true"></i>
                                    Guardados
                                </x-dropdown-link>
                                <x-dropdown-link href="{{ route('profile.show') }}">
                                    <i class="fa-solid fa-gear w-4 text-muted" aria-hidden="true"></i>
                                    {{ __('Perfil') }}
                                </x-dropdown-link>

                                <div class="border-t border-line my-1"></div>

                                <form method="POST" action="{{ route('logout') }}" x-data>
                                    @csrf
                                    <x-dropdown-link href="{{ route('logout') }}" @click.prevent="$root.submit();">
                                        <i class="fa-solid fa-right-from-bracket w-4 text-muted" aria-hidden="true"></i>
                                        {{ __('Cerrar sesión') }}
                                    </x-dropdown-link>
                                </form>
                            </x-slot>
                        </x-dropdown>
                    </div>

                    {{-- Botón del menú móvil --}}
                    <button type="button" class="icon-btn md:hidden relative" @click="open = ! open"
                        x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="menu-movil"
                        aria-label="Abrir o cerrar el menú" title="Menú">
                        <i class="fa-solid" :class="open ? 'fa-xmark' : 'fa-bars'" aria-hidden="true"></i>
                        {{-- $unreadNotifications y $unreadMessages llegan del view composer (AppServiceProvider) --}}
                        @if ($unreadNotifications || $unreadMessages)
                            <span class="absolute top-2 right-2 size-2.5 rounded-full bg-danger ring-2 ring-surface"
                                aria-hidden="true"></span>
                        @endif
                    </button>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Menú móvil --}}
    @auth
        <div id="menu-movil" x-show="open" x-cloak x-transition.opacity.duration.150ms
            class="md:hidden border-t border-line bg-surface">
            <ul class="px-3 py-3 space-y-1">
                @foreach (array_filter([...$links, $panel]) as $link)
                    <li>
                        <x-responsive-nav-link href="{{ route($link['route']) }}" :active="request()->routeIs($link['route'])">
                            <i class="fa-solid {{ $link['icon'] }} w-5 text-muted" aria-hidden="true"></i>
                            {{ $link['label'] }}
                        </x-responsive-nav-link>
                    </li>
                @endforeach
                <li>
                    <x-responsive-nav-link href="{{ route('notifications.index') }}" :active="request()->routeIs('notifications.index')">
                        <i class="fa-solid fa-bell w-5 text-muted" aria-hidden="true"></i>
                        <span class="flex-1">Notificaciones</span>
                        @if ($unreadNotifications)
                            <span class="score inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-full bg-danger text-on-danger text-sm">
                                {{ $unreadNotifications }}<span class="sr-only"> sin leer</span>
                            </span>
                        @endif
                    </x-responsive-nav-link>
                </li>
                <li>
                    <x-responsive-nav-link href="{{ route('messages.index') }}" :active="request()->routeIs('messages.*')">
                        <i class="fa-solid fa-envelope w-5 text-muted" aria-hidden="true"></i>
                        <span class="flex-1">Mensajes</span>
                        @if ($unreadMessages)
                            <span class="score inline-flex items-center justify-center min-w-6 h-6 px-1.5 rounded-full bg-danger text-on-danger text-sm">
                                {{ $unreadMessages }}<span class="sr-only"> sin leer</span>
                            </span>
                        @endif
                    </x-responsive-nav-link>
                </li>
            </ul>

            <div class="px-3 py-3 border-t border-line">
                <div class="flex items-center gap-3 px-3 pb-3">
                    <x-avatar :user="Auth::user()" size="size-10" />
                    <div class="min-w-0">
                        <p class="font-semibold text-ink truncate">{{ Auth::user()->username }}</p>
                        <p class="text-sm text-muted truncate">{{ Auth::user()->email }}</p>
                    </div>
                </div>

                <ul class="space-y-1">
                    <li>
                        <x-responsive-nav-link href="{{ route('users.show', Auth::user()->username) }}" :active="false">
                            <i class="fa-solid fa-id-badge w-5 text-muted" aria-hidden="true"></i>
                            {{ __('Mi perfil público') }}
                        </x-responsive-nav-link>
                    </li>
                    <li>
                        <x-responsive-nav-link href="{{ route('bookmarks.index') }}" :active="request()->routeIs('bookmarks.index')">
                            <i class="fa-solid fa-bookmark w-5 text-muted" aria-hidden="true"></i>
                            Guardados
                        </x-responsive-nav-link>
                    </li>
                    <li>
                        <x-responsive-nav-link href="{{ route('profile.show') }}" :active="request()->routeIs('profile.show')">
                            <i class="fa-solid fa-gear w-5 text-muted" aria-hidden="true"></i>
                            {{ __('Perfil') }}
                        </x-responsive-nav-link>
                    </li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}" x-data>
                            @csrf
                            <x-responsive-nav-link href="{{ route('logout') }}" @click.prevent="$root.submit();" :active="false">
                                <i class="fa-solid fa-right-from-bracket w-5 text-muted" aria-hidden="true"></i>
                                {{ __('Cerrar sesión') }}
                            </x-responsive-nav-link>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    @endauth

    {{-- Barra de pestañas (solo móvil): lo de todos los días, al alcance del pulgar --}}
    <nav class="tabbar" aria-label="Accesos rápidos">
        <a href="{{ route('homepage') }}" class="tabbar-item" @if (request()->routeIs('homepage')) aria-current="page" @endif>
            <i class="fa-solid fa-ranking-star" aria-hidden="true"></i>
            Inicio
        </a>
        <a href="{{ route('mapa') }}" class="tabbar-item" @if (request()->routeIs('mapa')) aria-current="page" @endif>
            <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
            Mapa
        </a>
        <a href="{{ route('ranking') }}" class="tabbar-item" @if (request()->routeIs('ranking')) aria-current="page" @endif>
            <i class="fa-solid fa-people-group" aria-hidden="true"></i>
            Ranking
        </a>
        <button type="button" class="tabbar-item" x-on:click="open = false; $dispatch('open-palette')">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            Buscar
        </button>
        @auth
            <a href="{{ route('notifications.index') }}" class="tabbar-item" @if (request()->routeIs('notifications.index')) aria-current="page" @endif>
                <i class="fa-solid fa-bell" aria-hidden="true"></i>
                Avisos
                @if ($unreadNotifications)
                    <span class="tabbar-badge">{{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}<span class="sr-only"> sin leer</span></span>
                @endif
            </a>
            <a href="{{ route('users.show', Auth::user()->username) }}" class="tabbar-item"
                @if (request()->is('u/'.Auth::user()->username)) aria-current="page" @endif>
                <i class="fa-solid fa-id-badge" aria-hidden="true"></i>
                Mi perfil
            </a>
        @else
            <a href="{{ route('login') }}" class="tabbar-item">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                Entrar
            </a>
        @endauth
    </nav>
</header>
