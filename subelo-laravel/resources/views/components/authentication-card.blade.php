@props(['title' => null, 'intro' => null, 'modo' => null, 'usuario' => ''])

{{-- Pantallas de acceso. A la izquierda, el formulario (lo importante); a la derecha, una página
     del álbum con tu hueco (<x-acceso.album>). `modo`: login o register (pestañas + álbum con
     cromos); sin modo (recuperar contraseña, 2FA, confirmar…), la versión sencilla: solo el dorso
     de tu cromo y, en móvil, nada más que el formulario. Estilos: .acceso* en app.css --}}
@php
    $album = in_array($modo, ['login', 'register'], true) ? $modo : 'sencillo';
@endphp

<div class="acceso" data-acceso="{{ $album }}">
    <div class="acceso-col">
        <header class="acceso-head">
            <a href="{{ route('homepage') }}" class="acceso-logo" aria-label="Súbelo, ir al inicio">
                <x-application-mark class="h-10 w-10" aria-hidden="true" />
            </a>

            <div class="acceso-head-acciones">
                <a href="{{ route('homepage') }}" class="acceso-volver">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span class="acceso-volver-texto">Volver al inicio</span>
                </a>
                <x-theme-toggle />
            </div>
        </header>

        <main id="contenido" tabindex="-1" class="acceso-main">
            <div class="acceso-form-wrap auth-enter">
                @if ($album !== 'sencillo')
                    {{-- Dos páginas reales (/login y /register): son enlaces, no pestañas de JavaScript.
                         La marca viaja de una a otra con View Transitions (mismo nombre en las dos) --}}
                    <nav class="acceso-tabs" aria-label="Acceso" data-actual="{{ $album }}">
                        <span class="acceso-tabs-marca" aria-hidden="true" style="view-transition-name: acceso-pestana"></span>
                        <a href="{{ route('login') }}" class="acceso-tab" @if ($album === 'login') aria-current="page" @endif>Iniciar sesión</a>
                        <a href="{{ route('register') }}" class="acceso-tab" @if ($album === 'register') aria-current="page" @endif>Crear cuenta</a>
                    </nav>
                @endif

                @if ($title)
                    <h1 class="acceso-titulo display">{{ $title }}</h1>
                @endif
                @if ($intro)
                    <p class="acceso-intro">{{ $intro }}</p>
                @endif

                <div class="acceso-cuerpo">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>

    {{-- Tras un error del servidor la página vuelve sin la presentación del álbum (ya la vio) --}}
    <x-acceso.album :modo="$album" :usuario="$usuario" :entrada="$errors->isEmpty()" />
</div>
