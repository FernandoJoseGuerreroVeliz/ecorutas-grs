<?php

namespace App\Services;

use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AsistenciaCicloService
{
    /**
     * Determina el turno activo según la hora actual y la programación asignada.
     *
     * @return array{
     *   turno_nombre: string,
     *   fecha_ciclo: string,
     *   fecha_siguiente: string,
     *   cruza_medianoche: bool,
     *   hora_inicio: string,
     *   hora_fin: string,
     *   horario_texto: string
     * }
     */
    public static function determinarCicloTurno(Personal $personal, Carbon $ahora): array
    {
        $hoy = $ahora->format('Y-m-d');
        $ayer = $ahora->copy()->subDay()->format('Y-m-d');
        $manana = $ahora->copy()->addDay()->format('Y-m-d');
        $h = (int) $ahora->format('H');

        // 1. Madrugada de turno nocturno iniciado ayer (< 07:00 AM)
        if ($h < 7) {
            $detalleAyer = ProgramacionDetalle::whereDate('fecha', $ayer)
                ->where(function ($q) use ($personal) {
                    $q->where('conductor_id', $personal->id)
                        ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                            $qa->where('personal_id', $personal->id);
                        });
                })
                ->first();

            if ($detalleAyer) {
                $turnoAyer = Turno::where('nombre', $detalleAyer->turno)->first();
                if ($turnoAyer && $turnoAyer->cruza_medianoche) {
                    return [
                        'turno_nombre' => $turnoAyer->nombre,
                        'fecha_ciclo' => $ayer,
                        'fecha_siguiente' => $hoy,
                        'cruza_medianoche' => true,
                        'hora_inicio' => substr((string) $turnoAyer->hora_inicio, 0, 5) . ':00',
                        'hora_fin' => substr((string) $turnoAyer->hora_fin, 0, 5) . ':00',
                        'horario_texto' => "{$turnoAyer->hora_inicio_formateada} - {$turnoAyer->hora_fin_formateada}",
                    ];
                }
            }
        }

        // 2. Programación asignada para hoy (activa solo en su ventana horaria con 1h de margen)
        $detalleHoy = ProgramacionDetalle::whereDate('fecha', $hoy)
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->first();

        if ($detalleHoy) {
            $turnoHoy = Turno::where('nombre', $detalleHoy->turno)->first();
            if ($turnoHoy) {
                $ini = substr((string) $turnoHoy->hora_inicio, 0, 5);
                $fin = substr((string) $turnoHoy->hora_fin, 0, 5);
                $cruza = (bool) $turnoHoy->cruza_medianoche;

                $inicioCarbon = Carbon::parse("{$hoy} {$ini}")->subHour();
                $finCarbon = $cruza
                    ? Carbon::parse("{$hoy} {$fin}")->addDay()->addHour()
                    : Carbon::parse("{$hoy} {$fin}")->addHour();

                if ($ahora->gte($inicioCarbon) && $ahora->lte($finCarbon)) {
                    return [
                        'turno_nombre' => $turnoHoy->nombre,
                        'fecha_ciclo' => $hoy,
                        'fecha_siguiente' => $cruza ? $manana : $hoy,
                        'cruza_medianoche' => $cruza,
                        'hora_inicio' => "{$ini}:00",
                        'hora_fin' => "{$fin}:00",
                        'horario_texto' => "{$turnoHoy->hora_inicio_formateada} - {$turnoHoy->hora_fin_formateada}",
                    ];
                }
            }
        }

        // 3. Coincidencia por catálogo general de turnos activos
        $turnos = Turno::where('estado', 'Activo')->get();
        $horaActual = $ahora->format('H:i');

        foreach ($turnos as $t) {
            $ini = substr((string) $t->hora_inicio, 0, 5);
            $fin = substr((string) $t->hora_fin, 0, 5);

            if ($t->cruza_medianoche) {
                if ($horaActual >= $ini) {
                    return [
                        'turno_nombre' => $t->nombre,
                        'fecha_ciclo' => $hoy,
                        'fecha_siguiente' => $manana,
                        'cruza_medianoche' => true,
                        'hora_inicio' => "{$ini}:00",
                        'hora_fin' => "{$fin}:00",
                        'horario_texto' => "{$t->hora_inicio_formateada} - {$t->hora_fin_formateada}",
                    ];
                } elseif ($horaActual < $fin) {
                    return [
                        'turno_nombre' => $t->nombre,
                        'fecha_ciclo' => $ayer,
                        'fecha_siguiente' => $hoy,
                        'cruza_medianoche' => true,
                        'hora_inicio' => "{$ini}:00",
                        'hora_fin' => "{$fin}:00",
                        'horario_texto' => "{$t->hora_inicio_formateada} - {$t->hora_fin_formateada}",
                    ];
                }
            } else {
                if ($horaActual >= $ini && $horaActual < $fin) {
                    return [
                        'turno_nombre' => $t->nombre,
                        'fecha_ciclo' => $hoy,
                        'fecha_siguiente' => $hoy,
                        'cruza_medianoche' => false,
                        'hora_inicio' => "{$ini}:00",
                        'hora_fin' => "{$fin}:00",
                        'horario_texto' => "{$t->hora_inicio_formateada} - {$t->hora_fin_formateada}",
                    ];
                }
            }
        }

        // 4. Default por franja horaria estándar
        if ($h >= 6 && $h < 14) {
            return [
                'turno_nombre' => 'Mañana',
                'fecha_ciclo' => $hoy,
                'fecha_siguiente' => $hoy,
                'cruza_medianoche' => false,
                'hora_inicio' => '06:00:00',
                'hora_fin' => '14:00:00',
                'horario_texto' => '06:00 - 14:00',
            ];
        } elseif ($h >= 14 && $h < 22) {
            return [
                'turno_nombre' => 'Tarde',
                'fecha_ciclo' => $hoy,
                'fecha_siguiente' => $hoy,
                'cruza_medianoche' => false,
                'hora_inicio' => '14:00:00',
                'hora_fin' => '22:00:00',
                'horario_texto' => '14:00 - 22:00',
            ];
        } else {
            $esMadrugada = ($h < 6);
            return [
                'turno_nombre' => 'Noche',
                'fecha_ciclo' => $esMadrugada ? $ayer : $hoy,
                'fecha_siguiente' => $esMadrugada ? $hoy : $manana,
                'cruza_medianoche' => true,
                'hora_inicio' => '22:00:00',
                'hora_fin' => '06:00:00',
                'horario_texto' => '22:00 - 06:00',
            ];
        }
    }

    /**
     * Obtiene exclusivamente las marcaciones del turno actual,
     * ordenadas de la más reciente a la más antigua.
     *
     * @param array<string, mixed> $ciclo
     * @return Collection<int, Asistencia>
     */
    public static function obtenerAsistenciasTurno(int $personalId, array $ciclo): Collection
    {
        return Asistencia::where('personal_id', $personalId)
            ->where('turno', $ciclo['turno_nombre'])
            ->where(function ($q) use ($ciclo) {
                if ($ciclo['cruza_medianoche']) {
                    $q->whereDate('fecha', $ciclo['fecha_ciclo'])
                        ->orWhereDate('fecha', $ciclo['fecha_siguiente']);
                } else {
                    $q->whereDate('fecha', $ciclo['fecha_ciclo']);
                }
            })
            ->orderBy('fecha', 'desc')
            ->orderBy('hora', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    /**
     * Calcula el estado de la jornada basándose en la última marcación del turno.
     *
     * @param Collection<int, Asistencia> $asistenciasTurno (descendente: primera es más reciente)
     * @return array{
     *   siguiente_tipo: string,
     *   ultimo_tipo: ?string,
     *   estado_jornada: string,
     *   estado_mensaje: string,
     *   esta_dentro: bool
     * }
     */
    public static function calcularEstadoCiclo(Collection $asistenciasTurno): array
    {
        if ($asistenciasTurno->isEmpty()) {
            return [
                'siguiente_tipo' => 'Entrada',
                'ultimo_tipo' => null,
                'estado_jornada' => 'Pendiente de Entrada',
                'estado_mensaje' => 'Aún no has registrado tu entrada para este turno.',
                'esta_dentro' => false,
            ];
        }

        $masReciente = $asistenciasTurno->first();
        $horaFormateada = Carbon::parse($masReciente->hora)->format('h:i A');

        if ($masReciente->tipo === 'Entrada') {
            return [
                'siguiente_tipo' => 'Salida',
                'ultimo_tipo' => 'Entrada',
                'estado_jornada' => 'En Jornada',
                'estado_mensaje' => "Entrada registrada a las {$horaFormateada}. Estás en jornada activa.",
                'esta_dentro' => true,
            ];
        }

        return [
            'siguiente_tipo' => 'Entrada',
            'ultimo_tipo' => 'Salida',
            'estado_jornada' => 'Salida Registrada / En Pausa',
            'estado_mensaje' => "Última salida registrada a las {$horaFormateada}. Puedes registrar tu reingreso.",
            'esta_dentro' => false,
        ];
    }

    /**
     * Valida si un tipo solicitado (Entrada o Salida) es válido según el historial del turno.
     *
     * @return ?string Mensaje de error si es inválido, o null si es válido.
     */
    public static function validarSecuencia(Collection $asistenciasTurno, string $tipoSolicitado): ?string
    {
        $estado = self::calcularEstadoCiclo($asistenciasTurno);

        if ($tipoSolicitado === 'Salida' && $estado['ultimo_tipo'] === null) {
            return 'No puedes registrar una Salida sin haber marcado previamente una Entrada en este turno.';
        }

        if ($tipoSolicitado === $estado['ultimo_tipo']) {
            $accion = $tipoSolicitado === 'Entrada' ? 'Entrada (ya tienes una activa)' : 'Salida (tu última marca ya fue Salida)';
            return "No es posible registrar doble {$accion}. Debes alternar Entrada y Salida.";
        }

        return null;
    }
}
