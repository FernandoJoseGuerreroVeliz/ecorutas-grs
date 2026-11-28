<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StorageFile extends Model
{
    protected $table = 'storage_files';

    protected $fillable = [
        'path',
        'mime_type',
        'contenido_base64',
    ];

    /**
     * Asegura que la tabla storage_files exista en caso de despliegue sin ejecución previa de migrate.
     */
    public static function ensureTableExists(): void
    {
        static $verified = false;
        if ($verified) {
            return;
        }

        try {
            if (!Schema::hasTable('storage_files')) {
                Schema::create('storage_files', function (Blueprint $table) {
                    $table->id();
                    $table->string('path', 255)->unique();
                    $table->string('mime_type', 100)->default('image/jpeg');
                    $table->longText('contenido_base64');
                    $table->timestamps();
                });
            }
            $verified = true;
        } catch (\Throwable $e) {
            // Ignorar si la base de datos no está accesible en este instante
        }
    }

    /**
     * Normaliza la ruta relativa interna dentro de storage/app/public (ej: "incidencias/foto.jpg").
     */
    public static function normalizeRelativePath(string $rawPath): ?string
    {
        $rawPath = trim($rawPath);
        if ($rawPath === '') {
            return null;
        }

        if (preg_match('/(?:storage\/|public\/)?((?:incidencias|comunidad|vehiculos|perfiles)\/[^?#]+)/i', $rawPath, $matches)) {
            return ltrim($matches[1], '/');
        }

        if (str_starts_with($rawPath, 'http://') || str_starts_with($rawPath, 'https://')) {
            $parsed = parse_url($rawPath, PHP_URL_PATH);
            if (!$parsed) {
                return null;
            }
            $rawPath = $parsed;
        }

        $clean = preg_replace('/^(?:\/?storage\/|\/?public\/)/i', '', ltrim($rawPath, '/'));
        return $clean !== '' ? $clean : null;
    }

    /**
     * Guarda o actualiza una copia persistente del archivo en base de datos para sobrevivir redeploys de Docker.
     */
    public static function guardar(string $relativePath, string $binaryData, string $mimeType = 'image/jpeg'): void
    {
        try {
            $cleanPath = self::normalizeRelativePath($relativePath);
            if (!$cleanPath || $binaryData === '') {
                return;
            }

            self::ensureTableExists();

            self::updateOrCreate(
                ['path' => $cleanPath],
                [
                    'mime_type' => $mimeType ?: 'image/jpeg',
                    'contenido_base64' => base64_encode($binaryData),
                ]
            );
        } catch (\Throwable $e) {
            // No interrumpir flujo si falla el respaldo en BD
        }
    }

    /**
     * Verifica si el archivo existe en el disco local; si fue borrado por un redeploy del contenedor,
     * lo restaura automáticamente desde la base de datos. Si tampoco existe en BD, retorna false.
     */
    public static function existeORestaurar(string $rawPath): bool
    {
        $cleanPath = self::normalizeRelativePath($rawPath);
        if (!$cleanPath) {
            return false;
        }

        $diskPath = storage_path('app/public/' . $cleanPath);
        $publicPath = public_path('storage/' . $cleanPath);

        // 1. Si existe físicamente en el contenedor
        if ((file_exists($diskPath) && is_file($diskPath)) || (file_exists($publicPath) && is_file($publicPath))) {
            // Si aún no está respaldado en BD, respaldarlo en segundo plano
            try {
                self::ensureTableExists();
                if (!self::where('path', $cleanPath)->exists()) {
                    $realFile = (file_exists($diskPath) && is_file($diskPath)) ? $diskPath : $publicPath;
                    $bytes = @file_get_contents($realFile);
                    if ($bytes !== false && $bytes !== '') {
                        $ext = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
                        $mime = match ($ext) {
                            'png' => 'image/png',
                            'webp' => 'image/webp',
                            'gif' => 'image/gif',
                            default => 'image/jpeg',
                        };
                        self::guardar($cleanPath, $bytes, $mime);
                    }
                }
            } catch (\Throwable $e) {}

            return true;
        }

        // 2. Si no existe en disco (borrado por redeploy), intentar restaurar desde la base de datos
        try {
            self::ensureTableExists();
            $record = self::where('path', $cleanPath)->first();
            if ($record && !empty($record->contenido_base64)) {
                $binary = base64_decode($record->contenido_base64, true);
                if ($binary !== false && $binary !== '') {
                    Storage::disk('public')->put($cleanPath, $binary);
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }

        return false;
    }
}
