<?php

namespace App\Services;

use App\Models\Ruta;
use App\Models\RutaOptimizadaCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GoogleRoutesService
{
    /**
     * Días de validez de la caché antes de requerir re-consulta a Google.
     * Google Maps Platform permite almacenar temporalmente identificadores y geometrías
     * hasta por 30 días para fines de rendimiento. Se fijan 20 días por seguridad.
     */
    public const DIAS_EXPIRACION = 20;

    /**
     * Endpoint moderno de Google Routes API (computeRoutes).
     * Reemplaza a la Directions API heredada (v1/json).
     */
    private const ROUTES_API_URL = 'https://routes.googleapis.com/directions/v2:computeRoutes';

    /**
     * Obtiene el trazado de la ruta desde la caché local o consulta a Google Routes API.
     *
     * @param  Ruta  $ruta
     * @param  bool  $forzarActualizacion  Ignora la vigencia de la caché y recomputa
     * @return array{cache: ?RutaOptimizadaCache, status: string, mensaje: string}
     */
    public function obtenerOActualizarCache(Ruta $ruta, bool $forzarActualizacion = false): array
    {
        // 1. Obtener los puntos ordenados de la ruta con coordenadas PostGIS/fallback
        $puntos = $ruta->puntos()->conCoordenadas()->orderBy('orden')->get();

        if ($puntos->count() < 2) {
            return [
                'cache' => null,
                'status' => 'INSUFICIENTES_PUNTOS',
                'mensaje' => "La ruta {$ruta->codigo} debe tener al menos un punto de inicio y uno de fin.",
            ];
        }

        // 2. Extraer origen, destino y waypoints intermedios
        $coordsArray = $puntos->map(fn ($p) => [
            'lat' => (float) $p->lat,
            'lng' => (float) $p->lng,
            'tipo' => $p->tipo,
            'orden' => $p->orden,
        ])->toArray();

        // 3. Generar hash MD5 del orden y coordenadas
        $hashActual = md5(json_encode($coordsArray));

        // 4. Buscar caché existente
        $cache = RutaOptimizadaCache::where('ruta_id', $ruta->id)->first();

        $cacheValida = $cache
            && !$forzarActualizacion
            && !$cache->esta_expirada
            && ($cache->hash_puntos === $hashActual || $cache->hash_coordenadas === $hashActual);

        if ($cacheValida) {
            return [
                'cache' => $cache,
                'status' => 'CACHE_VIGENTE',
                'mensaje' => 'Trazado recuperado de la caché local (sin costo de API Google).',
            ];
        }

        // 5. Consultar a Google Routes API o fallback a OSRM
        try {
            $resultadoRuta = null;
            $statusMsg = 'ACTUALIZADA_CON_GOOGLE';
            $infoMsg = 'Trazado optimizado obtenido con éxito de Google Routes API y almacenado por 20 días.';

            try {
                $resultadoRuta = $this->consultarGoogleRoutesApi($coordsArray);
            } catch (\Throwable $eGoogle) {
                Log::info("Google Routes no disponible ({$eGoogle->getMessage()}), usando OSRM para ruta {$ruta->id}");
                $resultadoRuta = $this->consultarOsrm($coordsArray);
                $statusMsg = 'ACTUALIZADA_CON_OSRM';
                $infoMsg = 'Trazado exacto por calles obtenido mediante Open Source Routing Machine (OSRM).';
            }

            $ahora = Carbon::now();
            $expiraEn = $ahora->copy()->addDays(self::DIAS_EXPIRACION);

            // 6. Guardar o actualizar registro en la tabla de caché
            $cache = RutaOptimizadaCache::updateOrCreate(
                ['ruta_id' => $ruta->id],
                [
                    'trazado_polyline' => $resultadoRuta['polyline'],
                    'distancia_total_m' => $resultadoRuta['distancia_m'],
                    'duracion_estimada_s' => $resultadoRuta['duracion_s'],
                    'hash_puntos' => $hashActual,
                    'puntos_ordenados' => $coordsArray,
                    'consultado_en' => $ahora,
                    'expira_en' => $expiraEn,
                ]
            );

            // Actualizar también la distancia y duración resumen en la tabla `rutas`
            $ruta->update([
                'distancia_m' => $resultadoRuta['distancia_m'],
                'duracion_s' => $resultadoRuta['duracion_s'],
            ]);

            return [
                'cache' => $cache,
                'status' => $statusMsg,
                'mensaje' => $infoMsg,
            ];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            Log::error("Error actualizando trazado en caché para ruta {$ruta->id}: " . $msg);

            if ($cache) {
                return [
                    'cache' => $cache,
                    'status' => 'FALLO_GOOGLE_USANDO_CACHE_PREVIA',
                    'mensaje' => "Error actualizando ruta: {$msg}. Se mantiene la última versión disponible en caché.",
                ];
            }

            return [
                'cache' => null,
                'status' => 'ERROR_API',
                'mensaje' => 'Error al consultar Google API: ' . $msg,
            ];
        }
    }

    /**
     * Realiza la llamada HTTP POST al servicio moderno de Google Routes API.
     * Soporta GOOGLE_MAPS_SERVER_KEY (para servidores/cron jobs sin restricción de HTTP referrer).
     */
    private function consultarGoogleRoutesApi(array $coords): array
    {
        $apiKey = config('services.google_maps.server_key')
            ?: config('services.google_maps.key')
            ?: env('GOOGLE_MAPS_SERVER_KEY')
            ?: env('GOOGLE_MAPS_API_KEY');

        if (empty($apiKey)) {
            throw new \RuntimeException('No se ha configurado GOOGLE_MAPS_SERVER_KEY ni GOOGLE_MAPS_API_KEY en el servidor.');
        }

        $origen = $coords[0];
        $destino = $coords[count($coords) - 1];

        // Google Routes API admite hasta 25 waypoints intermedios
        $intermedios = array_slice($coords, 1, count($coords) - 2);
        if (count($intermedios) > 25) {
            $intermedios = $this->reducirWaypoints($intermedios, 25);
        }

        $intermediatesPayload = [];
        foreach ($intermedios as $w) {
            $intermediatesPayload[] = [
                'location' => [
                    'latLng' => [
                        'latitude' => $w['lat'],
                        'longitude' => $w['lng'],
                    ],
                ],
                'via' => false,
            ];
        }

        $payload = [
            'origin' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $origen['lat'],
                        'longitude' => $origen['lng'],
                    ],
                ],
            ],
            'destination' => [
                'location' => [
                    'latLng' => [
                        'latitude' => $destino['lat'],
                        'longitude' => $destino['lng'],
                    ],
                ],
            ],
            'travelMode' => 'DRIVE',
            'routingPreference' => 'TRAFFIC_UNAWARE',
            'computeAlternativeRoutes' => false,
            'languageCode' => 'es-419',
            'units' => 'METRIC',
        ];

        if (!empty($intermediatesPayload)) {
            $payload['intermediates'] = $intermediatesPayload;
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-Goog-Api-Key' => $apiKey,
            'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.polyline.encodedPolyline',
        ])->timeout(20)->post(self::ROUTES_API_URL, $payload);

        if (!$response->successful()) {
            throw new \RuntimeException(
                "Google Routes API status [{$response->status()}]: " . $response->body()
            );
        }

        $data = $response->json();
        $rutas = $data['routes'] ?? [];

        if (empty($rutas)) {
            throw new \RuntimeException('Google Routes API no devolvió rutas para los puntos indicados.');
        }

        $primeraRuta = $rutas[0];
        $polyline = $primeraRuta['polyline']['encodedPolyline'] ?? '';
        $distanciaM = (int) ($primeraRuta['distanceMeters'] ?? 0);

        // La duración viene en formato string con 's', ej: "750s"
        $duracionStr = $primeraRuta['duration'] ?? '0s';
        $duracionS = (int) rtrim($duracionStr, 's');

        return [
            'polyline' => $polyline,
            'distancia_m' => $distanciaM,
            'duracion_s' => $duracionS,
        ];
    }

    /**
     * Muestrea de forma uniforme los waypoints si superan el límite permitido.
     */
    private function reducirWaypoints(array $puntos, int $maximo): array
    {
        $total = count($puntos);
        if ($total <= $maximo) {
            return $puntos;
        }

        $resultado = [];
        $paso = ($total - 1) / ($maximo - 1);

        for ($i = 0; $i < $maximo; $i++) {
            $indice = (int) round($i * $paso);
            $resultado[] = $puntos[$indice];
        }

        return $resultado;
    }

    /**
     * Fallback gratuito a Open Source Routing Machine (OSRM) para trazar sobre las calles reales.
     */
    private function consultarOsrm(array $coords): array
    {
        $coordsString = implode(';', array_map(fn ($c) => "{$c['lng']},{$c['lat']}", $coords));
        $url = "https://router.project-osrm.org/route/v1/driving/{$coordsString}?overview=full&geometries=polyline";

        $response = Http::timeout(10)->get($url);
        if (!$response->successful() || empty($response->json('routes.0'))) {
            throw new \RuntimeException('OSRM no devolvió trazado para los puntos indicados.');
        }

        $route = $response->json('routes.0');
        return [
            'polyline' => $route['geometry'] ?? '',
            'distancia_m' => (int) round($route['distance'] ?? 0),
            'duracion_s' => (int) round($route['duration'] ?? 0),
        ];
    }
}
