<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: COMENTARIOS Y REPORTES (Menú Lateral: "Comentarios y Reportes")
 * ============================================================================
 *
 * Responsabilidad:
 * - Recopilación y atención de solicitudes e incidencias ciudadanas.
 * - Registro de novedades reportadas por los operarios en ruta.
 *
 * Dónde trabajar / Qué modificar:
 * - Métodos ciudadanos() y trabajadores() para procesar denuncias o alertas.
 * - Vistas asociadas en: resources/views/reportes/
 * - Rutas asociadas en: routes/modules/reportes.php
 */
class ReporteController extends Controller
{
    /**
     * Muestra la bandeja de comentarios y quejas de ciudadanos.
     * Vista: resources/views/reportes/ciudadanos.blade.php
     * Ruta: GET /reportes/ciudadanos (nombre: reportes.ciudadanos)
     */
    public function ciudadanos(Request $request): View
    {
        // TODO: Inyectar modelo ComentarioCiudadano::latest()->paginate(15)
        $comentarios = [
            [
                'id' => 1,
                'ciudadano' => 'María Del Carmen Vargas',
                'direccion' => 'Av. Balta 450 - Chiclayo Centro',
                'tipo' => 'Solicitud de Limpieza',
                'estado' => 'Pendiente',
                'fecha' => '05 Set. 2026 - 10:30 AM',
            ],
            [
                'id' => 2,
                'ciudadano' => 'Pedro Sánchez Ruiz',
                'direccion' => 'Calle Elías Aguirre 230',
                'tipo' => 'Contenedor Lleno',
                'estado' => 'Atendido',
                'fecha' => '04 Set. 2026 - 04:15 PM',
            ],
        ];

        return view('reportes.ciudadanos', compact('comentarios'));
    }

    /**
     * Muestra los reportes de incidentes operativos generados por trabajadores.
     * Vista: resources/views/reportes/trabajadores.blade.php
     * Ruta: GET /reportes/trabajadores (nombre: reportes.trabajadores)
     */
    public function trabajadores(Request $request): View
    {
        // TODO: Inyectar modelo ReporteTrabajador::with(['trabajador', 'vehiculo'])
        $reportes = [
            [
                'id' => 1,
                'trabajador' => 'Juan José Pérez Ramos',
                'vehiculo' => 'EAC-204',
                'tipo_incidencia' => 'Vía Bloqueada por Obras',
                'descripcion' => 'Obras de pavimentación en Calle Colón impidieron el paso normal.',
                'estado' => 'Registrado',
                'fecha' => '05 Set. 2026 - 08:45 AM',
            ],
        ];

        return view('reportes.trabajadores', compact('reportes'));
    }
}
