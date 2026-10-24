<?php

namespace Database\Factories;

use App\Models\Feriado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feriado>
 */
class FeriadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'fecha' => $this->faker->unique()->dateTimeBetween('now', '+1 year')->format('Y-m-d'),
            'descripcion' => $this->faker->sentence(3),
            'estado' => 'Activo',
        ];
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => 'Inactivo']);
    }
}
