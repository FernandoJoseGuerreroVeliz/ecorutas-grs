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

        TipoPersonal::firstOrCreate(
            ['nombre' => 'Operario de Limpieza'],
            [
                'descripcion' => 'Personal encargado del barrido y mantenimiento de vías públicas y espacios comunes.',
                'es_protegido' => false,
            ]
        );

        TipoPersonal::firstOrCreate(
            ['nombre' => 'Supervisor de Rutas'],
            [
                'descripcion' => 'Coordinación, fiscalización y seguimiento de las rutas y turnos operativos.',
                'es_protegido' => false,
            ]
        );
    }
}
