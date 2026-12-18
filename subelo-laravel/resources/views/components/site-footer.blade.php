{{-- Pie de página común: la marca, los enlaces y la nota del proyecto --}}
<footer class="mt-16 border-t border-line bg-surface">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 flex flex-col items-center text-center gap-5">
        <div class="flex flex-col items-center gap-2">
            <div class="inline-flex items-center gap-2.5">
                <x-application-mark class="h-9 w-9 shrink-0" aria-hidden="true" />
                <span class="display text-base text-ink">Súbelo</span>
            </div>
            <p class="text-sm text-muted">
                El foro del deporte de barrio. Si te gusta, súbelo.
            </p>
        </div>

        <nav aria-label="Pie de página">
            <ul class="flex flex-wrap justify-center gap-x-6 gap-y-0 sm:gap-y-2 text-sm">
                <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('homepage') }}">Inicio</a></li>
                <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('ranking') }}">Ranking</a></li>
                @guest
                    <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('login') }}">Iniciar sesión</a></li>
                    <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('register') }}">Crear cuenta</a></li>
                @else
                    <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('posts.mine') }}">Mis posts</a></li>
                    <li><a class="link inline-flex items-center min-h-11 sm:min-h-0" href="{{ route('profile.show') }}">Perfil</a></li>
                @endguest
            </ul>
        </nav>

        <div class="w-full pt-4 border-t border-line flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs text-muted">
            <p>Hecho con Laravel y Livewire</p>

            {{-- Solo donde hay teclado físico --}}
            <button type="button" class="link hidden md:inline-flex items-center gap-1.5 text-xs cursor-pointer" x-data
                x-on:click="$dispatch('open-shortcuts')">
                <kbd class="kbd" aria-hidden="true">?</kbd> Atajos de teclado
            </button>
        </div>
    </div>
</footer>
