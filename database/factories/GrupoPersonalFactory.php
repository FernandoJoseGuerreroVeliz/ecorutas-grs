<?php

namespace Database\Factories;

use App\Models\GrupoPersonal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrupoPersonal>
 */
class GrupoPersonalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * Las claves foráneas (zona, vehículo y conductor) deben indicarse al crear el grupo.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Grupo '.$this->faker->unique()->bothify('??-##'),
            'turno' => $this->faker->randomElement(array_keys(GrupoPersonal::TURNOS)),
            'dias' => [1, 3, 5],
        ];
    }
}
