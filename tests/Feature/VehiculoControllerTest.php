<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\VehiculoImagen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehiculoControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_page(): void
    {
        $response = $this->get(route('vehiculos.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_vehicles_list_ordered_by_placa(): void
    {
        $user = User::factory()->create();

        Vehiculo::factory()->create(['placa' => 'CCC-789']);
        Vehiculo::factory()->create(['placa' => 'AAA-123']);
        Vehiculo::factory()->create(['placa' => 'BBB-456']);

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertViewIs('vehiculos.index');
        $vehiculosEnVista = $response->viewData('vehiculos');
        $this->assertEquals(
            ['AAA-123', 'BBB-456', 'CCC-789'],
            $vehiculosEnVista->pluck('placa')->toArray()
        );
    }

    public function test_displays_correct_vehicle_count_in_view(): void
    {
        $user = User::factory()->create();

        Vehiculo::factory()->count(4)->create();

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->count() === 4);
    }

    public function test_displays_empty_state_when_no_vehicles_exist(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->isEmpty());
        $response->assertSee('No hay vehículos registrados en este momento.');
    }

    public function test_user_can_create_vehicle_with_default_image(): void
    {
        $user = User::factory()->create();
        $modelo = Modelo::create(['nombre' => 'Volvo FMX 330', 'marca' => 'Volvo']);
        $color = Color::create(['nombre' => 'Verde Ecológico', 'hex' => '#16a34a']);

        $response = $this->actingAs($user)->post(route('vehiculos.store'), [
            'codigo' => 'V-100',
            'placa' => 'ABC-123',
            'modelo_id' => $modelo->id,
            'color_id' => $color->id,
            'tipo' => 'Compactador de Residuos 15m³',
            'anio' => 2023,
            'capacidad' => '15 m³',
            'estado' => 'Disponible',
        ]);

        $response->assertRedirect(route('vehiculos.index'));
        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'ABC-123',
            'modelo_id' => $modelo->id,
            'codigo' => 'V-100',
        ]);

        $vehiculo = Vehiculo::where('placa', 'ABC-123')->first();
        $this->assertCount(1, $vehiculo->imagenes);
        $this->assertStringContainsString('default-vehicle.jpg', $vehiculo->imagen_url);
    }

    public function test_user_can_create_vehicle_with_multiple_images(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file1 = UploadedFile::fake()->create('camion1.jpg', 50, 'image/jpeg');
        $file2 = UploadedFile::fake()->create('camion2.jpg', 50, 'image/jpeg');

        $response = $this->actingAs($user)->post(route('vehiculos.store'), [
            'placa' => 'UP-5555',
            'modelo' => 'Scania P280',
            'capacidad' => '12 m³',
            'estado' => 'Disponible',
            'imagenes' => [$file1, $file2],
        ]);

        $response->assertRedirect(route('vehiculos.index'));
        $vehiculo = Vehiculo::where('placa', 'UP-5555')->first();
        $this->assertCount(2, $vehiculo->imagenes);
        $this->assertTrue($vehiculo->imagenes->first()->es_principal);
        $ruta = $vehiculo->imagenes->first()->ruta;
        Storage::disk('public')->assertExists($ruta);
    }

    public function test_user_can_create_vehicle_with_multiple_images_and_specific_principal_identifier(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $file1 = UploadedFile::fake()->create('foto_lateral.jpg', 50, 'image/jpeg');
        $file2 = UploadedFile::fake()->create('foto_portada.jpg', 50, 'image/jpeg');
        $file3 = UploadedFile::fake()->create('foto_trasera.jpg', 50, 'image/jpeg');

        $response = $this->actingAs($user)->postJson(route('vehiculos.store'), [
            'placa' => 'PT-9999',
            'modelo' => 'Volvo FMX',
            'capacidad' => '15 m³',
            'estado' => 'Disponible',
            'imagenes' => [$file1, $file2, $file3],
            'principal_imagen_index' => 1,
            'principal_imagen_name' => 'foto_portada.jpg',
            'principal_imagen_identifier' => 'temp_custom_id_123',
        ]);

        $response->assertOk();
        $vehiculo = Vehiculo::where('placa', 'PT-9999')->first();
        $this->assertNotNull($vehiculo);
        $this->assertCount(3, $vehiculo->imagenes);

        $portada = $vehiculo->imagenes->firstWhere('es_principal', true);
        $this->assertNotNull($portada);
        // Debe haber exactamente 1 imagen principal
        $this->assertEquals(1, $vehiculo->imagenes->where('es_principal', true)->count());
        // Las otras 2 deben tener es_principal = false
        $this->assertEquals(2, $vehiculo->imagenes->where('es_principal', false)->count());
        // La imagenUrl del vehículo debe ser la de la portada
    }

    public function test_user_can_set_principal_image_and_delete_image(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create();

        $img1 = VehiculoImagen::create([
            'vehiculo_id' => $vehiculo->id,
            'ruta' => 'images/vehiculos/test1.jpg',
            'es_principal' => true,
        ]);
        $img2 = VehiculoImagen::create([
            'vehiculo_id' => $vehiculo->id,
            'ruta' => 'images/vehiculos/test2.jpg',
            'es_principal' => false,
        ]);

        // Cambiar principal
        $resPrincipal = $this->actingAs($user)->patchJson(route('vehiculos.imagenes.principal', [$vehiculo, $img2]));
        $resPrincipal->assertOk();
        $this->assertTrue($img2->fresh()->es_principal);
        $this->assertFalse($img1->fresh()->es_principal);

        // Eliminar imagen
        $resDelete = $this->actingAs($user)->deleteJson(route('vehiculos.imagenes.destroy', [$vehiculo, $img1]));
        $resDelete->assertOk();
        $this->assertDatabaseMissing('vehiculo_imagenes', ['id' => $img1->id]);
    }

    public function test_user_can_delete_default_image_without_automatic_revival(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create();

        $defaultImg = VehiculoImagen::create([
            'vehiculo_id' => $vehiculo->id,
            'ruta' => 'images/default-vehicle.jpg',
            'es_principal' => true,
            'orden' => 1,
        ]);

        $response = $this->actingAs($user)->deleteJson(route('vehiculos.imagenes.destroy', [$vehiculo, $defaultImg]));
        $response->assertOk();
        $this->assertDatabaseMissing('vehiculo_imagenes', ['id' => $defaultImg->id]);
        $this->assertEquals(0, $vehiculo->fresh()->imagenes()->count());
        $this->assertStringContainsString('default-vehicle.jpg', $vehiculo->fresh()->imagen_url);
    }

    public function test_user_can_view_vehicle_details_as_json(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create([
            'codigo' => 'V-050',
            'placa' => 'JSN-789',
            'modelo' => 'Hino 500',
        ]);

        $response = $this->actingAs($user)->getJson(route('vehiculos.show', $vehiculo));

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('vehiculo.placa', 'JSN-789');
    }

    public function test_browser_request_to_show_redirects_to_index_with_ver_parameter(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create([
            'codigo' => 'V-051',
            'placa' => 'JSN-790',
        ]);

        $response = $this->actingAs($user)->get(route('vehiculos.show', $vehiculo));

        $response->assertRedirect(route('vehiculos.index', ['ver' => $vehiculo->id]));
    }

    public function test_user_can_update_vehicle(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create([
            'placa' => 'OLD-111',
            'modelo' => 'Modelo Antiguo',
            'capacidad' => '10 m³',
            'estado' => 'Disponible',
        ]);

        $response = $this->actingAs($user)->put(route('vehiculos.update', $vehiculo), [
            'placa' => 'NEW-222',
            'modelo' => 'Modelo Actualizado',
            'capacidad' => '18 m³',
            'estado' => 'En recorrido',
        ]);

        $response->assertRedirect(route('vehiculos.index'));
        $this->assertDatabaseHas('vehiculos', [
            'id' => $vehiculo->id,
            'placa' => 'NEW-222',
            'modelo' => 'Modelo Actualizado',
            'estado' => 'En recorrido',
        ]);
    }

    public function test_user_can_delete_vehicle(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create(['placa' => 'DEL-999']);

        $response = $this->actingAs($user)->delete(route('vehiculos.destroy', $vehiculo));

        $response->assertRedirect(route('vehiculos.index'));
        $this->assertDatabaseMissing('vehiculos', ['id' => $vehiculo->id]);
    }

    public function test_user_can_change_vehicle_operational_status_via_ajax(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create([
            'placa' => 'STS-100',
            'estado' => 'Disponible',
        ]);

        $response = $this->actingAs($user)->patchJson(route('vehiculos.cambiarEstado', $vehiculo), [
            'estado' => 'Mantenimiento',
        ]);

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('estado', 'Mantenimiento');
        $this->assertDatabaseHas('vehiculos', [
            'id' => $vehiculo->id,
            'estado' => 'Mantenimiento',
        ]);
    }

    public function test_user_can_manage_modelos_and_colores_catalogos(): void
    {
        $user = User::factory()->create();

        // 1. Ver catálogo
        $resCatalog = $this->actingAs($user)->get(route('vehiculos.catalogos'));
        $resCatalog->assertOk();
        $resCatalog->assertViewIs('vehiculos.catalogos');

        // 2. Crear Marca
        $resMarca = $this->actingAs($user)->post(route('vehiculos.marcas.store'), [
            'nombre' => 'DAF Trucks',
            'pais' => 'Países Bajos',
            'descripcion' => 'Camiones de carga pesada',
        ]);
        $resMarca->assertRedirect(route('vehiculos.catalogos', ['tab' => 'marcas']));
        $this->assertDatabaseHas('marcas', ['nombre' => 'DAF Trucks']);
        $marca = Marca::where('nombre', 'DAF Trucks')->first();

        // 3. Crear Modelo vinculado a la Marca
        $resModelo = $this->actingAs($user)->post(route('vehiculos.modelos.store'), [
            'nombre' => 'DAF CF 340',
            'marca_id' => $marca->id,
            'descripcion' => 'Chasis compactador',
        ]);
        $resModelo->assertRedirect(route('vehiculos.catalogos', ['tab' => 'modelos']));
        $this->assertDatabaseHas('modelos', ['nombre' => 'DAF CF 340', 'marca_id' => $marca->id]);

        // 4. Intentar eliminar Marca con Modelo asociado (debe fallar)
        $resDeleteMarca = $this->actingAs($user)->deleteJson(route('vehiculos.marcas.destroy', $marca));
        $resDeleteMarca->assertStatus(422);

        // 5. Crear Color
        $resColor = $this->actingAs($user)->post(route('vehiculos.colores.store'), [
            'nombre' => 'Naranja Especial',
            'hex' => '#f97316',
        ]);
        $resColor->assertRedirect(route('vehiculos.catalogos', ['tab' => 'colores']));
        $this->assertDatabaseHas('colores', ['nombre' => 'Naranja Especial']);
    }

    public function test_placa_format_validation_accepts_valid_formats_and_rejects_invalid(): void
    {
        $user = User::factory()->create();

        // Formatos válidos: XXXXXX, XX-XXXX, XXX-XXX
        $validPlacas = ['ABC123', 'AB-4589', 'EAB-123'];
        foreach ($validPlacas as $idx => $placa) {
            $res = $this->actingAs($user)->post(route('vehiculos.store'), [
                'codigo' => 'V-VAL-'.$idx,
                'placa' => $placa,
                'capacidad' => '15 m³',
                'estado' => 'Disponible',
            ]);
            $res->assertSessionHasNoErrors();
            $this->assertDatabaseHas('vehiculos', ['placa' => $placa]);
        }

        // Formatos inválidos
        $invalidPlacas = ['123', 'ABC-12345', 'AB_1234', 'A-B-C', 'ABCD-12'];
        foreach ($invalidPlacas as $placa) {
            $res = $this->actingAs($user)->post(route('vehiculos.store'), [
                'placa' => $placa,
                'capacidad' => '15 m³',
                'estado' => 'Disponible',
            ]);
            $res->assertSessionHasErrors('placa');
        }
    }

    public function test_placa_and_codigo_must_be_unique_per_vehicle(): void
    {
        $user = User::factory()->create();
        Vehiculo::factory()->create([
            'codigo' => 'V-001',
            'placa' => 'ABC-123',
        ]);

        // Intento con placa duplicada
        $resDuplicatePlaca = $this->actingAs($user)->post(route('vehiculos.store'), [
            'codigo' => 'V-002',
            'placa' => 'ABC-123',
            'capacidad' => '10 m³',
            'estado' => 'Disponible',
        ]);
        $resDuplicatePlaca->assertSessionHasErrors('placa');

        // Intento con código duplicado
        $resDuplicateCodigo = $this->actingAs($user)->post(route('vehiculos.store'), [
            'codigo' => 'V-001',
            'placa' => 'XYZ-789',
            'capacidad' => '10 m³',
            'estado' => 'Disponible',
        ]);
        $resDuplicateCodigo->assertSessionHasErrors('codigo');
    }

    public function test_vehicle_year_must_be_less_than_or_equal_to_current_year(): void
    {
        $user = User::factory()->create();
        $currentYear = (int) date('Y');

        // Año futuro (inválido)
        $resFutureYear = $this->actingAs($user)->post(route('vehiculos.store'), [
            'placa' => 'ABC-123',
            'anio' => $currentYear + 1,
            'capacidad' => '15 m³',
            'estado' => 'Disponible',
        ]);
        $resFutureYear->assertSessionHasErrors('anio');

        // Año actual (válido)
        $resCurrentYear = $this->actingAs($user)->post(route('vehiculos.store'), [
            'placa' => 'ABC-123',
            'anio' => $currentYear,
            'capacidad' => '15 m³',
            'estado' => 'Disponible',
        ]);
        $resCurrentYear->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC-123', 'anio' => $currentYear]);
    }

    public function test_user_can_manage_brand_with_logo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $logoFile = UploadedFile::fake()->create('scania-logo.png', 50, 'image/png');

        // Crear Marca con Logo
        $resCreate = $this->actingAs($user)->post(route('vehiculos.marcas.store'), [
            'nombre' => 'Scania Test',
            'pais' => 'Suecia',
            'logo' => $logoFile,
        ]);
        $resCreate->assertRedirect(route('vehiculos.catalogos', ['tab' => 'marcas']));

        $marca = Marca::where('nombre', 'Scania Test')->first();
        $this->assertNotNull($marca);
        $this->assertNotNull($marca->logo);
        Storage::disk('public')->assertExists($marca->logo);

        // Actualizar Marca y eliminar Logo
        $resUpdate = $this->actingAs($user)->put(route('vehiculos.marcas.update', $marca), [
            'nombre' => 'Scania Updated',
            'eliminar_logo' => true,
        ]);
        $resUpdate->assertRedirect(route('vehiculos.catalogos', ['tab' => 'marcas']));
        $marca->refresh();
        $this->assertNull($marca->logo);
    }

    public function test_user_can_manage_tipo_vehiculo_catalog_and_integration(): void
    {
        $user = User::factory()->create();

        // 1. Crear Tipo de Vehículo
        $resStore = $this->actingAs($user)->post(route('vehiculos.tipos.store'), [
            'nombre' => 'Barredora Industrial',
            'descripcion' => 'Unidad de limpieza vial',
        ]);
        $resStore->assertRedirect(route('vehiculos.catalogos', ['tab' => 'tipos']));
        $this->assertDatabaseHas('tipos_vehiculo', ['nombre' => 'Barredora Industrial']);
        $tipo = TipoVehiculo::where('nombre', 'Barredora Industrial')->first();

        // 2. Crear vehículo asignando tipo_id
        $resVehiculo = $this->actingAs($user)->post(route('vehiculos.store'), [
            'placa' => 'BAR-001',
            'tipo_id' => $tipo->id,
            'capacidad' => '5 m³',
            'estado' => 'Disponible',
        ]);
        $resVehiculo->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'BAR-001',
            'tipo_id' => $tipo->id,
            'tipo' => 'Barredora Industrial',
        ]);

        // 3. Intentar eliminar Tipo con vehículo asociado (debe fallar)
        $resDeleteFail = $this->actingAs($user)->deleteJson(route('vehiculos.tipos.destroy', $tipo));
        $resDeleteFail->assertStatus(422);

        // 4. Eliminar vehículo y luego eliminar Tipo (debe permitirlo)
        $vehiculo = Vehiculo::where('placa', 'BAR-001')->first();
        $vehiculo->delete();

        $resDeleteOk = $this->actingAs($user)->delete(route('vehiculos.tipos.destroy', $tipo));
        $resDeleteOk->assertRedirect(route('vehiculos.catalogos', ['tab' => 'tipos']));
        $this->assertDatabaseMissing('tipos_vehiculo', ['id' => $tipo->id]);
    }

    public function test_datatables_endpoints_return_valid_json_structure(): void
    {
        $user = User::factory()->create();

        $routes = [
            route('vehiculos.data'),
            route('vehiculos.marcas.data'),
            route('vehiculos.modelos.data'),
            route('vehiculos.colores.data'),
            route('vehiculos.tipos.data'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($user)->getJson($url);
            $response->assertOk();
            $response->assertJsonStructure([
                'draw',
                'recordsTotal',
                'recordsFiltered',
                'data',
            ]);
        }

        $marca = Marca::create(['nombre' => 'Scania Test DT '.uniqid()]);
        $modelo = Modelo::create(['nombre' => 'P360 '.uniqid(), 'marca_id' => $marca->id]);

        $resModelos = $this->actingAs($user)->getJson(route('vehiculos.modelos.data'));
        $resModelos->assertOk();
        $this->assertGreaterThan(0, count($resModelos->json('data')));
    }

    public function test_vehicle_without_image_uses_storage_images_default_vehicle_jpg(): void
    {
        $user = User::factory()->create();
        $vehiculo = Vehiculo::factory()->create();

        $this->assertEquals(0, $vehiculo->imagenes()->count());
        $this->assertStringContainsString('storage/images/default-vehicle.jpg', $vehiculo->imagen_url);

        $response = $this->actingAs($user)->get(route('vehiculos.index'));
        $response->assertOk();
        $response->assertSee('storage/images/default-vehicle.jpg');

        $showResponse = $this->actingAs($user)->getJson(route('vehiculos.show', $vehiculo));
        $showResponse->assertOk();
        $this->assertStringContainsString('storage/images/default-vehicle.jpg', $showResponse->json('vehiculo.imagen_url'));

        $imgResponse = $this->get('/storage/images/default-vehicle.jpg');
        $imgResponse->assertOk();
    }

    public function test_index_pagina_el_listado_a_maximo_doce_vehiculos_por_pagina(): void
    {
        $user = User::factory()->create();
        Vehiculo::factory()->count(15)->create();

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertViewHas('vehiculos', function ($vehiculos) {
            return $vehiculos instanceof LengthAwarePaginator
                && $vehiculos->perPage() === 12
                && $vehiculos->count() === 12;
        });
    }

    public function test_index_pagina_dos_retorna_vehiculos_restantes_sin_duplicar_pagina_uno(): void
    {
        $user = User::factory()->create();
        Vehiculo::factory()->count(20)->create();

        $page1 = $this->actingAs($user)->get(route('vehiculos.index', ['page' => 1]));
        $page1->assertOk();
        $page1Ids = $page1->viewData('vehiculos')->pluck('id')->all();
        $this->assertCount(12, $page1Ids);

        $page2 = $this->actingAs($user)->get(route('vehiculos.index', ['page' => 2]));
        $page2->assertOk();
        $page2Ids = $page2->viewData('vehiculos')->pluck('id')->all();
        $this->assertCount(8, $page2Ids);

        $this->assertEmpty(
            array_intersect($page1Ids, $page2Ids),
            'Se encontraron vehículos duplicados entre la página 1 y la página 2.'
        );
    }

    public function test_index_total_registrados_coincide_con_el_total_del_paginador_sin_query_extra(): void
    {
        $user = User::factory()->create();
        Vehiculo::factory()->count(25)->create();

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertViewHas('totalRegistrados', 25);
        $response->assertViewHas('vehiculos', fn ($vehiculos) => $vehiculos->total() === 25);
    }

    public function test_cache_de_dropdown_de_modelos_se_invalida_al_crear_actualizar_y_eliminar(): void
    {
        $user = User::factory()->create();
        Cache::flush();

        $this->actingAs($user)->get(route('vehiculos.index'))->assertOk();
        $this->assertTrue(Cache::has('vehiculos.dropdown.modelos'));

        $modelo = Modelo::create(['nombre' => 'Yaris '.uniqid()]);
        $this->assertFalse(Cache::has('vehiculos.dropdown.modelos'), 'El cache no se invalidó al crear un Modelo.');

        $response = $this->actingAs($user)->get(route('vehiculos.index'));
        $this->assertTrue($response->viewData('modelos')->pluck('nombre')->contains($modelo->nombre));
        $this->assertTrue(Cache::has('vehiculos.dropdown.modelos'));

        $modelo->update(['nombre' => 'Yaris Cross '.uniqid()]);
        $this->assertFalse(Cache::has('vehiculos.dropdown.modelos'), 'El cache no se invalidó al actualizar un Modelo.');

        $this->actingAs($user)->get(route('vehiculos.index'))->assertOk();
        $modelo->delete();
        $this->assertFalse(Cache::has('vehiculos.dropdown.modelos'), 'El cache no se invalidó al eliminar un Modelo.');
    }

    public function test_cache_de_dropdown_de_colores_y_tipos_se_invalida_de_forma_independiente(): void
    {
        $user = User::factory()->create();
        Cache::flush();

        $color = Color::create(['nombre' => 'Blanco '.uniqid(), 'hex' => '#ffffff']);
        $tipo = TipoVehiculo::create(['nombre' => 'Camioneta '.uniqid()]);

        $this->actingAs($user)->get(route('vehiculos.index'))->assertOk();
        $this->assertTrue(Cache::has('vehiculos.dropdown.colores'));
        $this->assertTrue(Cache::has('vehiculos.dropdown.tipos'));

        $color->update(['nombre' => 'Blanco Perlado '.uniqid()]);
        $this->assertFalse(Cache::has('vehiculos.dropdown.colores'), 'Actualizar un Color debió invalidar solo su propio cache.');
        $this->assertTrue(Cache::has('vehiculos.dropdown.tipos'), 'Actualizar un Color no debió afectar el cache de TipoVehiculo.');

        $this->actingAs($user)->get(route('vehiculos.index'))->assertOk();
        $tipo->delete();
        $this->assertFalse(Cache::has('vehiculos.dropdown.tipos'), 'El cache no se invalidó al eliminar un TipoVehiculo.');
    }

    public function test_user_can_create_and_update_vehicle_with_all_capacity_fields(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('vehiculos.store'), [
            'codigo' => 'V-888',
            'placa' => 'ABC-999',
            'tipo' => 'Compactador de Residuos 15m³',
            'anio' => 2023,
            'capacidad' => '15 m³',
            'capacidad_carga_tn' => 9.5,
            'capacidad_combustible' => 60,
            'capacidad_compactacion' => 180,
            'capacidad_personas' => 3,
            'descripcion' => 'Unidad compactadora oficial con todas las capacidades.',
            'estado' => 'Disponible',
        ]);

        $response->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseHas('vehiculos', [
            'placa' => 'ABC-999',
            'capacidad_carga_tn' => 9.5,
            'capacidad_combustible' => 60,
            'capacidad_compactacion' => 180,
            'capacidad_personas' => 3,
            'descripcion' => 'Unidad compactadora oficial con todas las capacidades.',
        ]);

        $vehiculo = Vehiculo::where('placa', 'ABC-999')->first();

        $showResponse = $this->actingAs($user)->getJson(route('vehiculos.show', $vehiculo));
        $showResponse->assertOk();
        $showResponse->assertJsonPath('vehiculo.capacidad_carga_tn', 9.5);
        $showResponse->assertJsonPath('vehiculo.capacidad_combustible', 60);
        $showResponse->assertJsonPath('vehiculo.capacidad_compactacion', 180);
        $showResponse->assertJsonPath('vehiculo.capacidad_personas', 3);
        $showResponse->assertJsonPath('vehiculo.descripcion', 'Unidad compactadora oficial con todas las capacidades.');

        $updateResponse = $this->actingAs($user)->put(route('vehiculos.update', $vehiculo), [
            'placa' => 'ABC-999',
            'capacidad' => '18 m³',
            'capacidad_carga_tn' => 12.0,
            'capacidad_combustible' => 75,
            'capacidad_compactacion' => 190,
            'capacidad_personas' => 4,
            'descripcion' => 'Capacidades actualizadas.',
            'estado' => 'Disponible',
        ]);

        $updateResponse->assertRedirect(route('vehiculos.index'));

        $this->assertDatabaseHas('vehiculos', [
            'id' => $vehiculo->id,
            'capacidad_carga_tn' => 12.0,
            'capacidad_combustible' => 75,
            'capacidad_compactacion' => 190,
            'capacidad_personas' => 4,
            'descripcion' => 'Capacidades actualizadas.',
        ]);
    }
}
