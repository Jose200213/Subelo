{{-- Página de error común. Cada código (403, 404, 419, 429, 500, 503) solo define sus textos.
     No usa la navegación ni componentes Livewire: tiene que poder pintarse aunque algo haya fallado. --}}
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · {{ config('app.name', 'Súbelo') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('theme'); } catch (e) {}
            if (saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    {{-- Precarga de las dos tipografías (solo latín): llegan antes que el CSS las pida y no hay salto --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2') }}">
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    <main class="pitch pitch-draw min-h-screen flex items-center">
        <x-pitch-lines />

        <div class="hero-enter max-w-6xl w-full mx-auto px-4 sm:px-6 py-12">
            <a href="{{ url('/') }}" class="inline-flex items-center rounded-control" aria-label="Súbelo, ir al inicio">
                <x-application-mark class="h-12 w-12" aria-hidden="true" />
            </a>

            <div class="mt-12 flex items-start gap-5 sm:gap-7">
                {{-- La tarjeta del árbitro con el icono del error --}}
                <span class="inline-grid place-items-center w-16 h-24 sm:w-20 sm:h-28 rounded-card shrink-0 -rotate-6 text-2xl sm:text-3xl shadow-pop @yield('card', 'bg-warn text-mint-ink')"
                    aria-hidden="true">
                    <i class="fa-solid @yield('icon', 'fa-circle-exclamation')"></i>
                </span>

                <div class="min-w-0">
                    <p class="score text-2xl text-mint">Error @yield('code')</p>
                    <h1 class="display text-5xl sm:text-7xl text-white mt-1">@yield('heading')</h1>
                </div>
            </div>

            <p class="mt-8 max-w-xl text-lg text-white/85">@yield('message')</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ url('/') }}" class="btn !bg-mint !text-mint-ink hover:!bg-white !px-6 !min-h-12 text-base">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Volver al inicio
                </a>
                @yield('actions')
            </div>
        </div>
    </main>
</body>

</html>
