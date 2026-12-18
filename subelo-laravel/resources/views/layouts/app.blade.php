<!DOCTYPE html>
<html lang="es">

<head>
    @include('layouts.partials.head')
</head>

<body class="min-h-screen flex flex-col">
    <a href="#contenido" class="skip-link">Saltar al contenido</a>

    @livewire('navigation-menu')

    {{-- Aviso de suspensión (tarjeta amarilla) --}}
    @auth
        @if ($suspension = Auth::user()->activeSuspension())
            <div class="bg-warn-soft border-b border-warn-line text-warn-text" role="alert">
                <div class="max-w-7xl mx-auto py-3 px-4 sm:px-6 text-sm flex gap-3 items-start">
                    <span class="mt-0.5 inline-block w-3 h-4 rounded-[3px] bg-warn shrink-0" aria-hidden="true"></span>
                    <div class="min-w-0">
                        <p>
                            <strong>Tu cuenta está suspendida hasta el {{ $suspension->expires_at->format('d/m/Y H:i') }}.</strong>
                            Puedes leer, pero no publicar, comentar, votar ni reportar. Motivo: {{ $suspension->reason }}
                        </p>

                        {{-- Apelar (una vez por suspensión) o ver cómo va la apelación --}}
                        <livewire:appeal-sanction :sanction="$suspension" :key="'appeal-'.$suspension->id" />
                    </div>
                </div>
            </div>
        @endif
    @endauth

    {{-- Cabecera de página opcional (perfil, notificaciones…) --}}
    @if (isset($header))
        <div class="border-b border-line bg-surface">
            <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6">
                {{ $header }}
            </div>
        </div>
    @endif

    <main id="contenido" tabindex="-1" class="flex-1 focus:outline-none">
        {{ $slot }}
    </main>

    @unless (request()->routeIs('mapa'))
        <x-site-footer />
    @endunless

    {{-- Avisos flotantes (fuera de la cabecera: su desenfoque atraparía un elemento fijo) --}}
    <x-banner />

    {{-- Búsqueda rápida (Ctrl K) y ayuda de atajos (?) --}}
    <livewire:quick-search />

    {{-- Asistente flotante de Súbelo (solo con sesión y cuando la IA está activa; oculto en /pregunta y /mensajes*) --}}
    @auth
        @if (App\Support\Asistente\Ayudante::activo() && ! request()->routeIs('pregunta.index', 'messages.*'))
            <livewire:asistente-flotante />
        @endif
    @endauth

    @stack('modals')

    @livewireScripts
</body>

</html>
