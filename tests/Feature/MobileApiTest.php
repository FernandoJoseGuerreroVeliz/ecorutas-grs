<?php

namespace Tests\Feature;

use App\Models\Ciudadano;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\TipoPersonal;
use App\Models\Zona;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_auth_login_validation_fails_with_empty_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', []);
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['identificador', 'password']);
    }

    public function test_register_citizen_success(): void
    {
        $payload = [
            'dni' => '72819201',
            'nombres' => 'Juan',
            'apellidos' => 'Perez Gonzales',
            'email' => 'juan.perez@example.com',
            'password' => 'secret123',
            'telefono' => '987654321',
            'direccion' => 'Calle Los Laureles 123',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('account_type', 'ciudadano')
            ->assertJsonPath('es_trabajador', false)
            ->assertJsonPath('user.dni', '72819201');

        $this->assertDatabaseHas('ciudadanos', [
            'dni' => '72819201',
            'email' => 'juan.perez@example.com',
        ]);
    }

    public function test_login_as_worker_returns_trabajador_role_and_token(): void
    {
        $tipo = TipoPersonal::create(['nombre' => 'Conductor', 'es_protegido' => true]);

        $worker = Personal::create([
            'dni' => '45678912',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Mario',
            'apellidos' => 'Bros',
            'fecha_nacimiento' => '1985-05-15',
            'telefono' => '999888777',
            'email' => 'mario.bros@ecorutas.pe',
            'estado' => 'Activo',
            'password' => Hash::make('password123'),
            'direccion' => 'Reino Champinon',
            'licencia' => 'A-IIb',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identificador' => '45678912',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('account_type', 'trabajador')
            ->assertJsonPath('es_trabajador', true)
            ->assertJsonPath('puede_cambiar_modo', true)
            ->assertJsonPath('user.es_conductor', true);
    }

    public function test_login_as_citizen_returns_ciudadano_role_and_token(): void
    {
        $citizen = Ciudadano::create([
            'dni' => '71234567',
            'nombres' => 'Luisa',
            'apellidos' => 'Flores',
            'email' => 'luisa.flores@example.com',
            'password' => Hash::make('clave123'),
            'estado' => 'Activo',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'identificador' => '71234567',
            'password' => 'clave123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('account_type', 'ciudadano')
            ->assertJsonPath('es_trabajador', false)
            ->assertJsonPath('puede_cambiar_modo', false);
    }

    public function test_worker_attendance_flow(): void
    {
        $tipo = TipoPersonal::create(['nombre' => 'Ayudante', 'es_protegido' => true]);

        $worker = Personal::create([
            'dni' => '44556677',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Carlos',
            'apellidos' => 'Sanchez',
            'fecha_nacimiento' => '1990-01-01',
            'email' => 'carlos.sanchez@ecorutas.pe',
            'estado' => 'Activo',
            'password' => Hash::make('password123'),
            'direccion' => 'Av Central',
        ]);

        Contrato::create([
            'personal_id' => $worker->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => Carbon::now()->subMonths(1),
            'fecha_fin' => Carbon::now()->addMonths(6),
            'salario' => 1200,
            'activo' => true,
        ]);

        $token = $worker->createToken('test-token')->plainTextToken;

        // 1. Consultar estado hoy (debe pedir Entrada)
        $respEstado = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/trabajador/asistencia/estado-hoy');

        $respEstado->assertStatus(200)
            ->assertJsonPath('siguiente_tipo', 'Entrada')
            ->assertJsonPath('contrato_vigente', true);

        // 2. Marcar Entrada
        $respMarcarEntrada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respMarcarEntrada->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Entrada')
            ->assertJsonPath('siguiente_tipo', 'Salida');

        // 3. Marcar Salida
        $respMarcarSalida = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respMarcarSalida->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Salida')
            ->assertJsonPath('siguiente_tipo', 'Completado');

        // 4. Intentar marcar una tercera vez debe fallar
        $respTercera = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respTercera->assertStatus(422);
    }
}
