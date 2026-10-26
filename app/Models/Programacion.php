<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Programación de recojo generada a partir de un grupo de personal para un rango de fechas.
 */
class Programacion extends Model
{
    use HasFactory;

    public const ESTADOS = ['Programada', 'Finalizada'];

    protected $table = 'programaciones';

    protected $fillable = [
        'grupo_personal_id',
        'grupo_nombre',
        'fecha_inicio',
        'fecha_fin',
        'turno',
        'zona_id',
        'vehiculo_id',
        'conductor_id',
        'dias',
        'estado',
    ];

    protected $casts = [
        'fecha_inicio' => 'date:Y-m-d',
        'fecha_fin' => 'date:Y-m-d',
        'dias' => 'array',
    ];

    protected static function booted(): void
    {
        // Código automático: PROG-2026-001, PROG-2026-002...
        static::created(function (Programacion $programacion) {
            $codigo = sprintf('PROG-%s-%03d', $programacion->created_at->format('Y'), $programacion->id);
            DB::table('programaciones')->where('id', $programacion->id)->update(['codigo' => $codigo]);
            $programacion->setAttribute('codigo', $codigo);
            $programacion->syncOriginalAttribute('codigo');
        });
    }

    /**
     * Fechas (Y-m-d) del rango cuyo día de la semana (ISO: 1 = lunes ... 7 = domingo) está en $dias.
     *
     * @param  array<int, int>  $dias
     * @return array<int, string>
     */
    public static function fechasProgramadas(CarbonInterface $inicio, CarbonInterface $fin, array $dias): array
    {
        $fechas = [];

        for ($dia = $inicio->copy()->startOfDay(); $dia->lte($fin); $dia->addDay()) {
            if (in_array($dia->dayOfWeekIso, $dias, true)) {
                $fechas[] = $dia->format('Y-m-d');
            }
        }

        return $fechas;
    }

    public function grupoPersonal(): BelongsTo
    {
        return $this->belongsTo(GrupoPersonal::class, 'grupo_personal_id');
    }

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
        return $this->belongsToMany(Personal::class, 'programacion_ayudante', 'programacion_id', 'personal_id');
    }

    public function historial(): HasMany
    {
        return $this->hasMany(ProgramacionHistorial::class, 'programacion_id')->latest('id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(ProgramacionDetalle::class, 'programacion_id')->orderBy('fecha');
    }
}
