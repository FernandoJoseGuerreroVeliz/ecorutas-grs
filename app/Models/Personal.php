<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;

class Personal extends Model
{
    use HasApiTokens;

    protected $table = 'personals';

    protected $fillable = [
        'dni',
        'tipo_personal_id',
        'nombres',
        'apellidos',
        'fecha_nacimiento',
        'telefono',
        'email',
        'estado',
        'password',
        'direccion',
        'licencia',
        'foto',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'password' => 'hashed',
    ];

    protected $appends = [
        'nombre_completo',
        'foto_url',
    ];

    public function tipoPersonal()
    {
        return $this->belongsTo(TipoPersonal::class, 'tipo_personal_id');
    }

    public function contratos()
    {
        return $this->hasMany(Contrato::class, 'personal_id');
    }

    public function contratoActivo()
    {
        return $this->hasOne(Contrato::class, 'personal_id')->where('activo', true);
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'personal_id');
    }

    public function vacaciones()
    {
        return $this->hasMany(Vacacion::class, 'personal_id');
    }

    public function diasVacacionesDisponibles(?int $anio = null): int
    {
        $anio = $anio ?: (int) now()->format('Y');

        $diasAprobados = (int) $this->vacaciones()
            ->where('estado', 'Aprobado')
            ->whereYear('fecha_inicio', $anio)
            ->sum('dias_solicitados');

        return max(0, 30 - $diasAprobados);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }

    public function getFotoUrlAttribute(): string
    {
        $version = $this->updated_at ? $this->updated_at->timestamp : time();

        if ($this->foto) {
            if (str_starts_with($this->foto, 'http://') || str_starts_with($this->foto, 'https://')) {
                return "{$this->foto}?v={$version}";
            }
            if (file_exists(public_path('storage/' . $this->foto))) {
                return asset('storage/' . $this->foto) . "?v={$version}";
            }
            return "{$this->foto}?v={$version}";
        }

        $name = urlencode($this->nombre_completo ?: 'Usuario');
        return "https://ui-avatars.com/api/?name={$name}&background=2d3b23&color=ffffff&size=200";
    }
}

