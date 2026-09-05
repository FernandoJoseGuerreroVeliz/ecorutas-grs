<?php

namespace Tests\Feature;

use Tests\TestCase;

class ThemeAndRoutesTest extends TestCase
{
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

    public function test_dashboard_renders_with_theme_toggle(): void
    {
        $response = $this->get('/dashboard');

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
