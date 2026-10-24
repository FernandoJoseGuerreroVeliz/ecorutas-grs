<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feriado extends Model
{
    use HasFactory;

    protected $table = 'feriados';

    protected $fillable = [
        'fecha',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
    ];
}
