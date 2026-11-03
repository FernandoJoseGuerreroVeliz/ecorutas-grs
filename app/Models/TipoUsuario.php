<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoUsuario extends Model
{
    protected $table = 'tipos_usuario';

    protected $fillable = [
        'nombre',
        'descripcion',
        'es_defecto',
        'permisos',
    ];

    protected $casts = [
        'es_defecto' => 'boolean',
        'permisos' => 'array',
    ];

    public function usuarios(): HasMany
    {
        return $this->hasMany(User::class, 'tipo_usuario_id');
    }
}
