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

        // Si contiene storage/ o incidencias/ extrae la ruta interna limpia y genera la URL con el host actual
        if (preg_match('/(?:storage\/|incidencias\/)(.*)$/', $value, $matches)) {
            $subpath = ltrim($matches[0], '/');
            if (!str_starts_with($subpath, 'storage/')) {
                $subpath = 'storage/' . $subpath;
            }
            return url($subpath);
        }

        if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
            return $value;
        }

        return url('storage/' . ltrim($value, '/'));
    }
}
