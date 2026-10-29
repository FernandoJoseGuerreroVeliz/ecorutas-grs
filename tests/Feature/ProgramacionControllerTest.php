<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\TipoPersonal;
use App\Models\User;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProgramacionControllerTest extends TestCase
{
    use RefreshDatabase;

    private TipoPersonal $tipoConductor;

    private TipoPersonal $tipoAyudante;

    private User $usuario;

    private Carbon $lunes;

    /**
     * Migra solo las tablas necesarias: las migraciones de zonas y rutas requieren PostGIS y no corren sobre SQLite.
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
                'database/migrations/2026_10_04_025635_create_contratos_table.php',
                'database/migrations/2026_10_24_101842_create_feriados_table.php',
                'database/migrations/2026_10_24_102738_create_grupos_personal_table.php',
                'database/migrations/2026_10_23_191000_create_vacaciones_table.php',
                'database/migrations/2026_10_24_122443_create_programaciones_table.php',
                'database/migrations/2026_10_25_150000_create_programacion_detalles_table.php',
            ],
            '--seed' => $this->shouldSeed(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Versión mínima de "zonas" (la real usa PostGIS) para poder relacionarla con las programaciones.
        if (! Schema::hasTable('zonas')) {
            Schema::create('zonas', function (Blueprint $table) {
                $table->id();
                $table->string('codigo')->nullable();
                $table->string('nombre');
                $table->string('estado')->default('Activa');
            });
        }

        $this->tipoConductor = TipoPersonal::create(['nombre' => 'Conductor']);
        $this->tipoAyudante = TipoPersonal::create(['nombre' => 'Ayudante']);
        $this->usuario = User::factory()->create();
        $this->lunes = Carbon::now()->next(Carbon::MONDAY)->startOfDay();
    }

    private function crearZona(string $estado = 'Activa'): int
    {
        return DB::table('zonas')->insertGetId(['nombre' => 'Zona '.fake()->unique()->word(), 'estado' => $estado]);
    }

    private function crearPersonal(TipoPersonal $tipo, string $estado = 'Activo'): Personal
    {
        $personal = Personal::create([
            'dni' => (string) fake()->unique()->numerify('########'),
            'tipo_personal_id' => $tipo->id,
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'fecha_nacimiento' => '1990-01-01',
            'email' => fake()->unique()->safeEmail(),
            'estado' => $estado,
            'password' => 'password',
            'direccion' => 'Chiclayo',
        ]);

        Contrato::create([
            'personal_id' => $personal->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => '2020-01-01',
            'salario' => 2000,
            'activo' => true,
        ]);

        return $personal;
    }

    private function crearGrupo(string $nombre = 'Grupo Base', string $turno = 'Mañana'): GrupoPersonal
    {
        $grupo = GrupoPersonal::factory()->create([
            'nombre' => $nombre,
            'turno' => $turno,
            'dias' => [1, 3],
            'zona_id' => $this->crearZona(),
            'vehiculo_id' => Vehiculo::factory()->create(['estado' => 'Disponible'])->id,
            'conductor_id' => $this->crearPersonal($this->tipoConductor)->id,
        ]);
        $grupo->ayudantes()->attach($this->crearPersonal($this->tipoAyudante)->id);

        return $grupo;
    }

    /**
     * Datos del formulario con los valores de la plantilla del grupo (lunes y miércoles de la próxima semana).
     *
     * @return array<string, mixed>
     */
    private function datosDe(GrupoPersonal $grupo, array $cambios = []): array
    {
        return [
            'grupo_personal_id' => $grupo->id,
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'dias' => $grupo->dias,
            'conductor_id' => $grupo->conductor_id,
            'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
            ...$cambios,
        ];
    }

    public function test_guests_are_redirected_to_login_page(): void
    {
        $this->get(route('programacion.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_the_list_page(): void
    {
        $this->crearGrupo('Grupo Visible');

        $this->actingAs($this->usuario)
            ->get(route('programacion.index'))
            ->assertOk()
            ->assertSee('Nueva Programación')
            ->assertSee('Programación Masiva')
            ->assertSee('Validar Disponibilidad')
            ->assertSee('Grupo Visible');
    }

    public function test_validar_confirms_availability_and_counts_dates(): void
    {
        $grupo = $this->crearGrupo();

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', true)
            ->assertJsonPath('total_fechas', 2);
    }

    public function test_validar_skips_active_holidays_with_a_notice(): void
    {
        $grupo = $this->crearGrupo();
        Feriado::factory()->create(['fecha' => $this->lunes->format('Y-m-d'), 'descripcion' => 'Feriado de prueba']);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', true)
            ->assertJsonPath('total_fechas', 1)
            ->assertJsonPath('avisos.0', 'Se omitirán 1 fecha(s) por feriado: '.$this->lunes->format('d/m/Y').' (Feriado de prueba).');
    }

    public function test_validar_ignores_inactive_holidays(): void
    {
        $grupo = $this->crearGrupo();
        Feriado::factory()->inactivo()->create(['fecha' => $this->lunes->format('Y-m-d')]);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertJsonPath('total_fechas', 2)
            ->assertJsonPath('avisos', []);
    }

    public function test_validar_reports_vacations_maintenance_and_inactive_staff(): void
    {
        $grupo = $this->crearGrupo();
        $ayudante = $grupo->ayudantes->first();
        Vacacion::create([
            'personal_id' => $grupo->conductor_id,
            'fecha_solicitud' => now()->format('Y-m-d'),
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(3)->format('Y-m-d'),
            'dias_solicitados' => 4,
            'estado' => 'Aprobado',
        ]);
        $grupo->vehiculo->update(['estado' => 'Mantenimiento']);
        $ayudante->update(['estado' => 'Inactivo']);

        $errores = $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->json('errores');

        $this->assertCount(3, $errores);
        $this->assertStringContainsString('vacaciones aprobadas', implode(' ', $errores));
        $this->assertStringContainsString('mantenimiento', implode(' ', $errores));
        $this->assertStringContainsString('no se encuentra activo', implode(' ', $errores));
    }

    public function test_validar_requires_fields_with_spanish_messages(): void
    {
        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), [])
            ->assertStatus(422)
            ->assertJsonPath('errors.grupo_personal_id.0', 'Debe seleccionar un grupo de personal.')
            ->assertJsonPath('errors.fecha_inicio.0', 'La fecha de inicio es obligatoria.')
            ->assertJsonPath('errors.dias.0', 'Debe seleccionar al menos un día de la semana.')
            ->assertJsonPath('errors.conductor_id.0', 'Debe seleccionar un conductor.')
            ->assertJsonPath('errors.ayudantes.0', 'Debe seleccionar al menos un ayudante.');
    }

    public function test_validar_rejects_past_start_date_and_end_before_start(): void
    {
        $grupo = $this->crearGrupo();

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo, [
                'fecha_inicio' => now()->subDays(3)->format('Y-m-d'),
                'fecha_fin' => now()->subDays(5)->format('Y-m-d'),
            ]))
            ->assertStatus(422)
            ->assertJsonPath('errors.fecha_inicio.0', 'La fecha de inicio no puede ser anterior a hoy.')
            ->assertJsonPath('errors.fecha_fin.0', 'La fecha de fin no puede ser anterior a la fecha de inicio.');
    }

    public function test_store_creates_programacion_with_code_template_data_and_history(): void
    {
        $grupo = $this->crearGrupo('Cuadrilla Centro');
        $otroConductor = $this->crearPersonal($this->tipoConductor);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $this->datosDe($grupo, ['conductor_id' => $otroConductor->id]))
            ->assertOk()
            ->assertJsonPath('success', true);

        $programacion = Programacion::firstOrFail();
        $this->assertSame(sprintf('PROG-%s-001', now()->format('Y')), $programacion->codigo);
        $this->assertSame('Cuadrilla Centro', $programacion->grupo_nombre);
        $this->assertSame($grupo->turno, $programacion->turno);
        $this->assertSame($grupo->vehiculo_id, $programacion->vehiculo_id);
        $this->assertSame($otroConductor->id, $programacion->conductor_id);
        $this->assertSame('Programada', $programacion->estado);
        $this->assertCount(1, $programacion->ayudantes);
        $this->assertDatabaseHas('programacion_historial', ['programacion_id' => $programacion->id, 'accion' => 'Creada', 'user_id' => $this->usuario->id]);
    }

    public function test_store_is_rejected_when_there_are_inconsistencies(): void
    {
        $grupo = $this->crearGrupo();
        $grupo->vehiculo->update(['estado' => 'Mantenimiento']);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $this->datosDe($grupo))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonCount(1, 'errores');

        $this->assertDatabaseCount('programaciones', 0);
    }

    public function test_store_is_rejected_when_resources_are_already_scheduled_in_the_same_turno_and_dates(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $errores = $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $this->datosDe($grupo))
            ->assertStatus(422)
            ->json('errores');

        $this->assertCount(3, $errores);
        $this->assertStringContainsString('ya está asignado a la programación '.Programacion::first()->codigo, $errores[0]);
        $this->assertDatabaseCount('programaciones', 1);
    }

    public function test_same_resources_can_be_scheduled_on_other_dates(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $this->datosDe($grupo, [
                'fecha_inicio' => $this->lunes->copy()->addWeeks(2)->format('Y-m-d'),
                'fecha_fin' => $this->lunes->copy()->addWeeks(2)->addDays(6)->format('Y-m-d'),
            ]))
            ->assertOk();
    }

    public function test_update_logs_changes_and_does_not_conflict_with_itself(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();
        $programacion = Programacion::firstOrFail();
        $nuevoConductor = $this->crearPersonal($this->tipoConductor);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo, ['programacion_id' => $programacion->id]))
            ->assertJsonPath('valido', true);

        $this->actingAs($this->usuario)
            ->putJson(route('programacion.update', $programacion), $this->datosDe($grupo, ['conductor_id' => $nuevoConductor->id, 'dias' => [1]]))
            ->assertOk();

        $programacion->refresh();
        $this->assertSame($nuevoConductor->id, $programacion->conductor_id);
        $this->assertSame([1], $programacion->dias);

        $detalle = $programacion->historial()->first();
        $this->assertSame('Modificada', $detalle->accion);
        $this->assertStringContainsString('Conductor:', $detalle->detalle);
        $this->assertStringContainsString('Días:', $detalle->detalle);
    }

    public function test_finalizar_blocks_further_changes(): void
    {
        $grupo = $this->crearGrupo();
        $programacion = Programacion::factory()->create([
            'grupo_nombre' => $grupo->nombre,
            'zona_id' => $grupo->zona_id,
            'vehiculo_id' => $grupo->vehiculo_id,
            'conductor_id' => $grupo->conductor_id,
        ]);

        $this->actingAs($this->usuario)->patchJson(route('programacion.finalizar', $programacion))->assertOk();

        $this->assertSame('Finalizada', $programacion->fresh()->estado);
        $this->assertDatabaseHas('programacion_historial', ['programacion_id' => $programacion->id, 'accion' => 'Finalizada']);

        $this->actingAs($this->usuario)->patchJson(route('programacion.finalizar', $programacion))->assertStatus(422);
        $this->actingAs($this->usuario)->deleteJson(route('programacion.destroy', $programacion))->assertStatus(422);
        $this->actingAs($this->usuario)
            ->putJson(route('programacion.update', $programacion), $this->datosDe($grupo))
            ->assertStatus(422);
    }

    public function test_can_delete_a_programada_and_read_history(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();
        $programacion = Programacion::firstOrFail();

        $this->actingAs($this->usuario)
            ->getJson(route('programacion.historial', $programacion))
            ->assertOk()
            ->assertJsonPath('eventos.0.accion', 'Creada')
            ->assertJsonPath('eventos.0.usuario', $this->usuario->name);

        $this->actingAs($this->usuario)->deleteJson(route('programacion.destroy', $programacion))->assertOk();
        $this->assertModelMissing($programacion);
    }

    public function test_datatable_lists_and_filters_by_estado(): void
    {
        $grupo = $this->crearGrupo();
        $base = [
            'grupo_nombre' => $grupo->nombre,
            'zona_id' => $grupo->zona_id,
            'vehiculo_id' => $grupo->vehiculo_id,
            'conductor_id' => $grupo->conductor_id,
        ];
        Programacion::factory()->create($base);
        Programacion::factory()->create([...$base, 'estado' => 'Finalizada']);

        $this->actingAs($this->usuario)
            ->getJson(route('programacion.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertJsonPath('recordsTotal', 2);

        $this->actingAs($this->usuario)
            ->getJson(route('programacion.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'estado' => 'Finalizada']))
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_masiva_validation_detects_groups_sharing_resources_and_store_requires_valid(): void
    {
        $uno = $this->crearGrupo('Grupo Uno');
        $dos = $this->crearGrupo('Grupo Dos');
        $dos->update(['vehiculo_id' => $uno->vehiculo_id]);

        $payload = [
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'grupos' => [$uno->id, $dos->id],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.validar'), $payload)
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->assertJsonPath('resultados.0.errores', [])
            ->assertJsonCount(1, 'resultados.1.errores');

        $this->actingAs($this->usuario)->postJson(route('programacion.masiva.store'), $payload)->assertStatus(422);
        $this->assertDatabaseCount('programaciones', 0);

        $payload['grupos'] = [$uno->id];
        $this->actingAs($this->usuario)->postJson(route('programacion.masiva.store'), $payload)->assertOk();
        $this->assertDatabaseCount('programaciones', 1);
    }

    public function test_masiva_store_creates_one_programacion_per_valid_group(): void
    {
        $uno = $this->crearGrupo('Grupo Uno');
        $dos = $this->crearGrupo('Grupo Dos');

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.store'), [
                'fecha_inicio' => $this->lunes->format('Y-m-d'),
                'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
                'grupos' => [$uno->id, $dos->id],
            ])
            ->assertOk();

        $this->assertDatabaseCount('programaciones', 2);
        $this->assertDatabaseCount('programacion_historial', 2);
    }

    public function test_masiva_validar_accepts_tripulacion_with_empty_strings_and_nulls(): void
    {
        $grupo = $this->crearGrupo('Grupo Test');

        $payload = [
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'grupos' => [$grupo->id],
            'tripulacion' => [
                $grupo->id => [
                    'conductor_id' => '',
                    'ayudantes' => ['', ''],
                ],
            ],
            'control_feriados' => '1',
            'feriados_omitir' => [],
        ];

        $response = $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.validar'), $payload);

        $response->assertOk();
    }

    public function test_masiva_validar_detects_duplicate_ayudantes_in_same_group(): void
    {
        $grupo = $this->crearGrupo('Grupo Duplicados');
        $ayudante = $this->crearPersonal($this->tipoAyudante);

        $payload = [
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'grupos' => [$grupo->id],
            'tripulacion' => [
                $grupo->id => [
                    'conductor_id' => $grupo->conductor_id,
                    'ayudantes' => [$ayudante->id, $ayudante->id],
                ],
            ],
        ];

        $response = $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.validar'), $payload);

        $response->assertOk()
            ->assertJsonPath('valido', false)
            ->assertJsonPath('resultados.0.errores.0', 'No puede asignar al mismo ayudante más de una vez para el grupo "Grupo Duplicados".');
    }

    public function test_masiva_validar_detects_conductor_assigned_as_ayudante(): void
    {
        $grupo = $this->crearGrupo('Grupo Conductor Conflicto');

        $payload = [
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'grupos' => [$grupo->id],
            'tripulacion' => [
                $grupo->id => [
                    'conductor_id' => $grupo->conductor_id,
                    'ayudantes' => [$grupo->conductor_id],
                ],
            ],
        ];

        $response = $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.validar'), $payload);

        $response->assertOk()
            ->assertJsonPath('valido', false)
            ->assertJsonPath('resultados.0.errores.0', 'El conductor del grupo "Grupo Conductor Conflicto" no puede estar asignado también como ayudante.');
    }

    public function test_masiva_get_routes_redirect_to_programacion_index(): void
    {
        $this->actingAs($this->usuario)
            ->get('/programacion/masiva/validar')
            ->assertRedirect(route('programacion.index'));

        $this->actingAs($this->usuario)
            ->get('/programacion/masiva')
            ->assertRedirect(route('programacion.index'));
    }

    public function test_validar_reports_contract_errors_and_suggests_replacement(): void
    {
        $grupo = $this->crearGrupo();
        // Dejar al conductor sin contrato activo
        Contrato::where('personal_id', $grupo->conductor_id)->update(['activo' => false]);

        // Crear un conductor alternativo disponible
        $reemplazo = $this->crearPersonal($this->tipoConductor);

        $res = $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->json();

        $this->assertStringContainsString('Empleado no disponible por razones de contrato', implode(' ', $res['errores']));
        $this->assertNotEmpty($res['sugerencias']);
        $this->assertStringContainsString('Sugerencia: Reemplazar a', $res['sugerencias'][0]);
        $this->assertStringContainsString($reemplazo->nombre_completo, $res['sugerencias'][0]);
    }

    public function test_validar_suggests_replacement_for_vacation_conflicts(): void
    {
        $grupo = $this->crearGrupo();
        Vacacion::create([
            'personal_id' => $grupo->conductor_id,
            'fecha_solicitud' => now()->format('Y-m-d'),
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'dias_solicitados' => 7,
            'estado' => 'Aprobado',
        ]);

        $reemplazo = $this->crearPersonal($this->tipoConductor);

        $res = $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->json();

        $this->assertStringContainsString('Tiene vacaciones aprobadas', implode(' ', $res['errores']));
        $this->assertNotEmpty($res['sugerencias']);
        $this->assertStringContainsString('Sugerencia: Reemplazar a', $res['sugerencias'][0]);
        $this->assertStringContainsString($reemplazo->nombre_completo, $res['sugerencias'][0]);
    }

    public function test_validar_detects_collision_with_finalizada_programacion(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::first();
        $this->actingAs($this->usuario)->patchJson(route('programacion.finalizar', $prog))->assertOk();
        $this->assertSame('Finalizada', $prog->fresh()->estado);

        // Intentar registrar de nuevo con las mismas fechas y turno debe fallar por cruce
        $res = $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupo))
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->json();

        $this->assertStringContainsString('ya está asignado a la programación '.$prog->codigo, implode(' ', $res['errores']));
    }

    public function test_validar_detects_zone_collision_when_scheduled_by_different_vehicle(): void
    {
        $grupoUno = $this->crearGrupo('Grupo Uno');
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupoUno))->assertOk();

        // Grupo Dos en la misma zona y mismo turno, pero con otro vehículo y personal
        $grupoDos = $this->crearGrupo('Grupo Dos');
        $grupoDos->update(['zona_id' => $grupoUno->zona_id]);

        $res = $this->actingAs($this->usuario)
            ->postJson(route('programacion.validar'), $this->datosDe($grupoDos))
            ->assertOk()
            ->assertJsonPath('valido', false)
            ->json();

        $this->assertStringContainsString('ya cuenta con servicio programado', implode(' ', $res['errores']));
    }

    public function test_store_creates_programacion_detalles_for_each_effective_date(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::firstOrFail();
        $this->assertGreaterThan(0, $prog->detalles()->count());

        $detalle = $prog->detalles()->first();
        $this->assertSame('Programado', $detalle->estado);
        $this->assertSame($prog->conductor_id, $detalle->conductor_id);
        $this->assertSame($prog->vehiculo_id, $detalle->vehiculo_id);
        $this->assertCount(1, $detalle->ayudantes);
    }

    public function test_datatable_dias_returns_data(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $response = $this->actingAs($this->usuario)
            ->getJson(route('programacion.dias.data'))
            ->assertOk()
            ->json();

        $this->assertArrayHasKey('data', $response);
        $this->assertNotEmpty($response['data']);
    }

    public function test_get_detalle_returns_assigned_personnel_and_changes_history(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::firstOrFail();
        $detalle = $prog->detalles()->firstOrFail();

        $response = $this->actingAs($this->usuario)
            ->getJson(route('programacion.dias.detalle', $detalle))
            ->assertOk()
            ->json();

        $this->assertTrue($response['success']);
        $this->assertArrayHasKey('personal_asignado', $response);
        $this->assertArrayHasKey('historial_cambios', $response);
        $this->assertSame('Conductor', $response['personal_asignado'][0]['rol']);
    }

    public function test_guardar_cambios_dia_updates_resources_and_marks_reprogramado(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::firstOrFail();
        $detalle = $prog->detalles()->firstOrFail();
        $otroConductor = $this->crearPersonal($this->tipoConductor);

        $payload = [
            'cambios' => [
                [
                    'tipo' => 'Turno',
                    'valor_anterior' => 'Mañana',
                    'valor_nuevo' => 'Noche',
                    'nuevo_id' => 'Noche',
                    'motivo' => 'Imprevistos',
                    'descripcion' => 'Habrá obras en la mañana',
                ],
                [
                    'tipo' => 'Personal',
                    'id_anterior' => $detalle->conductor_id,
                    'valor_anterior' => $detalle->conductor->nombre_completo,
                    'valor_nuevo' => $otroConductor->nombre_completo,
                    'nuevo_id' => $otroConductor->id,
                    'motivo' => 'Descanso médico',
                    'descripcion' => 'Reposo por 24 horas',
                ],
            ],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.guardar-cambios', $detalle), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $detalle->refresh();
        $this->assertSame('Reprogramado', $detalle->estado);
        $this->assertSame('Noche', $detalle->turno);
        $this->assertSame($otroConductor->id, $detalle->conductor_id);
        $this->assertCount(2, $detalle->cambios);
    }

    public function test_cambiar_estado_dia_updates_status(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::firstOrFail();
        $detalle = $prog->detalles()->firstOrFail();

        $this->actingAs($this->usuario)
            ->patchJson(route('programacion.dias.estado', $detalle), [
                'estado' => 'Cancelado',
                'motivo' => 'Feriado de emergencia',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame('Cancelado', $detalle->fresh()->estado);
    }

    public function test_store_single_day_programming_creates_one_day_detail(): void
    {
        $grupo = $this->crearGrupo();
        $fecha = $this->lunes->toDateString();

        $payload = [
            'grupo_personal_id' => $grupo->id,
            'fecha' => $fecha,
            'conductor_id' => $grupo->conductor_id,
            'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $prog = Programacion::latest('id')->firstOrFail();
        $this->assertSame($fecha, $prog->fecha_inicio->toDateString());
        $this->assertSame($fecha, $prog->fecha_fin->toDateString());
        $this->assertCount(1, $prog->detalles);
        $this->assertSame($fecha, $prog->detalles->first()->fecha->toDateString());
    }

    public function test_store_allows_configuring_all_fields_overriding_template_group(): void
    {
        $grupo = $this->crearGrupo();
        $otraZona = $this->crearZona();
        $otroVehiculo = Vehiculo::create(['placa' => 'ZZZ-999', 'modelo' => 'Volvo', 'estado' => 'Disponible', 'capacidad' => 3]);
        $otroConductor = $this->crearPersonal($this->tipoConductor);
        $otroAyudante = $this->crearPersonal($this->tipoAyudante);

        $payload = [
            'grupo_personal_id' => $grupo->id,
            'fecha_inicio' => $this->lunes->toDateString(),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->toDateString(),
            'dias' => [1, 3],
            'turno' => 'Tarde',
            'zona_id' => $otraZona,
            'vehiculo_id' => $otroVehiculo->id,
            'conductor_id' => $otroConductor->id,
            'ayudantes' => [$otroAyudante->id],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.store'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        $prog = Programacion::latest('id')->firstOrFail();
        $this->assertSame('Tarde', $prog->turno);
        $this->assertSame($otraZona, $prog->zona_id);
        $this->assertSame($otroVehiculo->id, $prog->vehiculo_id);
        $this->assertSame($otroConductor->id, $prog->conductor_id);
        $this->assertSame([$otroAyudante->id], $prog->ayudantes->pluck('id')->all());
    }

    public function test_guardar_cambios_masivo_dias_updates_and_marks_reprogramado_with_origen_masivo(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::latest('id')->firstOrFail();
        $ids = $prog->detalles->pluck('id')->all();
        $this->assertNotEmpty($ids);

        $otroVehiculo = Vehiculo::create(['placa' => 'REP-100', 'modelo' => 'Scania', 'estado' => 'Disponible', 'capacidad' => 3]);

        $payload = [
            'ids' => $ids,
            'cambios' => [
                [
                    'tipo' => 'Vehículo',
                    'nuevo_id' => $otroVehiculo->id,
                    'valor_nuevo' => 'REP-100 - Scania',
                    'motivo' => 'Falla mecánica',
                    'descripcion' => 'Reemplazo masivo de flota',
                ],
            ],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.guardar-cambios'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true);

        foreach ($prog->detalles()->get() as $det) {
            $this->assertSame('Reprogramado', $det->estado);
            $this->assertSame($otroVehiculo->id, $det->vehiculo_id);
            $this->assertCount(1, $det->cambios);
            $this->assertSame('masivo', $det->cambios->first()->origen);
            $this->assertSame('Vehículo', $det->cambios->first()->tipo);
        }
    }

    public function test_validar_cambio_masivo_dias_validates_selected_days(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::latest('id')->firstOrFail();
        $ids = $prog->detalles->pluck('id')->all();

        $otroVehiculo = Vehiculo::create(['placa' => 'REP-200', 'modelo' => 'Volvo', 'estado' => 'Disponible', 'capacidad' => 3]);

        $payload = [
            'ids' => $ids,
            'cambios' => [
                [
                    'tipo' => 'Vehículo',
                    'nuevo_id' => $otroVehiculo->id,
                ],
            ],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.validar-cambio'), $payload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('valido', true);
    }

    public function test_validar_y_guardar_cambio_masivo_de_personal_por_rol(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $prog = Programacion::latest('id')->firstOrFail();
        $ids = $prog->detalles->pluck('id')->all();

        $otroConductor = $this->crearPersonal($this->tipoConductor);
        $otroAyudante = $this->crearPersonal($this->tipoAyudante);

        // 1. Cambio masivo de Conductor
        $payloadConductor = [
            'ids' => $ids,
            'cambios' => [
                [
                    'tipo' => 'Personal',
                    'rol' => 'Conductor',
                    'nuevo_id' => $otroConductor->id,
                    'valor_nuevo' => "Conductor: {$otroConductor->nombre_completo}",
                    'motivo' => 'Permiso personal',
                    'descripcion' => 'Reemplazo masivo de conductor',
                ],
            ],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.validar-cambio'), $payloadConductor)
            ->assertOk()
            ->assertJsonPath('valido', true);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.guardar-cambios'), $payloadConductor)
            ->assertOk()
            ->assertJsonPath('success', true);

        foreach ($prog->detalles()->get() as $det) {
            $this->assertSame($otroConductor->id, $det->conductor_id);
            $this->assertSame('Reprogramado', $det->estado);
        }

        // 2. Cambio masivo de Ayudante
        $payloadAyudante = [
            'ids' => $ids,
            'cambios' => [
                [
                    'tipo' => 'Personal',
                    'rol' => 'Ayudante',
                    'nuevo_id' => $otroAyudante->id,
                    'valor_nuevo' => "Ayudante: {$otroAyudante->nombre_completo}",
                    'motivo' => 'Capacitación',
                    'descripcion' => 'Reemplazo masivo de ayudante',
                ],
            ],
        ];

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.validar-cambio'), $payloadAyudante)
            ->assertOk()
            ->assertJsonPath('valido', true);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.dias.masiva.guardar-cambios'), $payloadAyudante)
            ->assertOk()
            ->assertJsonPath('success', true);

        foreach ($prog->detalles()->get() as $det) {
            $this->assertContains($otroAyudante->id, $det->ayudantes->pluck('id')->all());
        }
    }

    public function test_get_detalle_lote_returns_full_breakdown(): void
    {
        $grupo = $this->crearGrupo();
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();
        $prog = Programacion::latest('id')->first();

        $res = $this->actingAs($this->usuario)
            ->getJson(route('programacion.detalle', $prog))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('programacion.codigo', $prog->codigo)
            ->assertJsonPath('programacion.estado', 'Programada');

        $this->assertCount(2, $res->json('programacion.detalles'));
        $this->assertSame(2, $res->json('programacion.conteo_estados.total'));
    }

    public function test_masiva_supports_custom_turno_zona_vehiculo_and_dias(): void
    {
        $grupo = $this->crearGrupo('Grupo Base');
        $otraZonaId = $this->crearZona();
        $otroVehiculo = Vehiculo::factory()->create(['placa' => 'ALT-999', 'estado' => 'Disponible', 'capacidad_personas' => 3]);

        $payload = [
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'grupos' => [$grupo->id],
            'tripulacion' => [
                $grupo->id => [
                    'turno' => 'Tarde',
                    'zona_id' => $otraZonaId,
                    'vehiculo_id' => $otroVehiculo->id,
                    'dias' => [3, 4],
                    'dias_enviados' => '1',
                    'conductor_id' => $grupo->conductor_id,
                    'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
                ],
            ],
        ];

        $resVal = $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.validar'), $payload)
            ->assertOk()
            ->assertJsonPath('valido', true)
            ->assertJsonPath('resultados.0.turno', 'Tarde')
            ->assertJsonPath('resultados.0.zona_id', $otraZonaId)
            ->assertJsonPath('resultados.0.vehiculo_id', $otroVehiculo->id)
            ->assertJsonPath('resultados.0.dias', [3, 4]);

        $this->actingAs($this->usuario)
            ->postJson(route('programacion.masiva.store'), $payload)
            ->assertOk();

        $prog = Programacion::latest('id')->first();
        $this->assertNotNull($prog);
        $this->assertSame('Tarde', $prog->turno);
        $this->assertSame($otraZonaId, $prog->zona_id);
        $this->assertSame($otroVehiculo->id, $prog->vehiculo_id);
        $this->assertSame([3, 4], $prog->dias);

        $detalles = $prog->detalles()->get();
        $this->assertCount(2, $detalles);
        foreach ($detalles as $det) {
            $this->assertSame('Tarde', $det->turno);
            $this->assertSame($otraZonaId, $det->zona_id);
            $this->assertSame($otroVehiculo->id, $det->vehiculo_id);
        }
    }

    public function test_export_excel_dias_returns_download_stream(): void
    {
        $grupo = $this->crearGrupo('Grupo Exportar');
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $response = $this->actingAs($this->usuario)
            ->get(route('programacion.dias.export-excel'));

        $response->assertOk();
        $this->assertTrue(
            str_contains((string) $response->headers->get('Content-Disposition'), 'attachment; filename=programacion_dias_')
        );

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $this->assertNotEmpty($content);
        $this->assertGreaterThan(1000, strlen($content));
    }

    public function test_export_excel_dias_filters_by_specific_ids(): void
    {
        $grupo = $this->crearGrupo('Grupo Exportar Filtrado');
        $this->actingAs($this->usuario)->postJson(route('programacion.store'), $this->datosDe($grupo))->assertOk();

        $primerDetalle = \App\Models\ProgramacionDetalle::first();
        $this->assertNotNull($primerDetalle);

        $response = $this->actingAs($this->usuario)
            ->get(route('programacion.dias.export-excel', ['ids' => $primerDetalle->id]));

        $response->assertOk();
        $this->assertTrue(
            str_contains((string) $response->headers->get('Content-Disposition'), 'attachment; filename=programacion_dias_')
        );
    }
}
