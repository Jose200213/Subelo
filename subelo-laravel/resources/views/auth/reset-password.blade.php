<x-guest-layout>
    <x-slot name="title">Nueva contraseña</x-slot>

    <x-authentication-card title="Elige una contraseña nueva">
        <x-validation-errors class="mb-5" />

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div>
                <x-label for="email" value="{{ __('Correo electrónico') }}" />
                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $request->email)"
                    required autofocus autocomplete="username" />
            </div>

            <div>
                <x-label for="password" value="{{ __('Contraseña') }}" />
                <x-password-input id="password" name="password" required
                    autocomplete="new-password" />
            </div>

            <div>
                <x-label for="password_confirmation" value="{{ __('Confirmar contraseña') }}" />
                <x-password-input id="password_confirmation"
                    name="password_confirmation" required autocomplete="new-password" />
            </div>

            <x-button class="w-full !min-h-12 text-base">
                Guardar la contraseña nueva
            </x-button>
        </form>
    </x-authentication-card>
</x-guest-layout>
