<?php

namespace Tests\Feature;

use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\TipoPersonal;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GrupoPersonalControllerTest extends TestCase
{
    use RefreshDatabase;

    private TipoPersonal $tipoConductor;

    private TipoPersonal $tipoAyudante;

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
                'database/migrations/2026_10_24_101842_create_feriados_table.php',
                'database/migrations/2026_10_24_102738_create_grupos_personal_table.php',
                'database/migrations/2026_10_23_191000_create_vacaciones_table.php',
                'database/migrations/2026_10_24_122443_create_programaciones_table.php',
            ],
            '--seed' => $this->shouldSeed(),
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Versión mínima de "zonas" (la real usa PostGIS) para poder relacionarla con los grupos.
        Schema::create('zonas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->nullable();
            $table->string('nombre');
            $table->string('estado')->default('Activa');
        });

        $this->tipoConductor = TipoPersonal::create(['nombre' => 'Conductor']);
        $this->tipoAyudante = TipoPersonal::create(['nombre' => 'Ayudante']);
    }

    private function crearZona(string $estado = 'Activa'): int
    {
        return DB::table('zonas')->insertGetId(['nombre' => 'Zona '.fake()->unique()->word(), 'estado' => $estado]);
    }

    private function crearPersonal(TipoPersonal $tipo, string $estado = 'Activo'): Personal
    {
        return Personal::create([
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
    }

    /**
     * @return array<string, mixed>
     */
    private function datosValidos(): array
    {
        return [
            'nombre' => 'Cuadrilla Centro',
            'turno' => 'Mañana',
            'zona_id' => $this->crearZona(),
            'vehiculo_id' => Vehiculo::factory()->create(['estado' => 'Disponible'])->id,
            'dias' => [1, 3, 5],
            'conductor_id' => $this->crearPersonal($this->tipoConductor)->id,
            'ayudantes' => [
                $this->crearPersonal($this->tipoAyudante)->id,
                $this->crearPersonal($this->tipoAyudante)->id,
            ],
        ];
    }

    private function crearGrupo(string $nombre = 'Grupo Base', string $turno = 'Tarde'): GrupoPersonal
    {
        $grupo = GrupoPersonal::factory()->create([
            'nombre' => $nombre,
            'turno' => $turno,
            'zona_id' => $this->crearZona(),
            'vehiculo_id' => Vehiculo::factory()->create(['estado' => 'Disponible'])->id,
            'conductor_id' => $this->crearPersonal($this->tipoConductor)->id,
        ]);
        $grupo->ayudantes()->attach($this->crearPersonal($this->tipoAyudante)->id);

        return $grupo;
    }

    public function test_guests_are_redirected_to_login_page(): void
    {
        $this->get(route('programacion.grupos.index'))->assertRedirect(route('login'));
    }

    public function test_page_only_lists_available_options_in_the_form(): void
    {
        $conductorActivo = $this->crearPersonal($this->tipoConductor);
        $conductorInactivo = $this->crearPersonal($this->tipoConductor, 'Inactivo');
        $ayudante = $this->crearPersonal($this->tipoAyudante);
        $vehiculoLibre = Vehiculo::factory()->create(['estado' => 'Disponible', 'placa' => 'LIB-001']);
        $vehiculoEnRuta = Vehiculo::factory()->create(['estado' => 'En recorrido', 'placa' => 'RUT-002']);

        $this->actingAs(User::factory()->create())
            ->get(route('programacion.grupos.index'))
            ->assertOk()
            ->assertSee('Nuevo Grupo de Personal')
            ->assertSee($conductorActivo->dni)
            ->assertDontSee($conductorInactivo->dni)
            ->assertSee($ayudante->dni)
            ->assertSee('LIB-001')
            ->assertDontSee('RUT-002');
    }

    public function test_datatable_lists_groups_and_filters_by_turno(): void
    {
        $this->crearGrupo('Grupo Mañana', 'Mañana');
        $this->crearGrupo('Grupo Tarde', 'Tarde');
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->getJson(route('programacion.grupos.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 2);

        $this->actingAs($usuario)
            ->getJson(route('programacion.grupos.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'turno' => 'Tarde']))
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_can_create_a_group_with_helpers(): void
    {
        $datos = $this->datosValidos();

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), $datos)
            ->assertOk()
            ->assertJsonPath('success', true);

        $grupo = GrupoPersonal::firstWhere('nombre', 'Cuadrilla Centro');
        $this->assertSame([1, 3, 5], $grupo->dias);
        $this->assertCount(2, $grupo->ayudantes);
        $this->assertSame($datos['conductor_id'], $grupo->conductor_id);
    }

    public function test_store_validates_required_fields_with_spanish_messages(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nombre', 'turno', 'zona_id', 'vehiculo_id', 'dias', 'conductor_id', 'ayudantes'])
            ->assertJsonPath('errors.nombre.0', 'El nombre del grupo es obligatorio.')
            ->assertJsonPath('errors.dias.0', 'Debe seleccionar al menos un día de la semana.')
            ->assertJsonPath('errors.ayudantes.0', 'Debe seleccionar al menos un ayudante.');
    }

    public function test_store_rejects_duplicated_name(): void
    {
        $this->crearGrupo('Grupo Base');

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), [...$this->datosValidos(), 'nombre' => 'Grupo Base'])
            ->assertStatus(422)
            ->assertJsonPath('errors.nombre.0', 'Ya existe un grupo de personal con ese nombre.');
    }

    public function test_store_rejects_staff_of_the_wrong_type_or_inactive(): void
    {
        $datos = $this->datosValidos();
        $datos['conductor_id'] = $this->crearPersonal($this->tipoAyudante)->id;
        $datos['ayudantes'] = [$this->crearPersonal($this->tipoAyudante, 'Inactivo')->id];

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['conductor_id', 'ayudantes.0']);
    }

    public function test_store_rejects_unavailable_zone_and_vehicle(): void
    {
        $datos = $this->datosValidos();
        $datos['zona_id'] = $this->crearZona('Inactiva');
        $datos['vehiculo_id'] = Vehiculo::factory()->create(['estado' => 'Mantenimiento'])->id;

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), $datos)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['zona_id', 'vehiculo_id']);
    }

    public function test_store_rejects_vehicle_driver_and_helpers_already_used_in_same_turno_and_days(): void
    {
        $existente = $this->crearGrupo('Grupo Existente', 'Mañana');

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.grupos.store'), [
                'nombre' => 'Grupo Duplicado',
                'turno' => 'Mañana',
                'zona_id' => $this->crearZona(),
                'vehiculo_id' => $existente->vehiculo_id,
                'dias' => [1, 2],
                'conductor_id' => $existente->conductor_id,
                'ayudantes' => $existente->ayudantes->pluck('id')->all(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['vehiculo_id', 'conductor_id', 'ayudantes'])
            ->assertJsonPath('errors.vehiculo_id.0', 'El vehículo ya está asignado al grupo "Grupo Existente" en el turno Mañana (Lunes).');
    }

    public function test_store_allows_same_resources_in_another_turno_or_on_different_days(): void
    {
        $existente = $this->crearGrupo('Grupo Existente', 'Mañana');
        $usuario = User::factory()->create();

        $mismoRecurso = [
            'zona_id' => $this->crearZona(),
            'vehiculo_id' => $existente->vehiculo_id,
            'conductor_id' => $existente->conductor_id,
            'ayudantes' => $existente->ayudantes->pluck('id')->all(),
        ];

        $this->actingAs($usuario)
            ->postJson(route('programacion.grupos.store'), [...$mismoRecurso, 'nombre' => 'Otro Turno', 'turno' => 'Noche', 'dias' => [1, 3, 5]])
            ->assertOk();

        $this->actingAs($usuario)
            ->postJson(route('programacion.grupos.store'), [...$mismoRecurso, 'nombre' => 'Otros Días', 'turno' => 'Mañana', 'dias' => [2, 4, 6]])
            ->assertOk();
    }

    public function test_update_does_not_conflict_with_itself(): void
    {
        $grupo = $this->crearGrupo('Grupo Base', 'Mañana');

        $this->actingAs(User::factory()->create())
            ->putJson(route('programacion.grupos.update', $grupo), [
                'nombre' => 'Grupo Base',
                'turno' => 'Mañana',
                'zona_id' => $grupo->zona_id,
                'vehiculo_id' => $grupo->vehiculo_id,
                'dias' => [1, 3, 5],
                'conductor_id' => $grupo->conductor_id,
                'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
            ])
            ->assertOk();
    }

    public function test_can_update_a_group_keeping_its_current_vehicle_even_if_no_longer_available(): void
    {
        $grupo = $this->crearGrupo();
        $grupo->vehiculo->update(['estado' => 'En recorrido']);

        $this->actingAs(User::factory()->create())
            ->putJson(route('programacion.grupos.update', $grupo), [
                'nombre' => 'Grupo Renombrado',
                'turno' => 'Noche',
                'zona_id' => $grupo->zona_id,
                'vehiculo_id' => $grupo->vehiculo_id,
                'dias' => [2, 4],
                'conductor_id' => $grupo->conductor_id,
                'ayudantes' => $grupo->ayudantes->pluck('id')->all(),
            ])
            ->assertOk();

        $this->assertDatabaseHas('grupos_personal', ['id' => $grupo->id, 'nombre' => 'Grupo Renombrado', 'turno' => 'Noche']);
        $this->assertSame([2, 4], $grupo->fresh()->dias);
    }

    public function test_can_delete_a_group(): void
    {
        $grupo = $this->crearGrupo();

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('programacion.grupos.destroy', $grupo))
            ->assertOk();

        $this->assertModelMissing($grupo);
        $this->assertDatabaseCount('grupo_personal_ayudante', 0);
    }
}
