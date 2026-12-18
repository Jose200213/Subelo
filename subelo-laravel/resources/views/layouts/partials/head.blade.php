{{-- Cabecera común de los dos layouts (app y guest): título por página, SEO y tema --}}
@php
    $siteName = config('app.name', 'Súbelo');
    // Cada página pasa su propio título con <x-slot name="title"> (o ->title() en Livewire)
    $pageTitle = trim((string) ($title ?? ''));
    $fullTitle = $pageTitle !== '' ? "{$pageTitle} · {$siteName}" : "{$siteName} · El foro del deporte de barrio";
    $metaDescription = trim((string) ($description ?? '')) ?: 'Súbelo es el foro del deporte de barrio: crónicas de fútbol, baloncesto, tenis, pádel, running y más deportes, ordenadas por los votos de la comunidad.';
    $ogImageUrl = trim((string) ($ogImage ?? '')) ?: asset('og-image.png');
    $ogKind = trim((string) ($ogType ?? '')) ?: 'website';
@endphp

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>{{ $fullTitle }}</title>
<meta name="description" content="{{ $metaDescription }}">

{{-- Open Graph: cómo se ve el enlace al compartirlo (LinkedIn, WhatsApp…) --}}
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $pageTitle !== '' ? $pageTitle : $fullTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:type" content="{{ $ogKind }}">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:image" content="{{ $ogImageUrl }}">
<meta property="og:locale" content="es_ES">
<meta name="twitter:card" content="summary_large_image">

<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="alternate icon" href="{{ asset('favicon.ico') }}">
<meta name="theme-color" content="#f5f8f4">

{{-- Tema y densidad antes de pintar (sin parpadeo): la elección guardada o, si no hay, la del sistema --}}
<script>
    (function () {
        var saved = null;
        try { saved = localStorage.getItem('theme'); } catch (e) {}
        var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
        if (dark) {
            document.documentElement.classList.add('dark');
            document.querySelector('meta[name="theme-color"]').setAttribute('content', '#0e100f');
        }
        // Vista compacta de las listas (si se eligió): también antes de pintar, sin salto
        try {
            if (localStorage.getItem('density') === 'compact') {
                document.documentElement.dataset.density = 'compact';
            }
        } catch (e) {}
        // Al entrar directamente a un #ancla (p. ej. tras publicar un comentario), evitar la bajada animada desde arriba
        if (window.location.hash) {
            document.documentElement.style.scrollBehavior = 'auto';
            window.addEventListener('load', function () {
                requestAnimationFrame(function () {
                    document.documentElement.style.removeProperty('scroll-behavior');
                });
            }, { once: true });
        }
    })();
</script>

{{-- Fundido entre páginas (View Transitions entre documentos). En línea para que la página nueva
     lo lea antes de pintarse; los navegadores que no lo admiten lo ignoran. Duración en app.css. --}}
<style>
    @media (prefers-reduced-motion: no-preference) {
        @view-transition { navigation: auto; }
    }
</style>

{{-- Precarga de las dos tipografías (solo latín): llegan antes que el CSS las pida y no hay salto --}}
<link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/dm-sans/files/dm-sans-latin-wght-normal.woff2') }}">
<link rel="preload" as="font" type="font/woff2" crossorigin href="{{ Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
{{-- Hojas propias de una página (el mapa) --}}
@stack('head')
@livewireStyles
