<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RutaOptimizadaCache extends Model
{
    use HasFactory;

    protected $table = 'rutas_optimizadas_cache';

    protected $fillable = [
        'ruta_id',
        'trazado_polyline',
        'distancia_total_m',
        'duracion_estimada_s',
        'hash_coordenadas',
        'puntos_ordenados',
        'actualizado_en',
        'expira_en',
    ];

    protected $casts = [
        'puntos_ordenados' => 'array',
        'actualizado_en' => 'datetime',
        'expira_en' => 'datetime',
        'distancia_total_m' => 'integer',
        'duracion_estimada_s' => 'integer',
    ];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class, 'ruta_id');
    }

    public function getEstaExpiradaAttribute(): bool
    {
        return $this->expira_en === null || $this->expira_en->isPast();
    }
}
