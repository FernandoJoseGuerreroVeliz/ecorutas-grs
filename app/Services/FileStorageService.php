<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileStorageService
{
    /**
     * Sube un archivo al disco local public.
     * Retorna la ruta relativa dentro de storage/app/public.
     */
    public function upload(UploadedFile $file, string $folder = 'vehiculos', ?string $bucket = null, ?string $customFilename = null): string
    {
        $extension = $file->getClientOriginalExtension() ?: 'jpg';
        $filename = $customFilename
            ? (str_ends_with(strtolower($customFilename), '.'.$extension) ? $customFilename : $customFilename.'.'.$extension)
            : Str::uuid().'_'.time().'.'.$extension;

        return $file->storeAs("images/{$folder}", $filename, 'public');
    }

    /**
     * Elimina un archivo del disco local public.
     */
    public function delete(?string $pathOrUrl, ?string $bucket = null): bool
    {
        if (empty($pathOrUrl)) {
            return true;
        }

        $cleanPath = $pathOrUrl;
        if (str_contains($cleanPath, '/storage/')) {
            $parts = explode('/storage/', $cleanPath, 2);
            $cleanPath = $parts[1];
        } elseif (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, 8);
        }

        if (Storage::disk('public')->exists($cleanPath)) {
            return Storage::disk('public')->delete($cleanPath);
        }

        return true;
    }
}
