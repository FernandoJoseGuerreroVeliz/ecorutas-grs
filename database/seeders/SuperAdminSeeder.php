<?php

namespace Database\Seeders;

use App\Models\TipoUsuario;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tipoUsuarioAdmin = TipoUsuario::where('nombre', 'ADMINISTRADOR')->first();

        User::firstOrCreate(
            ['email' => 'admin@ecorutas.com'],
            [
                'name' => 'Super',
                'apellidos' => 'Administrador',
                'dni' => '00000000',
                'fecha_nacimiento' => '1990-01-01',
                'telefono' => '999999999',
                'tipo_usuario_id' => $tipoUsuarioAdmin?->id,
                'tipo_usuario' => 'ADMINISTRADOR',
                'direccion' => 'Sede Central EcoRutas',
                'estado' => 'Activo',
                'permisos' => ['*'],
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        if ($this->command) {
            $this->command->newLine();
            $this->command->info('--------------------------------------------------');
            $this->command->info(' Credenciales de acceso - Super Administrador:');
            $this->command->line('   Usuario:    admin@ecorutas.com');
            $this->command->line('   Contraseña: password');
            $this->command->info('--------------------------------------------------');
            $this->command->newLine();
        }
    }
}
