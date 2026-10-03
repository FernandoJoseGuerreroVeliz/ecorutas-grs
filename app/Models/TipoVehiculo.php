<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class TipoVehiculo extends Model
{
    use HasFactory;

    protected $table = 'tipos_vehiculo';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('vehiculos.dropdown.tipos'));
        static::deleted(fn () => Cache::forget('vehiculos.dropdown.tipos'));
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'tipo_id');
    }
}
