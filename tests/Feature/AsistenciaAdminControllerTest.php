<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Personal;
use App\Models\TipoPersonal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AsistenciaAdminControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_marcacion_rapida_multiple_times_per_shift(): void
    {
        $user = User::factory()->create();
        $tipo = TipoPersonal::create(['nombre' => 'Operario', 'es_protegido' => true]);

        $worker = Personal::create([
            'dni' => '12345678',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Jorge Luis',
            'apellidos' => 'Paredes Silva',
            'fecha_nacimiento' => '1990-05-10',
            'email' => 'jorge.paredes@ecorutas.pe',
            'estado' => 'Activo',
            'password' => Hash::make('password123'),
            'direccion' => 'Calle Principal 123',
        ]);

        Contrato::create([
            'personal_id' => $worker->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => Carbon::now()->subMonths(1),
            'fecha_fin' => Carbon::now()->addMonths(6),
            'salario' => 1500,
            'activo' => true,
        ]);

        // 1. Primera marcación: Entrada
        $resp1 = $this->actingAs($user)->postJson(route('personal.asistencias.marcacion'), [
            'dni' => '12345678',
            'password' => 'password123',
        ]);

        $resp1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'Entrada');

        // 2. Segunda marcación: Salida (ej. almuerzo)
        $resp2 = $this->postJson(route('personal.asistencias.marcacion'), [
            'dni' => '12345678',
            'password' => 'password123',
        ]);

        $resp2->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'Salida');

        // 3. Tercera marcación (antes fallaba con límite de 2 marcaciones): Ahora debe ser ENTRADA (reingreso)
        $resp3 = $this->postJson(route('personal.asistencias.marcacion'), [
            'dni' => '12345678',
            'password' => 'password123',
        ]);

        $resp3->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'Entrada');

        // 4. Cuarta marcación: Salida (fin de turno)
        $resp4 = $this->postJson(route('personal.asistencias.marcacion'), [
            'dni' => '12345678',
            'password' => 'password123',
        ]);

        $resp4->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tipo', 'Salida');
    }

    public function test_admin_store_attendance_supports_multiple_marks(): void
    {
        $admin = User::factory()->create();
        $tipo = TipoPersonal::create(['nombre' => 'Operario', 'es_protegido' => true]);

        $worker = Personal::create([
            'dni' => '87654321',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Ana',
            'apellidos' => 'Torres',
            'fecha_nacimiento' => '1992-03-12',
            'email' => 'ana.torres@ecorutas.pe',
            'estado' => 'Activo',
            'password' => Hash::make('password123'),
            'direccion' => 'Av. Bolognesi 456',
        ]);

        Contrato::create([
            'personal_id' => $worker->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => Carbon::now()->subMonths(1),
            'fecha_fin' => Carbon::now()->addMonths(6),
            'salario' => 1400,
            'activo' => true,
        ]);

        $hoy = Carbon::today()->format('Y-m-d');

        // 1. Entrada
        $resp1 = $this->actingAs($admin)->postJson(route('personal.asistencias.store'), [
            'personal_id' => $worker->id,
            'fecha' => $hoy,
            'hora' => '08:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);
        $resp1->assertStatus(200)->assertJsonPath('success', true);

        // 2. Salida
        $resp2 = $this->actingAs($admin)->postJson(route('personal.asistencias.store'), [
            'personal_id' => $worker->id,
            'fecha' => $hoy,
            'hora' => '12:00',
            'turno' => 'Mañana',
            'tipo' => 'Salida',
            'estado' => 'Presente',
        ]);
        $resp2->assertStatus(200)->assertJsonPath('success', true);

        // 3. Reingreso (Entrada)
        $resp3 = $this->actingAs($admin)->postJson(route('personal.asistencias.store'), [
            'personal_id' => $worker->id,
            'fecha' => $hoy,
            'hora' => '13:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);
        $resp3->assertStatus(200)->assertJsonPath('success', true);
    }
}
