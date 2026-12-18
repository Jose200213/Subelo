<x-guest-layout>
    <x-slot name="title">Crear cuenta</x-slot>

    {{-- El álbum recibe solo el nombre de usuario (old), nunca el nombre real --}}
    <x-authentication-card title="Ficha por Súbelo" modo="register" :usuario="old('username', '')">
        {{-- Cada error sale una sola vez, debajo de su campo. El resumen solo recoge
             los que no pertenecen a ningún campo de este formulario. --}}
        <x-validation-errors class="mb-5" :except="['name', 'username', 'email', 'province_id', 'password', 'password_confirmation', 'terms']" />

        <form method="POST" action="{{ route('register') }}" class="acceso-form" data-acceso-form>
            @csrf

            <div class="acceso-fila">
                <div class="acceso-campo">
                    <x-label for="name" value="{{ __('Nombre') }}" />
                    <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required
                        autofocus autocomplete="name"
                        aria-describedby="name-help{{ $errors->has('name') ? ' name-error' : '' }}"
                        :aria-invalid="$errors->has('name') ? 'true' : null" />
                    <p id="name-help" class="acceso-ayuda">Privado: no sale en el foro.</p>
                    <x-input-error for="name" id="name-error" class="acceso-error" />
                </div>

                <div class="acceso-campo">
                    <x-label for="username" value="{{ __('Nombre de usuario') }}" />
                    <x-input id="username" class="block mt-1 w-full" type="text" name="username" :value="old('username')"
                        required autocomplete="nickname" minlength="3" maxlength="30" spellcheck="false" autocapitalize="off"
                        aria-describedby="username-help{{ $errors->has('username') ? ' username-error' : '' }}"
                        :aria-invalid="$errors->has('username') ? 'true' : null" data-acceso-usuario />
                    <p id="username-help" class="acceso-ayuda" data-acceso-usuario-ayuda>3 a 30: letras, números, - o _</p>
                    <x-input-error for="username" id="username-error" class="acceso-error" />
                </div>
            </div>

            <div class="acceso-fila">
                <div class="acceso-campo">
                    <x-label for="email" value="{{ __('Correo electrónico') }}" />
                    <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')"
                        required autocomplete="email" spellcheck="false"
                        :aria-invalid="$errors->has('email') ? 'true' : null"
                        :aria-describedby="$errors->has('email') ? 'email-error' : null" />
                    <x-input-error for="email" id="email-error" class="acceso-error" />
                </div>

                {{-- Opcional (se cambia en los ajustes): solo la provincia, nunca el pueblo --}}
                <div class="acceso-campo">
                    <x-label for="province_id" value="{{ __('Provincia (opcional)') }}" />
                    <select id="province_id" name="province_id" class="block mt-1 w-full"
                        aria-describedby="province_id-help{{ $errors->has('province_id') ? ' province_id-error' : '' }}"
                        @if ($errors->has('province_id')) aria-invalid="true" @endif>
                        <option value="">Sin elegir</option>
                        @foreach (App\Models\Province::opciones() as $id => $nombre)
                            <option value="{{ $id }}" @selected((string) old('province_id') === (string) $id)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <p id="province_id-help" class="acceso-ayuda">Para ver qué se juega cerca.</p>
                    <x-input-error for="province_id" id="province_id-error" class="acceso-error" />
                </div>
            </div>

            {{-- Fortify valida la confirmación dentro de «password» (regla confirmed): su error sale
                 bajo las dos casillas, unido a ambas --}}
            <div class="acceso-fila">
                <div class="acceso-campo">
                    <x-label for="password" value="{{ __('Contraseña') }}" />
                    <x-password-input id="password" name="password" required autocomplete="new-password"
                        :aria-invalid="$errors->has('password') ? 'true' : null"
                        :aria-describedby="$errors->has('password') ? 'password-error' : null" />
                </div>

                <div class="acceso-campo">
                    <x-label for="password_confirmation" value="{{ __('Repite la contraseña') }}" />
                    <x-password-input id="password_confirmation" name="password_confirmation" required
                        autocomplete="new-password"
                        :aria-invalid="$errors->has('password') ? 'true' : null"
                        :aria-describedby="$errors->has('password') ? 'password-error' : null" />
                </div>

                <x-input-error for="password" id="password-error" class="acceso-error acceso-error-fila" />
            </div>

            @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                <div>
                    <label for="terms" class="acceso-condiciones">
                        <x-checkbox name="terms" id="terms" required class="mt-0.5"
                            :aria-invalid="$errors->has('terms') ? 'true' : null"
                            :aria-describedby="$errors->has('terms') ? 'terms-error' : null" />
                        <span>
                            {!! __('Estoy de acuerdo con los :terms_of_service y la :privacy_policy', [
                                'terms_of_service' => '<a target="_blank" rel="noopener" href="'.route('terms.show').'" class="link">'.__('Condiciones del servicio').'</a>',
                                'privacy_policy' => '<a target="_blank" rel="noopener" href="'.route('policy.show').'" class="link">'.__('Política de privacidad').'</a>',
                            ]) !!}
                        </span>
                    </label>
                    <x-input-error for="terms" id="terms-error" class="acceso-error" />
                </div>
            @endif

            <x-button class="acceso-enviar" data-acceso-enviar data-texto-enviando="Creando tu cuenta…">
                <span class="acceso-spinner" aria-hidden="true"></span>
                <span data-acceso-texto>Crear cuenta</span>
            </x-button>
        </form>

        <p class="acceso-cambio">
            ¿Ya tienes cuenta?
            <a href="{{ route('login') }}" class="link">Inicia sesión</a>
        </p>
    </x-authentication-card>
</x-guest-layout>
