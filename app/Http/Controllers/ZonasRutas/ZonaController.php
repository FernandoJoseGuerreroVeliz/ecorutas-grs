<?php

namespace App\Http\Controllers\ZonasRutas;

use App\Http\Controllers\Controller;
use App\Exceptions\ErrorDeValidacion;
use App\Models\Departamento;
use App\Models\Zona;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

/**
 * Zonas y Perímetros: listado, creación, edición y eliminación.
 *
 * El perímetro es una columna PostGIS (geometry(Polygon, 4326)). Llega y sale como GeoJSON
 * con coordenadas [longitud, latitud]. Las validaciones del servidor son las que mandan;
 * las del navegador (Turf) solo sirven para avisar al usuario mientras dibuja.
 */
class ZonaController extends Controller
{
    /** Solapes menores a este valor (m²) se ignoran: son bordes compartidos que no coinciden exactamente. */
    private const UMBRAL_SOLAPE_M2 = 5;

    /** Área mínima que debe tener un perímetro (m²). */
    private const AREA_MINIMA_M2 = 500;

    /** Clave del bloqueo que evita que dos usuarios guarden perímetros que se pisan al mismo tiempo. */
    private const LOCK_PERIMETROS = 70001;

    // ------------------------------------------------------------------
    // Listado
    // ------------------------------------------------------------------

    public function index(): View
    {
        return view('zonas-rutas.index', [
            'zonasData' => $this->zonasParaVista(),
            'ubigeo' => $this->ubigeoParaVista(),
            'googleKey' => config('services.google_maps.key'),
            'googleMapId' => config('services.google_maps.map_id'),
        ]);
    }

    // ------------------------------------------------------------------
    // Crear
    // ------------------------------------------------------------------

    public function store(Request $request): JsonResponse
    {
        $validator = $this->validador($request);
        if ($validator->fails()) {
            return $this->errores($validator->errors()->toArray());
        }

        $datos = $validator->validated();
        $nombre = $this->limpiarNombre($datos['nombre']);

        try {
            $id = DB::transaction(function () use ($datos, $nombre, $request) {
                DB::select('SELECT pg_advisory_xact_lock(?)', [self::LOCK_PERIMETROS]);

                if ($this->nombreRepetido($nombre, (int) $datos['distrito_id'], null)) {
                    throw new ErrorDeValidacion(['nombre' => ['Ya existe una zona con ese nombre en el distrito seleccionado.']]);
                }

                $geojson = null;
                if ($request->filled('perimetro')) {
                    $geojson = $this->validarPerimetro($request->input('perimetro'), null);
                }

                $zona = Zona::create([
                    'nombre' => $nombre,
                    'descripcion' => $this->limpiarTexto($datos['descripcion'] ?? null),
                    'residuos_promedio_kg' => $datos['residuos_promedio_kg'] ?? null,
                    'distrito_id' => $datos['distrito_id'],
                    'estado' => $datos['estado'],
                ]);

                if ($geojson !== null) {
                    $this->guardarPerimetro($zona->id, $geojson);
                }

                return $zona->id;
            });
        } catch (ErrorDeValidacion $e) {
            return $this->errores($e->errores);
        } catch (Throwable $e) {
            report($e);
            return $this->falla('No se pudo guardar la zona. Intente nuevamente.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Zona creada correctamente.',
            'data' => $this->zonaParaVista($id),
        ], 201);
    }

    // ------------------------------------------------------------------
    // Editar
    // ------------------------------------------------------------------

    public function update(Request $request, Zona $zona): JsonResponse
    {
        $validator = $this->validador($request);
        if ($validator->fails()) {
            return $this->errores($validator->errors()->toArray());
        }

        $datos = $validator->validated();
        $nombre = $this->limpiarNombre($datos['nombre']);

        // Solo se toca el perímetro si el formulario lo envía (la clave existe, aunque sea null).
        $enviaPerimetro = $request->has('perimetro');

        try {
            DB::transaction(function () use ($zona, $datos, $nombre, $request, $enviaPerimetro) {
                DB::select('SELECT pg_advisory_xact_lock(?)', [self::LOCK_PERIMETROS]);

                if ($this->nombreRepetido($nombre, (int) $datos['distrito_id'], $zona->id)) {
                    throw new ErrorDeValidacion(['nombre' => ['Ya existe una zona con ese nombre en el distrito seleccionado.']]);
                }

                $geojson = null;
                if ($enviaPerimetro && $request->filled('perimetro')) {
                    $geojson = $this->validarPerimetro($request->input('perimetro'), $zona->id);
                    $this->verificarRutasDentro($zona->id, $geojson);
                }

                if ($enviaPerimetro && ! $request->filled('perimetro') && $zona->rutas()->exists()) {
                    throw new ErrorDeValidacion(['perimetro' => ['No se puede quitar el perímetro: la zona tiene rutas registradas.']]);
                }

                $zona->update([
                    'nombre' => $nombre,
                    'descripcion' => $this->limpiarTexto($datos['descripcion'] ?? null),
                    'residuos_promedio_kg' => $datos['residuos_promedio_kg'] ?? null,
                    'distrito_id' => $datos['distrito_id'],
                    'estado' => $datos['estado'],
                ]);

                if ($geojson !== null) {
                    $this->guardarPerimetro($zona->id, $geojson);
                } elseif ($enviaPerimetro) {
                    DB::table('zonas')->where('id', $zona->id)->update(['perimetro' => null]);
                }
            });
        } catch (ErrorDeValidacion $e) {
            return $this->errores($e->errores);
        } catch (Throwable $e) {
            report($e);
            return $this->falla('No se pudo actualizar la zona. Intente nuevamente.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Zona actualizada correctamente.',
            'data' => $this->zonaParaVista($zona->id),
        ]);
    }

    // ------------------------------------------------------------------
    // Eliminar
    // ------------------------------------------------------------------

    public function destroy(Zona $zona): JsonResponse
    {
        $nRutas = $zona->rutas()->count();
        if ($nRutas > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar la zona "' . $zona->nombre . '": tiene ' . $nRutas
                    . ($nRutas === 1 ? ' ruta registrada.' : ' rutas registradas.')
                    . ' Elimine primero sus rutas o cambie su estado a Inactiva.',
            ], 409);
        }

        try {
            $zona->delete();
        } catch (Throwable $e) {
            report($e);
            return $this->falla('No se pudo eliminar la zona. Intente nuevamente.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Zona eliminada correctamente.',
        ]);
    }

    // ------------------------------------------------------------------
    // Validaciones
    // ------------------------------------------------------------------

    private function validador(Request $request)
    {
        return Validator::make($request->all(), [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'residuos_promedio_kg' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'distrito_id' => ['required', 'integer', 'exists:distritos,id'],
            'estado' => ['required', 'in:' . implode(',', Zona::ESTADOS)],
            'perimetro' => ['nullable', 'array'],
        ], [
            'nombre.required' => 'El nombre de la zona es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 500 caracteres.',
            'residuos_promedio_kg.numeric' => 'Los residuos promedio deben ser un número.',
            'residuos_promedio_kg.min' => 'Los residuos promedio no pueden ser negativos.',
            'residuos_promedio_kg.max' => 'Los residuos promedio son demasiado altos.',
            'distrito_id.required' => 'Seleccione el distrito de la zona.',
            'distrito_id.exists' => 'El distrito seleccionado no existe.',
            'estado.required' => 'Seleccione el estado de la zona.',
            'estado.in' => 'El estado debe ser Activa o Inactiva.',
            'perimetro.array' => 'El perímetro enviado no tiene un formato válido.',
        ]);
    }

    private function limpiarNombre(string $nombre): string
    {
        return trim(preg_replace('/\s+/u', ' ', $nombre));
    }

    /** Texto opcional: sin espacios sobrantes; vacío se guarda como null. */
    private function limpiarTexto(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }

    private function nombreRepetido(string $nombre, int $distritoId, ?int $ignorarId): bool
    {
        return DB::table('zonas')
            ->where('distrito_id', $distritoId)
            ->whereRaw('lower(nombre) = lower(?)', [$nombre])
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();
    }

    /**
     * Valida el perímetro y devuelve el GeoJSON limpio (texto) listo para guardar.
     * Lanza ErrorDeValidacion con el mensaje que verá el usuario.
     */
    private function validarPerimetro(mixed $perimetro, ?int $ignorarZonaId): string
    {
        $falla = fn (string $m) => new ErrorDeValidacion(['perimetro' => [$m]]);

        // 1) Formato: Polygon con un solo anillo cerrado de pares [lng, lat]
        if (! is_array($perimetro) || ($perimetro['type'] ?? null) !== 'Polygon' || ! is_array($perimetro['coordinates'] ?? null)) {
            throw $falla('El perímetro debe ser un polígono válido.');
        }
        $anillos = $perimetro['coordinates'];
        if (count($anillos) !== 1 || ! is_array($anillos[0])) {
            throw $falla('El perímetro debe tener un único contorno (sin huecos).');
        }

        $anillo = [];
        foreach ($anillos[0] as $par) {
            if (! is_array($par) || count($par) < 2 || ! is_numeric($par[0]) || ! is_numeric($par[1])) {
                throw $falla('El perímetro contiene coordenadas no válidas.');
            }
            $lng = round((float) $par[0], 7);
            $lat = round((float) $par[1], 7);
            // Rango aproximado del territorio peruano
            if ($lng < -82 || $lng > -68 || $lat < -19 || $lat > 1) {
                throw $falla('El perímetro debe estar dentro del territorio peruano.');
            }
            $anillo[] = [$lng, $lat];
        }

        if (count($anillo) > 2000) {
            throw $falla('El perímetro tiene demasiados vértices (máximo 2000).');
        }
        if (count($anillo) < 4 || $anillo[0] !== $anillo[count($anillo) - 1]) {
            throw $falla('El perímetro debe tener al menos 3 vértices y estar cerrado.');
        }

        $geojson = json_encode(['type' => 'Polygon', 'coordinates' => [$anillo]]);

        // 2) Validez geométrica y área mínima (PostGIS)
        try {
            $fila = DB::selectOne(
                'SELECT ST_IsValid(g) AS valida, ST_IsValidReason(g) AS motivo, ST_Area(g::geography) AS area
                 FROM (SELECT ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326) AS g) t',
                [$geojson]
            );
        } catch (Throwable $e) {
            throw $falla('El perímetro no tiene un formato válido.');
        }

        if (! $fila->valida) {
            throw $falla('El perímetro no es válido (se cruza consigo mismo o tiene vértices repetidos). Corrija el trazado.');
        }
        if ($fila->area < self::AREA_MINIMA_M2) {
            throw $falla('El perímetro es demasiado pequeño (mínimo ' . self::AREA_MINIMA_M2 . ' m²).');
        }

        // 3) No puede pisar a otras zonas. Compartir un borde sí se permite.
        $conflictos = DB::select(
            'SELECT z.codigo, z.nombre
             FROM zonas z
             WHERE z.perimetro IS NOT NULL
               AND (?::bigint IS NULL OR z.id <> ?::bigint)
               AND z.perimetro && ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326)
               AND ST_Relate(z.perimetro, ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326), \'T********\')
               AND ST_Area(ST_Intersection(z.perimetro, ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326))::geography) > ?
             ORDER BY z.codigo',
            [$ignorarZonaId, $ignorarZonaId, $geojson, $geojson, $geojson, self::UMBRAL_SOLAPE_M2]
        );

        if ($conflictos) {
            $lista = collect($conflictos)->map(fn ($c) => $c->nombre . ' (' . $c->codigo . ')')->implode(', ');
            throw $falla('El perímetro se solapa con: ' . $lista . '. Ajuste el trazado.');
        }

        return $geojson;
    }

    /** Si la zona ya tiene rutas, todos sus puntos deben quedar dentro del nuevo perímetro. */
    private function verificarRutasDentro(int $zonaId, string $geojson): void
    {
        $fuera = DB::selectOne(
            'SELECT count(*) AS n
             FROM ruta_puntos p
             JOIN rutas r ON r.id = p.ruta_id
             WHERE r.zona_id = ?
               AND NOT ST_Covers(ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326), p.ubicacion)',
            [$zonaId, $geojson]
        );

        if ($fuera && (int) $fuera->n > 0) {
            throw new ErrorDeValidacion(['perimetro' => [
                'El nuevo perímetro deja fuera ' . $fuera->n . ($fuera->n == 1 ? ' punto' : ' puntos')
                . ' de las rutas de esta zona. Amplíelo o modifique primero las rutas.',
            ]]);
        }
    }

    private function guardarPerimetro(int $zonaId, string $geojson): void
    {
        DB::update(
            'UPDATE zonas SET perimetro = ST_SetSRID(ST_GeomFromGeoJSON(?::text), 4326), updated_at = now() WHERE id = ?',
            [$geojson, $zonaId]
        );
    }

    // ------------------------------------------------------------------
    // Datos para la vista
    // ------------------------------------------------------------------

    /** Todas las zonas con la forma que espera la vista. */
    private function zonasParaVista(?int $soloId = null): array
    {
        $filas = DB::table('zonas as z')
            ->join('distritos as d', 'd.id', '=', 'z.distrito_id')
            ->join('provincias as p', 'p.id', '=', 'd.provincia_id')
            ->join('departamentos as dep', 'dep.id', '=', 'p.departamento_id')
            ->when($soloId, fn ($q) => $q->where('z.id', $soloId))
            ->orderBy('z.codigo')
            ->select([
                'z.id', 'z.codigo', 'z.nombre', 'z.descripcion', 'z.residuos_promedio_kg', 'z.estado', 'z.distrito_id',
                'd.nombre as distrito', 'p.id as provincia_id', 'p.nombre as provincia',
                'dep.id as departamento_id', 'dep.nombre as departamento',
            ])
            ->selectRaw('ST_AsGeoJSON(z.perimetro) AS perimetro_geojson')
            ->selectRaw('ST_Area(z.perimetro::geography) AS area_m2')
            ->get();

        if ($filas->isEmpty()) {
            return [];
        }

        $ids = $filas->pluck('id')->all();

        $rutas = DB::table('rutas')
            ->whereIn('zona_id', $ids)
            ->orderBy('codigo')
            ->get(['id', 'zona_id', 'codigo', 'nombre', 'estado', 'distancia_m', 'duracion_s'])
            ->groupBy('zona_id');

        $puntos = DB::table('ruta_puntos as rp')
            ->join('rutas as r', 'r.id', '=', 'rp.ruta_id')
            ->whereIn('r.zona_id', $ids)
            ->orderBy('rp.ruta_id')->orderBy('rp.orden')
            ->selectRaw('rp.ruta_id, ST_Y(rp.ubicacion) AS lat, ST_X(rp.ubicacion) AS lng')
            ->get()
            ->groupBy('ruta_id');

        return $filas->map(function ($z) use ($rutas, $puntos) {
            $susRutas = ($rutas[$z->id] ?? collect())->map(function ($r) use ($puntos) {
                return [
                    'id' => $r->id,
                    'codigo' => $r->codigo,
                    'nombre' => $r->nombre,
                    'estado' => $r->estado,
                    'distancia' => $this->formatearDistancia($r->distancia_m),
                    // Puntos de la ruta [lat, lng]; el trazado por calles se pide a Google al visualizarla.
                    'puntos' => ($puntos[$r->id] ?? collect())->map(fn ($p) => [(float) $p->lat, (float) $p->lng])->values()->all(),
                ];
            })->values();

            return [
                'id' => $z->id,
                'codigo' => $z->codigo,
                'nombre' => $z->nombre,
                'descripcion' => $z->descripcion,
                'residuos_promedio_kg' => $z->residuos_promedio_kg !== null ? (float) $z->residuos_promedio_kg : null,
                'estado' => $z->estado,
                'distrito_id' => $z->distrito_id,
                'distrito' => $z->distrito,
                'provincia_id' => $z->provincia_id,
                'provincia' => $z->provincia,
                'departamento_id' => $z->departamento_id,
                'departamento' => $z->departamento,
                'perimetro' => $z->perimetro_geojson ? json_decode($z->perimetro_geojson, true) : null,
                'area_m2' => $z->area_m2 !== null ? (float) $z->area_m2 : null,
                'rutas_count' => $susRutas->count(),
                'rutas_activas' => $susRutas->where('estado', 'Activa')->count(),
                'rutas' => $susRutas->all(),
            ];
        })->values()->all();
    }

    private function zonaParaVista(int $id): ?array
    {
        return $this->zonasParaVista($id)[0] ?? null;
    }

    private function formatearDistancia(?int $metros): ?string
    {
        if ($metros === null) {
            return null;
        }
        return $metros >= 1000 ? number_format($metros / 1000, 1) . ' km' : $metros . ' m';
    }

    /**
     * Departamentos > provincias > distritos en formato compacto para los selects:
     * [[id, nombre, [[id, nombre, [[id, nombre], ...]], ...]], ...]
     */
    private function ubigeoParaVista(): array
    {
        $deps = Departamento::query()->orderBy('nombre')->get(['id', 'nombre']);
        $provs = DB::table('provincias')->orderBy('nombre')->get(['id', 'departamento_id', 'nombre'])->groupBy('departamento_id');
        $dists = DB::table('distritos')->orderBy('nombre')->get(['id', 'provincia_id', 'nombre'])->groupBy('provincia_id');

        return $deps->map(function ($dep) use ($provs, $dists) {
            $hijos = ($provs[$dep->id] ?? collect())->map(function ($p) use ($dists) {
                $d = ($dists[$p->id] ?? collect())->map(fn ($x) => [$x->id, $x->nombre])->values()->all();
                return [$p->id, $p->nombre, $d];
            })->values()->all();

            return [$dep->id, $dep->nombre, $hijos];
        })->values()->all();
    }

    // ------------------------------------------------------------------
    // Respuestas
    // ------------------------------------------------------------------

    private function errores(array $errores): JsonResponse
    {
        $primero = collect($errores)->flatten()->first() ?? 'Hay datos que no son válidos.';

        return response()->json([
            'success' => false,
            'message' => $primero,
            'errors' => $errores,
        ], 422);
    }

    private function falla(string $mensaje): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $mensaje], 500);
    }
}