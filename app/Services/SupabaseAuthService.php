<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SupabaseAuthService
{
    protected string $url;

    protected string $anonKey;

    protected ?string $serviceRoleKey;

    public function __construct()
    {
        $this->url = rtrim((string) config('services.supabase.url'), '/');
        $this->anonKey = (string) config('services.supabase.anon_key');
        $this->serviceRoleKey = config('services.supabase.service_role_key') ?: null;
    }

    /**
     * Authenticate an existing user with email and password in Supabase.
     *
     * @return array{success: bool, user?: array<string, mixed>, access_token?: string, refresh_token?: string, error?: string}
     */
    public function login(string $email, string $password): array
    {
        try {
            $response = Http::baseUrl($this->url)
                ->withHeaders([
                    'apikey' => $this->anonKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('/auth/v1/token?grant_type=password', [
                    'email' => $email,
                    'password' => $password,
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => true,
                    'user' => $data['user'] ?? [],
                    'access_token' => $data['access_token'] ?? '',
                    'refresh_token' => $data['refresh_token'] ?? '',
                ];
            }

            return [
                'success' => false,
                'error' => $this->parseErrorMessage($response, 'Credenciales incorrectas o usuario no registrado en Supabase.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Error en Supabase login: '.$e->getMessage());

            return [
                'success' => false,
                'error' => 'No se pudo conectar con el servicio de autenticación de Supabase.',
            ];
        }
    }

    /**
     * Register a new user in Supabase.
     * Uses service_role_key when available to auto-confirm user, otherwise falls back to public signup.
     *
     * @return array{success: bool, user?: array<string, mixed>, access_token?: string, refresh_token?: string, error?: string}
     */
    public function register(string $email, string $password, string $name = ''): array
    {
        try {
            if ($this->serviceRoleKey) {
                $response = Http::baseUrl($this->url)
                    ->withHeaders([
                        'apikey' => $this->serviceRoleKey,
                        'Authorization' => 'Bearer '.$this->serviceRoleKey,
                        'Content-Type' => 'application/json',
                    ])
                    ->post('/auth/v1/admin/users', [
                        'email' => $email,
                        'password' => $password,
                        'email_confirm' => true,
                        'user_metadata' => [
                            'name' => $name,
                        ],
                    ]);

                if ($response->successful()) {
                    $userData = $response->json();

                    // Perform immediate login to obtain access token
                    $loginResult = $this->login($email, $password);
                    if ($loginResult['success']) {
                        return $loginResult;
                    }

                    return [
                        'success' => true,
                        'user' => $userData,
                    ];
                }

                return [
                    'success' => false,
                    'error' => $this->parseErrorMessage($response, 'No se pudo registrar el usuario en Supabase.'),
                ];
            }

            // Fallback to standard signup endpoint
            $response = Http::baseUrl($this->url)
                ->withHeaders([
                    'apikey' => $this->anonKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('/auth/v1/signup', [
                    'email' => $email,
                    'password' => $password,
                    'data' => [
                        'name' => $name,
                    ],
                ]);

            if ($response->successful()) {
                $data = $response->json();

                return [
                    'success' => true,
                    'user' => $data['user'] ?? $data,
                    'access_token' => $data['access_token'] ?? null,
                    'refresh_token' => $data['refresh_token'] ?? null,
                ];
            }

            return [
                'success' => false,
                'error' => $this->parseErrorMessage($response, 'No se pudo registrar el usuario en Supabase.'),
            ];
        } catch (\Throwable $e) {
            Log::error('Error en Supabase register: '.$e->getMessage());

            return [
                'success' => false,
                'error' => 'No se pudo conectar con el servicio de autenticación de Supabase.',
            ];
        }
    }

    /**
     * Log out a user session in Supabase.
     */
    public function logout(?string $accessToken = null): bool
    {
        if (! $accessToken) {
            return true;
        }

        try {
            $response = Http::baseUrl($this->url)
                ->withHeaders([
                    'apikey' => $this->anonKey,
                    'Authorization' => 'Bearer '.$accessToken,
                ])
                ->post('/auth/v1/logout');

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Error en Supabase logout: '.$e->getMessage());

            return false;
        }
    }

    /**
     * Retrieve user profile from Supabase using access token.
     *
     * @return array<string, mixed>|null
     */
    public function getUser(string $accessToken): ?array
    {
        try {
            $response = Http::baseUrl($this->url)
                ->withHeaders([
                    'apikey' => $this->anonKey,
                    'Authorization' => 'Bearer '.$accessToken,
                ])
                ->get('/auth/v1/user');

            if ($response->successful()) {
                return $response->json();
            }

            return null;
        } catch (\Throwable $e) {
            Log::warning('Error al obtener usuario de Supabase: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Extract a user-friendly error message from Supabase API response.
     */
    protected function parseErrorMessage(Response $response, string $default): string
    {
        $json = $response->json();

        if (is_array($json)) {
            if (! empty($json['error_description'])) {
                return (string) $json['error_description'];
            }
            if (! empty($json['msg'])) {
                return (string) $json['msg'];
            }
            if (! empty($json['message'])) {
                return (string) $json['message'];
            }
        }

        return $default;
    }
}
