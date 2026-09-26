<?php

namespace Database\Factories;

use App\Models\Vehiculo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehiculo>
 */
class VehiculoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'placa' => strtoupper($this->faker->bothify('???-###')),
            'modelo' => $this->faker->randomElement([
                'Volvo FMX Compactador 15m³',
                'Mercedes-Benz Atego 1726',
                'Iveco Trakker Compactador 12m³',
            ]),
            'capacidad' => $this->faker->randomElement(['10 m³', '12 m³', '15 m³']),
            'estado' => $this->faker->randomElement(['Operativo / En Ruta', 'En Mantenimiento', 'Disponible']),
            'conductor' => $this->faker->optional()->name(),
        ];
    }

    public function sinConductor(): static
    {
        return $this->state(fn (array $attributes) => [
            'conductor' => null,
        ]);
    }
}
