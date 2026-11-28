<?php

namespace App\Services;

use App\Models\FcmToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebasePushService
{
    /**
     * Envía una notificación push a una lista de tokens de dispositivo.
     */
    public function sendToTokens(array $tokens, string $title, string $body, array $data = []): array
    {
        $tokens = array_filter(array_unique($tokens));
        if (empty($tokens)) {
            return ['success' => false, 'message' => 'No hay tokens destino para la notificación.'];
        }

        Log::info('[FCM PUSH] Despachando notificación a ' . count($tokens) . ' dispositivos.', [
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        // 1. Intentar envío mediante API moderna FCM HTTP v1 (credenciales de cuenta de servicio)
        $oauthData = $this->getOAuth2TokenAndProjectId();
        if ($oauthData && !empty($oauthData['token']) && !empty($oauthData['project_id'])) {
            return $this->sendViaFcmV1($tokens, $title, $body, $data, $oauthData['token'], $oauthData['project_id']);
        }

        // 2. Fallback a API heredada (si se configuró FIREBASE_SERVER_KEY)
        $serverKey = config('services.firebase.server_key') ?? env('FIREBASE_SERVER_KEY');
        if (!empty($serverKey)) {
            return $this->sendViaLegacyHttp($tokens, $title, $body, $data, $serverKey);
        }

        // 3. Simulación si no hay credenciales configuradas
        return [
            'success' => true,
            'mock' => true,
            'message' => 'Notificación simulada en log (coloque firebase_credentials.json en storage/app/ para envío real).',
            'destinatarios' => count($tokens),
        ];
    }

    /**
     * Envía las notificaciones utilizando la API oficial moderna Firebase Cloud Messaging HTTP v1.
     */
    private function sendViaFcmV1(array $tokens, string $title, string $body, array $data, string $accessToken, string $projectId): array
    {
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $successCount = 0;
        $failureCount = 0;
        $errors = [];

        // Convertir todos los valores de data a string según especificación FCM v1
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_string($v) ? $v : json_encode($v);
        }
        $stringData['click_action'] = 'FLUTTER_NOTIFICATION_CLICK';

        foreach ($tokens as $token) {
            try {
                $payload = [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => array_merge($stringData, [
                            'title' => $title,
                            'body' => $body,
                        ]),
                        'android' => [
                            'priority' => 'HIGH',
                            'ttl' => '3600s',
                            'notification' => [
                                'sound' => 'default',
                                'channel_id' => 'ecorutas_proximity_channel',
                                'notification_priority' => 'PRIORITY_MAX',
                                'visibility' => 'PUBLIC',
                                'default_sound' => true,
                                'default_vibrate_timings' => true,
                                'default_light_settings' => true,
                            ],
                        ],
                        'apns' => [
                            'headers' => [
                                'apns-priority' => '10',
                                'apns-push-type' => 'alert',
                            ],
                            'payload' => [
                                'aps' => [
                                    'alert' => [
                                        'title' => $title,
                                        'body' => $body,
                                    ],
                                    'sound' => 'default',
                                    'badge' => 1,
                                    'content-available' => 1,
                                    'mutable-content' => 1,
                                ],
                            ],
                        ],
                    ],
                ];

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $accessToken,
                    'Content-Type' => 'application/json',
                ])->timeout(8)->post($url, $payload);

                if ($response->successful()) {
                    $successCount++;
                } else {
                    $failureCount++;
                    $errors[] = $response->json();
                    // Si el token es inválido, marcar como inactivo en la base de datos
                    if ($response->status() === 404 || str_contains($response->body(), 'UNREGISTERED')) {
                        FcmToken::where('token', $token)->update(['activo' => false]);
                    }
                }
            } catch (\Throwable $e) {
                $failureCount++;
                $errors[] = $e->getMessage();
            }
        }

        Log::info("[FCM V1] Despacho completado. Exitosos: {$successCount}, Fallidos: {$failureCount}");

        return [
            'success' => $successCount > 0,
            'enviados' => $successCount,
            'fallidos' => $failureCount,
            'errores' => $errors,
        ];
    }

    /**
     * Envío mediante la API legacy clásica con Authorization: key=...
     */
    private function sendViaLegacyHttp(array $tokens, string $title, string $body, array $data, string $serverKey): array
    {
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

            return [
                'success' => $response->successful(),
                'response' => $response->json(),
            ];
        } catch (\Throwable $e) {
            Log::error('[FCM PUSH Legacy] Excepción: ' . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Genera un token de acceso OAuth2 temporal a partir de las credenciales de la cuenta de servicio de Firebase.
     * @return array{token: string, project_id: string}|null
     */
    private function getOAuth2TokenAndProjectId(): ?array
    {
        $credentials = null;
        if ($envJson = env('FIREBASE_CREDENTIALS_JSON')) {
            $credentials = json_decode($envJson, true);
        } elseif ($envB64 = env('FIREBASE_CREDENTIALS_BASE64')) {
            $credentials = json_decode(base64_decode($envB64), true);
        } else {
            $credPath = config('services.firebase.credentials_path')
                ?? env('FIREBASE_CREDENTIALS_PATH')
                ?? storage_path('app/firebase_credentials.json');

            if (file_exists($credPath)) {
                $credentials = json_decode(file_get_contents($credPath), true);
            }
        }

        if (!$credentials || empty($credentials['private_key']) || empty($credentials['client_email']) || empty($credentials['project_id'])) {
            return null;
        }

        $projectId = $credentials['project_id'];
        $cacheKey = 'fcm_v1_token_' . md5($credentials['client_email']);

        if ($cachedToken = cache()->get($cacheKey)) {
            return [
                'token' => $cachedToken,
                'project_id' => $projectId,
            ];
        }

        try {
            $now = time();
            $header = ['alg' => 'RS256', 'typ' => 'JWT'];
            $payload = [
                'iss' => $credentials['client_email'],
                'sub' => $credentials['client_email'],
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            ];

            $b64Header = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($header)));
            $b64Payload = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode(json_encode($payload)));
            $dataToSign = $b64Header . '.' . $b64Payload;

            $privateKey = openssl_pkey_get_private($credentials['private_key']);
            if (!$privateKey) {
                Log::error('[FCM V1] Clave privada inválida en firebase_credentials.json');
                return null;
            }

            $signature = '';
            openssl_sign($dataToSign, $signature, $privateKey, OPENSSL_ALGO_SHA256);
            $b64Signature = str_replace(['+', '/', '='], ['-', '_', ''], base64_encode($signature));
            $jwt = $dataToSign . '.' . $b64Signature;

            $res = Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($res->successful()) {
                $tokenData = $res->json();
                $token = $tokenData['access_token'];
                $expiresIn = ($tokenData['expires_in'] ?? 3600) - 60;
                cache()->put($cacheKey, $token, max(60, $expiresIn));

                return [
                    'token' => $token,
                    'project_id' => $projectId,
                ];
            }

            Log::error('[FCM V1] Error al autenticar con Google OAuth2: ' . $res->body());
        } catch (\Throwable $e) {
            Log::error('[FCM V1] Excepción en autenticación OAuth2: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Envía una alerta de proximidad a todos los vecinos registrados en una zona.
     */
    public function notificarProximidadCamion(int $zonaId, string $nombreCamion, string $nombreZona): array
    {
        $tokens = FcmToken::where('activo', true)
            ->where('token', 'not like', 'fcm_token_%')
            ->where(function ($q) use ($zonaId) {
                $q->where('zona_id', $zonaId)
                    ->orWhereNull('zona_id');
            })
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
