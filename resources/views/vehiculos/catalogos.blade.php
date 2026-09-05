{{-- 
============================================================================
MÓDULO: VEHÍCULOS -> Catálogos Base
============================================================================
Archivo: resources/views/vehiculos/catalogos.blade.php
Controlador: App\Http\Controllers\Vehiculos\VehiculoController@catalogos
Ruta: vehiculos.catalogos (GET /vehiculos/catalogos)

Dónde trabajar:
- Administrar tablas maestras: Tipos de camiones, marcas, tipos de combustible,
  estados del vehículo (operativo, mantenimiento preventivo, taller mecánico).
--}}
@extends('layouts.app')

@section('title', 'Catálogos Base de Vehículos - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO VEHÍCULOS / TABLAS MAESTRAS</span>
            </div>
            <h1 class="banner-title">Catálogos Base</h1>
            <p class="banner-subtitle">Configuración de tipos de vehículos, marcas, modelos y parámetros técnicos</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled">
            <div class="card-icon-amber">⚙️</div>
            <div>
                <h2 class="card-title-text">Parámetros Maestros</h2>
                <p class="card-subtitle-text">Modifica y gestiona las clasificaciones de vehículos del sistema</p>
            </div>
        </div>
        <p style="color: var(--text-subtitles); line-height: 1.6;">
            Aquí el equipo puede añadir formularios para registrar nuevas marcas de camiones (Volvo, Mercedes-Benz, Hino),
            tipos de compactación hidráulica y rangos de tonelaje.
        </p>
    </div>
@endsection
