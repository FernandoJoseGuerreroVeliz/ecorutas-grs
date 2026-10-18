<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carga departamentos, provincias y distritos de todo el Perú desde database/data/ubigeo.json.
 *
 * Se puede ejecutar varias veces: actualiza por código (UBIGEO) y no duplica filas.
 *   php artisan db:seed --class=UbigeoSeeder
 *
 * Para agregar o corregir un nombre basta editar database/data/ubigeo.json y volver a ejecutarlo.
 */
class UbigeoSeeder extends Seeder
{
    public function run(): void
    {
        $archivo = database_path('data/ubigeo.json');

        if (! is_file($archivo)) {
            throw new RuntimeException("No se encontró el archivo de datos: {$archivo}");
        }

        $datos = json_decode(file_get_contents($archivo), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($datos) {
            // Departamentos
            DB::table('departamentos')->upsert(
                array_map(fn (array $f) => ['codigo' => $f[0], 'nombre' => $f[1]], $datos['departamentos']),
                ['codigo'],
                ['nombre']
            );
            $departamentos = DB::table('departamentos')->pluck('id', 'codigo');

            // Provincias (el departamento sale de los 2 primeros dígitos del código)
            $filas = [];
            foreach ($datos['provincias'] as $f) {
                $padre = $departamentos[substr($f[0], 0, 2)] ?? null;
                if ($padre === null) {
                    throw new RuntimeException("La provincia {$f[0]} no tiene departamento.");
                }
                $filas[] = ['departamento_id' => $padre, 'codigo' => $f[0], 'nombre' => $f[1]];
            }
            DB::table('provincias')->upsert($filas, ['codigo'], ['departamento_id', 'nombre']);
            $provincias = DB::table('provincias')->pluck('id', 'codigo');

            // Distritos (la provincia sale de los 4 primeros dígitos del código)
            $filas = [];
            foreach ($datos['distritos'] as $f) {
                $padre = $provincias[substr($f[0], 0, 4)] ?? null;
                if ($padre === null) {
                    throw new RuntimeException("El distrito {$f[0]} no tiene provincia.");
                }
                $filas[] = ['provincia_id' => $padre, 'codigo' => $f[0], 'nombre' => $f[1]];
            }
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table('distritos')->upsert($lote, ['codigo'], ['provincia_id', 'nombre']);
            }
        });

        $this->command?->info(sprintf(
            'Ubigeo cargado: %d departamentos, %d provincias, %d distritos.',
            DB::table('departamentos')->count(),
            DB::table('provincias')->count(),
            DB::table('distritos')->count()
        ));
    }
}
