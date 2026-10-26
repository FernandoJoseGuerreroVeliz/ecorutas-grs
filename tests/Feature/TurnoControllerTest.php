<?php

namespace Tests\Feature;

use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\TipoPersonal;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TurnoControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Migra solo las tablas necesarias sobre SQLite en memoria.
     *
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing(): array
    {
        return [
            '--path' => [
                'database/migrations/0001_01_01_000000_create_users_table.php',
                'database/migrations/0001_01_01_000001_create_cache_table.php',
                'database/migrations/2026_09_05_210327_add_supabase_id_to_users_table.php',
                'database/migrations/2026_09_23_005620_create_vehiculos_table.php',
                'database/migrations/2026_10_03_182541_add_two_factor_columns_to_users_table.php',
                'database/migrations/2026_10_04_025614_create_tipos_personal_table.php',
                'database/migrations/2026_10_04_025625_create_personals_table.php',
                'database/migrations/2026_10_24_101842_create_feriados_table.php',
                'database/migrations/2026_10_24_102738_create_grupos_personal_table.php',
                'database/migrations/2026_10_23_191000_create_vacaciones_table.php',
                'database/migrations/2026_10_24_122443_create_programaciones_table.php',
                'database/migrations/2026_10_26_130000_create_turnos_table.php',
            ],
            '--seed' => $this->shouldSeed(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('zonas')) {
            Schema::create('zonas', function (Blueprint $table) {
                $table->id();
                $table->string('codigo')->nullable();
                $table->string('nombre');
                $table->string('estado')->default('Activa');
            });
        }
    }

    public function test_guests_are_redirected_to_login_page(): void
    {
        $this->get(route('programacion.turnos'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_turnos_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('programacion.turnos'))
            ->assertOk()
            ->assertSee('Turnos Operativos')
            ->assertSee('Nuevo Turno');
    }

    public function test_datatable_returns_records_and_summary_cards(): void
    {
        Turno::factory()->create([
            'nombre' => 'Turno Día',
            'hora_inicio' => '07:00',
            'hora_fin' => '15:00',
            'estado' => 'Activo',
        ]);

        Turno::factory()->inactivo()->create([
            'nombre' => 'Turno Suspendido',
            'hora_inicio' => '13:00',
            'hora_fin' => '21:00',
        ]);

        Turno::factory()->nocturno()->create([
            'nombre' => 'Turno Noche',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('programacion.turnos.data', ['draw' => 1, 'start' => 0, 'length' => 10]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 3)
            ->assertJsonPath('resumen.total', 3)
            ->assertJsonPath('resumen.activos', 2)
            ->assertJsonPath('resumen.inactivos', 1)
            ->assertJsonPath('resumen.nocturnos', 1);
    }

    public function test_datatable_filters_by_estado_and_tipo(): void
    {
        Turno::factory()->create([
            'nombre' => 'Diurno Activo',
            'hora_inicio' => '06:00',
            'hora_fin' => '14:00',
            'estado' => 'Activo',
        ]);

        Turno::factory()->inactivo()->create([
            'nombre' => 'Diurno Inactivo',
            'hora_inicio' => '14:00',
            'hora_fin' => '22:00',
        ]);

        Turno::factory()->nocturno()->create([
            'nombre' => 'Nocturno Activo',
        ]);

        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->getJson(route('programacion.turnos.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'estado' => 'Inactivo']))
            ->assertJsonPath('recordsFiltered', 1);

        $this->actingAs($usuario)
            ->getJson(route('programacion.turnos.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'tipo' => 'Nocturno']))
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_can_create_a_turno_with_automatic_metrics_calculation(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.turnos.store'), [
                'nombre' => 'Intermedio Especial',
                'hora_inicio' => '10:00',
                'hora_fin' => '18:00',
                'color' => '#2563eb',
                'descripcion' => 'Cobertura comercial de mediodía',
                'estado' => 'Activo',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('turnos', [
            'nombre' => 'Intermedio Especial',
            'total_horas' => 8.00,
            'cruza_medianoche' => false,
            'color' => '#2563eb',
            'estado' => 'Activo',
            'es_protegido' => false,
        ]);
    }

    public function test_can_create_a_nocturno_turno_crossing_midnight(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.turnos.store'), [
                'nombre' => 'Guardia Madrugada',
                'hora_inicio' => '23:00',
                'hora_fin' => '07:00',
                'color' => '#4338ca',
                'descripcion' => 'Turno de medianoche y madrugada',
                'estado' => 'Activo',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('turnos', [
            'nombre' => 'Guardia Madrugada',
            'total_horas' => 8.00,
            'cruza_medianoche' => true,
        ]);
    }

    public function test_store_validates_required_fields_and_formats_in_spanish(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.turnos.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'hora_inicio', 'hora_fin', 'estado'])
            ->assertJsonPath('errors.nombre.0', 'El nombre del turno es obligatorio.')
            ->assertJsonPath('errors.hora_inicio.0', 'La hora de inicio es obligatoria.')
            ->assertJsonPath('errors.hora_fin.0', 'La hora de fin es obligatoria.')
            ->assertJsonPath('errors.estado.0', 'Debe seleccionar un estado.');
    }

    public function test_store_prevents_duplicate_turno_name(): void
    {
        Turno::factory()->create(['nombre' => 'Turno Único']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.turnos.store'), [
                'nombre' => 'Turno Único',
                'hora_inicio' => '08:00',
                'hora_fin' => '16:00',
                'estado' => 'Activo',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre'])
            ->assertJsonPath('errors.nombre.0', 'Ya existe un turno registrado con este nombre.');
    }

    public function test_can_update_a_turno(): void
    {
        $turno = Turno::factory()->create([
            'nombre' => 'Nombre Inicial',
            'hora_inicio' => '06:00',
            'hora_fin' => '14:00',
        ]);

        $response = $this->actingAs(User::factory()->create())
            ->putJson(route('programacion.turnos.update', $turno), [
                'nombre' => 'Nombre Modificado',
                'hora_inicio' => '07:00',
                'hora_fin' => '15:30',
                'color' => '#d97706',
                'estado' => 'Inactivo',
                'descripcion' => 'Turno ajustado',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('turnos', [
            'id' => $turno->id,
            'nombre' => 'Nombre Modificado',
            'total_horas' => 8.50,
            'color' => '#d97706',
            'estado' => 'Inactivo',
        ]);
    }

    public function test_toggle_estado_switches_active_and_inactive(): void
    {
        $turno = Turno::factory()->create(['estado' => 'Activo']);

        $this->actingAs(User::factory()->create())
            ->patchJson(route('programacion.turnos.toggle', $turno))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('estado', 'Inactivo');

        $this->assertDatabaseHas('turnos', ['id' => $turno->id, 'estado' => 'Inactivo']);
    }

    public function test_destroy_prevents_deleting_protected_turno(): void
    {
        $turno = Turno::factory()->protegido()->create(['nombre' => 'Mañana']);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('programacion.turnos.destroy', $turno))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('turnos', ['id' => $turno->id]);
    }

    public function test_destroy_prevents_deleting_turno_assigned_to_grupo_personal(): void
    {
        $turno = Turno::factory()->create(['nombre' => 'Turno Cuadrilla']);

        $zonaId = DB::table('zonas')->insertGetId(['nombre' => 'Zona Centro', 'estado' => 'Activa']);
        $vehiculo = Vehiculo::factory()->create();
        $tipo = TipoPersonal::create(['nombre' => 'Conductor']);
        $conductor = Personal::create([
            'dni' => '12345678',
            'tipo_personal_id' => $tipo->id,
            'nombres' => 'Juan',
            'apellidos' => 'Perez',
            'fecha_nacimiento' => '1990-01-01',
            'email' => 'juan@test.com',
            'estado' => 'Activo',
            'password' => 'password',
            'direccion' => 'Chiclayo',
        ]);

        // Crear plantilla de grupo asignada a este turno
        GrupoPersonal::factory()->create([
            'nombre' => 'Cuadrilla 1',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'turno' => 'Turno Cuadrilla',
            'dias' => [1, 2, 3],
        ]);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('programacion.turnos.destroy', $turno))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('turnos', ['id' => $turno->id]);
    }

    public function test_destroy_deletes_unprotected_and_unused_turno(): void
    {
        $turno = Turno::factory()->create(['nombre' => 'Turno Temporal']);

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('programacion.turnos.destroy', $turno))
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('turnos', ['id' => $turno->id]);
    }
}
