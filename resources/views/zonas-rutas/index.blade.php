{{-- 
============================================================================
MÓDULO: ZONAS Y RUTAS -> Zonas y Perímetros
============================================================================
Archivo: resources/views/zonas-rutas/index.blade.php
Controlador: App\Http\Controllers\ZonasRutas\ZonaRutaController@index
Ruta: zonas.index (GET /zonas-rutas)

Variables disponibles desde el controlador:
- $zonas: Array / Colección de perímetros y sectores urbanos activos.

Dónde trabajar:
- Mapeo GIS, visualización de polígonos con Leaflet / Mapbox / Google Maps,
  delimitación de sectores y edición de perímetros de servicio.
--}}
@extends('layouts.app')

@section('title', 'Zonas y Perímetros - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO ZONAS Y RUTAS</span>
            </div>
            <h1 class="banner-title">Zonas y Perímetros</h1>
            <p class="banner-subtitle">Delimitación geográfica de sectores urbanos para el servicio de recojo</p>
        </div>
        <div class="banner-action">
            <button type="button" class="btn-iniciar-recorrido" onclick="mostrarAppModal({ title: 'Gestión de Zonas', message: 'El formulario de registro de nueva zona está en proceso de configuración técnica.', type: 'info' })">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>Nueva Zona</span>
            </button>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Sectores Operativos</h2>
                    <p class="card-subtitle-text">Cuadrantes asignados para cobertura de recojo municipal</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($zonas) }} Zonas</span>
        </div>

        <div class="attendance-list">
            @forelse ($zonas as $zona)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar" style="border-radius: 8px;">
                            🗺️
                        </div>
                        <div>
                            <div class="attendance-name">{{ $zona['nombre'] }}</div>
                            <div class="attendance-detail">{{ $zona['descripcion'] }} — Rutas activas: {{ $zona['rutas_count'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $zona['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay zonas configuradas.</p>
            @endforelse
        </div>
    </div>
@endsection
