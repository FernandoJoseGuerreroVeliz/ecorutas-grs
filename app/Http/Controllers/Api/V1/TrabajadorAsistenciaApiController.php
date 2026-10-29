<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class TrabajadorAsistenciaApiController extends Controller
{
    public function estadoHoy(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $ahora = Carbon::now();
        $contratoInfo = $this->validarContrato($personal, $ahora);

        $ciclo = $this->determinarCicloTurno($personal, $ahora);
        $asistenciasHoy = $this->obtenerMarcacionesHoy($personal->id, $ahora, $ciclo['es_madrugada_ayer']);

        $estado = $this->calcularEstadoCiclo($asistenciasHoy, $ciclo);

        return response()->json([
            'success' => true,
            'fecha' => $ciclo['fecha_ciclo'],
            'fecha_actual' => $ahora->format('Y-m-d'),
            'hora_actual' => $ahora->format('H:i:s'),
            'turno_actual' => $ciclo['turno_nombre'],
            'turno_horario' => $ciclo['horario_texto'],
            'cruza_medianoche' => $ciclo['cruza_medianoche'],
            'contrato_vigente' => $contratoInfo['vigente'],
            'contrato_mensaje' => $contratoInfo['mensaje'],
            'registros_count' => $asistenciasHoy->count(),
            'siguiente_tipo' => $estado['siguiente_tipo'],
            'estado_jornada' => $estado['estado_jornada'],
            'estado_mensaje' => $estado['estado_mensaje'],
            'esta_dentro' => $estado['esta_dentro'],
            'turno_sugerido' => $ciclo['turno_nombre'],
            'registros_hoy' => $asistenciasHoy->map(function ($a) {
                return [
                    'id' => $a->id,
                    'fecha' => $a->fecha ? $a->fecha->format('Y-m-d') : '',
                    'hora' => Carbon::parse($a->hora)->format('h:i A'),
                    'hora_24h' => $a->hora,
                    'tipo' => $a->tipo,
                    'turno' => $a->turno,
                    'estado' => $a->estado,
                ];
            }),
        ]);
    }

    public function marcar(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $ahora = Carbon::now();
        $contratoInfo = $this->validarContrato($personal, $ahora);

        if (!$contratoInfo['vigente']) {
            return response()->json([
                'success' => false,
                'message' => $contratoInfo['mensaje'],
            ], 422);
        }

        $ciclo = $this->determinarCicloTurno($personal, $ahora);
        $asistenciasHoy = $this->obtenerMarcacionesHoy($personal->id, $ahora, $ciclo['es_madrugada_ayer']);
        $estado = $this->calcularEstadoCiclo($asistenciasHoy, $ciclo);

        $siguienteTipoEsperado = $estado['siguiente_tipo'];
        $tipoARegistrar = $siguienteTipoEsperado;

        // Validaciones cuando la petición solicita explícitamente un tipo
        if ($request->filled('tipo')) {
            $tipoSolicitado = trim($request->input('tipo'));

            if (!in_array($tipoSolicitado, ['Entrada', 'Salida'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El tipo de marcación debe ser "Entrada" o "Salida".',
                ], 422);
            }

            if ($tipoSolicitado === 'Salida' && $estado['ultimo_tipo'] === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'No puedes registrar una Salida sin haber marcado previamente una Entrada en este turno.',
                ], 422);
            }

            if ($tipoSolicitado === $estado['ultimo_tipo']) {
                $accion = $tipoSolicitado === 'Entrada' ? 'Entrada (ya tienes una activa)' : 'Salida (tu última marca ya fue Salida)';
                return response()->json([
                    'success' => false,
                    'message' => "No es posible registrar doble {$accion}. Debes alternar Entrada y Salida.",
                ], 422);
            }

            $tipoARegistrar = $tipoSolicitado;
        } else {
            // Marcación automática: si por inconsistencia previa no tiene entrada y se esperase salida
            if ($tipoARegistrar === 'Salida' && $estado['ultimo_tipo'] !== 'Entrada') {
                $tipoARegistrar = 'Entrada';
            }
        }

        $asistencia = Asistencia::create([
            'personal_id' => $personal->id,
            'fecha' => $ahora->format('Y-m-d'),
            'hora' => $ahora->format('H:i:s'),
            'turno' => $ciclo['turno_nombre'],
            'tipo' => $tipoARegistrar,
            'estado' => 'Presente',
            'notas' => 'Marcación registrada desde app móvil',
        ]);

        $nuevoSiguienteTipo = ($tipoARegistrar === 'Entrada') ? 'Salida' : 'Entrada';

        return response()->json([
            'success' => true,
            'message' => "Marcación de {$tipoARegistrar} registrada exitosamente a las " . $ahora->format('h:i A'),
            'asistencia' => [
                'id' => $asistencia->id,
                'fecha' => $asistencia->fecha ? $asistencia->fecha->format('Y-m-d') : $ahora->format('Y-m-d'),
                'hora' => Carbon::parse($asistencia->hora)->format('h:i A'),
                'tipo' => $asistencia->tipo,
                'turno' => $asistencia->turno,
                'estado' => $asistencia->estado,
            ],
            'siguiente_tipo' => $nuevoSiguienteTipo,
        ]);
    }

    public function historial(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $historial = Asistencia::where('personal_id', $personal->id)
            ->orderBy('fecha', 'desc')
            ->orderBy('hora', 'desc')
            ->limit(40)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'fecha' => $a->fecha ? $a->fecha->format('d/m/Y') : '',
                    'fecha_iso' => $a->fecha ? $a->fecha->format('Y-m-d') : '',
                    'hora' => $a->hora ? Carbon::parse($a->hora)->format('h:i A') : '',
                    'tipo' => $a->tipo,
                    'turno' => $a->turno,
                    'estado' => $a->estado,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $historial,
        ]);
    }

    /**
     * Valida el contrato laboral del personal.
     *
     * @return array{vigente: bool, mensaje: string}
     */
    private function validarContrato(Personal $personal, Carbon $ahora): array
    {
        $hoy = $ahora->format('Y-m-d');
        $contrato = Contrato::where('personal_id', $personal->id)
            ->where('activo', true)
            ->first();

        if (!$contrato) {
            return [
                'vigente' => false,
                'mensaje' => 'No cuentas con un contrato activo registrado.',
            ];
        }

        $inicio = $contrato->fecha_inicio ? $contrato->fecha_inicio->format('Y-m-d') : null;
        $fin = $contrato->fecha_fin ? $contrato->fecha_fin->format('Y-m-d') : null;

        if ($inicio && $hoy < $inicio) {
            return [
                'vigente' => false,
                'mensaje' => 'Contrato aún no inicia vigencia.',
            ];
        }

        if ($fin && $hoy > $fin) {
            return [
                'vigente' => false,
                'mensaje' => 'Contrato finalizado el ' . Carbon::parse($fin)->format('d/m/Y') . '.',
            ];
        }

        return [
            'vigente' => true,
            'mensaje' => 'Contrato activo y vigente.',
        ];
    }

    /**
     * Determina el turno activo evaluando la hora actual en relación con la programación
     * o catálogo de turnos. Solo activa un turno si la hora actual está dentro de su ventana.
     *
     * @return array{
     *   turno_nombre: string,
     *   fecha_ciclo: string,
     *   fecha_siguiente: string,
     *   cruza_medianoche: bool,
     *   hora_inicio: string,
     *   hora_fin: string,
     *   horario_texto: string,
     *   es_madrugada_ayer: bool
     * }
     */
    public function determinarCicloTurno(Personal $personal, Carbon $ahora): array
    {
        $hoy = $ahora->format('Y-m-d');
        $ayer = $ahora->copy()->subDay()->format('Y-m-d');
        $manana = $ahora->copy()->addDay()->format('Y-m-d');
        $h = (int) $ahora->format('H');

        // 1. Verificar si el trabajador tenía ayer un turno nocturno que cruza medianoche y aún está en curso (< 07:00 AM)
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
                        'es_madrugada_ayer' => true,
                    ];
                }
            }
        }

        // 2. Verificar si tiene programación hoy y si la hora actual está dentro de su ventana operativa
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

                // Si la hora actual está dentro de la ventana de esta programación, activarla
                if ($ahora->gte($inicioCarbon) && $ahora->lte($finCarbon)) {
                    return [
                        'turno_nombre' => $turnoHoy->nombre,
                        'fecha_ciclo' => $hoy,
                        'fecha_siguiente' => $cruza ? $manana : $hoy,
                        'cruza_medianoche' => $cruza,
                        'hora_inicio' => "{$ini}:00",
                        'hora_fin' => "{$fin}:00",
                        'horario_texto' => "{$turnoHoy->hora_inicio_formateada} - {$turnoHoy->hora_fin_formateada}",
                        'es_madrugada_ayer' => false,
                    ];
                }
            }
        }

        // 3. Coincidencia horaria por catálogo general de turnos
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
                        'es_madrugada_ayer' => false,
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
                        'es_madrugada_ayer' => true,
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
                        'es_madrugada_ayer' => false,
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
                'es_madrugada_ayer' => false,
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
                'es_madrugada_ayer' => false,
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
                'es_madrugada_ayer' => $esMadrugada,
            ];
        }
    }

    /**
     * Obtiene TODAS las marcaciones registradas para el día actual.
     * Garantiza que la sección "Marcaciones de hoy" nunca se muestre vacía si el usuario marcó hoy.
     *
     * @return Collection<int, Asistencia>
     */
    public function obtenerMarcacionesHoy(int $personalId, Carbon $ahora, bool $esMadrugadaAyer = false): Collection
    {
        $hoy = $ahora->format('Y-m-d');
        $ayer = $ahora->copy()->subDay()->format('Y-m-d');

        return Asistencia::where('personal_id', $personalId)
            ->where(function ($q) use ($hoy, $ayer, $esMadrugadaAyer) {
                $q->whereDate('fecha', $hoy);
                if ($esMadrugadaAyer) {
                    $q->orWhere(function ($q2) use ($ayer) {
                        $q2->whereDate('fecha', $ayer)->where('turno', 'Noche');
                    });
                }
            })
            ->orderBy('fecha', 'asc')
            ->orderBy('hora', 'asc')
            ->get();
    }

    /**
     * Calcula el estado de la jornada y el siguiente tipo de marcación permitido.
     *
     * Reglas:
     * - Si no hay marcaciones previas en el turno actual: debe iniciar con Entrada.
     * - Si ya tiene marcaciones en este turno: alterna Entrada -> Salida -> Entrada (reingreso)...
     * - No permite doble Entrada consecutiva ni doble Salida consecutiva.
     *
     * @param Collection<int, Asistencia> $asistenciasHoy
     * @param array<string, mixed> $ciclo
     * @return array{
     *   siguiente_tipo: string,
     *   ultimo_tipo: ?string,
     *   estado_jornada: string,
     *   estado_mensaje: string,
     *   esta_dentro: bool
     * }
     */
    public function calcularEstadoCiclo(Collection $asistenciasHoy, array $ciclo): array
    {
        if ($asistenciasHoy->isEmpty()) {
            return [
                'siguiente_tipo' => 'Entrada',
                'ultimo_tipo' => null,
                'estado_jornada' => 'Pendiente de Entrada',
                'estado_mensaje' => 'Aún no has registrado tu entrada para este turno.',
                'esta_dentro' => false,
            ];
        }

        // Evaluar en relación al turno actual
        $turnoActual = $ciclo['turno_nombre'];
        $asistenciasTurno = $asistenciasHoy->where('turno', $turnoActual);

        // Si en este turno específico no tiene marcaciones, siempre debe empezar con Entrada
        if ($asistenciasTurno->isEmpty()) {
            return [
                'siguiente_tipo' => 'Entrada',
                'ultimo_tipo' => null,
                'estado_jornada' => 'Pendiente de Entrada en Turno ' . $turnoActual,
                'estado_mensaje' => "Aún no has registrado entrada en el turno {$turnoActual}.",
                'esta_dentro' => false,
            ];
        }

        $ultimo = $asistenciasTurno->last();
        $horaFormateada = Carbon::parse($ultimo->hora)->format('h:i A');

        if ($ultimo->tipo === 'Entrada') {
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
}
