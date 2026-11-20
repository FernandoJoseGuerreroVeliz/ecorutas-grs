<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebasePushService
{
    /**
     * Envia una notificacion push a una lista de tokens de dispositivo.
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $tokens = array_filter(array_unique($tokens));
        if (empty($tokens)) {
            return ['success' => false, 'message' => 'No hay tokens destino para la notificacion.'];
        }

        $serverKey = config('services.firebase.server_key') ?? env('FIREBASE_SERVER_KEY');

        // Registro de log para trazabilidad en desarrollo y produccion
        Log::info('[FCM PUSH] Despachando notificacion a ' . count($tokens) . ' dispositivos.', [
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        if (empty($serverKey)) {
            return [
                'success' => true,
                'mock' => true,
                'message' => 'Notificacion simulada en log (FIREBASE_SERVER_KEY no configurado en .env).',
                'destinatarios' => count($tokens),
            ];
        }

        try {
            $payload = [
                'registration_ids' => array_values($tokens),
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                    'sound' => 'default',
                    'badge' => '1',
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                ],
                'data' => array_merge($data, [
                    'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
                    'title' => $title,
                    'body' => $body,
                ]),
                'priority' => 'high',
            ];

            $response = Http::withHeaders([
                'Authorization' => 'key=' . $serverKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)->post('https://fcm.googleapis.com/fcm/send', $payload);

            if ($response->successful()) {
                Log::info('[FCM PUSH] Despacho exitoso.', $response->json());
                return [
                    'success' => true,
                    'response' => $response->json(),
                ];
            }

            Log::warning('[FCM PUSH] Respuesta con error de Firebase.', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return [
                'success' => false,
                'status' => $response->status(),
                'error' => $response->body(),
            ];
        } catch (\Throwable $e) {
            Log::error('[FCM PUSH] Excepcion al enviar notificacion: ' . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Envia una alerta de proximidad a todos los vecinos registrados en una zona.
     */
    public function notificarProximidadCamion(int $zonaId, string $nombreCamion, string $nombreZona): array
    {
        $tokens = FcmToken::where('zona_id', $zonaId)
            ->where('activo', true)
            ->pluck('token')
            ->toArray();

        if (empty($tokens)) {
            return [
                'success' => false,
                'message' => "No hay ciudadanos suscritos en la zona ID {$zonaId}.",
            ];
        }

        $title = '🚛 ¡El camión recolector está cerca!';
        $body = "La unidad {$nombreCamion} se encuentra recorriendo tu sector ({$nombreZona}). Prepara y saca tus residuos.";
        $data = [
            'tipo' => 'proximidad_camion',
            'zona_id' => (string) $zonaId,
            'camion' => $nombreCamion,
            'timestamp' => now()->toIso8601String(),
        ];

        return $this->sendToTokens($tokens, $title, $body, $data);
    }
}
