<?php

namespace Database\Seeders;

use App\Models\Turno;
use Illuminate\Database\Seeder;

class TurnoSeeder extends Seeder
{
    public function run(): void
    {
        $turnos = [
            [
                'nombre' => 'Mañana',
                'hora_inicio' => '06:00',
                'hora_fin' => '14:00',
                'total_horas' => 8.00,
                'cruza_medianoche' => false,
                'color' => '#16a34a',
                'descripcion' => 'Turno matutino habitual de recojo y limpieza pública.',
                'estado' => 'Activo',
                'es_protegido' => true,
            ],
            [
                'nombre' => 'Tarde',
                'hora_inicio' => '14:00',
                'hora_fin' => '22:00',
                'total_horas' => 8.00,
                'cruza_medianoche' => false,
                'color' => '#d97706',
                'descripcion' => 'Turno vespertino de barrido y cobertura urbana.',
                'estado' => 'Activo',
                'es_protegido' => true,
            ],
            [
                'nombre' => 'Noche',
                'hora_inicio' => '22:00',
                'hora_fin' => '06:00',
                'total_horas' => 8.00,
                'cruza_medianoche' => true,
                'color' => '#4338ca',
                'descripcion' => 'Turno nocturno para avenidas principales y zonas de alto tránsito.',
                'estado' => 'Activo',
                'es_protegido' => true,
            ],
        ];

        foreach ($turnos as $turno) {
            Turno::firstOrCreate(
                ['nombre' => $turno['nombre']],
                $turno
            );
        }
    }
}
