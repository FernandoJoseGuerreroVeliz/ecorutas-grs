<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModulesNavigationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string}>
     */
    public static function moduleRoutesProvider(): array
    {
        return [
            'vehiculos index' => ['/vehiculos'],
            'vehiculos catalogos' => ['/vehiculos/catalogos'],
            'personal index' => ['/personal'],
            'personal asistencias' => ['/personal/asistencias'],
            'zonas index' => ['/zonas-rutas'],
            'zonas rutas' => ['/zonas-rutas/rutas'],
            'programacion index' => ['/programacion'],
            'programacion turnos' => ['/programacion/turnos'],
            'programacion iniciar' => ['/programacion/iniciar-recorrido'],
            'programacion feriados' => ['/programacion/feriados'],
            'programacion grupos de personal' => ['/programacion/grupos-personal'],
            'reportes ciudadanos' => ['/reportes/ciudadanos'],
            'reportes trabajadores' => ['/reportes/trabajadores'],
        ];
    }

    #[DataProvider('moduleRoutesProvider')]
    public function test_authenticated_user_can_access_module_route(string $uri): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get($uri);

        $response->assertStatus(200);
    }

    #[DataProvider('moduleRoutesProvider')]
    public function test_guest_is_redirected_to_login_when_accessing_module_route(string $uri): void
    {
        $response = $this->get($uri);

        $response->assertRedirect('/login');
    }
}
