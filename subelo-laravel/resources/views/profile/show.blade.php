<x-app-layout>
    <x-slot name="title">Perfil</x-slot>

    <div>
        <div class="max-w-6xl mx-auto py-6 lg:py-10 sm:px-6">
            <div class="px-4 sm:px-0 mb-8">
                <h1 class="display text-4xl sm:text-5xl text-ink">{{ __('Perfil') }}</h1>
                <p class="mt-1 text-muted">Tus datos, tu contraseña y la seguridad de tu cuenta.</p>
            </div>

            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')

                <x-section-border />
            @endif

            <div class="mt-10 sm:mt-0 scroll-mt-24" id="provincia">
                @livewire(App\Livewire\UpdateProvinceForm::class)
            </div>

            <x-section-border />

            @if (Laravel\Fortify\Features::enabled(Laravel\Fortify\Features::updatePasswords()))
                <div class="mt-10 sm:mt-0">
                    @livewire('profile.update-password-form')
                </div>

                <x-section-border />
            @endif

            @if (Laravel\Fortify\Features::canManageTwoFactorAuthentication())
                <div class="mt-10 sm:mt-0">
                    @livewire('profile.two-factor-authentication-form')
                </div>

                <x-section-border />
            @endif

            <div class="mt-10 sm:mt-0">
                @livewire('profile.logout-other-browser-sessions-form')
            </div>

            @if (Laravel\Jetstream\Jetstream::hasAccountDeletionFeatures())
                <x-section-border />

                <div class="mt-10 sm:mt-0">
                    @livewire('profile.delete-user-form')
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
