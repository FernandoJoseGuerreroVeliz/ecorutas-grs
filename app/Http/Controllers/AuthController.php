<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SupabaseAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function __construct(
        protected SupabaseAuthService $supabase
    ) {}

    /**
     * Handle user login through Supabase Auth API.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $result = $this->supabase->login($credentials['email'], $credentials['password']);

        if (! $result['success']) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors([
                    'email' => $result['error'] ?? 'Credenciales incorrectas en Supabase.',
                ]);
        }

        $supabaseUser = $result['user'];
        $name = $supabaseUser['user_metadata']['name']
            ?? (is_array($supabaseUser['raw_user_meta_data'] ?? null) ? $supabaseUser['raw_user_meta_data']['name'] ?? null : null)
            ?? explode('@', $credentials['email'])[0];

        $user = User::updateOrCreate(
            ['supabase_id' => $supabaseUser['id']],
            [
                'name' => $name,
                'email' => $supabaseUser['email'] ?? $credentials['email'],
            ]
        );

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if (! empty($result['access_token'])) {
            session(['supabase_access_token' => $result['access_token']]);
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Handle user registration in Supabase Auth.
     */
    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'terms' => ['required', 'accepted'],
        ]);

        $result = $this->supabase->register(
            $validated['email'],
            $validated['password'],
            $validated['name']
        );

        if (! $result['success']) {
            return back()
                ->withInput($request->only('name', 'email'))
                ->withErrors([
                    'email' => $result['error'] ?? 'Error al registrar el usuario en Supabase.',
                ]);
        }

        $supabaseUser = $result['user'];
        $user = User::updateOrCreate(
            ['supabase_id' => $supabaseUser['id']],
            [
                'name' => $validated['name'],
                'email' => $validated['email'],
            ]
        );

        if (! empty($result['access_token'])) {
            Auth::login($user);
            $request->session()->regenerate();
            session(['supabase_access_token' => $result['access_token']]);

            return redirect()->route('dashboard')->with('status', '¡Cuenta creada y autenticada con éxito en Supabase!');
        }

        return redirect()->route('login')->with('status', '¡Cuenta creada con éxito en Supabase! Puedes iniciar sesión.');
    }

    /**
     * Log the user out of the application and invalidate Supabase session.
     */
    public function logout(Request $request): RedirectResponse
    {
        $accessToken = session('supabase_access_token');
        $this->supabase->logout($accessToken);

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
