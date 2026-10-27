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
                'Volvo VM 270 6x2',
                'Mercedes-Benz Atego 1726',
                'Iveco Trakker Compactador',
            ]),
            'tipo' => 'Compactador de Residuos 15m³',
            'anio' => $this->faker->numberBetween(2020, 2024),
            'capacidad' => $this->faker->randomElement(['10 m³', '12 m³', '15 m³']),
            'capacidad_carga_tn' => $this->faker->randomElement([8.5, 10.0, 12.0]),
            'capacidad_combustible' => $this->faker->randomElement([60.0, 80.0, 100.0]),
            'capacidad_compactacion' => $this->faker->randomElement([8.0, 180.0]),
            'capacidad_personas' => $this->faker->randomElement([2, 3, 4]),
            'descripcion' => $this->faker->sentence(),
            'color' => $this->faker->randomElement(['Verde Ecológico', 'Amarillo Reciclaje', 'Verde Institucional']),
            'estado' => $this->faker->randomElement(['Disponible', 'En recorrido', 'Mantenimiento']),
        ];
    }
}
