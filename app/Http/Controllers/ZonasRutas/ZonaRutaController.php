<?php

namespace App\Http\Controllers\ZonasRutas;

use App\Exceptions\ErrorDeValidacion;
use App\Http\Controllers\Controller;
use App\Models\Ruta;
use App\Models\Zona;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

/**
 * Rutas de recojo: listado, creación, edición y eliminación.
 *
 * Una ruta es una lista ordenada de puntos (inicio, pasos y fin) dentro del perímetro de su zona.
 * El navegador pide el trazado por calles a Google y envía solo los puntos, la distancia y la
 * duración. El servidor no guarda el trazado; las validaciones del servidor son las que mandan.
 */
class ZonaRutaController extends Controller
{
    /** Máximo de puntos por ruta (inicio + pasos + fin). */
    private const MAX_PUNTOS = 60;

    /** Dos puntos consecutivos a menos de esta distancia (m) se consideran el mismo lugar. */
    private const DISTANCIA_MIN_ENTRE_PUNTOS_M = 1;

    // ------------------------------------------------------------------
    // Listado
    // ------------------------------------------------------------------

    public function rutas(): View
    {
        return view('zonas-rutas.rutas', [
            'zonasData' => $this->zonasParaVista(),
            'rutasData' => $this->rutasParaVista(),
            'googleKey' => config('services.google_maps.key'),
            'googleMapId' => config('services.google_maps.map_id'),
        ]);
    }

    // ------------------------------------------------------------------
    // Crear
    // ------------------------------------------------------------------

    public function store(Request $request): JsonResponse
    {
        $validator = $this->validador($request, true);
        if ($validator->fails()) {
            return $this->errores($validator->errors()->toArray());
        }

        $datos = $validator->validated();
        $nombre = $this->limpiarNombre($datos['nombre']);
        $puntos = $this->normalizarPuntos($datos['puntos']);

        try {
            $id = DB::transaction(function () use ($datos, $nombre, $puntos) {
                $zona = Zona::find($datos['zona_id']);

                if ($zona->estado !== 'Activa') {
                    throw new ErrorDeValidacion(['zona_id' => ['No se pueden crear rutas en una zona inactiva.']]);
                }

                $this->validarRuta($zona, $nombre, $puntos, $datos, null);

                $ruta = Ruta::create([
                    'zona_id' => $zona->id,
                    'nombre' => $nombre,
                    'descripcion' => $this->limpiarTexto($datos['descripcion'] ?? null),
                    'estado' => $datos['estado'],
                    'distancia_m' => $datos['distancia_m'] ?? null,
                    'duracion_s' => $datos['duracion_s'] ?? null,
                ]);

                $this->guardarPuntos($ruta->id, $puntos);

                return $ruta->id;
            });
        } catch (ErrorDeValidacion $e) {
            return $this->errores($e->errores);
        } catch (Throwable $e) {
            return $this->falloAlGuardar($e, 'No se pudo guardar la ruta. Intente nuevamente.');
        }

        // Precalcular y almacenar el trazado en la BD (20 días de vigencia sin reconsultar)
        try {
            $rutaCreada = Ruta::find($id);
            if ($rutaCreada) {
                app(\App\Services\GoogleRoutesService::class)->obtenerOActualizarCache($rutaCreada, true);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("No se pudo precalcular trazado para ruta {$id}: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Ruta creada y trazado optimizado almacenado correctamente.',
            'data' => $this->rutasParaVista($id)[0] ?? null,
        ], 201);
    }

    // ------------------------------------------------------------------
    // Editar
    // ------------------------------------------------------------------

    public function update(Request $request, Ruta $ruta): JsonResponse
    {
        $validator = $this->validador($request, false);
        if ($validator->fails()) {
            return $this->errores($validator->errors()->toArray());
        }

        $datos = $validator->validated();
        $nombre = $this->limpiarNombre($datos['nombre']);
        $puntos = $this->normalizarPuntos($datos['puntos']);

        try {
            DB::transaction(function () use ($ruta, $datos, $nombre, $puntos) {
                // La zona de una ruta no se cambia; una zona inactiva sí permite editar sus rutas.
                $zona = Zona::find($ruta->zona_id);

                $this->validarRuta($zona, $nombre, $puntos, $datos, $ruta->id);

                $ruta->update([
                    'nombre' => $nombre,
                    'descripcion' => $this->limpiarTexto($datos['descripcion'] ?? null),
                    'estado' => $datos['estado'],
                    'distancia_m' => $datos['distancia_m'] ?? null,
                    'duracion_s' => $datos['duracion_s'] ?? null,
                ]);

                DB::table('ruta_puntos')->where('ruta_id', $ruta->id)->delete();
                $this->guardarPuntos($ruta->id, $puntos);
            });
        } catch (ErrorDeValidacion $e) {
            return $this->errores($e->errores);
        } catch (Throwable $e) {
            return $this->falloAlGuardar($e, 'No se pudo actualizar la ruta. Intente nuevamente.');
        }

        // Recomputar y almacenar el trazado por calles en la BD (20 días de vigencia)
        try {
            app(\App\Services\GoogleRoutesService::class)->obtenerOActualizarCache($ruta, true);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning("No se pudo actualizar trazado para ruta {$ruta->id}: " . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Ruta actualizada y trazado renovado correctamente.',
            'data' => $this->rutasParaVista($ruta->id)[0] ?? null,
        ]);
    }

    // ------------------------------------------------------------------
    // Eliminar
    // ------------------------------------------------------------------

    public function destroy(Ruta $ruta): JsonResponse
    {
        try {
            $ruta->delete();   // sus puntos se eliminan en cascada
        } catch (Throwable $e) {
            report($e);
            return $this->falla('No se pudo eliminar la ruta. Intente nuevamente.');
        }

        return response()->json([
            'success' => true,
            'message' => 'Ruta eliminada correctamente.',
        ]);
    }

    // ------------------------------------------------------------------
    // Renovar Trazado por Calles (20 días de vigencia en BD)
    // ------------------------------------------------------------------

    public function regenerarCache(Ruta $ruta, \App\Services\GoogleRoutesService $service): JsonResponse
    {
        try {
            $resultado = $service->obtenerOActualizarCache($ruta, true);

            return response()->json([
                'success' => $resultado['cache'] !== null,
                'message' => $resultado['mensaje'],
                'status' => $resultado['status'],
                'data' => $this->rutasParaVista($ruta->id)[0] ?? null,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al renovar trazado de ruta: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ------------------------------------------------------------------
    // Validaciones
    // ------------------------------------------------------------------

    private function validador(Request $request, bool $creando)
    {
        $reglas = [
            'nombre' => ['required', 'string', 'min:2', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'estado' => ['required', 'in:' . implode(',', Ruta::ESTADOS)],
            'distancia_m' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'duracion_s' => ['nullable', 'integer', 'min:0', 'max:172800'],
            'puntos' => ['required', 'array', 'min:2', 'max:' . self::MAX_PUNTOS],
            'puntos.*.lat' => ['required', 'numeric', 'between:-19,1'],
            'puntos.*.lng' => ['required', 'numeric', 'between:-82,-68'],
            'puntos.*.direccion' => ['nullable', 'string', 'max:255'],
            'puntos.*.place_id' => ['nullable', 'string', 'max:255'],
        ];
        if ($creando) {
            $reglas['zona_id'] = ['required', 'integer', 'exists:zonas,id'];
        }

        return Validator::make($request->all(), $reglas, [
            'zona_id.required' => 'Seleccione la zona de la ruta.',
            'zona_id.exists' => 'La zona seleccionada no existe.',
            'nombre.required' => 'El nombre de la ruta es obligatorio.',
            'nombre.min' => 'El nombre debe tener al menos 2 caracteres.',
            'nombre.max' => 'El nombre no puede superar los 120 caracteres.',
            'descripcion.max' => 'La descripción no puede superar los 500 caracteres.',
            'estado.required' => 'Seleccione el estado de la ruta.',
            'estado.in' => 'El estado debe ser Activa o Inactiva.',
            'distancia_m.integer' => 'La distancia no es válida.',
            'distancia_m.max' => 'La distancia de la ruta es demasiado grande.',
            'duracion_s.integer' => 'La duración no es válida.',
            'duracion_s.max' => 'La duración de la ruta es demasiado grande.',
            'puntos.required' => 'Marque el punto de inicio y el punto final de la ruta.',
            'puntos.array' => 'Los puntos de la ruta no tienen un formato válido.',
            'puntos.min' => 'La ruta necesita al menos un punto de inicio y uno final.',
            'puntos.max' => 'La ruta no puede tener más de ' . self::MAX_PUNTOS . ' puntos.',
            'puntos.*.lat.required' => 'Hay un punto sin latitud.',
            'puntos.*.lat.numeric' => 'Hay un punto con una latitud no válida.',
            'puntos.*.lat.between' => 'Hay un punto fuera del territorio peruano.',
            'puntos.*.lng.required' => 'Hay un punto sin longitud.',
            'puntos.*.lng.numeric' => 'Hay un punto con una longitud no válida.',
            'puntos.*.lng.between' => 'Hay un punto fuera del territorio peruano.',
            'puntos.*.direccion.max' => 'La referencia de un punto no puede superar los 255 caracteres.',
        ]);
    }

    /**
     * Deja los puntos en orden, con coordenadas redondeadas y el tipo calculado:
     * el primero es el inicio, el último es el fin y los demás son pasos.
     */
    private function normalizarPuntos(array $entrada): array
    {
        $entrada = array_values($entrada);
        $ultimo = count($entrada) - 1;
        $puntos = [];

        foreach ($entrada as $i => $p) {
            $puntos[] = [
                'orden' => $i + 1,
                'tipo' => $i === 0 ? 'inicio' : ($i === $ultimo ? 'fin' : 'paso'),
                'lat' => round((float) $p['lat'], 7),
                'lng' => round((float) $p['lng'], 7),
                'direccion' => $this->limpiarTexto($p['direccion'] ?? null),
                'place_id' => $this->limpiarTexto($p['place_id'] ?? null),
            ];
        }

        return $puntos;
    }

    /** Reglas que dependen de la base de datos y de la geometría de la zona. */
    private function validarRuta(Zona $zona, string $nombre, array $puntos, array $datos, ?int $ignorarId): void
    {
        $tienePerimetro = DB::table('zonas')->where('id', $zona->id)->whereNotNull('perimetro')->exists();
        if (! $tienePerimetro) {
            throw new ErrorDeValidacion(['zona_id' => ['La zona no tiene perímetro asignado. Asígnelo antes de crear rutas.']]);
        }

        $repetido = DB::table('rutas')
            ->where('zona_id', $zona->id)
            ->whereRaw('lower(nombre) = lower(?)', [$nombre])
            ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
            ->exists();
        if ($repetido) {
            throw new ErrorDeValidacion(['nombre' => ['Ya existe una ruta con ese nombre en la zona seleccionada.']]);
        }

        // Puntos consecutivos en el mismo lugar no forman un tramo
        for ($i = 1; $i < count($puntos); $i++) {
            if ($this->distanciaM($puntos[$i - 1], $puntos[$i]) < self::DISTANCIA_MIN_ENTRE_PUNTOS_M) {
                throw new ErrorDeValidacion(['puntos' => [
                    'Los puntos ' . $puntos[$i - 1]['orden'] . ' y ' . $puntos[$i]['orden'] . ' están en el mismo lugar. Mueva o elimine uno de ellos.',
                ]]);
            }
        }

        // Todos los puntos deben quedar dentro del perímetro (el borde cuenta como dentro)
        $json = json_encode(array_map(fn ($p) => ['n' => $p['orden'], 'lat' => $p['lat'], 'lng' => $p['lng']], $puntos));
        $fuera = DB::select(
            "SELECT (e.p->>'n')::int AS n
             FROM zonas z, jsonb_array_elements(?::jsonb) AS e(p)
             WHERE z.id = ?
               AND NOT ST_Covers(z.perimetro, ST_SetSRID(ST_MakePoint((e.p->>'lng')::float8, (e.p->>'lat')::float8), 4326))
             ORDER BY 1",
            [$json, $zona->id]
        );
        if ($fuera) {
            $lista = collect($fuera)->map(fn ($f) => $this->nombrePunto($puntos, (int) $f->n))->implode(', ');
            throw new ErrorDeValidacion(['puntos' => [
                'Fuera del perímetro de la zona: ' . $lista . '. Todos los puntos deben quedar dentro de la zona.',
            ]]);
        }

        $this->validarDistanciaYDuracion($puntos, $datos);
    }

    /**
     * La distancia que calcula el navegador no puede ser menor que la línea recta entre los puntos
     * ni exageradamente mayor. Es una comprobación de cordura, no un cálculo.
     */
    private function validarDistanciaYDuracion(array $puntos, array $datos): void
    {
        $distancia = $datos['distancia_m'] ?? null;
        if ($distancia === null) {
            return;
        }

        $recta = 0.0;
        for ($i = 1; $i < count($puntos); $i++) {
            $recta += $this->distanciaM($puntos[$i - 1], $puntos[$i]);
        }

        if ($distancia < $recta * 0.9 - 5) {
            throw new ErrorDeValidacion(['distancia_m' => ['La distancia calculada es menor que la línea recta entre los puntos. Vuelva a calcular la ruta.']]);
        }
        if ($distancia > $recta * 15 + 2000) {
            throw new ErrorDeValidacion(['distancia_m' => ['La distancia calculada es demasiado grande para los puntos marcados. Vuelva a calcular la ruta.']]);
        }

        $duracion = $datos['duracion_s'] ?? null;
        if ($duracion !== null && $duracion > 0 && $distancia > 0) {
            $kmh = ($distancia / 1000) / ($duracion / 3600);
            if ($kmh > 130) {
                throw new ErrorDeValidacion(['duracion_s' => ['La duración calculada no es coherente con la distancia. Vuelva a calcular la ruta.']]);
            }
        }
    }

    private function nombrePunto(array $puntos, int $orden): string
    {
        foreach ($puntos as $p) {
            if ($p['orden'] === $orden) {
                return $p['tipo'] === 'inicio' ? 'punto de inicio'
                    : ($p['tipo'] === 'fin' ? 'punto final' : 'punto de paso ' . ($orden - 1));
            }
        }

        return 'punto ' . $orden;
    }

    /** Distancia aproximada en metros entre dos puntos (fórmula de Haversine). */
    private function distanciaM(array $a, array $b): float
    {
        $r = 6371008.8;
        $f1 = deg2rad($a['lat']);
        $f2 = deg2rad($b['lat']);
        $df = $f2 - $f1;
        $dl = deg2rad($b['lng'] - $a['lng']);
        $h = sin($df / 2) ** 2 + cos($f1) * cos($f2) * sin($dl / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($h)));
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

    private function guardarPuntos(int $rutaId, array $puntos): void
    {
        foreach ($puntos as $p) {
            DB::insert(
                'INSERT INTO ruta_puntos (ruta_id, orden, tipo, direccion, place_id, ubicacion)
                 VALUES (?, ?, ?, ?, ?, ST_SetSRID(ST_MakePoint(?, ?), 4326))',
                [$rutaId, $p['orden'], $p['tipo'], $p['direccion'], $p['place_id'], $p['lng'], $p['lat']]
            );
        }
    }

    // ------------------------------------------------------------------
    // Datos para la vista
    // ------------------------------------------------------------------

    /** Todas las zonas con su perímetro (para el mapa, los filtros y el formulario). */
    private function zonasParaVista(): array
    {
        return DB::table('zonas as z')
            ->join('distritos as d', 'd.id', '=', 'z.distrito_id')
            ->join('provincias as p', 'p.id', '=', 'd.provincia_id')
            ->join('departamentos as dep', 'dep.id', '=', 'p.departamento_id')
            ->orderBy('z.codigo')
            ->select([
                'z.id', 'z.codigo', 'z.nombre', 'z.estado',
                'd.nombre as distrito', 'p.nombre as provincia', 'dep.nombre as departamento',
            ])
            ->selectRaw('ST_AsGeoJSON(z.perimetro) AS perimetro_geojson')
            ->get()
            ->map(fn ($z) => [
                'id' => $z->id,
                'codigo' => $z->codigo,
                'nombre' => $z->nombre,
                'estado' => $z->estado,
                'distrito' => $z->distrito,
                'provincia' => $z->provincia,
                'departamento' => $z->departamento,
                'perimetro' => $z->perimetro_geojson ? json_decode($z->perimetro_geojson, true) : null,
            ])
            ->values()
            ->all();
    }

    /** Rutas con sus puntos ordenados. Con $soloId devuelve solo esa ruta. */
    private function rutasParaVista(?int $soloId = null): array
    {
        $rutas = DB::table('rutas')
            ->when($soloId, fn ($q) => $q->where('id', $soloId))
            ->orderBy('codigo')
            ->get(['id', 'codigo', 'zona_id', 'nombre', 'descripcion', 'estado', 'distancia_m', 'duracion_s']);

        if ($rutas->isEmpty()) {
            return [];
        }

        $puntos = DB::table('ruta_puntos')
            ->whereIn('ruta_id', $rutas->pluck('id'))
            ->orderBy('ruta_id')->orderBy('orden')
            ->selectRaw('ruta_id, orden, tipo, direccion, place_id, ST_Y(ubicacion) AS lat, ST_X(ubicacion) AS lng')
            ->get()
            ->groupBy('ruta_id');

        $caches = DB::table('rutas_optimizadas_cache')
            ->whereIn('ruta_id', $rutas->pluck('id'))
            ->get()
            ->keyBy('ruta_id');

        return $rutas->map(function ($r) use ($puntos, $caches) {
            $c = $caches->get($r->id);
            $estaExpirada = !$c || empty($c->expira_en) || \Carbon\Carbon::parse($c->expira_en)->isPast();

            return [
                'id' => $r->id,
                'codigo' => $r->codigo,
                'zona_id' => $r->zona_id,
                'nombre' => $r->nombre,
                'descripcion' => $r->descripcion,
                'estado' => $r->estado,
                'distancia_m' => $c ? (int) $c->distancia_total_m : ($r->distancia_m !== null ? (int) $r->distancia_m : null),
                'duracion_s' => $c ? (int) $c->duracion_estimada_s : ($r->duracion_s !== null ? (int) $r->duracion_s : null),
                'polyline' => $c?->trazado_polyline,
                'expira_en' => $c?->expira_en,
                'cache_vigente' => !$estaExpirada && !empty($c?->trazado_polyline),
                'puntos' => ($puntos[$r->id] ?? collect())->map(fn ($p) => [
                    'orden' => (int) $p->orden,
                    'tipo' => $p->tipo,
                    'lat' => (float) $p->lat,
                    'lng' => (float) $p->lng,
                    'direccion' => $p->direccion,
                    'place_id' => $p->place_id,
                ])->values()->all(),
            ];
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

    /** Error al guardar: si dos usuarios usaron el mismo nombre a la vez, se avisa como validación. */
    private function falloAlGuardar(Throwable $e, string $mensaje): JsonResponse
    {
        if ($e instanceof QueryException && ($e->errorInfo[0] ?? null) === '23505') {
            return $this->errores(['nombre' => ['Ya existe una ruta con ese nombre en la zona seleccionada.']]);
        }

        report($e);

        return $this->falla($mensaje);
    }
}