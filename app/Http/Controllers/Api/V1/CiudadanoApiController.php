<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Programacion;
use App\Models\ProgramacionDetalle;
use App\Models\Turno;
use App\Models\Zona;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CiudadanoApiController extends Controller
{
    public function zonas(): JsonResponse
    {
        $zonas = Zona::where('estado', 'Activa')
            ->conGeoJson()
            ->with(['rutas' => function ($q) {
                $q->where('estado', 'Activa')->with(['cacheOptimizada', 'puntos' => function ($qp) {
                    $qp->conCoordenadas()->orderBy('orden');
                }]);
            }])
            ->orderBy('nombre')
            ->get()
            ->map(function ($z) {
                return [
                    'id' => $z->id,
                    'nombre' => $z->nombre,
                    'codigo' => $z->codigo ?? '',
                    'descripcion' => $z->descripcion ?? '',
                    'perimetro_geojson' => $z->perimetro_geojson,
                    'rutas' => $z->rutas->map(fn ($r) => $this->formatearRutaParaApi($r)),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $zonas,
        ]);
    }

    public function detectarZona(Request $request): JsonResponse
    {
        $request->validate([
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
        ]);

        $lat = (float) $request->lat;
        $lng = (float) $request->lng;

        $zonaDetectada = null;

        // Si la conexion es PostgreSQL, usar PostGIS ST_Contains
        if (config('database.default') === 'pgsql') {
            try {
                $zonaDetectada = Zona::where('estado', 'Activa')
                    ->whereRaw('ST_Contains(perimetro, ST_SetSRID(ST_MakePoint(?, ?), 4326))', [$lng, $lat])
                    ->first();
            } catch (\Throwable $e) {
                // PostGIS fallback
            }
        }

        // Si la coordenada no cae dentro de ningún perímetro municipal (ej. Tumán u otro distrito)
        if (!$zonaDetectada) {
            return response()->json([
                'success' => false,
                'fuera_de_cobertura' => true,
                'message' => 'Tu ubicación se encuentra fuera de la cobertura de recojo municipal.',
            ], 200);
        }

        $zonaConGeo = Zona::conGeoJson()
            ->with(['rutas' => function ($q) {
                $q->where('estado', 'Activa')->with(['cacheOptimizada', 'puntos' => function ($qp) {
                    $qp->conCoordenadas()->orderBy('orden');
                }]);
            }])
            ->find($zonaDetectada->id);

        $hoy = Carbon::today()->format('Y-m-d');
        $detalleHoy = ProgramacionDetalle::where('zona_id', $zonaDetectada->id)
            ->where('estado', '!=', 'Cancelado')
            ->where(function ($q) use ($hoy) {
                $q->whereDate('fecha', $hoy)
                    ->orWhere('estado', 'En Curso');
            })
            ->orderByRaw("CASE WHEN estado = 'En Curso' THEN 0 WHEN estado IN ('Programado', 'Reprogramado') THEN 1 WHEN estado = 'Finalizado' THEN 2 ELSE 3 END")
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->with(['vehiculo', 'conductor'])
            ->first();

        return response()->json([
            'success' => true,
            'zona' => [
                'id' => $zonaConGeo->id,
                'nombre' => $zonaConGeo->nombre,
                'codigo' => $zonaConGeo->codigo ?? '',
                'descripcion' => $zonaConGeo->descripcion ?? '',
                'perimetro_geojson' => $zonaConGeo->perimetro_geojson,
                'rutas' => $zonaConGeo->rutas->map(fn ($r) => $this->formatearRutaParaApi($r)),
            ],
            'servicio_hoy' => $detalleHoy ? [
                'programacion_detalle_id' => $detalleHoy->id,
                'turno' => $detalleHoy->turno,
                'estado' => $detalleHoy->estado,
                'en_curso' => $detalleHoy->estado === 'En Curso',
                'vehiculo_placa' => $detalleHoy->vehiculo->placa ?? '',
                'ultima_lat' => (float) $detalleHoy->ultima_lat,
                'ultima_lng' => (float) $detalleHoy->ultima_lng,
                'velocidad_kmh' => (float) $detalleHoy->velocidad_kmh,
                'ubicacion_actualizada_en' => $detalleHoy->ubicacion_actualizada_en
                    ? ($detalleHoy->ubicacion_actualizada_en instanceof Carbon
                        ? $detalleHoy->ubicacion_actualizada_en->diffForHumans()
                        : Carbon::parse($detalleHoy->ubicacion_actualizada_en)->diffForHumans())
                    : null,
            ] : null,
        ]);
    }

    public function horarios(): JsonResponse
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $diaSemanaIso = Carbon::today()->dayOfWeekIso; // 1 = Lunes, 7 = Domingo

        $turnosMap = Turno::all()->keyBy('nombre');

        $zonas = Zona::where('estado', 'Activa')->orderBy('nombre')->get();

        $data = $zonas->map(function ($zona) use ($hoy, $diaSemanaIso, $turnosMap) {
            // Programaciones activas y detalles vigentes/próximos para extraer días y turnos
            $programaciones = Programacion::where('zona_id', $zona->id)
                ->where('estado', '!=', 'Cancelada')
                ->get();

            $diasDias = [];
            $turnosNombres = [];

            foreach ($programaciones as $p) {
                if (is_array($p->dias)) {
                    foreach ($p->dias as $dIso) {
                        $val = (int) $dIso;
                        if ($val >= 1 && $val <= 7) {
                            $diasDias[] = $val;
                        }
                    }
                }
                if (!empty($p->turno)) {
                    $turnosNombres[] = (string) $p->turno;
                }
            }

            // Incluir también días programados o reprogramados vigentes en ProgramacionDetalle
            $detallesVigentes = ProgramacionDetalle::where('zona_id', $zona->id)
                ->where('estado', '!=', 'Cancelado')
                ->where(function ($q) use ($hoy) {
                    $q->whereDate('fecha', '>=', $hoy)
                        ->orWhere('estado', 'En Curso');
                })
                ->get(['fecha', 'turno']);

            foreach ($detallesVigentes as $dv) {
                if ($dv->fecha) {
                    $fechaC = $dv->fecha instanceof Carbon ? $dv->fecha : Carbon::parse($dv->fecha);
                    $diasDias[] = (int) $fechaC->dayOfWeekIso;
                }
                if (!empty($dv->turno)) {
                    $turnosNombres[] = (string) $dv->turno;
                }
            }

            $diasDias = array_values(array_unique($diasDias));
            sort($diasDias);
            $turnosNombres = array_values(array_unique(array_filter($turnosNombres)));

            // Detalle programado para hoy o en curso activo (priorizando En Curso y activos sobre cancelados)
            $detalleHoy = ProgramacionDetalle::where('zona_id', $zona->id)
                ->where('estado', '!=', 'Cancelado')
                ->where(function ($q) use ($hoy) {
                    $q->whereDate('fecha', $hoy)
                        ->orWhere('estado', 'En Curso');
                })
                ->orderByRaw("CASE WHEN estado = 'En Curso' THEN 0 WHEN estado IN ('Programado', 'Reprogramado') THEN 1 WHEN estado = 'Finalizado' THEN 2 ELSE 3 END")
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->first();

            $estadoHoy = 'Sin servicio hoy';
            if ($detalleHoy) {
                if ($detalleHoy->estado === 'En Curso') {
                    $estadoHoy = 'En recorrido ahora';
                } elseif ($detalleHoy->estado === 'Finalizado') {
                    $estadoHoy = 'Recorrido finalizado';
                } else {
                    $estadoHoy = 'Programado para hoy';
                }
            }

            $turnosInfo = array_values(array_map(function ($tNombre) use ($turnosMap) {
                $t = $turnosMap[$tNombre] ?? null;
                return [
                    'nombre' => (string) $tNombre,
                    'hora_inicio' => $t ? (string) $t->hora_inicio : '06:00',
                    'hora_fin' => $t ? (string) $t->hora_fin : '14:00',
                    'color' => $t ? (string) $t->color : '#16a34a',
                ];
            }, $turnosNombres));

            return [
                'zona_id' => (int) $zona->id,
                'zona_nombre' => (string) $zona->nombre,
                'zona_codigo' => (string) ($zona->codigo ?? ''),
                'dias_iso' => $diasDias, // [1, 2, 3, 4, 5]
                'dias_labels' => array_values(array_map(fn ($d) => self::diaIsoALabel((int) $d), $diasDias)),
                'turnos' => $turnosInfo,
                'estado_hoy' => $estadoHoy,
                'tiene_servicio_hoy' => $detalleHoy !== null,
                'camion_en_curso' => $detalleHoy ? $detalleHoy->estado === 'En Curso' : false,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function horarioZona(int $zonaId): JsonResponse
    {
        $zona = Zona::conGeoJson()
            ->with(['rutas' => function ($q) {
                $q->where('estado', 'Activa')->with(['cacheOptimizada', 'puntos' => function ($qp) {
                    $qp->conCoordenadas()->orderBy('orden');
                }]);
            }])
            ->find($zonaId);

        if (!$zona) {
            return response()->json(['success' => false, 'message' => 'Zona no encontrada.'], 404);
        }

        $hoy = Carbon::today()->format('Y-m-d');
        $detalleHoy = ProgramacionDetalle::where('zona_id', $zona->id)
            ->where('estado', '!=', 'Cancelado')
            ->where(function ($q) use ($hoy) {
                $q->whereDate('fecha', $hoy)
                    ->orWhere('estado', 'En Curso');
            })
            ->orderByRaw("CASE WHEN estado = 'En Curso' THEN 0 WHEN estado IN ('Programado', 'Reprogramado') THEN 1 WHEN estado = 'Finalizado' THEN 2 ELSE 3 END")
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->with(['vehiculo', 'conductor'])
            ->first();

        $turnosMap = Turno::all()->keyBy('nombre');
        $programaciones = Programacion::where('zona_id', $zona->id)->where('estado', '!=', 'Cancelada')->get();

        $diasDias = [];
        $turnosNombres = [];
        foreach ($programaciones as $p) {
            if (is_array($p->dias)) {
                foreach ($p->dias as $dIso) {
                    $val = (int) $dIso;
                    if ($val >= 1 && $val <= 7) {
                        $diasDias[] = $val;
                    }
                }
            }
            if (!empty($p->turno)) {
                $turnosNombres[] = (string) $p->turno;
            }
        }

        $detallesVigentes = ProgramacionDetalle::where('zona_id', $zona->id)
            ->where('estado', '!=', 'Cancelado')
            ->where(function ($q) use ($hoy) {
                $q->whereDate('fecha', '>=', $hoy)
                    ->orWhere('estado', 'En Curso');
            })
            ->get(['fecha', 'turno']);

        foreach ($detallesVigentes as $dv) {
            if ($dv->fecha) {
                $fechaC = $dv->fecha instanceof Carbon ? $dv->fecha : Carbon::parse($dv->fecha);
                $diasDias[] = (int) $fechaC->dayOfWeekIso;
            }
            if (!empty($dv->turno)) {
                $turnosNombres[] = (string) $dv->turno;
            }
        }

        $diasDias = array_values(array_unique($diasDias));
        sort($diasDias);
        $turnosNombres = array_values(array_unique(array_filter($turnosNombres)));

        return response()->json([
            'success' => true,
            'zona' => [
                'id' => (int) $zona->id,
                'nombre' => (string) $zona->nombre,
                'codigo' => (string) ($zona->codigo ?? ''),
                'descripcion' => (string) ($zona->descripcion ?? ''),
                'perimetro_geojson' => $zona->perimetro_geojson,
                'dias_iso' => $diasDias,
                'dias_labels' => array_values(array_map(fn ($d) => self::diaIsoALabel((int) $d), $diasDias)),
                'turnos' => array_values(array_map(function ($tNombre) use ($turnosMap) {
                    $t = $turnosMap[$tNombre] ?? null;
                    return [
                        'nombre' => (string) $tNombre,
                        'hora_inicio' => $t ? (string) $t->hora_inicio : '06:00',
                        'hora_fin' => $t ? (string) $t->hora_fin : '14:00',
                        'color' => $t ? (string) $t->color : '#16a34a',
                    ];
                }, $turnosNombres)),
                'rutas' => $zona->rutas->map(fn ($r) => $this->formatearRutaParaApi($r)),
                'servicio_hoy' => $detalleHoy ? [
                    'programacion_detalle_id' => $detalleHoy->id,
                    'turno' => $detalleHoy->turno,
                    'estado' => $detalleHoy->estado,
                    'en_curso' => $detalleHoy->estado === 'En Curso',
                    'vehiculo_placa' => $detalleHoy->vehiculo->placa ?? '',
                    'ultima_lat' => (float) $detalleHoy->ultima_lat,
                    'ultima_lng' => (float) $detalleHoy->ultima_lng,
                ] : null,
            ],
        ]);
    }

    public function camionesActivos(Request $request): JsonResponse
    {
        try {
            // Consultar cualquier camión cuyo recorrido esté "En Curso" en vivo
            $query = ProgramacionDetalle::where('estado', 'En Curso')
                ->with(['vehiculo', 'zona.rutas.puntos', 'conductor']);

            if ($request->filled('zona_id')) {
                $query->where('zona_id', $request->zona_id);
            }

            $camiones = $query->get()->map(function ($d) {
                $lat = $d->ultima_lat;
                $lng = $d->ultima_lng;

                // Si aún no ha transmitido coordenadas GPS, usar el punto de inicio de la ruta
                if (!$lat || !$lng) {
                    $primerPunto = $d->zona?->rutas?->first()?->puntos?->sortBy('orden')->first();
                    $lat = $primerPunto?->lat;
                    $lng = $primerPunto?->lng;
                }

                if (!$lat || !$lng) {
                    return null;
                }

                $actualizadaEn = 'En inicio de ruta';
                if ($d->ubicacion_actualizada_en) {
                    $actualizadaEn = $d->ubicacion_actualizada_en instanceof Carbon
                        ? $d->ubicacion_actualizada_en->diffForHumans()
                        : Carbon::parse($d->ubicacion_actualizada_en)->diffForHumans();
                }

                $horaInicio = null;
                if ($d->hora_inicio_recorrido) {
                    $horaInicio = $d->hora_inicio_recorrido instanceof Carbon
                        ? $d->hora_inicio_recorrido->format('h:i A')
                        : Carbon::parse($d->hora_inicio_recorrido)->format('h:i A');
                }

                return [
                    'programacion_detalle_id' => $d->id,
                    'turno' => $d->turno,
                    'vehiculo_id' => $d->vehiculo_id,
                    'vehiculo_placa' => $d->vehiculo->placa ?? 'N/A',
                    'vehiculo_modelo' => $d->vehiculo->modelo ?? '',
                    'zona_id' => $d->zona_id,
                    'zona_nombre' => $d->zona->nombre ?? '',
                    'conductor_nombre' => $d->conductor ? $d->conductor->nombre_completo : '',
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                    'velocidad_kmh' => (float) ($d->velocidad_kmh ?? 0),
                    'rumbo' => (float) ($d->rumbo ?? 0),
                    'ubicacion_actualizada_en' => $actualizadaEn,
                    'hora_inicio_recorrido' => $horaInicio,
                ];
            })->filter()->values();

            return response()->json([
                'success' => true,
                'count' => $camiones->count(),
                'data' => $camiones,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error en camionesActivos: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al obtener camiones activos: ' . $e->getMessage(),
                'data' => [],
            ], 500);
        }
    }

    public function camionDetalle(int $programacionDetalleId): JsonResponse
    {
        $detalle = ProgramacionDetalle::with(['vehiculo', 'conductor', 'zona'])->find($programacionDetalleId);

        if (!$detalle) {
            return response()->json(['success' => false, 'message' => 'Detalle de recorrido no encontrado.'], 404);
        }

        $zonaConGeo = null;
        if ($detalle->zona_id) {
            $zonaConGeo = Zona::conGeoJson()
                ->with(['rutas' => function ($q) {
                    $q->where('estado', 'Activa')->with(['cacheOptimizada', 'puntos' => function ($qp) {
                        $qp->conCoordenadas()->orderBy('orden');
                    }]);
                }])
                ->find($detalle->zona_id);
        }

        return response()->json([
            'success' => true,
            'camion' => [
                'programacion_detalle_id' => $detalle->id,
                'turno' => $detalle->turno,
                'estado' => $detalle->estado,
                'vehiculo_placa' => $detalle->vehiculo->placa ?? '',
                'vehiculo_modelo' => $detalle->vehiculo->modelo ?? '',
                'conductor_nombre' => $detalle->conductor ? $detalle->conductor->nombre_completo : '',
                'lat' => (float) $detalle->ultima_lat,
                'lng' => (float) $detalle->ultima_lng,
                'velocidad_kmh' => (float) $detalle->velocidad_kmh,
                'rumbo' => (float) $detalle->rumbo,
                'ubicacion_actualizada_en' => $detalle->ubicacion_actualizada_en
                    ? ($detalle->ubicacion_actualizada_en instanceof Carbon
                        ? $detalle->ubicacion_actualizada_en->diffForHumans()
                        : Carbon::parse($detalle->ubicacion_actualizada_en)->diffForHumans())
                    : null,
                'zona' => $zonaConGeo ? [
                    'id' => $zonaConGeo->id,
                    'nombre' => $zonaConGeo->nombre,
                    'perimetro_geojson' => $zonaConGeo->perimetro_geojson,
                    'rutas' => $zonaConGeo->rutas->map(fn ($r) => $this->formatearRutaParaApi($r)),
                ] : null,
            ],
        ]);
    }

    private function formatearRutaParaApi(\App\Models\Ruta $r): array
    {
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
            'puntos' => $r->puntos->map(fn ($p) => [
                'id' => $p->id,
                'orden' => $p->orden,
                'tipo' => $p->tipo,
                'direccion' => $p->direccion ?? '',
                'lat' => (float) $p->lat,
                'lng' => (float) $p->lng,
            ]),
        ];
    }

    private static function diaIsoALabel(int $dia): string
    {
        $map = [
            1 => 'Lun',
            2 => 'Mar',
            3 => 'Mié',
            4 => 'Jue',
            5 => 'Vie',
            6 => 'Sáb',
            7 => 'Dom',
        ];
        return $map[$dia] ?? (string) $dia;
    }
}
