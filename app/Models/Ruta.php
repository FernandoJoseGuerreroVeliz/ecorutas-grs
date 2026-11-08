<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * Ruta de recojo de una zona. Sus puntos (inicio, pasos y fin) están en ruta_puntos.
 * El trazado que calcula Google no se guarda: se vuelve a pedir al visualizar la ruta.
 */
class Ruta extends Model
{
    public const ESTADOS = ['Activa', 'Inactiva'];

    protected $table = 'rutas';

    protected $fillable = ['zona_id', 'nombre', 'descripcion', 'estado', 'distancia_m', 'duracion_s'];

    protected $casts = [
        'distancia_m' => 'integer',
        'duracion_s' => 'integer',
    ];

    protected static function booted(): void
    {
        // Código automático: R-001, R-002...
        static::created(function (Ruta $ruta) {
            $codigo = sprintf('R-%03d', $ruta->id);
            DB::table('rutas')->where('id', $ruta->id)->update(['codigo' => $codigo]);
            $ruta->setAttribute('codigo', $codigo);
            $ruta->syncOriginalAttribute('codigo');
        });
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class);
    }

    public function puntos(): HasMany
    {
        return $this->hasMany(RutaPunto::class)->orderBy('orden');
    }

    public function cacheOptimizada(): HasOne
    {
        return $this->hasOne(RutaOptimizadaCache::class, 'ruta_id');
    }
}