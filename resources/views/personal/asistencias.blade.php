{{-- 
============================================================================
MÓDULO: PERSONAL -> Asistencias y Marcaciones
============================================================================
Archivo: resources/views/personal/asistencias.blade.php
Controlador: App\Http\Controllers\Personal\PersonalController@asistencias
Ruta: personal.asistencias (GET /personal/asistencias)

Dónde trabajar:
- Registro de marcaciones biométricas o por botón, cálculo de tardanzas,
  horas extras y control de asistencia por cuadrilla.
--}}
@extends('layouts.app')

@section('title', 'Control de Asistencias - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO PERSONAL / ASISTENCIAS</span>
            </div>
            <h1 class="banner-title">Control de Asistencias</h1>
            <p class="banner-subtitle">Marcación en tiempo real de cuadrillas y turnos de recojo</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled">
            <div class="card-icon-amber">⏱️</div>
            <div>
                <h2 class="card-title-text">Marcaciones Diarias del Turno</h2>
                <p class="card-subtitle-text">Registro de ingresos y salidas del personal operativo</p>
            </div>
        </div>
        <p style="color: var(--text-subtitles); line-height: 1.6;">
            Aquí el equipo puede conectar la lógica del botón "Marcación Diaria" del header con el registro en la base de datos de Supabase.
        </p>
    </div>
@endsection
