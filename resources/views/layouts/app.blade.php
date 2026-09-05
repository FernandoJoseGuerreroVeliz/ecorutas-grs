<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Inicio') - {{ config('app.name', 'EcoRutas') }}</title>

    <!-- Google / Bunny Fonts: Instrument Sans, Poppins, Inter, Outfit -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|poppins:400,500,600,700,800|inter:400,500,600,700|outfit:400,500,600,700" rel="stylesheet" />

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

    <!-- CSS del Layout Principal (Compatible con Vite y fallback con asset) -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/layout/layout.css', 'resources/js/layout/layout.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/layout/layout.css') }}">
        <script src="{{ asset('js/layout/layout.js') }}" defer></script>
    @endif

    <!-- Estilos adicionales por página -->
    @stack('styles')
</head>
<body class="layout-body">
    <!-- Header superior de ancho completo (#2E3B23) como en la imagen -->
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
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Botón flotante de ayuda (?) -->
    <button type="button" class="floating-help-btn" id="floatingHelpBtn" aria-label="Centro de ayuda" title="Ayuda y soporte">
        ?
    </button>

    <!-- Scripts adicionales por página -->
    @stack('scripts')
</body>
</html>
