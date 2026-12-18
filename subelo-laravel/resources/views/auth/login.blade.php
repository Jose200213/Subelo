<x-guest-layout>
    <x-slot name="title">Iniciar sesión</x-slot>

    <x-authentication-card title="Vuelve al campo" modo="login">
        @session('status')
            <p class="notice mb-5" role="status">{{ $value }}</p>
        @endsession

        {{-- Cada error sale una sola vez: junto a su campo (Fortify pone el de credenciales y el de
             demasiados intentos en el correo) o aquí, si no es de ningún campo --}}
        <x-validation-errors class="mb-5" :except="['email', 'password', 'remember']" />

        <form method="POST" action="{{ route('login') }}" class="acceso-form" data-acceso-form>
            @csrf

            <div class="acceso-campo">
                <x-label for="email" value="{{ __('Correo electrónico') }}" />
                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required
                    autofocus autocomplete="username" spellcheck="false"
                    :aria-invalid="$errors->has('email') ? 'true' : null"
                    :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                <x-input-error for="email" id="email-error" class="acceso-error" />
            </div>

            <div class="acceso-campo">
                <div class="acceso-campo-cabeza">
                    <x-label for="password" value="{{ __('Contraseña') }}" />
                    @if (Route::has('password.request'))
                        <a class="link text-sm" href="{{ route('password.request') }}">
                            {{ __('¿Olvidaste tu contraseña?') }}
                        </a>
                    @endif
                </div>
                <x-password-input id="password" name="password" required autocomplete="current-password"
                    :aria-invalid="$errors->has('password') ? 'true' : null"
                    :aria-describedby="$errors->has('password') ? 'password-error' : null" />
                <x-input-error for="password" id="password-error" class="acceso-error" />
            </div>

            <label for="remember_me" class="acceso-recordar">
                <x-checkbox id="remember_me" name="remember" />
                <span>{{ __('Recordarme') }}</span>
            </label>

            <x-button class="acceso-enviar" data-acceso-enviar data-texto-enviando="Entrando…">
                <span class="acceso-spinner" aria-hidden="true"></span>
                <span data-acceso-texto>{{ __('Iniciar sesión') }}</span>
            </x-button>
        </form>

        <p class="acceso-cambio">
            ¿Aún no tienes cuenta?
            <a href="{{ route('register') }}" class="link">Crear cuenta</a>
        </p>
    </x-authentication-card>
</x-guest-layout>
