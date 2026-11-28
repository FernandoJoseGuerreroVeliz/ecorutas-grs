<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComunidadPublicacion extends Model
{
    use HasFactory;

    protected $table = 'comunidad_publicaciones';

    protected $fillable = [
        'ciudadano_id',
        'zona_id',
        'autor_nombre',
        'tipo',
        'contenido',
        'foto_url',
        'likes_count',
        'estado',
    ];

    protected $casts = [
        'likes_count' => 'integer',
    ];

    public function ciudadano(): BelongsTo
    {
        return $this->belongsTo(Ciudadano::class, 'ciudadano_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    public function getFotoUrlAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        if (str_starts_with($value, 'data:image/')) {
            return $value;
        }

        $cleanPath = StorageFile::normalizeRelativePath($value);
        if (!$cleanPath) {
            return null;
        }

        if (!StorageFile::existeORestaurar($cleanPath)) {
            return null;
        }

        return url('storage/' . $cleanPath);
    }
}
