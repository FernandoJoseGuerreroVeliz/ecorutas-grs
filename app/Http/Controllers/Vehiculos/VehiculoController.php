<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Vehiculo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: VEHÍCULOS (Menú Lateral: "Vehículos")
 * ============================================================================
 *
 * Responsabilidad:
 * - Administrar la flota de camiones compactadores y vehículos de recojo.
 * - Gestionar el catálogo base (marcas, modelos, tipos, capacidades).
 *
 * Dónde trabajar / Qué modificar:
 * - Métodos index() y catalogos() para inyectar modelos Eloquent o llamadas a Supabase.
 * - Vistas asociadas en: resources/views/vehiculos/
 * - Rutas asociadas en: routes/modules/vehiculos.php
 */
class VehiculoController extends Controller
{
    /**
     * Muestra el listado principal y registro de vehículos de la flota.
     * Consulta la tabla `vehiculos` mediante el modelo Eloquent Vehiculo,
     * ordenado por placa, en lugar de los datos de prueba usados anteriormente.
     * Vista: resources/views/vehiculos/index.blade.php
     * Ruta: GET /vehiculos (nombre: vehiculos.index)
     */
    public function index(Request $request): View
    {
        $vehiculos = Vehiculo::orderBy('placa')->get();

        return view('vehiculos.index', compact('vehiculos'));
    }

    /**
     * Muestra la gestión de catálogos base (marcas, modelos, tipos de combustible).
     * Vista: resources/views/vehiculos/catalogos.blade.php
     * Ruta: GET /vehiculos/catalogos (nombre: vehiculos.catalogos)
     */
    public function catalogos(Request $request): View
    {
        // TODO: Cargar tablas maestras de tipos de vehículo y estados
        return view('vehiculos.catalogos');
    }
}
