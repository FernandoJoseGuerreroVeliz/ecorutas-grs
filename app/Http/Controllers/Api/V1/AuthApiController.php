<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ciudadano;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identificador' => 'required|string',
            'password' => 'required|string',
        ], [
            'identificador.required' => 'Ingrese su DNI o correo electrónico.',
            'password.required' => 'Ingrese su contraseña.',
        ]);

        $id = trim($validated['identificador']);
        $password = $validated['password'];

        // 1. Intentar autenticar como Trabajador (Personal)
        $personal = Personal::with('tipoPersonal')
            ->where('dni', $id)
            ->orWhere('email', $id)
            ->first();

        if ($personal) {
            if ($personal->estado !== 'Activo') {
                return response()->json([
                    'success' => false,
                    'message' => 'Su cuenta de trabajador se encuentra inactiva. Contacte a administracion.',
                ], 403);
            }

            if (!Hash::check($password, $personal->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contraseña incorrecta. Verifique sus credenciales.',
                ], 401);
            }

            $token = $personal->createToken('mobile-worker-token')->plainTextToken;
            $tipoNombre = $personal->tipoPersonal ? $personal->tipoPersonal->nombre : '';
            $esConductor = mb_strtolower($tipoNombre) === 'conductor';

            return response()->json([
                'success' => true,
                'message' => "Bienvenido {$personal->nombres}",
                'token' => $token,
                'account_type' => 'trabajador',
                'es_trabajador' => true,
                'puede_cambiar_modo' => true,
                'user' => [
                    'id' => $personal->id,
                    'dni' => $personal->dni,
                    'nombre_completo' => $personal->nombre_completo,
                    'nombres' => $personal->nombres,
                    'apellidos' => $personal->apellidos,
                    'email' => $personal->email,
                    'telefono' => $personal->telefono ?? '',
                    'tipo_personal' => $tipoNombre,
                    'es_conductor' => $esConductor,
                    'licencia' => $personal->licencia ?? '',
                    'foto_url' => $personal->foto_url,
                ],
            ]);
        }

        // 2. Intentar autenticar como Ciudadano
        $ciudadano = Ciudadano::where('dni', $id)
            ->orWhere('email', $id)
            ->first();

        if ($ciudadano) {
            if ($ciudadano->estado !== 'Activo') {
                return response()->json([
                    'success' => false,
                    'message' => 'Su cuenta ciudadana se encuentra suspendida.',
                ], 403);
            }

            if (!Hash::check($password, $ciudadano->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contraseña incorrecta. Verifique sus credenciales.',
                ], 401);
            }

            $token = $ciudadano->createToken('mobile-citizen-token')->plainTextToken;

            return response()->json([
                'success' => true,
                'message' => "Bienvenido {$ciudadano->nombres}",
                'token' => $token,
                'account_type' => 'ciudadano',
                'es_trabajador' => false,
                'puede_cambiar_modo' => false,
                'user' => [
                    'id' => $ciudadano->id,
                    'dni' => $ciudadano->dni,
                    'nombre_completo' => $ciudadano->nombre_completo,
                    'nombres' => $ciudadano->nombres,
                    'apellidos' => $ciudadano->apellidos,
                    'email' => $ciudadano->email,
                    'telefono' => $ciudadano->telefono ?? '',
                    'tipo_personal' => null,
                    'es_conductor' => false,
                    'direccion' => $ciudadano->direccion ?? '',
                    'latitud' => $ciudadano->latitud ? (float) $ciudadano->latitud : null,
                    'longitud' => $ciudadano->longitud ? (float) $ciudadano->longitud : null,
                    'zona_id' => $ciudadano->zona_id,
                    'zona_nombre' => $ciudadano->zona?->nombre,
                ],
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'No se encontro ninguna cuenta con el DNI o correo ingresado.',
        ], 404);
    }

    public function registerCitizen(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dni' => 'required|digits:8|unique:ciudadanos,dni',
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:ciudadanos,email',
            'password' => 'required|string|min:6',
            'telefono' => 'nullable|string|max:20',
            'direccion' => 'nullable|string|max:255',
            'latitud' => 'nullable|numeric|between:-90,90',
            'longitud' => 'nullable|numeric|between:-180,180',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'zona_id' => 'nullable|exists:zonas,id',
        ], [
            'dni.unique' => 'El DNI ingresado ya se encuentra registrado.',
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        $latitud = $validated['latitud'] ?? $validated['lat'] ?? null;
        $longitud = $validated['longitud'] ?? $validated['lng'] ?? null;

        $ciudadano = Ciudadano::create([
            'dni' => $validated['dni'],
            'nombres' => $validated['nombres'],
            'apellidos' => $validated['apellidos'],
            'email' => $validated['email'],
            'telefono' => $validated['telefono'] ?? null,
            'password' => Hash::make($validated['password']),
            'direccion' => $validated['direccion'] ?? null,
            'latitud' => $latitud,
            'longitud' => $longitud,
            'zona_id' => $validated['zona_id'] ?? null,
            'estado' => 'Activo',
        ]);

        $token = $ciudadano->createToken('mobile-citizen-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Cuenta ciudadana creada correctamente.',
            'token' => $token,
            'account_type' => 'ciudadano',
            'es_trabajador' => false,
            'puede_cambiar_modo' => false,
            'user' => [
                'id' => $ciudadano->id,
                'dni' => $ciudadano->dni,
                'nombre_completo' => $ciudadano->nombre_completo,
                'nombres' => $ciudadano->nombres,
                'apellidos' => $ciudadano->apellidos,
                'email' => $ciudadano->email,
                'telefono' => $ciudadano->telefono ?? '',
                'tipo_personal' => null,
                'es_conductor' => false,
                'direccion' => $ciudadano->direccion ?? '',
                'latitud' => $ciudadano->latitud ? (float) $ciudadano->latitud : null,
                'longitud' => $ciudadano->longitud ? (float) $ciudadano->longitud : null,
                'zona_id' => $ciudadano->zona_id,
                'zona_nombre' => $ciudadano->zona?->nombre,
            ],
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Personal) {
            $user->loadMissing('tipoPersonal');
            $tipoNombre = $user->tipoPersonal ? $user->tipoPersonal->nombre : '';
            return response()->json([
                'success' => true,
                'account_type' => 'trabajador',
                'es_trabajador' => true,
                'puede_cambiar_modo' => true,
                'user' => [
                    'id' => $user->id,
                    'dni' => $user->dni,
                    'nombre_completo' => $user->nombre_completo,
                    'nombres' => $user->nombres,
                    'apellidos' => $user->apellidos,
                    'email' => $user->email,
                    'telefono' => $user->telefono ?? '',
                    'tipo_personal' => $tipoNombre,
                    'es_conductor' => mb_strtolower($tipoNombre) === 'conductor',
                    'licencia' => $user->licencia ?? '',
                    'foto_url' => $user->foto_url,
                ],
            ]);
        }

        if ($user instanceof Ciudadano) {
            return response()->json([
                'success' => true,
                'account_type' => 'ciudadano',
                'es_trabajador' => false,
                'puede_cambiar_modo' => false,
                'user' => [
                    'id' => $user->id,
                    'dni' => $user->dni,
                    'nombre_completo' => $user->nombre_completo,
                    'nombres' => $user->nombres,
                    'apellidos' => $user->apellidos,
                    'email' => $user->email,
                    'telefono' => $user->telefono ?? '',
                    'tipo_personal' => null,
                    'es_conductor' => false,
                    'direccion' => $user->direccion ?? '',
                    'latitud' => $user->latitud ? (float) $user->latitud : null,
                    'longitud' => $user->longitud ? (float) $user->longitud : null,
                    'zona_id' => $user->zona_id,
                    'zona_nombre' => $user->zona?->nombre,
                ],
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Usuario no identificado.'], 401);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof Personal) {
            $validated = $request->validate([
                'telefono' => 'nullable|string|max:20',
                'direccion' => 'nullable|string|max:255',
            ]);
            $user->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Perfil actualizado correctamente.',
            ]);
        }

        if ($user instanceof Ciudadano) {
            $validated = $request->validate([
                'telefono' => 'nullable|string|max:20',
                'direccion' => 'nullable|string|max:255',
                'latitud' => 'nullable|numeric|between:-90,90',
                'longitud' => 'nullable|numeric|between:-180,180',
                'lat' => 'nullable|numeric|between:-90,90',
                'lng' => 'nullable|numeric|between:-180,180',
                'zona_id' => 'nullable|exists:zonas,id',
            ]);
            if (isset($validated['lat'])) {
                $validated['latitud'] = $validated['lat'];
                unset($validated['lat']);
            }
            if (isset($validated['lng'])) {
                $validated['longitud'] = $validated['lng'];
                unset($validated['lng']);
            }
            $user->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Perfil actualizado correctamente.',
            ]);
        }

        return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user && $user->currentAccessToken()) {
            $user->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Sesion cerrada correctamente.',
        ]);
    }
}
