<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Controller;
use App\Models\ComunidadPublicacion;
use App\Models\IncidenciaRuta;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * ============================================================================
 * MÓDULO: COMENTARIOS Y REPORTES (Menú Lateral: "Comentarios y Reportes")
 * ============================================================================
 *
 * Responsabilidad:
 * - Recopilación y atención de solicitudes e incidencias ciudadanas (Comunidad).
 * - Registro y visualización de novedades operativas de los trabajadores en ruta.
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
        $query = ComunidadPublicacion::with(['ciudadano', 'zona'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('zona_id') && $request->zona_id !== 'Todos') {
            $query->where('zona_id', $request->zona_id);
        }

        if ($request->filled('tipo') && $request->tipo !== 'Todos') {
            $query->where('tipo', $request->tipo);
        }

        $comentarios = $query->paginate(20)->withQueryString();

        return view('reportes.ciudadanos', compact('comentarios'));
    }

    /**
     * Muestra los reportes de incidentes operativos generados por trabajadores en campo.
     * Vista: resources/views/reportes/trabajadores.blade.php
     * Ruta: GET /reportes/trabajadores (nombre: reportes.trabajadores)
     */
    public function trabajadores(Request $request): View
    {
        $query = IncidenciaRuta::with(['personal', 'ruta', 'programacionDetalle.vehiculo'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('tipo') && $request->tipo !== 'Todos') {
            $query->where('tipo', $request->tipo);
        }

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        $reportes = $query->paginate(20)->withQueryString();

        return view('reportes.trabajadores', compact('reportes'));
    }

    /**
     * Permite cambiar el estado de una incidencia desde el panel web (ej. En Revisión, Atendida, Descartada).
     */
    public function actualizarEstadoIncidencia(Request $request, IncidenciaRuta $incidencia): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'estado' => 'required|string|in:en_revision,atendida,descartada',
        ]);

        $incidencia->update([
            'estado' => $validated['estado'],
            'resuelta' => $validated['estado'] === 'atendida',
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'estado' => $incidencia->estado]);
        }

        return back()->with('success', 'Estado de la incidencia actualizado correctamente.');
    }

    /**
     * Permite cambiar el estado de un reporte/comentario ciudadano desde el panel web.
     */
    public function actualizarEstadoComentario(Request $request, ComunidadPublicacion $publicacion): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'estado' => 'required|string|in:activo,atendido,archivado',
        ]);

        $publicacion->update(['estado' => $validated['estado']]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'estado' => $publicacion->estado]);
        }

        return back()->with('success', 'Estado del reporte vecinal actualizado correctamente.');
    }
}
