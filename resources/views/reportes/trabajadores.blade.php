{{-- 
============================================================================
MÓDULO: COMENTARIOS Y REPORTES -> Reportes de Trabajadores
============================================================================
Archivo: resources/views/reportes/trabajadores.blade.php
Controlador: App\Http\Controllers\Reportes\ReporteController@trabajadores
Ruta: reportes.trabajadores (GET /reportes/trabajadores)

Variables disponibles desde el controlador:
- $reportes: Array / Colección de novedades reportadas en ruta.

Dónde trabajar:
- Registro de averías mecánicas, calles obstaculizadas, puntos inaccesibles
  y bitácora de novedades en campo.
--}}
@extends('layouts.app')

@section('title', 'Reportes de Trabajadores - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO INCIDENCIAS EN CAMPO</span>
            </div>
            <h1 class="banner-title">Reportes de Trabajadores</h1>
            <p class="banner-subtitle">Registro de incidencias, obstáculos en ruta y problemas mecánicos</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">⚠️</div>
                <div>
                    <h2 class="card-title-text">Incidencias Reportadas en Ruta</h2>
                    <p class="card-subtitle-text">Eventos registrados por conductores y ayudantes</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($reportes) }} Registros</span>
        </div>

        <div class="attendance-list">
            @forelse ($reportes as $reporte)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar" style="border-radius: 8px;">
                            🚧
                        </div>
                        <div>
                            <div class="attendance-name">{{ $reporte['tipo_incidencia'] }} (Vehículo: {{ $reporte['vehiculo'] }})</div>
                            <div class="attendance-detail">{{ $reporte['descripcion'] }} | Reportado por: {{ $reporte['trabajador'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $reporte['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay incidencias reportadas hoy.</p>
            @endforelse
        </div>
    </div>
@endsection
