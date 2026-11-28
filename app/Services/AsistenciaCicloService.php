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

        // 0. Si el trabajador tiene actualmente una programación 'En Curso' (incluso si cruzó medianoche)
        $detalleEnCurso = ProgramacionDetalle::where('estado', 'En Curso')
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->first();

        if ($detalleEnCurso) {
            $turnoEnCurso = Turno::where('nombre', $detalleEnCurso->turno)->first();
            $fechaDetalle = $detalleEnCurso->fecha ? $detalleEnCurso->fecha->format('Y-m-d') : $hoy;
            $cruza = ($fechaDetalle !== $hoy) || (bool) ($turnoEnCurso?->cruza_medianoche ?? false);
            $ini = $turnoEnCurso ? substr((string) $turnoEnCurso->hora_inicio, 0, 5) : '06:00';
            $fin = $turnoEnCurso ? substr((string) $turnoEnCurso->hora_fin, 0, 5) : '22:00';

            return [
                'turno_nombre' => $turnoEnCurso?->nombre ?? ($detalleEnCurso->turno ?: 'Turno Actual'),
                'fecha_ciclo' => $fechaDetalle,
                'fecha_siguiente' => $hoy,
                'cruza_medianoche' => $cruza,
                'hora_inicio' => "{$ini}:00",
                'hora_fin' => "{$fin}:00",
                'horario_texto' => $turnoEnCurso
                    ? "{$turnoEnCurso->hora_inicio_formateada} - {$turnoEnCurso->hora_fin_formateada}"
                    : "{$ini} - {$fin}",
            ];
        }

        // 1. Madrugada de turno nocturno iniciado ayer (< 07:00 AM)
        if ($h < 7) {
            $detallesAyer = ProgramacionDetalle::whereDate('fecha', $ayer)
                ->where('estado', '!=', 'Cancelado')
                ->where(function ($q) use ($personal) {
                    $q->where('conductor_id', $personal->id)
                        ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                            $qa->where('personal_id', $personal->id);
                        });
                })
                ->get();

            foreach ($detallesAyer as $detalleAyer) {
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
        $detallesHoy = ProgramacionDetalle::whereDate('fecha', $hoy)
            ->where('estado', '!=', 'Cancelado')
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->get();

        foreach ($detallesHoy as $detalleHoy) {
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

        // 2.1 Si el trabajador tiene programación para hoy pero marca con anticipación
        if ($detallesHoy->isNotEmpty()) {
            $detalleAsignado = $detallesHoy->first();
            $turnoHoy = Turno::where('nombre', $detalleAsignado->turno)->first();
            if ($turnoHoy) {
                $ini = substr((string) $turnoHoy->hora_inicio, 0, 5);
                $fin = substr((string) $turnoHoy->hora_fin, 0, 5);
                $cruza = (bool) $turnoHoy->cruza_medianoche;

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
        $turnoLimpio = trim((string) $ciclo['turno_nombre']);
        $turnoPrefijo = explode(' ', $turnoLimpio)[0];

        return Asistencia::where('personal_id', $personalId)
            ->where(function ($q) use ($turnoLimpio, $turnoPrefijo) {
                $q->where('turno', $turnoLimpio)
                    ->orWhere('turno', 'like', $turnoPrefijo . '%')
                    ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turnoLimpio)])
                    ->orWhereRaw('LOWER(turno) LIKE ?', [mb_strtolower($turnoPrefijo) . '%']);
            })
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
     * Obtiene la última marcación global del colaborador sin importar fecha ni turno,
     * para arrastrar una Entrada abierta en caso haya olvidado marcar su Salida.
     */
    public static function obtenerUltimaAsistenciaGlobal(int $personalId): ?Asistencia
    {
        return Asistencia::where('personal_id', $personalId)
            ->orderBy('fecha', 'desc')
            ->orderBy('hora', 'desc')
            ->orderBy('id', 'desc')
            ->first();
    }

    /**
     * Calcula el estado de la jornada basándose en la última marcación del turno
     * y arrastrando cualquier Entrada abierta de turnos o días anteriores.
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
    public static function calcularEstadoCiclo(Collection $asistenciasTurno, ?int $personalId = null): array
    {
        $masReciente = $asistenciasTurno->first();

        if ($personalId === null && $masReciente !== null) {
            $personalId = (int) $masReciente->personal_id;
        }

        if ($personalId !== null) {
            $ultimaGlobal = self::obtenerUltimaAsistenciaGlobal($personalId);
            if ($masReciente === null && $ultimaGlobal !== null && $ultimaGlobal->tipo === 'Entrada') {
                $masReciente = $ultimaGlobal;
            } elseif ($masReciente !== null && $ultimaGlobal !== null && $ultimaGlobal->id !== $masReciente->id) {
                $masReciente = $ultimaGlobal;
            }
        }

        if ($masReciente === null) {
            return [
                'siguiente_tipo' => 'Entrada',
                'ultimo_tipo' => null,
                'estado_jornada' => 'Pendiente de Entrada',
                'estado_mensaje' => 'Aún no has registrado tu entrada para este turno.',
                'esta_dentro' => false,
            ];
        }

        $horaFormateada = Carbon::parse($masReciente->hora)->format('h:i A');
        $esArrastrada = $asistenciasTurno->isEmpty() || ! $asistenciasTurno->contains('id', $masReciente->id);

        if ($masReciente->tipo === 'Entrada') {
            $mensaje = $esArrastrada
                ? "Tienes una Entrada pendiente de cerrar ({$masReciente->turno} - {$horaFormateada}). Primero debes marcar tu Salida."
                : "Entrada registrada a las {$horaFormateada}. Estás en jornada activa.";

            return [
                'siguiente_tipo' => 'Salida',
                'ultimo_tipo' => 'Entrada',
                'estado_jornada' => $esArrastrada ? 'Salida Pendiente (Turno Anterior)' : 'En Jornada',
                'estado_mensaje' => $mensaje,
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
     * Valida si un tipo solicitado (Entrada o Salida) es válido según el historial del turno y arrastre global.
     *
     * @return ?string Mensaje de error si es inválido, o null si es válido.
     */
    public static function validarSecuencia(Collection $asistenciasTurno, string $tipoSolicitado, ?int $personalId = null): ?string
    {
        $estado = self::calcularEstadoCiclo($asistenciasTurno, $personalId);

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
