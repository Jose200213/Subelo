<x-guest-layout>
    <x-slot name="title">Verificación en dos pasos</x-slot>

    <x-authentication-card title="Verificación en dos pasos">
        <div x-data="{ recovery: false }">
            <p class="mb-5 text-muted" x-show="! recovery">
                {{ __('Por favor, confirma el acceso a tu cuenta ingresando el código de autenticación proporcionado por tu aplicación de autenticación.') }}
            </p>

            <p class="mb-5 text-muted" x-cloak x-show="recovery">
                {{ __('Por favor, confirma el acceso a tu cuenta ingresando uno de tus códigos de recuperación de emergencia.') }}
            </p>

            <x-validation-errors class="mb-5" />

            <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-5">
                @csrf

                <div x-show="! recovery">
                    <x-label for="code" value="{{ __('Código') }}" />
                    <x-input id="code" class="block mt-1 w-full score text-2xl tracking-[0.3em]" type="text" inputmode="numeric" name="code"
                        autofocus x-ref="code" autocomplete="one-time-code" />
                </div>

                <div x-cloak x-show="recovery">
                    <x-label for="recovery_code" value="{{ __('Código de recuperación') }}" />
                    <x-input id="recovery_code" class="block mt-1 w-full" type="text" name="recovery_code"
                        x-ref="recovery_code" autocomplete="one-time-code" />
                </div>

                <x-button class="w-full !min-h-12 text-base">
                    {{ __('Iniciar sesión') }}
                </x-button>

                <p class="text-center">
                    <button type="button" class="link cursor-pointer min-h-11" x-show="! recovery"
                        x-on:click="recovery = true; $nextTick(() => { $refs.recovery_code.focus() })">
                        {{ __('Usar un código de recuperación') }}
                    </button>

                    <button type="button" class="link cursor-pointer min-h-11" x-cloak x-show="recovery"
                        x-on:click="recovery = false; $nextTick(() => { $refs.code.focus() })">
                        {{ __('Usar un código de autenticación') }}
                    </button>
                </p>
            </form>
        </div>
    </x-authentication-card>
</x-guest-layout>
