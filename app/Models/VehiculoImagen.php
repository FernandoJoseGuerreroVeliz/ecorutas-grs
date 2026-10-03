<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class VehiculoImagen extends Model
{
    use HasFactory;

    protected $table = 'vehiculo_imagenes';

    protected $fillable = [
        'vehiculo_id',
        'ruta',
        'es_principal',
        'orden',
    ];

    protected $casts = [
        'es_principal' => 'boolean',
        'orden' => 'integer',
    ];

    protected $appends = [
        'url',
    ];

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    protected function url(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (! empty($this->ruta)) {
                    if (str_starts_with($this->ruta, 'http://') || str_starts_with($this->ruta, 'https://')) {
                        return $this->ruta;
                    }

                    if (str_starts_with($this->ruta, 'storage/')) {
                        return asset($this->ruta);
                    }

                    if ($this->ruta === 'images/default-vehicle.jpg' || $this->ruta === 'images/default-truck-2.jpg') {
                        return asset('storage/'.$this->ruta);
                    }

                    if (Storage::disk('public')->exists($this->ruta)) {
                        return asset('storage/'.$this->ruta);
                    }

                    if (file_exists(public_path($this->ruta))) {
                        return asset($this->ruta);
                    }
                }

                return asset('storage/images/default-vehicle.jpg');
            },
        );
    }
}
