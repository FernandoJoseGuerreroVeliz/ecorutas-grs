{{-- 
============================================================================
MÓDULO: PERSONAL -> Directorio de Personal
============================================================================
Archivo: resources/views/personal/index.blade.php
Controlador: App\Http\Controllers\Personal\PersonalController@index
Ruta: personal.index (GET /personal)

Variables disponibles desde el controlador:
- $personal: Array / Colección de operarios, conductores y supervisores.

Dónde trabajar:
- Mantenimiento del recurso humano: formularios de alta de trabajadores,
  edición de datos personales, asignación de números de licencia y DNI.
--}}
@extends('layouts.app')

@section('title', 'Directorio de Personal - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO PERSONAL</span>
            </div>
            <h1 class="banner-title">Gestión de Personal</h1>
            <p class="banner-subtitle">Padrón de conductores, ayudantes de recojo y cuadrillas operativas</p>
        </div>
        <div class="banner-action">
            <button type="button" class="btn-iniciar-recorrido" onclick="mostrarAppModal({ title: 'Gestión de Personal', message: 'El módulo para registrar un nuevo trabajador está en fase de vinculación con la base de datos.', type: 'info' })">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
                <span>Nuevo Trabajador</span>
            </button>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Colaboradores Registrados</h2>
                    <p class="card-subtitle-text">Personal asignado a turnos de recojo diurno y nocturno</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($personal) }} Activos</span>
        </div>

        <div class="attendance-list">
            @forelse ($personal as $item)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar">
                            {{ strtoupper(substr($item['nombre'], 0, 2)) }}
                        </div>
                        <div>
                            <div class="attendance-name">{{ $item['nombre'] }}</div>
                            <div class="attendance-detail">DNI: {{ $item['dni'] }} — Cargo: {{ $item['rol'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $item['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay personal registrado.</p>
            @endforelse
        </div>
    </div>
@endsection
