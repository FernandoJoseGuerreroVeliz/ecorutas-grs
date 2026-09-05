@extends('layouts.app')

@section('title', 'Sistema de Gestión de Recojo - EcoRutas')

@section('content')
    <!-- Banner Principal (Verde Oliva #6B8F47) -->
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>SISTEMA ACTIVO</span>
            </div>
            <h1 class="banner-title">Sistema de Gestión de Recojo</h1>
            <p class="banner-subtitle">Monitoreo en tiempo real de vehículos, personal y zonas asignadas</p>
        </div>
        <div class="banner-action">
            <button type="button" class="btn-iniciar-recorrido" id="btnIniciarRecorrido">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393z"/>
                </svg>
                <span>Iniciar Recorrido del Día</span>
            </button>
        </div>
    </div>

    <!-- 4 Tarjetas de Métricas -->
    <div class="stats-grid">
        <!-- Tarjeta 1: Vehículos -->
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                    </svg>
                </div>
                <span class="stat-pill-badge">Activos</span>
            </div>
            <div class="stat-value">2</div>
            <div class="stat-label">Vehículos Registrados</div>
        </div>

        <!-- Tarjeta 2: Personal Técnico -->
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <span class="stat-pill-badge">Presente</span>
            </div>
            <div class="stat-value">4</div>
            <div class="stat-label">Personal Técnico</div>
        </div>

        <!-- Tarjeta 3: Zonas Asignadas -->
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <span class="stat-pill-badge">Activa</span>
            </div>
            <div class="stat-value">1</div>
            <div class="stat-label">Zonas Asignadas</div>
        </div>

        <!-- Tarjeta 4: Programaciones -->
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <span class="stat-pill-badge">Hoy</span>
            </div>
            <div class="stat-value">1</div>
            <div class="stat-label">Programaciones</div>
        </div>
    </div>

    <!-- Grilla Inferior (2 Columnas: Mapa y Asistencias) -->
    <div class="dashboard-bottom-grid">
        <!-- Tarjeta Izquierda: Mapa de Zonas y Rutas -->
        <div class="app-card map-card">
            <div class="card-header-styled">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Mapa de Zonas y Rutas</h2>
                    <p class="card-subtitle-text">Perímetro activo — Sector Chiclayo Centro</p>
                </div>
            </div>

            <!-- Visualizador de Mapa Estilizado -->
            <div class="map-container">
                <svg class="map-svg" viewBox="0 0 650 320" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
                    <!-- Patrón de cuadrícula tipo mapa -->
                    <defs>
                        <pattern id="mapGrid" width="65" height="64" patternUnits="userSpaceOnUse">
                            <path d="M 65 0 L 0 0 0 64" fill="none" stroke="#d5e0cd" stroke-width="1.2"/>
                        </pattern>
                    </defs>

                    <!-- Fondo base del mapa -->
                    <rect width="100%" height="100%" fill="#e4ece0" />
                    <rect width="100%" height="100%" fill="url(#mapGrid)" />

                    <!-- Perímetro Exterior punteado en verde oscuro (#2E3B23) -->
                    <polygon
                        points="190,40 370,35 565,145 560,285 205,290 145,175"
                        fill="none"
                        stroke="#2E3B23"
                        stroke-width="2.5"
                        stroke-dasharray="8,6"
                        stroke-linejoin="round"
                    />

                    <!-- Polígono interior de ruta activa en amarillo/ámbar (#eab308 / #F6D998) -->
                    <polygon
                        points="245,75 320,55 500,165 340,270 240,240 185,150"
                        fill="rgba(246, 217, 152, 0.22)"
                        stroke="#f59e0b"
                        stroke-width="3.5"
                        stroke-linejoin="round"
                    />

                    <!-- Etiqueta Central de la Zona -->
                    <text x="340" y="175" text-anchor="middle" font-family="'Poppins', sans-serif" font-weight="800" font-size="14" fill="#2E3B23" letter-spacing="1.2">
                        SECTOR CHICLAYO CENTRO
                    </text>

                    <!-- Marcador de inicio (Punto Verde con halo blanco) -->
                    <circle cx="245" cy="75" r="7.5" fill="#22c55e" stroke="#ffffff" stroke-width="3" />

                    <!-- Marcador de fin/alerta (Punto Rojo con halo blanco) -->
                    <circle cx="340" cy="270" r="7.5" fill="#ef4444" stroke="#ffffff" stroke-width="3" />
                </svg>
            </div>
        </div>

        <!-- Tarjeta Derecha: Asistencias del Día -->
        <div class="app-card attendance-card">
            <div class="card-header-styled space-between">
                <div class="header-info-group">
                    <div class="card-icon-amber">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="card-title-text">Asistencias del Día</h2>
                        <p class="card-subtitle-text">Turno Mañana · DNI + Clave</p>
                    </div>
                </div>
                <span class="attendance-count-badge">4 / 4</span>
            </div>

            <!-- Lista de Asistentes -->
            <div class="attendance-list">
                <!-- Asistente 1 -->
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar">JP</div>
                        <div>
                            <div class="attendance-name">Juan José Pérez Ramos</div>
                            <div class="attendance-detail">DNI: 12345678 · Conductor</div>
                        </div>
                    </div>
                    <span class="attendance-time-badge">05:52 AM</span>
                </div>

                <!-- Asistente 2 -->
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar">CG</div>
                        <div>
                            <div class="attendance-name">Carlos Alberto Gómez Silva</div>
                            <div class="attendance-detail">DNI: 87654321 · Ayudante</div>
                        </div>
                    </div>
                    <span class="attendance-time-badge">05:58 AM</span>
                </div>

                <!-- Asistente 3 -->
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar">MT</div>
                        <div>
                            <div class="attendance-name">María Elena Torres Vela</div>
                            <div class="attendance-detail">DNI: 45678912 · Ayudante</div>
                        </div>
                    </div>
                    <span class="attendance-time-badge">06:01 AM</span>
                </div>

                <!-- Asistente 4 -->
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar">RS</div>
                        <div>
                            <div class="attendance-name">Roberto Sánchez (Reserva)</div>
                            <div class="attendance-detail">DNI: 23456789 · Conductor</div>
                        </div>
                    </div>
                    <span class="attendance-time-badge">05:45 AM</span>
                </div>
            </div>
        </div>
    </div>
@endsection
