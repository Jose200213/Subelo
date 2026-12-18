<x-guest-layout>
    <x-slot name="title">Confirmar contraseña</x-slot>

    <x-authentication-card title="Confirma tu contraseña"
        intro="Es una zona protegida: por tu seguridad, confirma tu contraseña para continuar.">
        <x-validation-errors class="mb-5" />

        <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
            @csrf

            <div>
                <x-label for="password" value="{{ __('Contraseña') }}" />
                <x-password-input id="password" name="password" required
                    autocomplete="current-password" autofocus />
            </div>

            <x-button class="w-full !min-h-12 text-base">
                {{ __('Confirmar') }}
            </x-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
