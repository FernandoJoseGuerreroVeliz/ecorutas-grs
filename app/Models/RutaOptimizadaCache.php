<?php

namespace App\Models;

use Carbon\Carbon;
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
        'hash_puntos',
        'puntos_ordenados',
        'consultado_en',
        'expira_en',
    ];

    protected $casts = [
        'puntos_ordenados' => 'array',
        'consultado_en' => 'datetime',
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

    public function getHashCoordenadasAttribute(): ?string
    {
        return $this->hash_puntos;
    }

    public function setHashCoordenadasAttribute($value): void
    {
        $this->attributes['hash_puntos'] = $value;
    }

    public function getActualizadoEnAttribute(): ?Carbon
    {
        return $this->consultado_en;
    }

    public function setActualizadoEnAttribute($value): void
    {
        $this->attributes['consultado_en'] = $value;
    }
}
