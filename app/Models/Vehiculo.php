<?php

namespace App\Models;

use Database\Factories\VehiculoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * MÓDULO: Vehículos
 *
 * Representa un vehículo de la flota (camiones compactadores y unidades de
 * recojo) dentro del sistema ecorutas-grs.
 *
 * @property int $id
 * @property string $placa Identificador único del vehículo.
 * @property string $modelo Modelo y/o especificación técnica del vehículo.
 * @property string $capacidad Capacidad de carga del vehículo (p. ej. "15 m³").
 * @property string $estado Estado operativo del vehículo (por defecto: 'Operativo').
 * @property string $conductor Nombre del conductor asignado; el accessor devuelve
 *                             "Sin asignar" cuando el valor almacenado en base de datos es null.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Vehiculo extends Model
{
    /** @use HasFactory<VehiculoFactory> */
    use HasFactory;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'placa',
        'modelo',
        'capacidad',
        'estado',
        'conductor',
    ];

    protected function conductor(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ?? 'Sin asignar',
        );
    }
}
