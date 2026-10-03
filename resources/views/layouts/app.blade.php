<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', isset($header) ? $header : 'Inicio') - {{ config('app.name', 'EcoRutas') }}</title>

    <!-- Google / Bunny Fonts: Instrument Sans, Poppins, Inter, Outfit, Figtree -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|poppins:400,500,600,700,800|inter:400,500,600,700|outfit:400,500,600,700|figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Script de inicialización de tema -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
            const font = localStorage.getItem('font') || 'poppins';
            document.documentElement.setAttribute('data-font', font);
        })();
    </script>

    <!-- CSS del Layout Principal y Jetstream/Livewire -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/layout/layout.css', 'resources/js/layout/layout.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/assets/app.css') }}">
        <link rel="stylesheet" href="{{ asset('css/layout/layout.css') }}">
        <script src="{{ asset('js/layout/layout.js') }}" defer></script>
    @endif

    <!-- Livewire Styles -->
    @livewireStyles

    <!-- Estilos adicionales por página -->
    @stack('styles')
</head>
<body class="layout-body font-sans antialiased">
    <x-banner />

    <!-- Header superior de ancho completo (#2E3B23) -->
    @include('layouts.header')

    <div class="app-layout">
        <!-- Overlay para dispositivos móviles -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Barra lateral izquierda (Sidebar contraíble) -->
        @include('layouts.sidebar')

        <!-- Contenedor Principal (Contenido Adaptable) -->
        <div class="app-wrapper">
            <main class="app-body">
                <div class="content-container">
                    @if (isset($header))
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endif

                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Botón flotante de ayuda (?) -->
    <button type="button" class="floating-help-btn" id="floatingHelpBtn" aria-label="Centro de ayuda" title="Ayuda y soporte">
        ?
    </button>

    <!-- Modal Global del Sistema (Reemplazo de alert() y confirm() del navegador) -->
    <div class="modal-overlay" id="globalAppModal" role="dialog" aria-modal="true" style="z-index: 2500;">
        <div class="modal-dialog-confirm" style="max-width: 440px;">
            <div class="confirm-icon-wrap" id="globalAppModalIconWrap">
                <svg id="globalAppModalIcon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="confirm-title" id="globalAppModalTitle">Información</h3>
            <p class="confirm-desc" id="globalAppModalMessage">Mensaje del sistema</p>
            <div class="confirm-actions-row" id="globalAppModalActions">
                <button type="button" class="btn-modal-cancel" id="btnGlobalAppModalCancel" style="display: none;">Cancelar</button>
                <button type="button" class="btn-modal-submit" id="btnGlobalAppModalAccept">Entendido</button>
            </div>
        </div>
    </div>

    <!-- Livewire Modals Stack -->
    @stack('modals')

    <!-- Livewire Scripts -->
    @livewireScripts

    <!-- Scripts adicionales por página -->
    @stack('scripts')
</body>
</html>
