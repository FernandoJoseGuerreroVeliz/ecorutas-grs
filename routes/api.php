<?php

use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CiudadanoApiController;
use App\Http\Controllers\Api\V1\CiudadanoComunidadApiController;
use App\Http\Controllers\Api\V1\ConductorGpsApiController;
use App\Http\Controllers\Api\V1\FcmTokenApiController;
use App\Http\Controllers\Api\V1\TrabajadorAsistenciaApiController;
use App\Http\Controllers\Api\V1\TrabajadorIncidenciaApiController;
use App\Http\Controllers\Api\V1\TrabajadorTurnoApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('v1')->group(function () {
    // 1. Autenticación y Registro
    Route::post('/auth/login', [AuthApiController::class, 'login']);
    Route::post('/auth/register', [AuthApiController::class, 'registerCitizen']);

    // 2. Consultas Públicas para Ciudadanos
    Route::prefix('ciudadano')->group(function () {
        Route::get('/zonas', [CiudadanoApiController::class, 'zonas']);
        Route::get('/zonas/detectar', [CiudadanoApiController::class, 'detectarZona']);
        Route::get('/horarios', [CiudadanoApiController::class, 'horarios']);
        Route::get('/horarios/zona/{zonaId}', [CiudadanoApiController::class, 'horarioZona']);
        Route::get('/camiones-activos', [CiudadanoApiController::class, 'camionesActivos']);
        Route::get('/camiones-activos/{programacionDetalleId}', [CiudadanoApiController::class, 'camionDetalle']);

        // Muro de la Comunidad Vecinal
        Route::get('/comunidad', [CiudadanoComunidadApiController::class, 'index']);
        Route::post('/comunidad', [CiudadanoComunidadApiController::class, 'store']);
        Route::post('/comunidad/{id}/like', [CiudadanoComunidadApiController::class, 'like'])->whereNumber('id');
    });

    // 3. Registro de Tokens FCM (Push Notifications)
    Route::post('/fcm/token', [FcmTokenApiController::class, 'registrarToken']);

    // 4. Trazado optimizado en caché de Google Routes API (20 días de vigencia)
    Route::get('/rutas/{ruta}/trazado', function (\App\Models\Ruta $ruta, \App\Services\GoogleRoutesService $service) {
        $forzar = request()->boolean('forzar') || request()->boolean('regenerar');
        $resultado = $service->obtenerOActualizarCache($ruta, $forzar);

        if ($resultado['cache']) {
            return response()->json([
                'success' => true,
                'ruta_id' => $ruta->id,
                'codigo' => $ruta->codigo,
                'nombre' => $ruta->nombre,
                'polyline' => $resultado['cache']->trazado_polyline,
                'distancia_m' => $resultado['cache']->distancia_total_m,
                'duracion_s' => $resultado['cache']->duracion_estimada_s,
                'puntos' => $resultado['cache']->puntos_ordenados,
                'expira_en' => $resultado['cache']->expira_en?->toIso8601String(),
                'estado_cache' => $resultado['status'],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => $resultado['mensaje'],
        ], 422);
    });

    // Rutas protegidas por Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        // Sesión y Perfil
        Route::post('/auth/logout', [AuthApiController::class, 'logout']);
        Route::get('/auth/me', [AuthApiController::class, 'me']);
        Route::put('/auth/perfil', [AuthApiController::class, 'updateProfile']);

        // Módulo Trabajador: Asistencia
        Route::prefix('trabajador/asistencia')->group(function () {
            Route::get('/estado-hoy', [TrabajadorAsistenciaApiController::class, 'estadoHoy']);
            Route::post('/marcar', [TrabajadorAsistenciaApiController::class, 'marcar']);
            Route::get('/historial', [TrabajadorAsistenciaApiController::class, 'historial']);
        });

        // Módulo Trabajador: Turno del Día
        Route::prefix('trabajador/turno')->group(function () {
            Route::get('/hoy', [TrabajadorTurnoApiController::class, 'turnoHoy']);
            Route::post('/iniciar', [TrabajadorTurnoApiController::class, 'iniciarTurno']);
            Route::post('/finalizar', [TrabajadorTurnoApiController::class, 'finalizarTurno']);
        });

        Route::get('/trabajador/programaciones', [TrabajadorTurnoApiController::class, 'programaciones']);
        Route::get('/trabajador/programaciones/{detalleId}', [TrabajadorTurnoApiController::class, 'programacionDetalle'])->whereNumber('detalleId');

        // Módulo Trabajador: Incidencias y Obstáculos en Ruta
        Route::prefix('trabajador/incidencias')->group(function () {
            Route::get('/', [TrabajadorIncidenciaApiController::class, 'index']);
            Route::post('/', [TrabajadorIncidenciaApiController::class, 'store']);
        });

        // Módulo Conductor: GPS y Seguimiento de Ruta
        Route::prefix('conductor')->group(function () {
            Route::post('/ubicacion', [ConductorGpsApiController::class, 'actualizarUbicacion']);
            Route::post('/ubicacion/lote', [ConductorGpsApiController::class, 'actualizarUbicacionLote']);
            Route::post('/recorrido/estado', [ConductorGpsApiController::class, 'estadoRecorrido']);
        });
    });
});
