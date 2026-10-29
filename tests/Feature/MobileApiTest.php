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

        // 1. Consultar estado inicial (debe pedir Entrada)
        $respEstado = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/trabajador/asistencia/estado-hoy');

        $respEstado->assertStatus(200)
            ->assertJsonPath('siguiente_tipo', 'Entrada')
            ->assertJsonPath('contrato_vigente', true)
            ->assertJsonPath('esta_dentro', false);

        // 2. Intentar marcar Salida inicialmente debe fallar con 422
        $respSalidaInvalida = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar', ['tipo' => 'Salida']);

        $respSalidaInvalida->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Marcar primera Entrada
        $respMarcarEntrada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respMarcarEntrada->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Entrada')
            ->assertJsonPath('siguiente_tipo', 'Salida');

        // 4. Intentar marcar otra Entrada consecutiva debe fallar con 422
        $respDobleEntrada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar', ['tipo' => 'Entrada']);

        $respDobleEntrada->assertStatus(422)
            ->assertJsonPath('success', false);

        // 5. Marcar Salida (ej. salida a almorzar)
        $respMarcarSalida = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respMarcarSalida->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Salida')
            ->assertJsonPath('siguiente_tipo', 'Entrada');

        // 6. Marcar segundo ingreso (reingreso de almuerzo)
        $respReingreso = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respReingreso->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Entrada')
            ->assertJsonPath('siguiente_tipo', 'Salida');

        // 7. Marcar segunda salida (fin de jornada)
        $respFinJornada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respFinJornada->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Salida')
            ->assertJsonPath('siguiente_tipo', 'Entrada');

        // 8. Verificar que las marcaciones del turno se devuelven ordenadas de más reciente a más antigua
        $respEstadoFinal = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/trabajador/asistencia/estado-hoy');

        $respEstadoFinal->assertStatus(200)
            ->assertJsonPath('registros_count', 4)
            ->assertJsonPath('registros_turno.0.tipo', 'Salida')
            ->assertJsonPath('registros_turno.1.tipo', 'Entrada')
            ->assertJsonPath('registros_turno.2.tipo', 'Salida')
            ->assertJsonPath('registros_turno.3.tipo', 'Entrada');
    }

    public function test_worker_attendance_overnight_shift_cycle_across_midnight(): void
    {
        $tipo = TipoPersonal::create(['nombre' => 'Conductor', 'es_protegido' => true]);

        $worker = Personal::create([
            'dni' => '88990011',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Raul',
            'apellidos' => 'Nocturno',
            'fecha_nacimiento' => '1988-08-08',
            'email' => 'raul.nocturno@ecorutas.pe',
            'estado' => 'Activo',
            'password' => Hash::make('password123'),
            'direccion' => 'Av. Nocturna 123',
        ]);

        Contrato::create([
            'personal_id' => $worker->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => Carbon::parse('2026-01-01'),
            'fecha_fin' => Carbon::parse('2026-12-31'),
            'salario' => 1500,
            'activo' => true,
        ]);

        $token = $worker->createToken('test-token-overnight')->plainTextToken;

        // Turno Noche inicia a las 22:00 del 29/10
        Carbon::setTestNow(Carbon::parse('2026-10-29 22:30:00'));

        $respEntrada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respEntrada->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Entrada')
            ->assertJsonPath('asistencia.turno', 'Noche')
            ->assertJsonPath('siguiente_tipo', 'Salida');

        // Pasa la medianoche: son las 02:15 AM del 30/10
        Carbon::setTestNow(Carbon::parse('2026-10-30 02:15:00'));

        $respEstadoMadrugada = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/trabajador/asistencia/estado-hoy');

        $respEstadoMadrugada->assertStatus(200)
            ->assertJsonPath('siguiente_tipo', 'Salida')
            ->assertJsonPath('esta_dentro', true)
            ->assertJsonPath('turno_actual', 'Noche');

        // Marca salida a refrigerio a las 02:15 AM
        $respSalidaRef = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respSalidaRef->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Salida')
            ->assertJsonPath('siguiente_tipo', 'Entrada');

        // Retoma refrigerio a las 02:45 AM
        Carbon::setTestNow(Carbon::parse('2026-10-30 02:45:00'));

        $respReingreso = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respReingreso->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Entrada')
            ->assertJsonPath('siguiente_tipo', 'Salida');

        // Fin de turno a las 05:55 AM
        Carbon::setTestNow(Carbon::parse('2026-10-30 05:55:00'));

        $respFinNoche = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/trabajador/asistencia/marcar');

        $respFinNoche->assertStatus(200)
            ->assertJsonPath('asistencia.tipo', 'Salida');

        // Ya inició el turno mañana a las 07:00 AM del 30/10: se reinicia el ciclo de marcación para Mañana
        Carbon::setTestNow(Carbon::parse('2026-10-30 07:00:00'));

        $respEstadoNuevoTurno = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/trabajador/asistencia/estado-hoy');

        $respEstadoNuevoTurno->assertStatus(200)
            ->assertJsonPath('siguiente_tipo', 'Entrada')
            ->assertJsonPath('esta_dentro', false)
            ->assertJsonPath('turno_actual', 'Mañana')
            ->assertJsonPath('registros_count', 0);

        Carbon::setTestNow(null);
    }
}
