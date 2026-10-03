<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Color extends Model
{
    use HasFactory;

    protected $table = 'colores';

    protected $fillable = [
        'nombre',
        'hex',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('vehiculos.dropdown.colores'));
        static::deleted(fn () => Cache::forget('vehiculos.dropdown.colores'));
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'color_id');
    }
}
