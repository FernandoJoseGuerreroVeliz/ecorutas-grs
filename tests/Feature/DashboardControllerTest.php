<?php

namespace Tests\Feature;

use App\Models\Asistencia;
use App\Models\Motivo;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\ProgramacionDetalle;
use App\Models\TipoPersonal;
use App\Models\User;
use App\Models\Vehiculo;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private TipoPersonal $tipoConductor;
    private TipoPersonal $tipoAyudante;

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
                'database/migrations/2026_10_04_025644_create_asistencias_table.php',
                'database/migrations/2026_10_23_191000_create_vacaciones_table.php',
                'database/migrations/2026_10_24_102738_create_grupos_personal_table.php',
                'database/migrations/2026_10_24_122443_create_programaciones_table.php',
                'database/migrations/2026_10_25_150000_create_programacion_detalles_table.php',
                'database/migrations/2026_10_26_130000_create_turnos_table.php',
                'database/migrations/2026_10_29_020000_create_motivos_table.php',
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

        $this->user = User::factory()->create();
        $this->tipoConductor = TipoPersonal::create(['nombre' => 'Conductor']);
        $this->tipoAyudante = TipoPersonal::create(['nombre' => 'Ayudante']);

        Motivo::create(['nombre' => 'IMPREVISTOS', 'activo' => true]);
        Motivo::create(['nombre' => 'FALTA INJUSTIFICADA', 'activo' => true]);
    }

    private function crearPersonal(TipoPersonal $tipo, string $nombres, string $apellidos): Personal
    {
        $personal = Personal::create([
            'dni' => (string) fake()->unique()->numerify('########'),
            'tipo_personal_id' => $tipo->id,
            'nombres' => $nombres,
            'apellidos' => $apellidos,
            'fecha_nacimiento' => '1990-01-01',
            'email' => fake()->unique()->safeEmail(),
            'estado' => 'Activo',
            'password' => 'password',
            'direccion' => 'Chiclayo',
        ]);

        \App\Models\Contrato::create([
            'personal_id' => $personal->id,
            'tipo_contrato' => 'Permanente',
            'fecha_inicio' => '2020-01-01',
            'salario' => 2000,
            'activo' => true,
        ]);

        return $personal;
    }

    private function crearVehiculo(string $placa): Vehiculo
    {
        return Vehiculo::create([
            'placa' => $placa,
            'marca' => 'Volvo',
            'modelo' => 'Compactor',
            'capacidad' => 10.5,
            'estado' => 'Operativo',
        ]);
    }

    private function crearZona(string $nombre): int
    {
        $data = ['nombre' => $nombre, 'estado' => 'Activa'];

        if (Schema::hasColumn('zonas', 'distrito_id')) {
            $distId = DB::table('distritos')->value('id');
            if (! $distId) {
                $depId = DB::table('departamentos')->insertGetId(['codigo' => '14', 'nombre' => 'Lambayeque']);
                $provId = DB::table('provincias')->insertGetId(['departamento_id' => $depId, 'codigo' => '1401', 'nombre' => 'Chiclayo']);
                $distId = DB::table('distritos')->insertGetId(['provincia_id' => $provId, 'codigo' => '140101', 'nombre' => 'Chiclayo']);
            }
            $data['distrito_id'] = $distId;
        }

        return DB::table('zonas')->insertGetId($data);
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Dashboard General');
        $response->assertSee('Total Programaciones');
        $response->assertSee('Programaciones Completas');
        $response->assertSee('Programaciones Incompletas');
        $response->assertSee('Personal Faltante');
        $response->assertSee('cardMetric_todos');
        $response->assertSee('cardMetric_completas');
        $response->assertSee('cardMetric_incompletas');
        $response->assertSee('cardMetric_faltantes');
        $response->assertSee('activeFilterBar');
    }

    public function test_dashboard_renders_cards_and_calculates_attendance(): void
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $zonaId = $this->crearZona('Zona Sur');
        $vehiculo = $this->crearVehiculo('CLO-008');

        $conductor = $this->crearPersonal($this->tipoConductor, 'Juan', 'Perez');
        $ayudante = $this->crearPersonal($this->tipoAyudante, 'Carlos', 'Gomez');

        $programacion = Programacion::create([
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
            'grupo_nombre' => 'GRUPO B',
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'dias' => [1, 2, 3, 4, 5],
            'estado' => 'Programada',
        ]);

        $detalle = ProgramacionDetalle::create([
            'programacion_id' => $programacion->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'estado' => 'Programado',
        ]);

        $detalle->ayudantes()->attach($ayudante->id);

        // Sin asistencias registradas => Incompleto: 0 presentes, 2 faltantes
        $response = $this->actingAs($this->user)->getJson(route('dashboard', ['fecha' => $hoy, 'turno' => 'Todos']));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'stats' => [
                'total' => 1,
                'completas' => 0,
                'incompletas' => 1,
                'faltantes' => 2,
            ],
        ]);

        // Registrar asistencia de conductor y ayudante
        Asistencia::create([
            'personal_id' => $conductor->id,
            'fecha' => $hoy,
            'hora' => '08:00:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        Asistencia::create([
            'personal_id' => $ayudante->id,
            'fecha' => $hoy,
            'hora' => '08:05:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        // Ahora ambos están presentes => Completo: 2 presentes, 0 faltantes
        $responseCompleto = $this->actingAs($this->user)->getJson(route('dashboard', ['fecha' => $hoy, 'turno' => 'Todos']));

        $responseCompleto->assertStatus(200);
        $responseCompleto->assertJson([
            'success' => true,
            'stats' => [
                'total' => 1,
                'completas' => 1,
                'incompletas' => 0,
                'faltantes' => 0,
            ],
        ]);
    }

    public function test_dashboard_get_detalle_returns_crew_and_disponibles(): void
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $zonaId = $this->crearZona('Zona Norte');
        $vehiculo = $this->crearVehiculo('CLO-004');
        $conductor = $this->crearPersonal($this->tipoConductor, 'Luis', 'Soto');

        // Conductor disponible adicional que SI marco asistencia y NO esta en otra programacion
        $conductorDisponible = $this->crearPersonal($this->tipoConductor, 'Mario', 'Bross');
        Asistencia::create([
            'personal_id' => $conductorDisponible->id,
            'fecha' => $hoy,
            'hora' => '07:45:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        // Conductor que NO marco asistencia (no debe aparecer)
        $conductorSinAsistencia = $this->crearPersonal($this->tipoConductor, 'Luigi', 'Bross');

        // Conductor que marco asistencia pero YA esta en otra programacion del mismo turno (no debe aparecer)
        $conductorOcupado = $this->crearPersonal($this->tipoConductor, 'Bowser', 'Koopa');
        Asistencia::create([
            'personal_id' => $conductorOcupado->id,
            'fecha' => $hoy,
            'hora' => '07:50:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        $programacion = Programacion::create([
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
            'grupo_nombre' => 'GRUPO A',
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'dias' => [1, 2, 3],
            'estado' => 'Programada',
        ]);

        ProgramacionDetalle::create([
            'programacion_id' => $programacion->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorOcupado->id,
            'estado' => 'Programado',
        ]);

        $detalle = ProgramacionDetalle::create([
            'programacion_id' => $programacion->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductor->id,
            'estado' => 'Programado',
        ]);

        $response = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalle));

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'detalle_id' => $detalle->id,
                'zona_nombre' => 'Zona Norte',
                'conductor' => [
                    'id' => $conductor->id,
                    'rol' => 'Conductor',
                    'presente' => false,
                ],
            ],
        ]);

        $disponiblesIds = array_column($response->json('data.disponibles_conductores'), 'id');
        $this->assertContains($conductorDisponible->id, $disponiblesIds);
        $this->assertNotContains($conductorSinAsistencia->id, $disponiblesIds);
        $this->assertNotContains($conductorOcupado->id, $disponiblesIds);
    }

    public function test_dashboard_cambiar_personal_replaces_conductor_and_logs_audit(): void
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $zonaId = $this->crearZona('Zona Este');
        $vehiculo = $this->crearVehiculo('CLO-010');
        $conductorActual = $this->crearPersonal($this->tipoConductor, 'Pedro', 'Picapiedra');
        $nuevoConductor = $this->crearPersonal($this->tipoConductor, 'Pablo', 'Marmol');

        Asistencia::create([
            'personal_id' => $nuevoConductor->id,
            'fecha' => $hoy,
            'hora' => '07:30:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        $programacion = Programacion::create([
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
            'grupo_nombre' => 'GRUPO C',
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorActual->id,
            'dias' => [1],
            'estado' => 'Programada',
        ]);

        $detalle = ProgramacionDetalle::create([
            'programacion_id' => $programacion->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorActual->id,
            'estado' => 'Programado',
        ]);

        $response = $this->actingAs($this->user)->postJson(route('dashboard.cambiar-personal', $detalle), [
            'id_anterior' => $conductorActual->id,
            'id_nuevo' => $nuevoConductor->id,
            'rol' => 'Conductor',
            'motivo' => 'FALTA INJUSTIFICADA',
            'descripcion' => 'Reemplazo de emergencia en turno mañana',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => "Personal {$nuevoConductor->nombre_completo} asignado correctamente en reemplazo.",
        ]);

        $this->assertEquals($nuevoConductor->id, $detalle->fresh()->conductor_id);
        $this->assertEquals('Reprogramado', $detalle->fresh()->estado);

        $this->assertDatabaseHas('programacion_detalle_cambios', [
            'programacion_detalle_id' => $detalle->id,
            'tipo' => 'Personal',
            'origen' => 'dashboard',
            'valor_nuevo' => $nuevoConductor->nombre_completo,
        ]);
    }

    public function test_dashboard_cambiar_personal_fails_if_no_attendance_or_already_scheduled(): void
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $zonaId = $this->crearZona('Zona Centro');
        $vehiculo = $this->crearVehiculo('CLO-020');
        $conductorActual = $this->crearPersonal($this->tipoConductor, 'Homero', 'Simpson');
        $conductorSinAsistencia = $this->crearPersonal($this->tipoConductor, 'Barney', 'Gomez');

        $progCentro = Programacion::create([
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
            'grupo_nombre' => 'GRUPO CENTRO',
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorActual->id,
            'dias' => [1],
            'estado' => 'Programada',
        ]);

        $detalle = ProgramacionDetalle::create([
            'programacion_id' => $progCentro->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorActual->id,
            'estado' => 'Programado',
        ]);

        // 1. Falla por no haber marcado asistencia
        $resNoAsistencia = $this->actingAs($this->user)->postJson(route('dashboard.cambiar-personal', $detalle), [
            'id_anterior' => $conductorActual->id,
            'id_nuevo' => $conductorSinAsistencia->id,
            'rol' => 'Conductor',
            'motivo' => 'IMPREVISTOS',
        ]);

        $resNoAsistencia->assertStatus(422);
        $resNoAsistencia->assertJson([
            'success' => false,
            'message' => "El colaborador {$conductorSinAsistencia->nombre_completo} no ha marcado su asistencia para la fecha y turno seleccionados.",
        ]);

        // 2. Falla por estar programado en otra zona
        $conductorOcupado = $this->crearPersonal($this->tipoConductor, 'Ned', 'Flanders');
        Asistencia::create([
            'personal_id' => $conductorOcupado->id,
            'fecha' => $hoy,
            'hora' => '07:00:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        ProgramacionDetalle::create([
            'programacion_id' => $progCentro->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorOcupado->id,
            'estado' => 'Programado',
        ]);

        $resOcupado = $this->actingAs($this->user)->postJson(route('dashboard.cambiar-personal', $detalle), [
            'id_anterior' => $conductorActual->id,
            'id_nuevo' => $conductorOcupado->id,
            'rol' => 'Conductor',
            'motivo' => 'IMPREVISTOS',
        ]);

        $resOcupado->assertStatus(422);
        $resOcupado->assertJson([
            'success' => false,
            'message' => "El colaborador {$conductorOcupado->nombre_completo} ya se encuentra programado en este turno para otra zona.",
        ]);
    }

    public function test_dashboard_metric_cards_act_as_filters_in_view(): void
    {
        $response = $this->actingAs($this->user)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertSee('handleMetricCardClick(\'todos\')', false);
        $response->assertSee('handleMetricCardClick(\'completas\')', false);
        $response->assertSee('handleMetricCardClick(\'incompletas\')', false);
        $response->assertSee('handleMetricCardClick(\'faltantes\')', false);
        $response->assertSee('dash-active-filter-bar');
        $response->assertSee('btn-clear-metric-filter');
    }

    public function test_dashboard_evaluates_attendance_strictly_by_shift_without_cross_contamination(): void
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $zonaId = $this->crearZona('Zona Oeste');
        $vehiculo = $this->crearVehiculo('CLO-099');

        $conductorA = $this->crearPersonal($this->tipoConductor, 'Victor', 'Castro');
        $conductorB = $this->crearPersonal($this->tipoConductor, 'Jorge', 'Vega');

        $prog = Programacion::create([
            'fecha_inicio' => $hoy,
            'fecha_fin' => $hoy,
            'grupo_nombre' => 'GRUPO OESTE',
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorA->id,
            'dias' => [1],
            'estado' => 'Programada',
        ]);

        // Caso 1: Conductor A tiene turno Mañana y Tarde. Marca en la Tarde pero NO en la Mañana.
        $detalleMananaA = ProgramacionDetalle::create([
            'programacion_id' => $prog->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorA->id,
            'estado' => 'Programado',
        ]);

        $detalleTardeA = ProgramacionDetalle::create([
            'programacion_id' => $prog->id,
            'fecha' => $hoy,
            'turno' => 'Tarde',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorA->id,
            'estado' => 'Programado',
        ]);

        Asistencia::create([
            'personal_id' => $conductorA->id,
            'fecha' => $hoy,
            'hora' => '14:05:00',
            'turno' => 'Tarde',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        // En turno Mañana debe figurar Faltante (presente = false)
        $resMananaA = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleMananaA));
        $resMananaA->assertStatus(200);
        $this->assertFalse($resMananaA->json('data.conductor.presente'));
        $this->assertFalse($resMananaA->json('data.es_completo'));

        // En turno Tarde debe figurar Presente (presente = true)
        $resTardeA = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleTardeA));
        $resTardeA->assertStatus(200);
        $this->assertTrue($resTardeA->json('data.conductor.presente'));
        $this->assertTrue($resTardeA->json('data.es_completo'));

        // Caso 2: Conductor B tiene turno Mañana y Noche. Marca en la Mañana pero aún NO en la Noche.
        $detalleMananaB = ProgramacionDetalle::create([
            'programacion_id' => $prog->id,
            'fecha' => $hoy,
            'turno' => 'Mañana',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorB->id,
            'estado' => 'Programado',
        ]);

        $detalleNocheB = ProgramacionDetalle::create([
            'programacion_id' => $prog->id,
            'fecha' => $hoy,
            'turno' => 'Noche',
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculo->id,
            'conductor_id' => $conductorB->id,
            'estado' => 'Programado',
        ]);

        Asistencia::create([
            'personal_id' => $conductorB->id,
            'fecha' => $hoy,
            'hora' => '06:10:00',
            'turno' => 'Mañana',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        // En turno Mañana debe figurar Presente
        $resMananaB = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleMananaB));
        $resMananaB->assertStatus(200);
        $this->assertTrue($resMananaB->json('data.conductor.presente'));

        // En tarjeta de Noche debe figurar Faltante (no ha llegado al turno Noche)
        $resNocheB = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleNocheB));
        $resNocheB->assertStatus(200);
        $this->assertFalse($resNocheB->json('data.conductor.presente'));
        $this->assertFalse($resNocheB->json('data.es_completo'));

        // Si en la Noche primero marca una Salida arrastrada de la mañana, aún no cuenta como Presente en Noche
        Asistencia::create([
            'personal_id' => $conductorB->id,
            'fecha' => $hoy,
            'hora' => '22:01:00',
            'turno' => 'Noche',
            'tipo' => 'Salida',
            'estado' => 'Presente',
        ]);

        $resNocheSoloSalida = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleNocheB));
        $resNocheSoloSalida->assertStatus(200);
        $this->assertFalse($resNocheSoloSalida->json('data.conductor.presente'));

        // Recién al marcar su Entrada en Noche cuenta como Presente en Noche
        Asistencia::create([
            'personal_id' => $conductorB->id,
            'fecha' => $hoy,
            'hora' => '22:02:00',
            'turno' => 'Noche',
            'tipo' => 'Entrada',
            'estado' => 'Presente',
        ]);

        $resNocheConEntrada = $this->actingAs($this->user)->getJson(route('dashboard.detalle', $detalleNocheB));
        $resNocheConEntrada->assertStatus(200);
        $this->assertTrue($resNocheConEntrada->json('data.conductor.presente'));
    }
}
