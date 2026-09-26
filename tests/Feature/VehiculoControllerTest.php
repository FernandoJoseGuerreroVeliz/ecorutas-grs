<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_conductor_accessor_returns_sin_asignar_when_null(): void
    {
        $user = User::factory()->create();

        Vehiculo::factory()->sinConductor()->create(['placa' => 'XYZ-999']);

        $response = $this->actingAs($user)->get(route('vehiculos.index'));

        $response->assertOk();
        $response->assertSee('Sin asignar');

        $vehiculo = $response->viewData('vehiculos')->first();
        $this->assertEquals('Sin asignar', $vehiculo->conductor);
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
}
