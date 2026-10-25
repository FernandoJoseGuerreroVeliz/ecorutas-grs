<?php

namespace Database\Seeders;

use App\Models\Contrato;
use App\Models\Personal;
use Illuminate\Database\Seeder;

class ContratoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $contratos = [
            // Carlos Eduardo Mendoza Ramos (Conductor)
            [
                'dni' => '45892134',
                'tipo_contrato' => 'Temporal',
                'fecha_inicio' => '2024-01-01',
                'fecha_fin' => '2024-12-31',
                'salario' => 2400.00,
                'activo' => false,
            ],
            [
                'dni' => '45892134',
                'tipo_contrato' => 'Permanente',
                'fecha_inicio' => '2025-03-01',
                'fecha_fin' => null,
                'salario' => 2700.00,
                'activo' => true,
            ],

            // Jorge Luis Paredes Silva (Conductor)
            [
                'dni' => '71258963',
                'tipo_contrato' => 'Permanente',
                'fecha_inicio' => '2024-06-01',
                'fecha_fin' => null,
                'salario' => 2550.00,
                'activo' => true,
            ],

            // Víctor Manuel Castro Quispe (Conductor)
            [
                'dni' => '43258741',
                'tipo_contrato' => 'Nombrado',
                'fecha_inicio' => '2023-01-15',
                'fecha_fin' => null,
                'salario' => 2800.00,
                'activo' => true,
            ],

            // Miguel Ángel Flores Benites (Conductor - Inactivo)
            [
                'dni' => '47852149',
                'tipo_contrato' => 'Temporal',
                'fecha_inicio' => '2024-02-01',
                'fecha_fin' => '2024-11-30',
                'salario' => 2300.00,
                'activo' => false,
            ],

            // Juan Carlos Díaz Chávez (Ayudante)
            [
                'dni' => '73456789',
                'tipo_contrato' => 'Permanente',
                'fecha_inicio' => '2024-03-01',
                'fecha_fin' => null,
                'salario' => 1650.00,
                'activo' => true,
            ],

            // Pedro Antonio Morales Vega (Ayudante)
            [
                'dni' => '75124896',
                'tipo_contrato' => 'Temporal',
                'fecha_inicio' => '2026-01-01',
                'fecha_fin' => '2026-12-31',
                'salario' => 1500.00,
                'activo' => true,
            ],

            // Luis Alberto Sánchez Torres (Ayudante)
            [
                'dni' => '72365418',
                'tipo_contrato' => 'Permanente',
                'fecha_inicio' => '2024-08-15',
                'fecha_fin' => null,
                'salario' => 1600.00,
                'activo' => true,
            ],

            // César Augusto Romero Tafur (Ayudante)
            [
                'dni' => '76985214',
                'tipo_contrato' => 'Temporal',
                'fecha_inicio' => '2026-02-01',
                'fecha_fin' => '2026-08-31',
                'salario' => 1450.00,
                'activo' => true,
            ],

            // Raúl Hernán Vargas Ruiz (Ayudante)
            [
                'dni' => '70852147',
                'tipo_contrato' => 'Nombrado',
                'fecha_inicio' => '2023-05-01',
                'fecha_fin' => null,
                'salario' => 1800.00,
                'activo' => true,
            ],

            // Diego Fernando Huamán Silva (Ayudante)
            [
                'dni' => '74125896',
                'tipo_contrato' => 'Temporal',
                'fecha_inicio' => '2026-01-15',
                'fecha_fin' => '2026-07-15',
                'salario' => 1500.00,
                'activo' => true,
            ],

            // Roberto Carlos Salazar Vera (Operario de Limpieza)
            [
                'dni' => '42159874',
                'tipo_contrato' => 'Permanente',
                'fecha_inicio' => '2023-10-01',
                'fecha_fin' => null,
                'salario' => 1400.00,
                'activo' => true,
            ],

            // Fernando Javier García Montoya (Supervisor de Rutas)
            [
                'dni' => '44985213',
                'tipo_contrato' => 'Nombrado',
                'fecha_inicio' => '2022-04-01',
                'fecha_fin' => null,
                'salario' => 3200.00,
                'activo' => true,
            ],
        ];

        foreach ($contratos as $c) {
            $personal = Personal::where('dni', $c['dni'])->first();
            if (!$personal) {
                continue;
            }

            Contrato::updateOrCreate(
                [
                    'personal_id' => $personal->id,
                    'fecha_inicio' => $c['fecha_inicio'],
                ],
                [
                    'tipo_contrato' => $c['tipo_contrato'],
                    'fecha_fin' => $c['fecha_fin'],
                    'salario' => $c['salario'],
                    'activo' => $c['activo'],
                ]
            );
        }
    }
}
