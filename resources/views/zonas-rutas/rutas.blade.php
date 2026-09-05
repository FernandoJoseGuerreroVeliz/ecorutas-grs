{{-- 
============================================================================
MÓDULO: ZONAS Y RUTAS -> Rutas de Recojo
============================================================================
Archivo: resources/views/zonas-rutas/rutas.blade.php
Controlador: App\Http\Controllers\ZonasRutas\ZonaRutaController@rutas
Ruta: zonas.rutas (GET /zonas-rutas/rutas)

Dónde trabajar:
- Trazado de recorridos calle por calle, puntos de inicio, puntos de descarga
  en botaderos/plantas de transferencia y optimización de trayectorias.
--}}
@extends('layouts.app')

@section('title', 'Rutas de Recojo - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO ZONAS Y RUTAS / RUTAS</span>
            </div>
            <h1 class="banner-title">Rutas de Recojo</h1>
            <p class="banner-subtitle">Trazado secuencial y optimización de itinerarios de recolección</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled">
            <div class="card-icon-amber">📍</div>
            <div>
                <h2 class="card-title-text">Itinerarios y Puntos Críticos</h2>
                <p class="card-subtitle-text">Secuencia de calles y contenedores de alta prioridad</p>
            </div>
        </div>
        <p style="color: var(--text-subtitles); line-height: 1.6;">
            Aquí el equipo puede renderizar el mapa interactivo de rutas, calcular kilometraje estimado y combustible requerido.
        </p>
    </div>
@endsection
