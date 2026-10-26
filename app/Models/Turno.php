<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Turno extends Model
{
    use HasFactory;

    protected $table = 'turnos';

    protected $fillable = [
        'nombre',
        'hora_inicio',
        'hora_fin',
        'total_horas',
        'cruza_medianoche',
        'color',
        'descripcion',
        'estado',
        'es_protegido',
    ];

    protected $casts = [
        'cruza_medianoche' => 'boolean',
        'es_protegido' => 'boolean',
        'total_horas' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Turno $turno): void {
            $turno->calcularMetricas();
        });
    }

    public function calcularMetricas(): void
    {
        $inicioStr = substr((string) $this->hora_inicio, 0, 5);
        $finStr = substr((string) $this->hora_fin, 0, 5);

        if ($inicioStr === '' || $finStr === '') {
            return;
        }

        $inicio = Carbon::createFromFormat('H:i', $inicioStr);
        $fin = Carbon::createFromFormat('H:i', $finStr);

        $inicioMinutos = ($inicio->hour * 60) + $inicio->minute;
        $finMinutos = ($fin->hour * 60) + $fin->minute;

        if ($finMinutos <= $inicioMinutos) {
            $this->cruza_medianoche = true;
            $minutos = (1440 - $inicioMinutos) + $finMinutos;
        } else {
            $this->cruza_medianoche = false;
            $minutos = $finMinutos - $inicioMinutos;
        }

        $this->total_horas = round($minutos / 60, 2);
    }

    public function getHoraInicioFormateadaAttribute(): string
    {
        return substr((string) $this->hora_inicio, 0, 5);
    }

    public function getHoraFinFormateadaAttribute(): string
    {
        return substr((string) $this->hora_fin, 0, 5);
    }

    public function getHorarioAttribute(): string
    {
        return "{$this->hora_inicio_formateada} - {$this->hora_fin_formateada}";
    }

    public function gruposPersonal(): HasMany
    {
        return $this->hasMany(GrupoPersonal::class, 'turno', 'nombre');
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class, 'turno', 'nombre');
    }

    public function programacionDetalles(): HasMany
    {
        return $this->hasMany(ProgramacionDetalle::class, 'turno', 'nombre');
    }

    /**
     * Devuelve mapa de turnos activos con su horario formateado.
     *
     * @return array<string, string>
     */
    public static function mapaTurnos(): array
    {
        try {
            if (Schema::hasTable('turnos')) {
                $turnos = static::query()
                    ->where('estado', 'Activo')
                    ->orderBy('hora_inicio')
                    ->get();

                if ($turnos->isNotEmpty()) {
                    return $turnos->pluck('horario', 'nombre')->toArray();
                }
            }
        } catch (\Throwable) {
        }

        return GrupoPersonal::TURNOS;
    }
}
