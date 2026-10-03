<x-guest-layout>
    <x-authentication-card>
        <x-slot name="logo">
            <x-authentication-card-logo />
        </x-slot>

        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-gray-100">Iniciar Sesión</h1>
            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">Bienvenido a {{ config('app.name', 'EcoRutas') }}</p>
        </div>

        <x-validation-errors class="mb-4" />

        @session('status')
            <div class="mb-4 font-medium text-sm text-emerald-600 dark:text-emerald-400">
                {{ $value }}
            </div>
        @endsession

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div>
                <x-label for="email" value="Correo Electrónico" />
                <x-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" placeholder="ejemplo@ecorutas.com" />
            </div>

            <div class="mt-4">
                <x-label for="password" value="Contraseña" />
                <x-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" placeholder="••••••••" />
            </div>

            <div class="flex items-center justify-between mt-4">
                <label for="remember_me" class="flex items-center cursor-pointer">
                    <x-checkbox id="remember_me" name="remember" />
                    <span class="ms-2 text-sm text-gray-600 dark:text-gray-400">Recordarme</span>
                </label>

                @if (Route::has('password.request'))
                    <a class="text-sm text-gray-600 dark:text-gray-400 hover:text-emerald-700 dark:hover:text-emerald-400 hover:underline" href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>

            <div class="mt-6">
                <x-button class="w-full justify-center py-2.5 bg-emerald-800 hover:bg-emerald-700 active:bg-emerald-900">
                    Iniciar Sesión
                </x-button>
            </div>

            <div class="mt-6 text-center text-sm text-gray-600 dark:text-gray-400">
                ¿No tienes una cuenta?
                <a href="{{ route('register') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                    Crear cuenta
                </a>
            </div>
        </form>
    </x-authentication-card>
</x-guest-layout>
