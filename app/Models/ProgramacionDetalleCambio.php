<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionDetalleCambio extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'programacion_detalle_cambios';

    protected $fillable = [
        'programacion_detalle_id',
        'user_id',
        'tipo',
        'origen',
        'valor_anterior',
        'valor_nuevo',
        'motivo',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function detalle(): BelongsTo
    {
        return $this->belongsTo(ProgramacionDetalle::class, 'programacion_detalle_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
