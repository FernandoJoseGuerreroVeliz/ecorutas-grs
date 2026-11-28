<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\RecorridoUbicacion;
use App\Services\FirebasePushService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ConductorGpsApiController extends Controller
{
    public function __construct(
        protected FirebasePushService $pushService
    ) {}

    public function actualizarUbicacion(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para personal.'], 403);
        }

        $validated = $request->validate([
            'programacion_detalle_id' => 'required|exists:programacion_detalles,id',
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'velocidad_kmh' => 'nullable|numeric|min:0',
            'rumbo' => 'nullable|numeric|between:0,360',
        ]);

        $detalle = ProgramacionDetalle::find($validated['programacion_detalle_id']);

        if ((int) $detalle->conductor_id !== (int) $personal->id) {
            return response()->json([
                'success' => false,
                'message' => 'Solo el conductor asignado puede transmitir la ubicacion del vehiculo.',
            ], 403);
        }

        if ($detalle->estado !== 'En Curso') {
            return response()->json([
                'success' => false,
                'finalizado' => $detalle->estado === 'Finalizado',
                'estado' => $detalle->estado,
                'message' => 'El recorrido ya no se encuentra en curso. Transmisión GPS detenida.',
            ], 422);
        }

        $ahora = Carbon::now();
        $vel = $validated['velocidad_kmh'] ?? 0;
        $rumbo = $validated['rumbo'] ?? 0;

        // Actualizar ultima posicion en el detalle
        $detalle->update([
            'ultima_lat' => $validated['lat'],
            'ultima_lng' => $validated['lng'],
            'velocidad_kmh' => $vel,
            'rumbo' => $rumbo,
            'ubicacion_actualizada_en' => $ahora,
        ]);

        // Guardar en el historial de ubicaciones
        RecorridoUbicacion::create([
            'programacion_detalle_id' => $detalle->id,
            'vehiculo_id' => $detalle->vehiculo_id,
            'conductor_id' => $personal->id,
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'velocidad_kmh' => $vel,
            'rumbo' => $rumbo,
            'registrado_en' => $ahora,
        ]);

        // Verificar y notificar proximidad a vecinos de la zona vía Firebase
        $this->verificarYEnviarAlertaProximidad($detalle);

        return response()->json([
            'success' => true,
            'message' => 'Ubicacion GPS actualizada.',
            'timestamp' => $ahora->toIso8601String(),
        ]);
    }

    public function actualizarUbicacionLote(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para personal.'], 403);
        }

        $validated = $request->validate([
            'programacion_detalle_id' => 'required|exists:programacion_detalles,id',
            'puntos' => 'required|array|min:1',
            'puntos.*.lat' => 'required|numeric|between:-90,90',
            'puntos.*.lng' => 'required|numeric|between:-180,180',
            'puntos.*.velocidad_kmh' => 'nullable|numeric',
            'puntos.*.rumbo' => 'nullable|numeric',
            'puntos.*.timestamp' => 'nullable|string',
        ]);

        $detalle = ProgramacionDetalle::find($validated['programacion_detalle_id']);

        if ((int) $detalle->conductor_id !== (int) $personal->id) {
            return response()->json([
                'success' => false,
                'message' => 'Solo el conductor asignado puede transmitir la ubicacion del vehiculo.',
            ], 403);
        }

        if ($detalle->estado !== 'En Curso') {
            return response()->json([
                'success' => false,
                'finalizado' => $detalle->estado === 'Finalizado',
                'estado' => $detalle->estado,
                'message' => 'El recorrido ya no se encuentra en curso. Transmisión GPS detenida.',
            ], 422);
        }

        $ultimoPunto = null;
        foreach ($validated['puntos'] as $pt) {
            $regTime = !empty($pt['timestamp']) ? Carbon::parse($pt['timestamp']) : Carbon::now();
            $vel = $pt['velocidad_kmh'] ?? 0;
            $rumbo = $pt['rumbo'] ?? 0;

            RecorridoUbicacion::create([
                'programacion_detalle_id' => $detalle->id,
                'vehiculo_id' => $detalle->vehiculo_id,
                'conductor_id' => $personal->id,
                'lat' => $pt['lat'],
                'lng' => $pt['lng'],
                'velocidad_kmh' => $vel,
                'rumbo' => $rumbo,
                'registrado_en' => $regTime,
            ]);

            $ultimoPunto = [
                'lat' => $pt['lat'],
                'lng' => $pt['lng'],
                'velocidad_kmh' => $vel,
                'rumbo' => $rumbo,
                'ubicacion_actualizada_en' => $regTime,
            ];
        }

        if ($ultimoPunto) {
            $detalle->update($ultimoPunto);
            $this->verificarYEnviarAlertaProximidad($detalle);
        }

        return response()->json([
            'success' => true,
            'message' => count($validated['puntos']) . ' puntos GPS sincronizados correctamente.',
        ]);
    }

    public function estadoRecorrido(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para personal.'], 403);
        }

        $validated = $request->validate([
            'programacion_detalle_id' => 'required|exists:programacion_detalles,id',
            'observaciones' => 'nullable|string|max:500',
        ]);

        $detalle = ProgramacionDetalle::find($validated['programacion_detalle_id']);
        if (isset($validated['observaciones'])) {
            $detalle->observaciones = $validated['observaciones'];
            $detalle->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Observacion registrada correctamente.',
        ]);
    }

    /**
     * Evalua si debe disparar una notificacion push de cercania a los vecinos del sector.
     * Incluye control anti-spam de 45 minutos por zona y detalle de programacion.
     */
    private function verificarYEnviarAlertaProximidad(ProgramacionDetalle $detalle): void
    {
        try {
            if (!$detalle->zona_id) {
                return;
            }

            $cacheKey = "fcm_notif_camion_{$detalle->id}_zona_{$detalle->zona_id}";
            if (!Cache::has($cacheKey)) {
                $vehiculo = $detalle->vehiculo;
                $camionNombre = $vehiculo ? ($vehiculo->placa ?? "Unidad #{$vehiculo->id}") : 'Camión Recolector';
                $zonaNombre = $detalle->zona?->nombre ?? 'Tu sector';

                $res = $this->pushService->notificarProximidadCamion($detalle->zona_id, $camionNombre, $zonaNombre);
                if (!empty($res['success']) && empty($res['mock'])) {
                    Cache::put($cacheKey, true, 900); // 15 minutos de ventana anti-spam tras envío real exitoso
                }
            }
        } catch (\Throwable $e) {
            // No interrumpir el flujo GPS si la notificación falla
        }
    }
}
