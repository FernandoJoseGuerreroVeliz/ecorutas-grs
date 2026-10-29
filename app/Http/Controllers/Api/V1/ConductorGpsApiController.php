<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\RecorridoUbicacion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConductorGpsApiController extends Controller
{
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
}
