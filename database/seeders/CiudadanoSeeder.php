<?php

namespace Database\Seeders;

use App\Models\Ciudadano;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CiudadanoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Ciudadano::updateOrCreate(
            ['dni' => '70000001'],
            [
                'nombres' => 'Juan',
                'apellidos' => 'Perez Gonzales',
                'email' => 'ciudadano@ecorutas.pe',
                'telefono' => '987654321',
                'password' => Hash::make('password123'),
                'direccion' => 'Av. Balta 780, Chiclayo',
                'estado' => 'Activo',
            ]
        );
    }
}
