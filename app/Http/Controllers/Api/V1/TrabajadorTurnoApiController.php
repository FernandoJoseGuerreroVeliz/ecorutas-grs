<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\ProgramacionDetalleTurnoPersonal;
use App\Models\Zona;
use App\Services\ProgramacionEquipoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrabajadorTurnoApiController extends Controller
{
    public function __construct(private ProgramacionEquipoService $equipoService) {}

    private function trabajador(Request $request): Personal
    {
        abort_unless($request->user() instanceof Personal, 403, 'Acceso exclusivo para trabajadores.');

        return $request->user();
    }

    private function programacionesAsignadas(Personal $personal): Builder
    {
        return ProgramacionDetalle::where(function (Builder $query) use ($personal): void {
            $query->where('conductor_id', $personal->id)
                ->orWhereHas('ayudantes', fn (Builder $ayudantes) => $ayudantes->where('personals.id', $personal->id));
        })->with(['vehiculo', 'conductor', 'ayudantes', 'zona:id,nombre,codigo', 'programacion:id,codigo,grupo_nombre', 'turnosPersonal']);
    }

    public function programaciones(Request $request): JsonResponse
    {
        $personal = $this->trabajador($request);
        $request->validate(['page' => 'sometimes|integer|min:1']);
        $pagina = $this->programacionesAsignadas($personal)
            ->orderByDesc('fecha')->orderByDesc('id')->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $pagina->getCollection()->map(fn (ProgramacionDetalle $detalle): array => $this->resumen($detalle, $personal)),
            'current_page' => $pagina->currentPage(),
            'last_page' => $pagina->lastPage(),
            'total' => $pagina->total(),
        ]);
    }

    public function programacionDetalle(Request $request, int $detalleId): JsonResponse
    {
        $personal = $this->trabajador($request);
        $detalle = $this->programacionesAsignadas($personal)->findOrFail($detalleId);

        return response()->json(['success' => true, ...$this->datosProgramacion($detalle, $personal)]);
    }

    public function turnoHoy(Request $request): JsonResponse
    {
        $personal = $this->trabajador($request);
        $detalles = $this->programacionesAsignadas($personal)
            ->where(function (Builder $q): void {
                $q->whereBetween('fecha', [today()->subDay()->toDateString(), today()->toDateString()])
                    ->orWhere('estado', 'En Curso');
            })
            ->orderByRaw("
                CASE 
                    WHEN estado = 'En Curso' THEN 0 
                    WHEN estado IN ('Programado', 'Reprogramado') THEN 1 
                    WHEN estado = 'Finalizado' THEN 2 
                    ELSE 3 
                END
            ")
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->filter(fn (ProgramacionDetalle $detalle): bool => $this->equipoService->esFechaOperativa($detalle));

        $programaciones = $detalles->map(fn (ProgramacionDetalle $detalle): array => $this->datosProgramacion($detalle, $personal))->values();

        // Priorizar la primera programación activa (no cancelada) para la vista principal
        $activa = $programaciones->first(fn ($p) => ($p['estado_camion'] ?? '') !== 'Cancelado')
            ?? $programaciones->first();

        return response()->json([
            'success' => true,
            ...($activa ?? [
                'tiene_programacion' => false,
                'message' => 'No tienes programaciones para el día de hoy.',
            ]),
            'programaciones' => $programaciones,
        ]);
    }

    /** @return array<string, mixed> */
    private function resumen(ProgramacionDetalle $detalle, Personal $personal): array
    {
        $turnoCatalogo = $this->equipoService->turno($detalle);

        return [
            'tiene_programacion' => true,
            'programacion_detalle_id' => $detalle->id,
            'codigo' => $detalle->programacion?->codigo,
            'grupo_nombre' => $detalle->programacion?->grupo_nombre,
            'fecha' => $detalle->fecha->format('Y-m-d'),
            'turno' => $detalle->turno,
            'horario_turno' => $turnoCatalogo?->horario ?? '',
            'estado_camion' => $detalle->estado,
            'es_conductor' => (int) $detalle->conductor_id === (int) $personal->id,
            'rol_en_turno' => (int) $detalle->conductor_id === (int) $personal->id ? 'Conductor' : 'Ayudante',
            'observaciones' => $detalle->observaciones,
            'ultima_lat' => $detalle->ultima_lat ? (float) $detalle->ultima_lat : null,
            'ultima_lng' => $detalle->ultima_lng ? (float) $detalle->ultima_lng : null,
            'vehiculo' => $detalle->vehiculo ? ['id' => $detalle->vehiculo->id, 'placa' => $detalle->vehiculo->placa, 'modelo' => $detalle->vehiculo->modelo] : null,
            'zona' => $detalle->zona ? ['id' => $detalle->zona->id, 'nombre' => $detalle->zona->nombre, 'codigo' => $detalle->zona->codigo] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function datosProgramacion(ProgramacionDetalle $detalle, Personal $personal): array
    {
        $zona = null;
        if ($detalle->zona_id) {
            $zona = Zona::conGeoJson()
                ->with(['rutas' => function ($q) {
                    $q->where('estado', 'Activa')->with(['cacheOptimizada', 'puntos' => function ($qp) {
                        $qp->conCoordenadas()->orderBy('orden');
                    }]);
                }])
                ->find($detalle->zona_id);
        }

        $esConductor = (int) $detalle->conductor_id === (int) $personal->id;
        $equipo = $this->equipoService->equipo($detalle);
        $faltantes = array_values(array_filter($equipo, fn (array $miembro): bool => ! $miembro['presente']));
        $motivos = $this->equipoService->motivosBloqueo($detalle, $personal, $equipo);
        $miembro = collect($equipo)->firstWhere('id', $personal->id);
        $turnoPersonal = $detalle->turnosPersonal->firstWhere('personal_id', $personal->id);
        $turnoCatalogo = $this->equipoService->turno($detalle);

        $estadoTurnoPersonal = $turnoPersonal?->estado ?? 'Pendiente';
        if ($detalle->estado === 'En Curso' && $estadoTurnoPersonal === 'Pendiente') {
            $estadoTurnoPersonal = 'En Curso';
        } elseif ($detalle->estado === 'Finalizado') {
            $estadoTurnoPersonal = 'Finalizado';
        }

        return [
            ...$this->resumen($detalle, $personal),
            'horario_turno' => $turnoCatalogo?->horario ?? '',
            'color_turno' => $turnoCatalogo?->color ?? '#16a34a',
            'estado_turno_personal' => $estadoTurnoPersonal,
            'hora_inicio_personal' => $turnoPersonal?->hora_inicio?->format('h:i A')
                ?? ($detalle->hora_inicio_recorrido ? \Carbon\Carbon::parse($detalle->hora_inicio_recorrido)->format('h:i A') : null),
            'hora_fin_personal' => $turnoPersonal?->hora_fin?->format('h:i A')
                ?? ($detalle->hora_fin_recorrido ? \Carbon\Carbon::parse($detalle->hora_fin_recorrido)->format('h:i A') : null),
            'hora_inicio_recorrido' => $detalle->hora_inicio_recorrido,
            'hora_fin_recorrido' => $detalle->hora_fin_recorrido,
            'asistencia_entrada_marcada' => ($miembro['presente'] ?? false) || $detalle->estado === 'En Curso',
            'asistencia_entrada_hora' => $miembro['presente'] ? $miembro['hora_marcacion'] : null,
            'puede_iniciar_turno' => $motivos === [],
            'en_horario_inicio' => $this->equipoService->mensajeFueraDeHorarioInicio($detalle) === null,
            'mensaje_horario_inicio' => $this->equipoService->mensajeFueraDeHorarioInicio($detalle),
            'motivos_bloqueo' => $motivos,
            'equipo' => $equipo,
            'integrantes_faltantes' => $faltantes,
            'cuadrilla_completa' => empty($faltantes),
            'vehiculo' => $detalle->vehiculo ? [
                'id' => $detalle->vehiculo->id,
                'placa' => $detalle->vehiculo->placa,
                'modelo' => $detalle->vehiculo->modelo ?? '',
                'capacidad' => $detalle->vehiculo->capacidad ?? 0,
            ] : null,
            'conductor' => $detalle->conductor ? [
                'id' => $detalle->conductor->id,
                'nombre' => $detalle->conductor->nombre_completo,
                'dni' => $detalle->conductor->dni,
                'es_el_usuario' => $esConductor,
            ] : null,
            'ayudantes' => $detalle->ayudantes->map(function ($p) use ($equipo) {
                $miembroEquipo = collect($equipo)->firstWhere('id', $p->id);

                return [
                    'id' => $p->id,
                    'nombre' => $p->nombre_completo,
                    'dni' => $p->dni,
                    'rol' => 'Ayudante',
                    'asistencia_marcada' => (bool) ($miembroEquipo['presente'] ?? false),
                    'asistencia_hora' => $miembroEquipo['hora_marcacion'] ?? null,
                    'asistencia_motivo' => $miembroEquipo['motivo'] ?? null,
                ];
            }),
            'zona' => $zona ? [
                'id' => $zona->id,
                'nombre' => $zona->nombre,
                'codigo' => $zona->codigo ?? '',
                'perimetro_geojson' => $zona->perimetro_geojson,
                'rutas' => $zona->rutas->map(function ($r) {
                    $cache = $r->cacheOptimizada;
                    if (!$cache || empty($cache->trazado_polyline) || $cache->esta_expirada) {
                        try {
                            $res = app(\App\Services\GoogleRoutesService::class)->obtenerOActualizarCache($r);
                            $cache = $res['cache'] ?? $cache;
                        } catch (\Throwable $e) {
                            \Illuminate\Support\Facades\Log::warning("No se pudo autogenerar caché para ruta {$r->id}: " . $e->getMessage());
                        }
                    }

                    return [
                        'id' => $r->id,
                        'nombre' => $r->nombre,
                        'codigo' => $r->codigo ?? '',
                        'distancia_m' => $cache?->distancia_total_m ?? $r->distancia_m,
                        'duracion_s' => $cache?->duracion_estimada_s ?? $r->duracion_s,
                        'polyline' => $cache?->trazado_polyline,
                        'puntos' => $r->puntos->map(fn ($pt) => [
                            'id' => $pt->id,
                            'orden' => $pt->orden,
                            'tipo' => $pt->tipo,
                            'direccion' => $pt->direccion ?? '',
                            'lat' => (float) $pt->lat,
                            'lng' => (float) $pt->lng,
                        ]),
                    ];
                }),
            ] : null,
        ];
    }

    private function detalleParaAccion(Request $request, Personal $personal): ProgramacionDetalle
    {
        $validated = $request->validate(['programacion_detalle_id' => 'sometimes|required|integer|min:1']);
        $query = $this->programacionesAsignadas($personal);
        if (isset($validated['programacion_detalle_id'])) {
            return $query->lockForUpdate()->findOrFail($validated['programacion_detalle_id']);
        }

        // Buscar primero cualquier programación 'En Curso' o las activas de hoy
        $detalles = $query->where('estado', '!=', 'Cancelado')
            ->where(function (Builder $q): void {
                $q->where('estado', 'En Curso')
                    ->orWhereDate('fecha', today());
            })
            ->orderByRaw("CASE WHEN estado = 'En Curso' THEN 0 WHEN estado IN ('Programado', 'Reprogramado') THEN 1 ELSE 2 END")
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->get();

        abort_if($detalles->isEmpty(), 404, 'No tienes un turno activo asignado para hoy.');

        return $detalles->first();
    }

    public function iniciarTurno(Request $request): JsonResponse
    {
        $personal = $this->trabajador($request);

        return DB::transaction(function () use ($request, $personal): JsonResponse {
            $detalle = $this->detalleParaAccion($request, $personal);
            abort_unless((int) $detalle->conductor_id === (int) $personal->id, 403, 'Solo el conductor asignado puede iniciar la programación.');
            if ($detalle->estado === 'En Curso') {
                return response()->json(['success' => true, 'message' => 'La programación ya está en curso.', 'estado' => 'En Curso', 'es_conductor' => true]);
            }
            $equipo = $this->equipoService->equipo($detalle);
            $motivos = $this->equipoService->motivosBloqueo($detalle, $personal, $equipo);
            if ($motivos !== []) {
                return response()->json([
                    'success' => false,
                    'message' => implode(' ', $motivos),
                    'motivos_bloqueo' => $motivos,
                    'integrantes_faltantes' => array_values(array_filter($equipo, fn (array $miembro): bool => ! $miembro['presente'])),
                ], 422);
            }

            $ahora = now();
            foreach ($equipo as $miembro) {
                ProgramacionDetalleTurnoPersonal::updateOrCreate(
                    ['programacion_detalle_id' => $detalle->id, 'personal_id' => $miembro['id']],
                    [
                        'rol_en_turno' => $miembro['rol'],
                        'estado' => $miembro['presente'] ? 'En Curso' : 'Pendiente',
                        'hora_inicio' => $miembro['presente'] ? $ahora : null,
                        'hora_fin' => null,
                    ]
                );
            }

            // Inicializar coordenadas en vivo: si el request envía GPS o primer punto de la ruta
            $primerPunto = $detalle->zona?->rutas?->first()?->puntos()?->conCoordenadas()->orderBy('orden')->first();
            $initLat = $request->input('lat', $primerPunto?->lat);
            $initLng = $request->input('lng', $primerPunto?->lng);

            $detalle->update([
                'estado' => 'En Curso',
                'hora_inicio_recorrido' => $ahora,
                'ultima_lat' => $initLat ?? $detalle->ultima_lat,
                'ultima_lng' => $initLng ?? $detalle->ultima_lng,
                'ubicacion_actualizada_en' => $ahora,
            ]);

            // Notificar por Firebase a los vecinos de la zona que el camión ha iniciado el recorrido
            try {
                if ($detalle->zona_id) {
                    $placa = $detalle->vehiculo?->placa ?? 'Camión Recolector';
                    $zonaNom = $detalle->zona?->nombre ?? 'Tu sector';
                    app(\App\Services\FirebasePushService::class)->notificarProximidadCamion((int) $detalle->zona_id, $placa, $zonaNom);
                }
            } catch (\Throwable $e) {}

            $faltantes = array_values(array_filter($equipo, fn (array $m): bool => ! $m['presente']));
            $msg = empty($faltantes)
                ? 'Programación iniciada con todo el equipo presente.'
                : 'Programación iniciada por el conductor. Los ayudantes pendientes se incorporarán al marcar asistencia.';

            return response()->json([
                'success' => true,
                'message' => $msg,
                'estado' => 'En Curso',
                'programacion_detalle_id' => $detalle->id,
                'es_conductor' => true,
                'hora_inicio' => $ahora->format('h:i A'),
                'integrantes_faltantes' => $faltantes,
                'lat' => (float) ($initLat ?? $detalle->ultima_lat ?? 0),
                'lng' => (float) ($initLng ?? $detalle->ultima_lng ?? 0),
            ]);
        });
    }

    public function finalizarTurno(Request $request): JsonResponse
    {
        $personal = $this->trabajador($request);

        return DB::transaction(function () use ($request, $personal): JsonResponse {
            $detalle = $this->detalleParaAccion($request, $personal);
            $esConductor = (int) $detalle->conductor_id === (int) $personal->id;
            abort_unless($detalle->estado === 'En Curso', 422, 'La programación no se encuentra en curso.');
            $ahora = now();
            $turnos = $detalle->turnosPersonal();
            if (! $esConductor) {
                $turnos->where('personal_id', $personal->id);
            }
            $turnos->where('estado', 'En Curso')->update(['estado' => 'Finalizado', 'hora_fin' => $ahora]);
            if ($esConductor) {
                $detalle->update([
                    'estado' => 'Finalizado',
                    'hora_fin_recorrido' => $ahora,
                    'velocidad_kmh' => 0,
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Turno finalizado. Recuerda marcar tu asistencia de Salida.',
                'estado' => 'Finalizado',
                'hora_fin' => $ahora->format('h:i A'),
            ]);
        });
    }
}
