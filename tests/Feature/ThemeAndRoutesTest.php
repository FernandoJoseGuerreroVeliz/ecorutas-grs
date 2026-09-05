<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemeAndRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Iniciar Sesión');
        $response->assertSee('localStorage.getItem(\'theme\')', false);
    }

    public function test_register_page_renders_successfully(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
        $response->assertSee('Crear Cuenta');
        $response->assertSee('localStorage.getItem(\'theme\')', false);
    }

    public function test_unauthenticated_user_cannot_access_dashboard_and_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_visiting_login_is_redirected_to_dashboard(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/dashboard');
    }

    public function test_dashboard_renders_with_theme_toggle_for_authenticated_user(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('themeToggleBtn');
        $response->assertSee('Sistema de Gestión de Recojo');
        $response->assertSee('SECTOR CHICLAYO CENTRO');
        $response->assertSee('Asistencias del Día');
        $response->assertSee('Juan José Pérez Ramos');
        $response->assertSee('Marcación Diaria');
        $response->assertSee('floatingHelpBtn');
        $response->assertSee('localStorage.getItem(\'theme\')', false);
    }
}
