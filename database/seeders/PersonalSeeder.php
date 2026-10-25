<?php

namespace Database\Seeders;

use App\Models\Personal;
use App\Models\TipoPersonal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PersonalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $conductor = TipoPersonal::where('nombre', 'Conductor')->first();
        $ayudante = TipoPersonal::where('nombre', 'Ayudante')->first();
        $operario = TipoPersonal::where('nombre', 'Operario de Limpieza')->first();
        $supervisor = TipoPersonal::where('nombre', 'Supervisor de Rutas')->first();

        // En caso de que no existan aun los tipos, se crean por seguridad
        if (!$conductor) {
            $conductor = TipoPersonal::create(['nombre' => 'Conductor', 'es_protegido' => true]);
        }
        if (!$ayudante) {
            $ayudante = TipoPersonal::create(['nombre' => 'Ayudante', 'es_protegido' => true]);
        }
        if (!$operario) {
            $operario = TipoPersonal::create(['nombre' => 'Operario de Limpieza', 'es_protegido' => false]);
        }
        if (!$supervisor) {
            $supervisor = TipoPersonal::create(['nombre' => 'Supervisor de Rutas', 'es_protegido' => false]);
        }

        $personales = [
            // --- CONDUCTORES ---
            [
                'dni' => '45892134',
                'tipo_personal_id' => $conductor->id,
                'nombres' => 'Carlos Eduardo',
                'apellidos' => 'Mendoza Ramos',
                'fecha_nacimiento' => '1988-04-12',
                'telefono' => '974125896',
                'email' => 'carlos.mendoza@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Av. Salaverry 1240, Chiclayo',
                'licencia' => 'Q45892134',
            ],
            [
                'dni' => '71258963',
                'tipo_personal_id' => $conductor->id,
                'nombres' => 'Jorge Luis',
                'apellidos' => 'Paredes Silva',
                'fecha_nacimiento' => '1992-08-25',
                'telefono' => '945812367',
                'email' => 'jorge.paredes@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Ca. Manuel María Ízaga 580, Chiclayo',
                'licencia' => 'Q71258963',
            ],
            [
                'dni' => '43258741',
                'tipo_personal_id' => $conductor->id,
                'nombres' => 'Víctor Manuel',
                'apellidos' => 'Castro Quispe',
                'fecha_nacimiento' => '1985-11-03',
                'telefono' => '981245789',
                'email' => 'victor.castro@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Urb. Santa Victoria Mz. B Lte. 14, Chiclayo',
                'licencia' => 'Q43258741',
            ],
            [
                'dni' => '47852149',
                'tipo_personal_id' => $conductor->id,
                'nombres' => 'Miguel Ángel',
                'apellidos' => 'Flores Benites',
                'fecha_nacimiento' => '1990-01-18',
                'telefono' => '963258741',
                'email' => 'miguel.flores@ecorutas.pe',
                'estado' => 'Inactivo',
                'direccion' => 'Av. Bolognesi 890, Chiclayo',
                'licencia' => 'Q47852149',
            ],

            // --- AYUDANTES DE RECOLECCIÓN ---
            [
                'dni' => '73456789',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'Juan Carlos',
                'apellidos' => 'Díaz Chávez',
                'fecha_nacimiento' => '1995-06-14',
                'telefono' => '951236874',
                'email' => 'juan.diaz@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Ca. San José 420, José Leonardo Ortiz, Chiclayo',
                'licencia' => null,
            ],
            [
                'dni' => '75124896',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'Pedro Antonio',
                'apellidos' => 'Morales Vega',
                'fecha_nacimiento' => '1997-09-30',
                'telefono' => '987451236',
                'email' => 'pedro.morales@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Av. Balta 1450, Chiclayo',
                'licencia' => null,
            ],
            [
                'dni' => '72365418',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'Luis Alberto',
                'apellidos' => 'Sánchez Torres',
                'fecha_nacimiento' => '1994-03-22',
                'telefono' => '941258745',
                'email' => 'luis.sanchez@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Ca. Elvira García y García 315, Chiclayo',
                'licencia' => null,
            ],
            [
                'dni' => '76985214',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'César Augusto',
                'apellidos' => 'Romero Tafur',
                'fecha_nacimiento' => '1998-12-05',
                'telefono' => '998745123',
                'email' => 'cesar.romero@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Urb. Campodónico Ca. Los Cipreses 128, Chiclayo',
                'licencia' => null,
            ],
            [
                'dni' => '70852147',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'Raúl Hernán',
                'apellidos' => 'Vargas Ruiz',
                'fecha_nacimiento' => '1993-07-19',
                'telefono' => '932145698',
                'email' => 'raul.vargas@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Av. Augusto B. Leguía 670, Chiclayo',
                'licencia' => null,
            ],
            [
                'dni' => '74125896',
                'tipo_personal_id' => $ayudante->id,
                'nombres' => 'Diego Fernando',
                'apellidos' => 'Huamán Silva',
                'fecha_nacimiento' => '1996-10-10',
                'telefono' => '921456987',
                'email' => 'diego.huaman@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Ca. Arequipa 512, La Victoria, Chiclayo',
                'licencia' => null,
            ],

            // --- OPERARIOS DE LIMPIEZA ---
            [
                'dni' => '42159874',
                'tipo_personal_id' => $operario->id,
                'nombres' => 'Roberto Carlos',
                'apellidos' => 'Salazar Vera',
                'fecha_nacimiento' => '1984-05-17',
                'telefono' => '915478963',
                'email' => 'roberto.salazar@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Av. Pedro Ruiz Gallo 934, Chiclayo',
                'licencia' => null,
            ],

            // --- SUPERVISOR DE RUTAS ---
            [
                'dni' => '44985213',
                'tipo_personal_id' => $supervisor->id,
                'nombres' => 'Fernando Javier',
                'apellidos' => 'García Montoya',
                'fecha_nacimiento' => '1986-09-15',
                'telefono' => '956321478',
                'email' => 'fernando.garcia@ecorutas.pe',
                'estado' => 'Activo',
                'direccion' => 'Ca. Las Delicias 180, Chiclayo',
                'licencia' => 'Q44985213',
            ],
        ];

        $defaultPassword = Hash::make('password123');

        foreach ($personales as $p) {
            Personal::updateOrCreate(
                ['dni' => $p['dni']],
                [
                    'tipo_personal_id' => $p['tipo_personal_id'],
                    'nombres' => $p['nombres'],
                    'apellidos' => $p['apellidos'],
                    'fecha_nacimiento' => $p['fecha_nacimiento'],
                    'telefono' => $p['telefono'],
                    'email' => $p['email'],
                    'estado' => $p['estado'],
                    'password' => $defaultPassword,
                    'direccion' => $p['direccion'],
                    'licencia' => $p['licencia'],
                    'foto' => null,
                ]
            );
        }
    }
}
