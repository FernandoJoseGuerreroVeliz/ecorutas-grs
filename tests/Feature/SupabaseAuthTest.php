<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SupabaseAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_with_valid_supabase_credentials(): void
    {
        Http::fake([
            '*/auth/v1/token?grant_type=password' => Http::response([
                'access_token' => 'fake-access-token',
                'refresh_token' => 'fake-refresh-token',
                'user' => [
                    'id' => '550e8400-e29b-41d4-a716-446655440000',
                    'email' => 'operador@ecorutas.com',
                    'user_metadata' => [
                        'name' => 'Operador EcoRutas',
                    ],
                ],
            ], 200),
        ]);

        $response = $this->post('/login', [
            'email' => 'operador@ecorutas.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $user = Auth::user();
        $this->assertNotNull($user);
        $this->assertEquals('operador@ecorutas.com', $user->email);
        $this->assertEquals('550e8400-e29b-41d4-a716-446655440000', $user->supabase_id);
    }

    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        Http::fake([
            '*/auth/v1/token?grant_type=password' => Http::response([
                'error' => 'invalid_grant',
                'error_description' => 'Invalid login credentials',
            ], 400),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'wrong@ecorutas.com',
            'password' => 'wrongpass',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_register_through_supabase(): void
    {
        Http::fake([
            '*/auth/v1/admin/users' => Http::response([
                'id' => '123e4567-e89b-12d3-a456-426614174000',
                'email' => 'nuevo@ecorutas.com',
                'user_metadata' => ['name' => 'Nuevo Usuario'],
            ], 200),
            '*/auth/v1/token?grant_type=password' => Http::response([
                'access_token' => 'fake-access-token-new',
                'user' => [
                    'id' => '123e4567-e89b-12d3-a456-426614174000',
                    'email' => 'nuevo@ecorutas.com',
                    'user_metadata' => ['name' => 'Nuevo Usuario'],
                ],
            ], 200),
        ]);

        $response = $this->post('/register', [
            'name' => 'Nuevo Usuario',
            'email' => 'nuevo@ecorutas.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'nuevo@ecorutas.com',
            'supabase_id' => '123e4567-e89b-12d3-a456-426614174000',
        ]);
    }

    public function test_user_can_logout(): void
    {
        Http::fake([
            '*/auth/v1/logout' => Http::response([], 204),
        ]);

        $user = User::factory()->create([
            'supabase_id' => '123e4567-e89b-12d3-a456-426614174000',
        ]);

        $response = $this->actingAs($user)
            ->withSession(['supabase_access_token' => 'fake-token'])
            ->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
