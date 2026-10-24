<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Plantilla de programación: turno, zona, vehículo, días de la semana, conductor y ayudantes.
 */
class GrupoPersonal extends Model
{
    use HasFactory;

    /** Turnos operativos con su franja horaria. */
    public const TURNOS = [
        'Mañana' => '06:00 - 14:00',
        'Tarde' => '14:00 - 22:00',
        'Noche' => '22:00 - 06:00',
    ];

    /** Días de la semana (ISO: 1 = lunes ... 7 = domingo). */
    public const DIAS = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    protected $table = 'grupos_personal';

    protected $fillable = [
        'nombre',
        'turno',
        'zona_id',
        'vehiculo_id',
        'dias',
        'conductor_id',
    ];

    protected $casts = [
        'dias' => 'array',
    ];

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
        return $this->belongsToMany(Personal::class, 'grupo_personal_ayudante', 'grupo_personal_id', 'personal_id');
    }
}
