<?php

namespace App\Console\Commands;

use App\Models\Ruta;
use App\Services\GoogleRoutesService;
use Illuminate\Console\Command;

class ActualizarRutasCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'rutas:actualizar-cache {--force : Recomputar todas las rutas ignorando la expiración de caché}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Actualiza el trazado optimizado de Google Routes API en caché PostgreSQL para rutas activas.';

    /**
     * Execute the console command.
     */
    public function handle(GoogleRoutesService $routesService): int
    {
        $force = (bool) $this->option('force');

        $this->info('===========================================================');
        $this->info('  EcoRutas: Actualización de Caché de Rutas Google API');
        $this->info('===========================================================');

        if ($force) {
            $this->warn('Modo FORZADO activo: Se recomputarán todas las rutas activas.');
        }

        $rutas = Ruta::where('estado', 'Activa')
            ->with(['zona', 'puntos'])
            ->get();

        if ($rutas->isEmpty()) {
            $this->warn('No se encontraron rutas activas para procesar.');
            return self::SUCCESS;
        }

        $this->line("Se encontraron {$rutas->count()} rutas activas.\n");

        $stats = [
            'omitidas_vigentes' => 0,
            'renovadas_google' => 0,
            'errores' => 0,
        ];

        foreach ($rutas as $ruta) {
            $nombreZona = $ruta->zona ? $ruta->zona->nombre : 'Sin zona';
            $this->line("Procesando: <comment>{$ruta->codigo} - {$ruta->nombre}</comment> [{$nombreZona}]");

            $resultado = $routesService->obtenerOActualizarCache($ruta, $force);

            switch ($resultado['status']) {
                case 'CACHE_VIGENTE':
                    $stats['omitidas_vigentes']++;
                    $expira = $resultado['cache']?->expira_en?->diffForHumans() ?? 'vigente';
                    $this->line("  ↳ <info>✓ Caché vigente</info> (expira {$expira}). Sin consulta a Google.");
                    break;

                case 'ACTUALIZADA_CON_GOOGLE':
                    $stats['renovadas_google']++;
                    $distKm = number_format(($resultado['cache']->distancia_total_m ?? 0) / 1000, 2);
                    $durMin = round(($resultado['cache']->duracion_estimada_s ?? 0) / 60);
                    $this->line("  ↳ <info>★ Trazado renovado exitosamente con Google Routes API</info> ({$distKm} km, ~{$durMin} min).");
                    break;

                case 'INSUFICIENTES_PUNTOS':
                    $this->line("  ↳ <error>⚠ Omitida:</error> {$resultado['mensaje']}");
                    break;

                default:
                    $stats['errores']++;
                    $this->line("  ↳ <error>✖ ERROR:</error> {$resultado['mensaje']}");
                    break;
            }
        }

        $this->newLine();
        $this->info('-----------------------------------------------------------');
        $this->info('Resumen de ejecución:');
        $this->line("  • Rutas vigentes omitidas (\$0 costo API): {$stats['omitidas_vigentes']}");
        $this->line("  • Rutas renovadas con Google API:      {$stats['renovadas_google']}");
        if ($stats['errores'] > 0) {
            $this->error("  • Rutas con error:                     {$stats['errores']}");
        }
        $this->info('===========================================================');

        return self::SUCCESS;
    }
}
