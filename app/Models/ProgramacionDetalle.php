<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgramacionDetalle extends Model
{
    use HasFactory;

    public const ESTADOS = ['Programado', 'Reprogramado', 'En Curso', 'Finalizado', 'Cancelado'];

    protected $table = 'programacion_detalles';

    protected $fillable = [
        'programacion_id',
        'fecha',
        'turno',
        'zona_id',
        'vehiculo_id',
        'conductor_id',
        'estado',
        'hora_inicio_recorrido',
        'hora_fin_recorrido',
        'ultima_lat',
        'ultima_lng',
        'velocidad_kmh',
        'rumbo',
        'ubicacion_actualizada_en',
        'observaciones',
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
        'hora_inicio_recorrido' => 'datetime',
        'hora_fin_recorrido' => 'datetime',
        'ubicacion_actualizada_en' => 'datetime',
        'ultima_lat' => 'float',
        'ultima_lng' => 'float',
        'velocidad_kmh' => 'float',
        'rumbo' => 'float',
    ];

    public function programacion(): BelongsTo
    {
        return $this->belongsTo(Programacion::class, 'programacion_id');
    }

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id');
    }

    public function ayudantes(): BelongsToMany
    {
        return $this->belongsToMany(Personal::class, 'programacion_detalle_ayudante', 'programacion_detalle_id', 'personal_id');
    }

    public function cambios(): HasMany
    {
        return $this->hasMany(ProgramacionDetalleCambio::class, 'programacion_detalle_id')->latest('id');
    }

    public function turnosPersonal(): HasMany
    {
        return $this->hasMany(ProgramacionDetalleTurnoPersonal::class, 'programacion_detalle_id');
    }

    public function ubicaciones(): HasMany
    {
        return $this->hasMany(RecorridoUbicacion::class, 'programacion_detalle_id');
    }

    public function recorridoUbicaciones(): HasMany
    {
        return $this->hasMany(RecorridoUbicacion::class, 'programacion_detalle_id');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(IncidenciaRuta::class, 'programacion_detalle_id');
    }
}
