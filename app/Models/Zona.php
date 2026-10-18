<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Zona de recojo con su perímetro.
 *
 * El perímetro es una columna PostGIS que Eloquent no entiende, por eso no está en $fillable
 * y queda oculta: se lee como GeoJSON con el scope conGeoJson() y se escribe con SQL
 * (ST_SetSRID(ST_GeomFromGeoJSON(?), 4326)). Eso lo hará el controlador en la siguiente fase.
 */
class Zona extends Model
{
    public const ESTADOS = ['Activa', 'Inactiva'];

    protected $table = 'zonas';

    protected $fillable = ['nombre', 'descripcion', 'residuos_promedio_kg', 'distrito_id', 'estado'];

    protected $casts = [
        'residuos_promedio_kg' => 'decimal:2',
    ];

    protected $hidden = ['perimetro'];

    protected static function booted(): void
    {
        // Código automático: Z-001, Z-002...
        static::created(function (Zona $zona) {
            $codigo = sprintf('Z-%03d', $zona->id);
            DB::table('zonas')->where('id', $zona->id)->update(['codigo' => $codigo]);
            $zona->setAttribute('codigo', $codigo);
            $zona->syncOriginalAttribute('codigo');
        });
    }

    public function distrito(): BelongsTo
    {
        return $this->belongsTo(Distrito::class);
    }

    public function rutas(): HasMany
    {
        return $this->hasMany(Ruta::class);
    }

    /**
     * Devuelve las columnas normales y el perímetro como texto GeoJSON en "perimetro_geojson"
     * (sin cargar la columna geométrica en bruto).
     */
    public function scopeConGeoJson(Builder $query): Builder
    {
        return $query
            ->select('zonas.id', 'zonas.codigo', 'zonas.nombre', 'zonas.descripcion', 'zonas.residuos_promedio_kg', 'zonas.distrito_id', 'zonas.estado', 'zonas.created_at', 'zonas.updated_at')
            ->selectRaw('ST_AsGeoJSON(zonas.perimetro) AS perimetro_geojson');
    }
}