<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecorridoUbicacion extends Model
{
    use HasFactory;

    protected $table = 'recorrido_ubicaciones';

    protected $fillable = [
        'programacion_detalle_id',
        'vehiculo_id',
        'conductor_id',
        'lat',
        'lng',
        'velocidad_kmh',
        'rumbo',
        'registrado_en',
    ];

    protected $casts = [
        'lat' => 'decimal:7',
        'lng' => 'decimal:7',
        'velocidad_kmh' => 'decimal:2',
        'rumbo' => 'decimal:2',
        'registrado_en' => 'datetime',
    ];

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(ProgramacionDetalle::class, 'programacion_detalle_id');
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function conductor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'conductor_id');
    }
}
