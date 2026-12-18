<x-guest-layout>
    <x-slot name="title">Recuperar contraseña</x-slot>

    <x-authentication-card title="Recupera tu contraseña"
        intro="Dinos tu correo electrónico y te enviaremos un enlace para elegir una contraseña nueva.">
        @session('status')
            <p class="notice mb-5" role="status">{{ $value }}</p>
        @endsession

        <x-validation-errors class="mb-5" />

        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf

            <div>
                <x-label for="email" value="{{ __('Correo electrónico') }}" />
                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')"
                    required autofocus autocomplete="username" />
            </div>

            <x-button class="w-full !min-h-12 text-base">
                {{ __('Enviar enlace de restablecimiento') }}
            </x-button>
        </form>

        <p class="mt-6 text-center">
            <a class="link" href="{{ route('login') }}">Volver a iniciar sesión</a>
        </p>
    </x-authentication-card>
</x-guest-layout>
