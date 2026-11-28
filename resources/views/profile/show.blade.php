<x-app-layout>
    <style>
        .eco-profile-input:focus {
            border-color: #6B8F47 !important;
            box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.18) !important;
            outline: none !important;
        }
    </style>

    <div class="dashboard-banner" style="margin-bottom: 1.5rem;">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>CONFIGURACIÓN DE CUENTA</span>
            </div>
            <h1 class="banner-title">Mi Perfil</h1>
            <p class="banner-subtitle">Administra tu información personal, contraseña de acceso, sesiones activas y seguridad de la cuenta</p>
        </div>
    </div>

    <div>
        <div class="max-w-7xl mx-auto py-4 sm:px-2 lg:px-4">
            @if (Laravel\Fortify\Features::canUpdateProfileInformation())
                @livewire('profile.update-profile-information-form')

                <x-section-border />
            @endif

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
