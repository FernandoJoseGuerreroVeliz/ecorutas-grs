<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionDetalleTurnoPersonal extends Model
{
    use HasFactory;

    protected $table = 'programacion_detalle_turnos_personal';

    protected $fillable = [
        'programacion_detalle_id',
        'personal_id',
        'rol_en_turno',
        'estado',
        'hora_inicio',
        'hora_fin',
    ];

    protected $casts = [
        'hora_inicio' => 'datetime',
        'hora_fin' => 'datetime',
    ];

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(ProgramacionDetalle::class, 'programacion_detalle_id');
    }

    public function personal(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'personal_id');
    }
}
