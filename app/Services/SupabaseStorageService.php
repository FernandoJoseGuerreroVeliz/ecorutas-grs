<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SupabaseStorageService
{
    protected string $url;

    protected string $apiKey;

    protected string $defaultBucket;

    public function __construct()
    {
        $this->url = rtrim((string) config('services.supabase.url'), '/');
        // Usar service_role_key preferentemente para operaciones administrativas de storage, sino anon_key
        $this->apiKey = (string) (config('services.supabase.service_role_key') ?: config('services.supabase.anon_key'));
        $this->defaultBucket = (string) (config('services.supabase.bucket') ?: 'vehiculos');
    }

    /**
     * Sube un archivo a Supabase Storage (o fallback al disco público local).
     * Permite especificar una carpeta, un bucket personalizado y un nombre de archivo fijo/personalizado.
     * Retorna la URL pública completa (si es Supabase) o la ruta relativa (si es local).
     */
    public function upload(UploadedFile $file, string $folder = 'vehiculos', ?string $bucket = null, ?string $customFilename = null): string
    {
        // Resolución inteligente del bucket: si es null, usar $folder si es personalizada, sino $defaultBucket
        $bucket = $bucket ?: (($folder !== 'vehiculos') ? $folder : $this->defaultBucket);

        // Si Supabase no está configurado, guardar localmente
        if (empty($this->url) || empty($this->apiKey)) {
            return $file->store("images/{$folder}", 'public');
        }

        try {
            $extension = $file->getClientOriginalExtension() ?: 'jpg';
            $filename = $customFilename
                ? (str_ends_with(strtolower($customFilename), '.'.$extension) ? $customFilename : $customFilename.'.'.$extension)
                : Str::uuid().'_'.time().'.'.$extension;

            $path = trim($folder, '/').'/'.$filename;
            $mimeType = $file->getClientMimeType() ?: 'application/octet-stream';

            $endpoint = "{$this->url}/storage/v1/object/{$bucket}/{$path}";

            $response = Http::withHeaders([
                'apikey' => $this->apiKey,
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => $mimeType,
                'x-upsert' => 'true',
            ])->withBody(file_get_contents($file->getRealPath()), $mimeType)->post($endpoint);

            if ($response->successful()) {
                // URL pública del objeto en Supabase
                return "{$this->url}/storage/v1/object/public/{$bucket}/{$path}";
            }

            Log::warning('Error subiendo imagen a Supabase Storage: '.$response->body().'. Se utilizará almacenamiento local.');
        } catch (\Throwable $e) {
            Log::error('Excepción al conectar con Supabase Storage: '.$e->getMessage().'. Se utilizará almacenamiento local.');
        }

        // Fallback a almacenamiento local en caso de error
        return $file->store("images/{$folder}", 'public');
    }

    /**
     * Elimina un archivo de Supabase Storage o del disco público local.
     * Soporta detección dinámica del bucket desde la URL del archivo.
     */
    public function delete(?string $pathOrUrl, ?string $bucket = null): bool
    {
        if (empty($pathOrUrl)) {
            return true;
        }

        // Si es una URL pública de Supabase Storage, extraer dinámicamente el bucket y la ruta
        $publicMarker = '/storage/v1/object/public/';
        if (str_contains($pathOrUrl, $publicMarker)) {
            $parts = explode($publicMarker, $pathOrUrl, 2);
            $relative = $parts[1]; // ej. "personal/personal/uuid.jpg" o "vehiculos/personal/uuid.jpg"
            $firstSlash = strpos($relative, '/');
            if ($firstSlash !== false) {
                $targetBucket = substr($relative, 0, $firstSlash);
                $filePath = substr($relative, $firstSlash + 1);

                try {
                    $endpoint = "{$this->url}/storage/v1/object/{$targetBucket}/{$filePath}";

                    $response = Http::withHeaders([
                        'apikey' => $this->apiKey,
                        'Authorization' => "Bearer {$this->apiKey}",
                    ])->delete($endpoint);

                    return $response->successful();
                } catch (\Throwable $e) {
                    Log::warning('Excepción al eliminar archivo de Supabase Storage: '.$e->getMessage());

                    return false;
                }
            }
        }

        $bucket = $bucket ?: $this->defaultBucket;

        // Si es una ruta local en disk public
        if (Storage::disk('public')->exists($pathOrUrl)) {
            return Storage::disk('public')->delete($pathOrUrl);
        }

        return true;
    }
}

