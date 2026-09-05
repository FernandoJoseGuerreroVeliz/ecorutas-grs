<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: PROGRAMACIÓN (Menú Lateral: "Programación")
 * ============================================================================
 *
 * Responsabilidad:
 * - Planificación diaria y semanal de recojos (Turno + Vehículo + Personal + Zona).
 * - Definición de turnos operativos (Mañana, Tarde, Noche).
 * - Monitoreo del inicio y cierre de recorridos diarios.
 *
 * Dónde trabajar / Qué modificar:
 * - Métodos index(), turnos() e iniciarRecorrido() para asignar cuadrillas de recojo.
 * - Vistas asociadas en: resources/views/programacion/
 * - Rutas asociadas en: routes/modules/programacion.php
 */
class ProgramacionController extends Controller
{
    /**
     * Muestra el calendario y listado de programaciones activas.
     * Vista: resources/views/programacion/index.blade.php
     * Ruta: GET /programacion (nombre: programacion.index)
     */
    public function index(Request $request): View
    {
        // TODO: Inyectar Programacion::with(['vehiculo', 'conductor', 'zona', 'turno'])
        $programaciones = [
            [
                'id' => 1,
                'codigo' => 'PROG-2026-001',
                'zona' => 'Sector Chiclayo Centro',
                'turno' => 'Mañana (06:00 AM - 02:00 PM)',
                'vehiculo' => 'EAC-204 (Volvo 15m³)',
                'conductor' => 'Juan José Pérez Ramos',
                'estado' => 'En Progreso',
            ],
        ];

        return view('programacion.index', compact('programaciones'));
    }

    /**
     * Muestra la configuración de turnos operativos y franjas horarias.
     * Vista: resources/views/programacion/turnos.blade.php
     * Ruta: GET /programacion/turnos (nombre: programacion.turnos)
     */
    public function turnos(Request $request): View
    {
        // TODO: Cargar catálogo de turnos operativos
        return view('programacion.turnos');
    }

    /**
     * Despacho y confirmación del inicio de recorrido del día.
     * Vista: resources/views/programacion/iniciar-recorrido.blade.php
     * Ruta: GET /programacion/iniciar-recorrido (nombre: programacion.iniciar)
     */
    public function iniciarRecorrido(Request $request): View
    {
        // TODO: Validar marcación del personal y checklists de vehículos antes de iniciar
        return view('programacion.iniciar-recorrido');
    }
}
