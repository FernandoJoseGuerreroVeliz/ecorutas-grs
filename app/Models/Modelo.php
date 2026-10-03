<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class Modelo extends Model
{
    use HasFactory;

    protected $table = 'modelos';

    protected $fillable = [
        'nombre',
        'marca_id',
        'marca',
        'descripcion',
    ];

    protected $appends = [
        'marca_nombre',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('vehiculos.dropdown.modelos'));
        static::deleted(fn () => Cache::forget('vehiculos.dropdown.modelos'));
    }

    public function marca(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    public function marcaRelacion(): BelongsTo
    {
        return $this->marca();
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'modelo_id');
    }

    protected function marcaNombre(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->marcaRelacion?->nombre ?? $this->marca ?? 'General',
        );
    }
}
