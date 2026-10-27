<?php

namespace App\Models;

use Database\Factories\VehiculoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehiculo extends Model
{
    /** @use HasFactory<VehiculoFactory> */
    use HasFactory;

    protected $table = 'vehiculos';

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'codigo',
        'placa',
        'marca_id',
        'modelo_id',
        'modelo',
        'color_id',
        'color',
        'tipo_id',
        'tipo',
        'anio',
        'capacidad',
        'capacidad_carga_tn',
        'capacidad_combustible',
        'capacidad_compactacion',
        'capacidad_personas',
        'descripcion',
        'estado',
    ];

    /**
     * @var array<int, string>
     */
    protected $appends = [
        'imagen_url',
        'modelo_nombre',
        'color_nombre',
        'color_hex',
        'tipo_nombre',
        'capacidad_combustible_formateada',
        'capacidad_compactacion_formateada',
        'capacidad_carga_tn_formateada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'capacidad_carga_tn' => 'decimal:2',
            'capacidad_combustible' => 'decimal:2',
            'capacidad_compactacion' => 'decimal:2',
            'capacidad_personas' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Vehiculo $vehiculo): void {
            if (empty($vehiculo->codigo)) {
                $num = (static::max('id') ?? 0) + 1;
                do {
                    $code = sprintf('V-%03d', $num++);
                } while (static::where('codigo', $code)->exists());
                $vehiculo->codigo = $code;
            }
            if (empty($vehiculo->estado)) {
                $vehiculo->estado = 'Disponible';
            }
            if (empty($vehiculo->capacidad_personas)) {
                $vehiculo->capacidad_personas = 3;
            }
        });
    }

    public function imagenes(): HasMany
    {
        return $this->hasMany(VehiculoImagen::class, 'vehiculo_id')
            ->orderByDesc('es_principal')
            ->orderBy('orden')
            ->orderBy('id');
    }

    public function marcaRelacion(): BelongsTo
    {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    public function modeloRelacion(): BelongsTo
    {
        return $this->belongsTo(Modelo::class, 'modelo_id');
    }

    public function colorRelacion(): BelongsTo
    {
        return $this->belongsTo(Color::class, 'color_id');
    }

    public function tipoRelacion(): BelongsTo
    {
        return $this->belongsTo(TipoVehiculo::class, 'tipo_id');
    }

    protected function tipoNombre(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->tipoRelacion?->nombre ?? $this->tipo ?? 'Compactador de Residuos',
        );
    }

    protected function modeloNombre(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->modeloRelacion?->nombre ?? $this->modelo ?? 'Sin especificar',
        );
    }

    protected function colorNombre(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->colorRelacion?->nombre ?? $this->color ?? 'Verde Ecológico',
        );
    }

    protected function colorHex(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->colorRelacion?->hex ?? '#16a34a',
        );
    }

    protected function imagenUrl(): Attribute
    {
        return Attribute::make(
            get: function () {
                $principal = $this->imagenes->firstWhere('es_principal', true) ?? $this->imagenes->first();

                if ($principal && ! empty($principal->url)) {
                    return $principal->url;
                }

                return asset('storage/images/default-vehicle.jpg');
            },
        );
    }

    protected function capacidadNumero(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (empty($this->capacidad)) {
                    return '';
                }

                return trim(str_replace(['m³', 'm3', 'M³', 'M3'], '', $this->capacidad));
            },
        );
    }

    protected function capacidadFormateada(): Attribute
    {
        return Attribute::make(
            get: function () {
                if (empty($this->capacidad)) {
                    return '0 m³';
                }

                $clean = trim(str_replace(['m³', 'm3', 'M³', 'M3'], '', $this->capacidad));

                return $clean.' m³';
            },
        );
    }

    protected function capacidadCombustibleFormateada(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->capacidad_combustible !== null ? ((float) $this->capacidad_combustible).' L' : '—',
        );
    }

    protected function capacidadCompactacionFormateada(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->capacidad_compactacion !== null ? ((float) $this->capacidad_compactacion).' Tn' : '—',
        );
    }

    protected function capacidadCargaTnFormateada(): Attribute
    {
        return Attribute::make(
            get: fn () => $this->capacidad_carga_tn !== null ? ((float) $this->capacidad_carga_tn).' Tn' : null,
        );
    }
}
