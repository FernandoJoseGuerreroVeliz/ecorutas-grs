<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\ProgramacionDetalle;
use App\Models\TipoPersonal;
use App\Models\Turno;
use App\Models\User;
use App\Models\Vehiculo;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrabajadorProgramacionApiTest extends TestCase
{
    use RefreshDatabase;

    protected function migrateFreshUsing(): array
    {
        return ['--path' => [
            'database/migrations/0001_01_01_000000_create_users_table.php',
            'database/migrations/2026_10_03_182541_add_two_factor_columns_to_users_table.php',
            'database/migrations/2026_10_03_182601_create_personal_access_tokens_table.php',
            'database/migrations/2026_09_23_005620_create_vehiculos_table.php',
            'database/migrations/2026_10_04_025614_create_tipos_personal_table.php',
            'database/migrations/2026_10_04_025625_create_personals_table.php',
            'database/migrations/2026_10_04_025644_create_asistencias_table.php',
            'database/migrations/2026_10_24_102738_create_grupos_personal_table.php',
            'database/migrations/2026_10_24_122443_create_programaciones_table.php',
            'database/migrations/2026_10_25_150000_create_programacion_detalles_table.php',
            'database/migrations/2026_10_26_130000_create_turnos_table.php',
            'database/migrations/2026_10_29_010000_create_mobile_app_tables_and_columns.php',
        ]];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-07 08:00:00'));
        // La geometría PostGIS no interviene en las reglas operativas de estas pruebas.
        DB::connection()->getPdo()->sqliteCreateFunction('ST_AsGeoJSON', fn ($value) => $value);
        if (! Schema::hasTable('zonas')) {
            Schema::create('zonas', function (Blueprint $table): void {
                $table->id();
                $table->string('nombre');
                $table->string('codigo')->nullable();
                $table->string('descripcion')->nullable();
                $table->decimal('residuos_promedio_kg')->nullable();
                $table->unsignedBigInteger('distrito_id')->nullable();
                $table->string('estado')->default('Activa');
                $table->text('perimetro')->nullable();
                $table->timestamps();
            });
            Schema::create('rutas', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('zona_id');
                $table->string('estado');
            });
        }
    }

    private function trabajador(string $rol = 'Conductor'): Personal
    {
        return Personal::create([
            'dni' => fake()->unique()->numerify('########'),
            'tipo_personal_id' => TipoPersonal::firstOrCreate(['nombre' => $rol])->id,
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'fecha_nacimiento' => '1990-01-01',
            'email' => fake()->unique()->safeEmail(),
            'estado' => 'Activo',
            'password' => 'password',
            'direccion' => 'Chiclayo',
        ]);
    }

    private function autenticar(Personal $personal): void
    {
        $this->withToken($personal->createToken('test')->plainTextToken);
    }

    private function programacion(Personal $conductor, array $ayudantes = [], string $fecha = '2026-11-07', string $turno = 'Mañana'): ProgramacionDetalle
    {
        Turno::firstOrCreate(['nombre' => $turno], [
            'hora_inicio' => $turno === 'Noche' ? '22:00' : '06:00',
            'hora_fin' => $turno === 'Noche' ? '06:00' : '14:00',
            'estado' => 'Activo',
        ]);
        $zonaId = DB::table('zonas')->insertGetId(['nombre' => 'Centro', 'codigo' => 'Z-001']);
        $vehiculo = Vehiculo::factory()->create();
        $programacion = Programacion::factory()->create([
            'zona_id' => $zonaId, 'vehiculo_id' => $vehiculo->id, 'conductor_id' => $conductor->id,
            'fecha_inicio' => $fecha, 'fecha_fin' => $fecha, 'turno' => $turno,
        ]);
        $detalle = ProgramacionDetalle::create([
            'programacion_id' => $programacion->id, 'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id, 'conductor_id' => $conductor->id,
            'fecha' => $fecha, 'turno' => $turno, 'estado' => 'Programado', 'observaciones' => 'Revisar equipo de protección.',
        ]);
        $detalle->ayudantes()->attach(array_map(fn (Personal $personal): int => $personal->id, $ayudantes));

        return $detalle;
    }

    private function marcar(Personal $personal, string $tipo = 'Entrada', string $fecha = '2026-11-07', string $hora = '07:00:00', string $turno = 'Mañana'): void
    {
        Asistencia::create([
            'personal_id' => $personal->id, 'fecha' => $fecha, 'hora' => $hora,
            'turno' => $turno, 'tipo' => $tipo, 'estado' => 'Presente',
        ]);
    }

    public function test_returns_all_dates_only_for_assigned_worker_and_preserves_daily_assignments(): void
    {
        $conductor = $this->trabajador();
        $otro = $this->trabajador();
        $pasada = $this->programacion($conductor, [], '2026-11-06');
        $hoy = $this->programacion($conductor);
        $otraHoy = $this->programacion($conductor);
        $futura = $this->programacion($otro, [$conductor], '2026-11-08');
        $this->programacion($otro);
        $this->autenticar($conductor);

        $this->getJson('/api/v1/trabajador/programaciones')->assertOk()
            ->assertJsonPath('total', 4)
            ->assertJsonPath('data.0.programacion_detalle_id', $futura->id)
            ->assertJsonPath('data.0.rol_en_turno', 'Ayudante')
            ->assertJsonPath('data.3.programacion_detalle_id', $pasada->id);
        $this->getJson('/api/v1/trabajador/turno/hoy')->assertOk()
            ->assertJsonCount(2, 'programaciones')
            ->assertJsonPath('programaciones.0.programacion_detalle_id', $hoy->id)
            ->assertJsonPath('programaciones.1.programacion_detalle_id', $otraHoy->id);
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_assigned_helper_can_view_detail_with_team_and_missing_members(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor);
        $this->autenticar($ayudante);

        $this->getJson('/api/v1/trabajador/programaciones/'.$detalle->id)->assertOk()
            ->assertJsonPath('observaciones', 'Revisar equipo de protección.')
            ->assertJsonPath('equipo.0.id', $conductor->id)
            ->assertJsonPath('equipo.0.presente', true)
            ->assertJsonPath('equipo.1.id', $ayudante->id)
            ->assertJsonPath('integrantes_faltantes.0.id', $ayudante->id)
            ->assertJsonPath('puede_iniciar_turno', false)
            ->assertJsonCount(1, 'ayudantes');
    }

    public function test_returns_404_for_another_workers_detail_and_start(): void
    {
        $detalle = $this->programacion($this->trabajador());
        $this->autenticar($this->trabajador());

        $this->getJson('/api/v1/trabajador/programaciones/'.$detalle->id)->assertNotFound();
        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])->assertNotFound();
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_returns_401_without_authentication_and_403_for_admin(): void
    {
        $this->getJson('/api/v1/trabajador/programaciones')->assertUnauthorized();
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/v1/trabajador/programaciones')->assertForbidden();
    }

    public function test_returns_403_when_helper_attempts_start_even_if_entire_team_is_present(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor);
        $this->marcar($ayudante);
        $this->autenticar($ayudante);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertForbidden()->assertJsonPath('message', 'Solo el conductor asignado puede iniciar la programación.');
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'Programado', 'hora_inicio_recorrido' => null]);
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_returns_422_with_absent_team_members_without_starting(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor);
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertUnprocessable()->assertJsonPath('integrantes_faltantes.0.id', $ayudante->id);
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'Programado', 'hora_inicio_recorrido' => null]);
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_latest_exit_blocks_start_until_helper_reenters_and_uses_selected_assignment(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $otra = $this->programacion($conductor);
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor);
        $this->marcar($ayudante);
        $this->marcar($ayudante, 'Salida', hora: '07:30:00');
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertUnprocessable()->assertJsonPath('integrantes_faltantes.0.motivo', 'Registró Salida; debe marcar su reingreso.');
        $this->marcar($ayudante, hora: '07:45:00');
        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertOk()->assertJsonPath('estado', 'En Curso');
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'En Curso', 'hora_inicio_recorrido' => '2026-11-07 08:00:00']);
        $this->assertDatabaseHas('programacion_detalles', ['id' => $otra->id, 'estado' => 'Programado']);
        $this->assertDatabaseHas('programacion_detalle_turnos_personal', ['programacion_detalle_id' => $detalle->id, 'personal_id' => $ayudante->id, 'estado' => 'En Curso']);
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 2);
    }

    public function test_old_or_other_shift_attendance_does_not_count_as_present(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor, fecha: '2026-11-06');
        $this->marcar($ayudante, turno: 'Noche');
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertUnprocessable()->assertJsonCount(2, 'integrantes_faltantes');
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_shift_names_sharing_a_prefix_do_not_share_attendance(): void
    {
        $conductor = $this->trabajador();
        $detalle = $this->programacion($conductor, turno: 'Turno Mañana');
        $this->marcar($conductor, turno: 'Turno Tarde');
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])
            ->assertUnprocessable()->assertJsonPath('integrantes_faltantes.0.id', $conductor->id);
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }

    public function test_legacy_shift_label_with_hours_is_accepted(): void
    {
        $conductor = $this->trabajador();
        $detalle = $this->programacion($conductor);
        $this->marcar($conductor, turno: 'Mañana (06:00 - 14:00)');
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])->assertOk();
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'En Curso']);
    }

    public static function noIniciables(): array
    {
        return [
            'pasada' => ['2026-11-06', 'Programado'],
            'futura' => ['2026-11-08', 'Programado'],
            'cancelada' => ['2026-11-07', 'Cancelado'],
            'finalizada' => ['2026-11-07', 'Finalizado'],
        ];
    }

    #[DataProvider('noIniciables')]
    public function test_returns_422_for_non_operational_or_closed_assignments(string $fecha, string $estado): void
    {
        $conductor = $this->trabajador();
        $detalle = $this->programacion($conductor, fecha: $fecha);
        $detalle->update(['estado' => $estado]);
        $this->marcar($conductor, fecha: $fecha);
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])->assertUnprocessable();
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => $estado, 'hora_inicio_recorrido' => null]);
    }

    public function test_overnight_assignment_can_start_after_midnight_with_previous_day_entry(): void
    {
        $this->travelTo(Carbon::parse('2026-11-07 02:00:00'));
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante], '2026-11-06', 'Noche');
        $this->marcar($conductor, fecha: '2026-11-06', hora: '22:00:00', turno: 'Noche');
        $this->marcar($ayudante, fecha: '2026-11-07', hora: '01:00:00', turno: 'Noche');
        $this->autenticar($conductor);

        $this->getJson('/api/v1/trabajador/turno/hoy')->assertOk()->assertJsonPath('programaciones.0.programacion_detalle_id', $detalle->id);
        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => $detalle->id])->assertOk();
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'En Curso']);
    }

    public function test_start_is_idempotent_and_finish_closes_the_entire_team(): void
    {
        $conductor = $this->trabajador();
        $ayudante = $this->trabajador('Ayudante');
        $detalle = $this->programacion($conductor, [$ayudante]);
        $this->marcar($conductor);
        $this->marcar($ayudante);
        $this->autenticar($conductor);
        $payload = ['programacion_detalle_id' => $detalle->id];
        $this->postJson('/api/v1/trabajador/turno/iniciar', $payload)->assertOk();
        $this->travelTo(Carbon::parse('2026-11-07 08:10:00'));

        $this->postJson('/api/v1/trabajador/turno/iniciar', $payload)->assertOk();
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'hora_inicio_recorrido' => '2026-11-07 08:00:00']);
        $this->postJson('/api/v1/trabajador/turno/finalizar', $payload)->assertOk();
        $this->assertDatabaseHas('programacion_detalles', ['id' => $detalle->id, 'estado' => 'Finalizado']);
        $this->assertDatabaseHas('programacion_detalle_turnos_personal', ['programacion_detalle_id' => $detalle->id, 'personal_id' => $ayudante->id, 'estado' => 'Finalizado']);
    }

    public function test_pagination_can_reach_all_assignments(): void
    {
        $conductor = $this->trabajador();
        $detalle = $this->programacion($conductor);
        for ($i = 0; $i < 20; $i++) {
            $copia = $detalle->replicate();
            $copia->save();
        }
        $this->autenticar($conductor);

        $this->getJson('/api/v1/trabajador/programaciones')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('last_page', 2);
        $this->getJson('/api/v1/trabajador/programaciones?page=2')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.programacion_detalle_id', $detalle->id);
    }

    public function test_returns_422_for_invalid_assignment_id_and_ambiguous_legacy_start(): void
    {
        $conductor = $this->trabajador();
        $this->programacion($conductor);
        $this->programacion($conductor);
        $this->autenticar($conductor);

        $this->postJson('/api/v1/trabajador/turno/iniciar', ['programacion_detalle_id' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors('programacion_detalle_id');
        $this->postJson('/api/v1/trabajador/turno/iniciar')->assertUnprocessable()->assertJsonPath('message', 'Selecciona la programación que deseas gestionar.');
        $this->assertDatabaseCount('programacion_detalle_turnos_personal', 0);
    }
}
