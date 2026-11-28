<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncidenciaRuta extends Model
{
    use HasFactory;

    protected $table = 'incidencias_ruta';

    protected $fillable = [
        'programacion_detalle_id',
        'ruta_id',
        'personal_id',
        'autor_nombre',
        'tipo',
        'descripcion',
        'lat',
        'lng',
        'foto_url',
        'estado',
        'es_critica',
        'resuelta',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
        'es_critica' => 'boolean',
        'resuelta' => 'boolean',
    ];

    public function programacionDetalle(): BelongsTo
    {
        return $this->belongsTo(ProgramacionDetalle::class, 'programacion_detalle_id');
    }

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'personal_id');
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

        // Verifica existencia en disco o restaura automáticamente desde BD tras un redeploy.
        // Si es una foto antigua perdida que no existe ni en disco ni en BD, retorna null para evitar 404.
        if (!StorageFile::existeORestaurar($cleanPath)) {
            return null;
        }

        return url('storage/' . $cleanPath);
    }
}
