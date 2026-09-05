{{-- 
============================================================================
MÓDULO: VEHÍCULOS -> Registro de Vehículos
============================================================================
Archivo: resources/views/vehiculos/index.blade.php
Controlador: App\Http\Controllers\Vehiculos\VehiculoController@index
Ruta: vehiculos.index (GET /vehiculos)

Variables disponibles desde el controlador:
- $vehiculos: Array / Colección de vehículos registrados.

Dónde trabajar:
- Agregar aquí la tabla con paginación, modales de creación/edición de vehículos,
  filtros por estado (operativo, mantenimiento), y asignación rápida de conductores.
--}}
@extends('layouts.app')

@section('title', 'Registro de Vehículos - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO VEHÍCULOS</span>
            </div>
            <h1 class="banner-title">Registro y Gestión de Vehículos</h1>
            <p class="banner-subtitle">Control de flota de compactadores, estados operativos y mantenimiento</p>
        </div>
        <div class="banner-action">
            <button type="button" class="btn-iniciar-recorrido" onclick="alert('Formulario de nuevo vehículo')">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Vehículo</span>
            </button>
        </div>
    </div>

    <!-- Contenido Modular: Listado de Vehículos -->
    <div class="app-card">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Flota de Vehículos Registrados</h2>
                    <p class="card-subtitle-text">Unidades vehiculares activas para el servicio de recojo</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ count($vehiculos) }} Unidades</span>
        </div>

        <div class="attendance-list">
            @forelse ($vehiculos as $vehiculo)
                <div class="attendance-item">
                    <div class="attendance-user-info">
                        <div class="user-circle-avatar" style="border-radius: 8px;">
                            🚚
                        </div>
                        <div>
                            <div class="attendance-name">{{ $vehiculo['placa'] }} — {{ $vehiculo['modelo'] }}</div>
                            <div class="attendance-detail">Capacidad: {{ $vehiculo['capacidad'] }} | Conductor: {{ $vehiculo['conductor'] }}</div>
                        </div>
                    </div>
                    <span class="stat-pill-badge">{{ $vehiculo['estado'] }}</span>
                </div>
            @empty
                <p style="color: var(--text-subtitles); padding: 1rem;">No hay vehículos registrados en este momento.</p>
            @endforelse
        </div>
    </div>
@endsection
