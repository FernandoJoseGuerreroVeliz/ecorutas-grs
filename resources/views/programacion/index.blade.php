{{-- 
============================================================================
MÓDULO: PROGRAMACIÓN -> Programaciones del Día
============================================================================
Archivo: resources/views/programacion/index.blade.php
Controlador: App\Http\Controllers\Programacion\ProgramacionController@index
Ruta: programacion.index (GET /programacion)

Variables disponibles desde el controlador:
- $programaciones: Array / Colección de despachos programados.

Dónde trabajar:
- Calendario operativo de cuadrillas, asignación de vehículo a conductor,
  validación de no duplicidad de horarios y estados de ejecución.
--}}
@extends('layouts.app')

@section('title', 'Programación de Recojo - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO PROGRAMACIÓN</span>
            </div>
            <h1 class="banner-title">Programaciones Operativas</h1>
            <p class="banner-subtitle">Asignación diaria de cuadrillas, camiones compactadores y turnos de recojo</p>
        </div>
        <div class="banner-action">
            <a href="{{ route('programacion.iniciar') }}" class="btn-iniciar-recorrido" style="text-decoration: none;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                    <path d="m11.596 8.697-6.363 3.692c-.54.313-1.233-.066-1.233-.697V4.308c0-.63.692-1.01 1.233-.696l6.363 3.692a.802.802 0 0 1 0 1.393z"/>
                </svg>
                <span>Iniciar Recorrido</span>
            </a>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Programaciones Registradas</h2>
                    <p class="card-subtitle-text">Despachos programados para la fecha actual</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($programaciones) }} Activa(s)</span>
        </div>

        <div class="attendance-list">
            @forelse ($programaciones as $prog)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar" style="border-radius: 8px;">
                            📋
                        </div>
                        <div>
                            <div class="attendance-name">{{ $prog['codigo'] }} — {{ $prog['zona'] }}</div>
                            <div class="attendance-detail">{{ $prog['turno'] }} | Vehículo: {{ $prog['vehiculo'] }} | Conductor: {{ $prog['conductor'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $prog['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay programaciones para hoy.</p>
            @endforelse
        </div>
    </div>
@endsection
