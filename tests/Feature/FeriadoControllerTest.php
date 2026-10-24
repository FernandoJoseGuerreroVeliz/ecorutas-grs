<?php

namespace Tests\Feature;

use App\Models\Feriado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FeriadoControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_guests_are_redirected_to_login_page(): void
    {
        $this->get(route('programacion.feriados.index'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_feriados_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('programacion.feriados.index'))
            ->assertOk()
            ->assertSee('Cargar Feriados')
            ->assertSee('Nuevo Feriado');
    }

    public function test_datatable_returns_records_and_summary_cards(): void
    {
        Feriado::factory()->create(['fecha' => '2030-01-01', 'descripcion' => 'Año Nuevo']);
        Feriado::factory()->inactivo()->create(['fecha' => '2030-05-01', 'descripcion' => 'Día del Trabajo']);

        $response = $this->actingAs(User::factory()->create())
            ->getJson(route('programacion.feriados.data', ['draw' => 1, 'start' => 0, 'length' => 10]));

        $response->assertOk()
            ->assertJsonPath('recordsTotal', 2)
            ->assertJsonPath('resumen.total', 2)
            ->assertJsonPath('resumen.activos', 1)
            ->assertJsonPath('resumen.inactivos', 1);
    }

    public function test_datatable_filters_by_estado_and_month(): void
    {
        Feriado::factory()->create(['fecha' => '2030-01-01']);
        Feriado::factory()->inactivo()->create(['fecha' => '2030-05-01']);

        $this->actingAs(User::factory()->create())
            ->getJson(route('programacion.feriados.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'estado' => 'Inactivo']))
            ->assertJsonPath('recordsFiltered', 1);

        $this->actingAs(User::factory()->create())
            ->getJson(route('programacion.feriados.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'mes' => 1]))
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_can_create_a_feriado(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.feriados.store'), [
                'fecha' => '2030-08-30',
                'descripcion' => 'Santa Rosa de Lima',
                'estado' => 'Activo',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('feriados', ['descripcion' => 'Santa Rosa de Lima', 'estado' => 'Activo']);
    }

    public function test_store_validates_required_fields_with_spanish_messages(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.feriados.store'), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['fecha', 'descripcion', 'estado'])
            ->assertJsonPath('errors.fecha.0', 'La fecha del feriado es obligatoria.')
            ->assertJsonPath('errors.descripcion.0', 'La descripción del feriado es obligatoria.');
    }

    public function test_store_rejects_duplicate_date(): void
    {
        Feriado::factory()->create(['fecha' => '2030-01-01']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.feriados.store'), [
                'fecha' => '2030-01-01',
                'descripcion' => 'Duplicado',
                'estado' => 'Activo',
            ])
            ->assertStatus(422)
            ->assertJsonPath('errors.fecha.0', 'Ya existe un feriado registrado en esa fecha.');
    }

    public function test_can_update_a_feriado_keeping_its_own_date(): void
    {
        $feriado = Feriado::factory()->create(['fecha' => '2030-01-01']);

        $this->actingAs(User::factory()->create())
            ->putJson(route('programacion.feriados.update', $feriado), [
                'fecha' => '2030-01-01',
                'descripcion' => 'Año Nuevo 2030',
                'estado' => 'Inactivo',
            ])
            ->assertOk();

        $this->assertDatabaseHas('feriados', ['id' => $feriado->id, 'descripcion' => 'Año Nuevo 2030', 'estado' => 'Inactivo']);
    }

    public function test_can_toggle_estado(): void
    {
        $feriado = Feriado::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patchJson(route('programacion.feriados.toggle', $feriado))
            ->assertOk()
            ->assertJsonPath('estado', 'Inactivo');
    }

    public function test_can_delete_a_feriado(): void
    {
        $feriado = Feriado::factory()->create();

        $this->actingAs(User::factory()->create())
            ->deleteJson(route('programacion.feriados.destroy', $feriado))
            ->assertOk();

        $this->assertModelMissing($feriado);
    }

    public function test_cargar_imports_current_year_holidays_without_duplicating_existing_ones(): void
    {
        $anio = now()->format('Y');
        Feriado::factory()->create(['fecha' => "{$anio}-01-01", 'descripcion' => 'Personalizado']);

        Http::fake([
            'date.nager.at/*' => Http::response([
                ['date' => "{$anio}-01-01", 'localName' => 'Año Nuevo'],
                ['date' => "{$anio}-05-01", 'localName' => 'Día del Trabajo'],
            ]),
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.feriados.cargar'))
            ->assertOk()
            ->assertJsonPath('nuevos', 1)
            ->assertJsonPath('existentes', 1);

        $this->assertDatabaseCount('feriados', 2);
        $this->assertDatabaseHas('feriados', ['fecha' => "{$anio}-01-01", 'descripcion' => 'Personalizado']);
    }

    public function test_cargar_reports_error_when_api_is_unavailable(): void
    {
        Http::fake(['date.nager.at/*' => Http::response([], 500)]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('programacion.feriados.cargar'))
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertDatabaseCount('feriados', 0);
    }
}
