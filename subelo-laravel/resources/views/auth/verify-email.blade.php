<x-guest-layout>
    <x-slot name="title">Confirma tu correo</x-slot>

    <x-authentication-card title="Confirma tu correo"
        intro="Antes de seguir, abre el enlace que te hemos enviado por correo. Si no te ha llegado, te mandamos otro.">
        @if (session('status') == 'verification-link-sent')
            <p class="notice mb-5" role="status">
                Te hemos enviado un enlace nuevo al correo de tu perfil.
            </p>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-button type="submit" class="acceso-enviar">
                Enviar otro enlace
            </x-button>
        </form>

        <div class="acceso-cambio flex flex-wrap items-center justify-center gap-x-5 gap-y-2">
            <a href="{{ route('profile.show') }}" class="link">Cambiar mi correo</a>

            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf

                <button type="submit" class="link cursor-pointer min-h-11">
                    Cerrar sesión
                </button>
            </form>
        </div>
    </x-authentication-card>
</x-guest-layout>
