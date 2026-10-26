<?php

namespace Database\Factories;

use App\Models\Turno;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Turno>
 */
class TurnoFactory extends Factory
{
    protected $model = Turno::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Turno '.fake()->unique()->word(),
            'hora_inicio' => '08:00',
            'hora_fin' => '16:00',
            'total_horas' => 8.00,
            'cruza_medianoche' => false,
            'color' => '#16a34a',
            'descripcion' => fake()->sentence(),
            'estado' => 'Activo',
            'es_protegido' => false,
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => [
            'estado' => 'Inactivo',
        ]);
    }

    public function protegido(): static
    {
        return $this->state(fn () => [
            'es_protegido' => true,
        ]);
    }

    public function nocturno(): static
    {
        return $this->state(fn () => [
            'hora_inicio' => '22:00',
            'hora_fin' => '06:00',
            'cruza_medianoche' => true,
            'color' => '#4338ca',
        ]);
    }
}
