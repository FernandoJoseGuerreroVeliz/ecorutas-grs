<?php

namespace App\Http\Controllers\ZonasRutas;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: ZONAS Y RUTAS (Menú Lateral: "Zonas y Rutas")
 * ============================================================================
 *
 * Responsabilidad:
 * - Definición de perímetros geográficos y delimitación de sectores urbanos.
 * - Diseño y trazado de rutas de recojo de residuos.
 *
 * Dónde trabajar / Qué modificar:
 * - Métodos index() y rutas() para cargar polígonos GeoJSON o consultar coordenadas en Supabase.
 * - Vistas asociadas en: resources/views/zonas-rutas/
 * - Rutas asociadas en: routes/modules/zonas-rutas.php
 */
class ZonaRutaController extends Controller
{
    /**
     * Muestra el mapa y listado de zonas y perímetros operativos.
     * Vista: resources/views/zonas-rutas/index.blade.php
     * Ruta: GET /zonas-rutas (nombre: zonas.index)
     */
    public function index(Request $request): View
    {
        // TODO: Cargar polígonos de zonas activas desde base de datos
        $zonas = [
            [
                'id' => 1,
                'nombre' => 'Sector Chiclayo Centro',
                'estado' => 'Activa',
                'rutas_count' => 3,
                'descripcion' => 'Casco urbano central y avenidas comerciales principales',
            ],
        ];

        return view('zonas-rutas.index', compact('zonas'));
    }

    /**
     * Muestra las rutas de recojo planificadas y puntos de parada.
     * Vista: resources/views/zonas-rutas/rutas.blade.php
     * Ruta: GET /zonas-rutas/rutas (nombre: zonas.rutas)
     */
    public function rutas(Request $request): View
    {
        // TODO: Cargar puntos de parada y waypoints de la ruta
        return view('zonas-rutas.rutas');
    }
}
