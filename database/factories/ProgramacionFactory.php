<?php

namespace Database\Factories;

use App\Models\Programacion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Programacion>
 */
class ProgramacionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Zona, vehículo y conductor deben indicarse al crear la programación.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'grupo_nombre' => 'Grupo '.$this->faker->bothify('??-##'),
            'fecha_inicio' => now()->addDay()->format('Y-m-d'),
            'fecha_fin' => now()->addDays(14)->format('Y-m-d'),
            'turno' => 'Mañana',
            'dias' => [1, 3, 5],
            'estado' => 'Programada',
        ];
    }
}
