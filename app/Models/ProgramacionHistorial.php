<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramacionHistorial extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'programacion_historial';

    protected $fillable = [
        'programacion_id',
        'user_id',
        'accion',
        'detalle',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
