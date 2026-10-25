<?php

namespace Database\Seeders;

use App\Models\TipoPersonal;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TipoPersonalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        TipoPersonal::firstOrCreate(
            ['nombre' => 'Conductor'],
            [
                'descripcion' => 'Responsable de la conducción de las unidades vehiculares del servicio.',
                'es_protegido' => true,
            ]
        );

        TipoPersonal::firstOrCreate(
            ['nombre' => 'Ayudante'],
            [
                'descripcion' => 'Personal auxiliar para la recolección, carga y descarga de residuos.',
                'es_protegido' => true,
            ]
        );
    }
}
