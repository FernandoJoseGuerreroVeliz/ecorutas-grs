<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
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
     * Vista: resources/views/vehiculos/index.blade.php
     * Ruta: GET /vehiculos (nombre: vehiculos.index)
     */
    public function index(Request $request): View
    {
        // TODO: Reemplazar con modelo Vehiculo::paginate(10) o consulta a Supabase
        $vehiculos = [
            [
                'id' => 1,
                'placa' => 'EAC-204',
                'modelo' => 'Volvo FMX Compactador 15m³',
                'capacidad' => '15 m³',
                'estado' => 'Operativo / En Ruta',
                'conductor' => 'Juan José Pérez Ramos',
            ],
            [
                'id' => 2,
                'placa' => 'EAC-205',
                'modelo' => 'Mercedes-Benz Atego 1726',
                'capacidad' => '12 m³',
                'estado' => 'En Mantenimiento',
                'conductor' => 'Sin asignar',
            ],
        ];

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
