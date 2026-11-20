<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ciudadano;
use App\Models\FcmToken;
use App\Models\Personal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FcmTokenApiController extends Controller
{
    /**
     * Registra o actualiza el token FCM de un dispositivo.
     */
    public function registrarToken(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'zona_id' => 'nullable|exists:zonas,id',
            'user_type' => 'nullable|string|in:ciudadano,personal',
            'device_id' => 'nullable|string|max:120',
            'device_platform' => 'nullable|string|max:20',
        ]);

        $user = $request->user();
        $userType = $validated['user_type'] ?? 'ciudadano';
        $userId = null;
        $zonaId = $validated['zona_id'] ?? null;

        if ($user instanceof Ciudadano) {
            $userType = 'ciudadano';
            $userId = $user->id;
            if (!$zonaId) {
                $zonaId = $user->zona_id;
            }
        } elseif ($user instanceof Personal) {
            $userType = 'personal';
            $userId = $user->id;
        }

        $fcm = FcmToken::updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_type' => $userType,
                'user_id' => $userId,
                'zona_id' => $zonaId,
                'device_id' => $validated['device_id'] ?? null,
                'device_platform' => $validated['device_platform'] ?? 'android',
                'activo' => true,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Token FCM registrado correctamente.',
            'data' => [
                'id' => $fcm->id,
                'zona_id' => $fcm->zona_id,
                'user_type' => $fcm->user_type,
            ],
        ]);
    }
}
