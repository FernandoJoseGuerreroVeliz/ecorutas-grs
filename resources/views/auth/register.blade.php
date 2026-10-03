<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Crear Cuenta</h1>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Únete a {{ config('app.name', 'EcoRutas') }}</p>
        </div>

        <x-validation-errors class="mb-4" />

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div>
                <x-label for="name" value="Nombre Completo" />
                <x-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Juan Pérez" />
            </div>

            <div class="mt-4">
                <x-label for="email" value="Correo Electrónico" />
                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="ejemplo@ecorutas.com" />
            </div>

            <div class="mt-4">
                <x-label for="password" value="Contraseña" />
                <x-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" placeholder="••••••••" />
            </div>

            <div class="mt-4">
                <x-label for="password_confirmation" value="Confirmar Contraseña" />
                <x-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" placeholder="••••••••" />
            </div>

            @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                <div class="mt-4">
                    <x-label for="terms">
                        <div class="flex items-center">
                            <x-checkbox name="terms" id="terms" required />

                            <div class="ms-2 text-sm text-gray-600 dark:text-gray-400">
                                Acepto los <a target="_blank" href="{{ route('terms.show') }}" class="underline text-emerald-700 dark:text-emerald-400 hover:text-emerald-600">términos de servicio</a> y la <a target="_blank" href="{{ route('policy.show') }}" class="underline text-emerald-700 dark:text-emerald-400 hover:text-emerald-600">política de privacidad</a>
                            </div>
                        </div>
                    </x-label>
                </div>
            @endif

            <div class="mt-6">
                <x-button class="w-full justify-center py-2.5 bg-emerald-800 hover:bg-emerald-700 active:bg-emerald-900">
                    Crear Cuenta
                </x-button>
            </div>

            <div class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
                ¿Ya tienes una cuenta?
                <a href="{{ route('login') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                    Iniciar sesión
                </a>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
