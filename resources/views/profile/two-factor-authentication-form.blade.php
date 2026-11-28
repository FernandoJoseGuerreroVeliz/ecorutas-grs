<x-action-section>
    <x-slot name="title">
        Autenticación en Dos Pasos
    </x-slot>

    <x-slot name="description">
        Añade seguridad adicional a tu cuenta utilizando la verificación en dos pasos.
    </x-slot>

    <x-slot name="content">
        <h3 class="text-lg font-bold" style="color: var(--text-titles, #203B24);">
            @if ($this->enabled)
                @if ($showingConfirmation)
                    Finaliza la activación de la autenticación en dos pasos.
                @else
                    Has activado la autenticación en dos pasos.
                @endif
            @else
                No has activado la autenticación en dos pasos.
            @endif
        </h3>

        <div class="mt-3 max-w-xl text-sm" style="color: var(--text-subtitles, #5C6B5E); line-height: 1.5;">
            <p>
                Cuando la autenticación en dos pasos está habilitada, se te solicitará un código seguro aleatorio durante el inicio de sesión. Puedes obtener este código desde la aplicación Google Authenticator en tu teléfono.
            </p>
        </div>

        @if ($this->enabled)
            @if ($showingQrCode)
                <div class="mt-4 max-w-xl text-sm" style="color: var(--text-subtitles, #5C6B5E);">
                    <p class="font-semibold">
                        @if ($showingConfirmation)
                            Para finalizar la activación, escanea el siguiente código QR con la aplicación autenticadora de tu teléfono o ingresa la clave de configuración y escribe el código OTP generado.
                        @else
                            La autenticación en dos pasos ya está habilitada. Escanea el siguiente código QR con la aplicación autenticadora de tu teléfono o ingresa la clave de configuración.
                        @endif
                    </p>
                </div>

                <div class="mt-4 p-2 inline-block bg-white rounded-lg" style="border: 1px solid #d5e0cd;">
                    {!! $this->user->twoFactorQrCodeSvg() !!}
                </div>

                <div class="mt-4 max-w-xl text-sm" style="color: var(--text-titles, #203B24);">
                    <p class="font-semibold">
                        Clave de Configuración: {{ decrypt($this->user->two_factor_secret) }}
                    </p>
                </div>

                @if ($showingConfirmation)
                    <div class="mt-4">
                        <x-label for="code" value="Código de Verificación" />

                        <x-input id="code" type="text" name="code" class="block mt-1 w-1/2" inputmode="numeric" autofocus autocomplete="one-time-code"
                            wire:model="code"
                            wire:keydown.enter="confirmTwoFactorAuthentication" />

                        <x-input-error for="code" class="mt-2" />
                    </div>
                @endif
            @endif

            @if ($showingRecoveryCodes)
                <div class="mt-4 max-w-xl text-sm" style="color: var(--text-subtitles, #5C6B5E);">
                    <p class="font-semibold">
                        Guarda estos códigos de recuperación en un lugar seguro. Pueden utilizarse para recuperar el acceso a tu cuenta si pierdes tu dispositivo de autenticación.
                    </p>
                </div>

                <div class="grid gap-1 max-w-xl mt-4 px-4 py-4 font-mono text-sm rounded-lg" style="background: #F7F5EE; color: #203B24; border: 1px solid #d5e0cd;">
                    @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
                        <div>{{ $code }}</div>
                    @endforeach
                </div>
            @endif
        @endif

        <div class="mt-5">
            @if (! $this->enabled)
                <x-confirms-password wire:then="enableTwoFactorAuthentication">
                    <x-button type="button" wire:loading.attr="disabled">
                        Habilitar
                    </x-button>
                </x-confirms-password>
            @else
                @if ($showingRecoveryCodes)
                    <x-confirms-password wire:then="regenerateRecoveryCodes">
                        <x-secondary-button class="me-3">
                            Regenerar Códigos de Recuperación
                        </x-secondary-button>
                    </x-confirms-password>
                @elseif ($showingConfirmation)
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                        <x-button type="button" class="me-3" wire:loading.attr="disabled">
                            Confirmar
                        </x-button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="showRecoveryCodes">
                        <x-secondary-button class="me-3">
                            Mostrar Códigos de Recuperación
                        </x-secondary-button>
                    </x-confirms-password>
                @endif

                @if ($showingConfirmation)
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-secondary-button wire:loading.attr="disabled">
                            Cancelar
                        </x-secondary-button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-danger-button wire:loading.attr="disabled">
                            Deshabilitar
                        </x-danger-button>
                    </x-confirms-password>
                @endif

            @endif
        </div>
    </x-slot>
</x-action-section>
