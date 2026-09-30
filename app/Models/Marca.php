<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Marca extends Model
{
    use HasFactory;

    protected $table = 'marcas';

    protected $fillable = [
        'nombre',
        'pais',
        'descripcion',
        'logo',
    ];

    protected $appends = [
        'logo_url',
    ];

    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! empty($this->logo)) {
                    if (str_starts_with($this->logo, 'http://') || str_starts_with($this->logo, 'https://')) {
                        return $this->logo;
                    }

                    if (Storage::disk('public')->exists($this->logo)) {
                        return asset('storage/'.$this->logo);
                    }

                    if (file_exists(public_path($this->logo))) {
                        return asset($this->logo);
                    }
                }

                return null;
            }
        );
    }

    public function modelos(): HasMany
    {
        return $this->hasMany(Modelo::class, 'marca_id');
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class, 'marca_id');
    }
}
