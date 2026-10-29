<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Punto de una ruta: tipo inicio | paso | fin, con su orden.
 *
 * La ubicación es una columna PostGIS (Point, 4326). Se lee con el scope conCoordenadas()
 * (lat y lng como números) y se escribe con SQL: ST_SetSRID(ST_MakePoint(lng, lat), 4326).
 */
class RutaPunto extends Model
{
    public const TIPOS = ['inicio', 'paso', 'fin'];

    protected $table = 'ruta_puntos';

    public $timestamps = false;

    protected $fillable = ['ruta_id', 'orden', 'tipo', 'direccion', 'place_id'];

    protected $hidden = ['ubicacion'];

    public function ruta(): BelongsTo
    {
        return $this->belongsTo(Ruta::class);
    }

    public function scopeConCoordenadas(Builder $query): Builder
    {
        return $query
            ->select('ruta_puntos.id', 'ruta_puntos.ruta_id', 'ruta_puntos.orden', 'ruta_puntos.tipo', 'ruta_puntos.direccion', 'ruta_puntos.place_id')
            ->selectRaw('ST_Y(ruta_puntos.ubicacion) AS lat, ST_X(ruta_puntos.ubicacion) AS lng');
    }
}

if (!class_exists('App\Models\Rutapunto')) {
    class_alias(RutaPunto::class, 'App\Models\Rutapunto');
}