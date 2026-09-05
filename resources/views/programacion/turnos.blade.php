{{-- 
============================================================================
MÓDULO: PROGRAMACIÓN -> Turnos Operativos
============================================================================
Archivo: resources/views/programacion/turnos.blade.php
Controlador: App\Http\Controllers\Programacion\ProgramacionController@turnos
Ruta: programacion.turnos (GET /programacion/turnos)

Dónde trabajar:
- Mantenimiento de franjas horarias: Turno Mañana (06:00 - 14:00),
  Turno Tarde (14:00 - 22:00), Turno Noche (22:00 - 06:00).
--}}
@extends('layouts.app')

@section('title', 'Turnos Operativos - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO PROGRAMACIÓN / TURNOS</span>
            </div>
            <h1 class="banner-title">Turnos Operativos</h1>
            <p class="banner-subtitle">Horarios de cobertura del servicio municipal de limpieza pública</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled">
            <div class="card-icon-amber">⏰</div>
            <div>
                <h2 class="card-title-text">Franjas de Atención</h2>
                <p class="card-subtitle-text">Configura los horarios de inicio y fin para cada guardia</p>
            </div>
        </div>
        <p style="color: var(--text-subtitles); line-height: 1.6;">
            Aquí el equipo puede agregar formularios para crear nuevos turnos estacionales o turnos de emergencia.
        </p>
    </div>
@endsection
