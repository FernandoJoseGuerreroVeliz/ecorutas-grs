{{-- 
============================================================================
MÓDULO: COMENTARIOS Y REPORTES -> Comentarios de Ciudadanos
============================================================================
Archivo: resources/views/reportes/ciudadanos.blade.php
Controlador: App\Http\Controllers\Reportes\ReporteController@ciudadanos
Ruta: reportes.ciudadanos (GET /reportes/ciudadanos)

Variables disponibles desde el controlador:
- $comentarios: Array / Colección de solicitudes vecinales recibidas.

Dónde trabajar:
- Bandeja de atención ciudadana, asignación de tickets de reclamo,
  cambio de estado (pendiente, en proceso, resuelto) y respuestas al ciudadano.
--}}
@extends('layouts.app')

@section('title', 'Comentarios de Ciudadanos - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO ATENCIÓN CIUDADANA</span>
            </div>
            <h1 class="banner-title">Comentarios de Ciudadanos</h1>
            <p class="banner-subtitle">Recepción de solicitudes, puntos críticos de acumulación y reportes vecinales</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Bandeja de Mensajes Ciudadanos</h2>
                    <p class="card-subtitle-text">Solicitudes vecinales en espera de atención operativa</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($comentarios) }} Solicitudes</span>
        </div>

        <div class="attendance-list">
            @forelse ($comentarios as $comentario)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar" style="border-radius: 8px;">
                            💬
                        </div>
                        <div>
                            <div class="attendance-name">{{ $comentario['ciudadano'] }} — {{ $comentario['tipo'] }}</div>
                            <div class="attendance-detail">{{ $comentario['direccion'] }} | {{ $comentario['fecha'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $comentario['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay mensajes pendientes.</p>
            @endforelse
        </div>
    </div>
@endsection
