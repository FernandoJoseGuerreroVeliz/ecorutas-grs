<?php

namespace Tests\Feature;

use App\Models\Contrato;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\TipoPersonal;
use App\Models\User;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VacacionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $usuario;

    private TipoPersonal $tipoConductor;

    private TipoPersonal $tipoAyudante;

    private Carbon $lunes;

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

        Schema::create('zonas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->nullable();
            $table->string('nombre');
            $table->string('estado')->default('Activa');
        });

        $this->tipoConductor = TipoPersonal::create(['nombre' => 'Conductor']);
        $this->tipoAyudante = TipoPersonal::create(['nombre' => 'Ayudante']);
        $this->usuario = User::factory()->create();
        $this->lunes = Carbon::now()->next(Carbon::MONDAY)->startOfDay();
    }

    private function crearPersonal(TipoPersonal $tipo): Personal
    {
        $personal = Personal::create([
            'dni' => (string) fake()->unique()->numerify('########'),
            'tipo_personal_id' => $tipo->id,
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'fecha_nacimiento' => '1990-01-01',
            'email' => fake()->unique()->safeEmail(),
            'estado' => 'Activo',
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

    public function test_aprobar_is_rejected_when_collaborator_is_scheduled_on_active_route(): void
    {
        $conductor = $this->crearPersonal($this->tipoConductor);
        $ayudante = $this->crearPersonal($this->tipoAyudante);
        $zonaId = DB::table('zonas')->insertGetId(['nombre' => 'Zona Test', 'estado' => 'Activa']);
        $vehiculo = Vehiculo::factory()->create(['estado' => 'Disponible']);

        $programacion = Programacion::create([
            'grupo_nombre' => 'Cuadrilla Test',
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(6)->format('Y-m-d'),
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'dias' => [1, 2, 3, 4, 5],
            'estado' => 'Programada',
        ]);
        $programacion->ayudantes()->attach($ayudante->id);

        // Crear solicitud de vacación pendiente para el conductor en esas fechas
        $vacacion = Vacacion::create([
            'personal_id' => $conductor->id,
            'fecha_solicitud' => now()->format('Y-m-d'),
            'fecha_inicio' => $this->lunes->format('Y-m-d'),
            'fecha_fin' => $this->lunes->copy()->addDays(4)->format('Y-m-d'),
            'dias_solicitados' => 5,
            'dias_restantes' => 30,
            'estado' => 'Pendiente',
        ]);

        // Intentar aprobar la vacación debe ser rechazado
        $res = $this->actingAs($this->usuario)
            ->patchJson(route('personal.vacaciones.aprobar', $vacacion))
            ->assertStatus(422)
            ->json();

        $this->assertFalse($res['success']);
        $this->assertStringContainsString('está asignado a la programación '.$programacion->codigo, $res['message']);
        $this->assertSame('Pendiente', $vacacion->fresh()->estado);
    }
}
