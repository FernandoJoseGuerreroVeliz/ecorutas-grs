<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: PERSONAL (Menú Lateral: "Personal")
 * ============================================================================
 *
 * Responsabilidad:
 * - Registro y control de operarios, conductores y supervisores.
 * - Registro de marcación diaria y control de asistencias.
 * - Administración de contratos, turnos y vacaciones.
 *
 * Dónde trabajar / Qué modificar:
 * - Métodos index(), asistencias() y contratos() para lógica de personal.
 * - Vistas asociadas en: resources/views/personal/
 * - Rutas asociadas en: routes/modules/personal.php
 */
class PersonalController extends Controller
{
    /**
     * Muestra el directorio de personal técnico y conductores.
     * Vista: resources/views/personal/index.blade.php
     * Ruta: GET /personal (nombre: personal.index)
     */
    public function index(Request $request): View
    {
        // TODO: Inyectar modelo Personal::with(['funcion', 'contrato']) o Supabase
        $personal = [
            ['id' => 1, 'nombre' => 'Juan José Pérez Ramos', 'dni' => '12345678', 'rol' => 'Conductor', 'estado' => 'Activo'],
            ['id' => 2, 'nombre' => 'Carlos Alberto Gómez Silva', 'dni' => '87654321', 'rol' => 'Ayudante de Recojo', 'estado' => 'Activo'],
            ['id' => 3, 'nombre' => 'María Elena Torres Vela', 'dni' => '45678912', 'rol' => 'Ayudante de Recojo', 'estado' => 'Activo'],
            ['id' => 4, 'nombre' => 'Roberto Sánchez (Reserva)', 'dni' => '23456789', 'rol' => 'Conductor de Reserva', 'estado' => 'Activo'],
        ];

        return view('personal.index', compact('personal'));
    }

    /**
     * Control de marcación y asistencias diarias del personal.
     * Vista: resources/views/personal/asistencias.blade.php
     * Ruta: GET /personal/asistencias (nombre: personal.asistencias)
     */
    public function asistencias(Request $request): View
    {
        // TODO: Cargar marcaciones del día actual desde la base de datos
        return view('personal.asistencias');
    }
}
