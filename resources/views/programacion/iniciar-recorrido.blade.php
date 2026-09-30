{{-- 
============================================================================
MÓDULO: PROGRAMACIÓN -> Iniciar Recorrido
============================================================================
Archivo: resources/views/programacion/iniciar-recorrido.blade.php
Controlador: App\Http\Controllers\Programacion\ProgramacionController@iniciarRecorrido
Ruta: programacion.iniciar (GET /programacion/iniciar-recorrido)

Dónde trabajar:
- Validación previa de checklists de unidad vehicular (neumáticos, fluidos, combustible),
  confirmación de asistencia de cuadrilla y botón de arranque del GPS.
--}}
@extends('layouts.app')

@section('title', 'Iniciar Recorrido del Día - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>DESPACHO OPERATIVO EN VIVO</span>
            </div>
            <h1 class="banner-title">Iniciar Recorrido del Día</h1>
            <p class="banner-subtitle">Activación de rutas de recojo y apertura de turno en tiempo real</p>
        </div>
    </div>

    <div class="app-card">
        <div class="card-header-styled">
            <div class="card-icon-amber">🚛</div>
            <div>
                <h2 class="card-title-text">Despacho de Unidades</h2>
                <p class="card-subtitle-text">Sector Chiclayo Centro — Unidad EAC-204</p>
            </div>
        </div>
        <p style="color: var(--text-subtitles); line-height: 1.6; margin-bottom: 1.5rem;">
            Antes de confirmar la salida, verifique que la cuadrilla asignada haya marcado asistencia en el sistema.
        </p>
        <button type="button" class="btn-iniciar-recorrido" onclick="mostrarAppModal({ title: 'Despacho de Unidad Confirmado', message: 'El recorrido ha sido iniciado correctamente y la unidad GPS se encuentra transmitiendo en tiempo real.', type: 'success' })">
            <span>Confirmar y Despachar Unidad</span>
        </button>
    </div>
@endsection
