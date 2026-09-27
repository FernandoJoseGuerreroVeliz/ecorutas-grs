<?php

namespace Tests\Feature;

use App\Models\Color;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\User;
use App\Models\Vehiculo;
use App\Models\VehiculoImagen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
        $file1 = UploadedFile::fake()->image('camion1.jpg', 600, 400);
        $file2 = UploadedFile::fake()->image('camion2.jpg', 600, 400);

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
        Storage::disk('public')->assertExists($vehiculo->imagenes->first()->ruta);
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
        $resMarca->assertRedirect(route('vehiculos.catalogos'));
        $this->assertDatabaseHas('marcas', ['nombre' => 'DAF Trucks']);
        $marca = Marca::where('nombre', 'DAF Trucks')->first();

        // 3. Crear Modelo vinculado a la Marca
        $resModelo = $this->actingAs($user)->post(route('vehiculos.modelos.store'), [
            'nombre' => 'DAF CF 340',
            'marca_id' => $marca->id,
            'descripcion' => 'Chasis compactador',
        ]);
        $resModelo->assertRedirect(route('vehiculos.catalogos'));
        $this->assertDatabaseHas('modelos', ['nombre' => 'DAF CF 340', 'marca_id' => $marca->id]);

        // 4. Intentar eliminar Marca con Modelo asociado (debe fallar)
        $resDeleteMarca = $this->actingAs($user)->deleteJson(route('vehiculos.marcas.destroy', $marca));
        $resDeleteMarca->assertStatus(422);

        // 5. Crear Color
        $resColor = $this->actingAs($user)->post(route('vehiculos.colores.store'), [
            'nombre' => 'Naranja Especial',
            'hex' => '#f97316',
        ]);
        $resColor->assertRedirect(route('vehiculos.catalogos'));
        $this->assertDatabaseHas('colores', ['nombre' => 'Naranja Especial']);
    }
}
