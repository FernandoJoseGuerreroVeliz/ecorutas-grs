<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FcmToken extends Model
{
    use HasFactory;

    protected $table = 'fcm_tokens';

    protected $fillable = [
        'token',
        'user_type',
        'user_id',
        'zona_id',
        'device_id',
        'device_platform',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'user_id' => 'integer',
        'zona_id' => 'integer',
    ];

    public function zona(): BelongsTo
    {
        return $this->belongsTo(Zona::class, 'zona_id');
    }
}
