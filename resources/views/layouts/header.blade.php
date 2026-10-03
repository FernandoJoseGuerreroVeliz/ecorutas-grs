<header class="app-header">
    <div class="header-left">
        <!-- Toggle button to collapse/expand left menu -->
        <button type="button" id="sidebarToggleBtn" class="btn-toggle-sidebar" aria-label="Alternar menú lateral" title="Contraer/Expandir menú">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <!-- Brand / Logo -->
        <a href="{{ url('/dashboard') }}" class="header-brand">
            <span class="header-brand-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M19.5 8H17V4c0-.55-.45-1-1-1H3c-.55 0-1 .45-1 1v12c0 .55.45 1 1 1h1.05c.23 1.69 1.68 3 3.45 3s3.22-1.31 3.45-3h4.1c.23 1.69 1.68 3 3.45 3s3.22-1.31 3.45-3H22c.55 0 1-.45 1-1v-5l-3.5-4zM6.5 18c-.83 0-1.5-.67-1.5-1.5S5.67 15 6.5 15s1.5.67 1.5 1.5S7.33 18 6.5 18zm11 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zM17 10h2.5l2 3H17v-3z"/>
                </svg>
            </span>
            <span class="header-brand-text">EcoRutas</span>
        </a>
    </div>

    <div class="header-center">
        <!-- Paleta Selector: COLOR -->
        <div class="header-pill-group">
            <span class="header-group-label">COLOR:</span>
            <div class="pill-switch" id="colorSwitch">
                <span class="pill-switch-indicator" aria-hidden="true"></span>
                <button type="button" class="pill-btn" data-color="p1" id="colorP1">P1 (Verde Corp)</button>
                <button type="button" class="pill-btn active" data-color="p2" id="colorP2">P2 (Verde & Ámbar)</button>
            </div>
        </div>

        <!-- Fuente Selector: FUENTE -->
        <div class="header-pill-group">
            <span class="header-group-label">FUENTE:</span>
            <div class="pill-switch" id="fontSwitch">
                <span class="pill-switch-indicator" aria-hidden="true"></span>
                <button type="button" class="pill-btn active" data-target-font="poppins" id="fontPoppins">Poppins + Inter</button>
                <button type="button" class="pill-btn" data-target-font="outfit" id="fontOutfit">Outfit</button>
            </div>
        </div>

        <!-- Reloj y Fecha en Vivo -->
        <div class="header-clock-widget">
            <div class="clock-time" id="headerLiveClock">05 : 18 : 12 PM</div>
            <div class="clock-date" id="headerLiveDate">Vie, 4 Set.</div>
        </div>
    </div>

    <div class="header-right">
        <!-- Avatar de Usuario (Enlace a Perfil Jetstream) -->
        <a href="{{ route('profile.show') }}" class="header-user-badge" title="Mi Perfil - {{ auth()->user()->name ?? 'Usuario' }}" style="text-decoration: none; overflow: hidden; display: inline-flex; align-items: center; justify-content: center;">
            @if (Laravel\Jetstream\Jetstream::managesProfilePhotos() && auth()->user()?->profile_photo_path)
                <img class="w-full h-full object-cover rounded-full" src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" />
            @else
                <span>{{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}</span>
            @endif
        </a>

        <!-- Botón Salir -->
        <form action="{{ route('logout') }}" method="POST" class="header-logout-form" style="display: inline;">
            @csrf
            <button type="submit" class="header-logout-btn" title="Cerrar sesión">
                Salir
            </button>
        </form>

        <!-- Botón Marcación Diaria -->
        <button type="button" class="btn-marcacion" id="btnMarcacionDiaria">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Marcación Diaria</span>
        </button>

        <!-- Botón oculto/accesible de cambio de tema -->
        <button type="button" id="themeToggleBtn" class="header-theme-btn" aria-label="Cambiar tema" title="Alternar tema">
            <svg id="themeIconSun" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
            </svg>
            <svg id="themeIconMoon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
            </svg>
        </button>
    </div>
</header>
