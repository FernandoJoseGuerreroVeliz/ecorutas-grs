<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrabajadorAsistenciaApiController extends Controller
{
    public function estadoHoy(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $ahora = Carbon::now();
        $hoy = $ahora->format('Y-m-d');

        // Validar contrato activo y vigente
        $contrato = Contrato::where('personal_id', $personal->id)
            ->where('activo', true)
            ->first();

        $contratoVigente = false;
        $contratoMensaje = 'Sin contrato activo registrado.';

        if ($contrato) {
            $inicio = $contrato->fecha_inicio ? $contrato->fecha_inicio->format('Y-m-d') : null;
            $fin = $contrato->fecha_fin ? $contrato->fecha_fin->format('Y-m-d') : null;

            if ($inicio && $hoy < $inicio) {
                $contratoMensaje = 'Contrato aún no inicia vigencia.';
            } elseif ($fin && $hoy > $fin) {
                $contratoMensaje = 'Contrato finalizado el ' . Carbon::parse($fin)->format('d/m/Y') . '.';
            } else {
                $contratoVigente = true;
                $contratoMensaje = 'Contrato activo y vigente.';
            }
        }

        $asistenciasHoy = Asistencia::where('personal_id', $personal->id)
            ->whereDate('fecha', $hoy)
            ->orderBy('hora', 'asc')
            ->get();

        $count = $asistenciasHoy->count();
        if ($count === 0) {
            $siguienteTipo = 'Entrada';
            $estadoJornada = 'Pendiente de Entrada';
        } elseif ($count === 1) {
            $siguienteTipo = 'Salida';
            $estadoJornada = 'En Jornada';
        } else {
            $siguienteTipo = 'Completado';
            $estadoJornada = 'Jornada Completada';
        }

        return response()->json([
            'success' => true,
            'fecha' => $hoy,
            'hora_actual' => $ahora->format('H:i:s'),
            'contrato_vigente' => $contratoVigente,
            'contrato_mensaje' => $contratoMensaje,
            'registros_count' => $count,
            'siguiente_tipo' => $siguienteTipo,
            'estado_jornada' => $estadoJornada,
            'turno_sugerido' => $this->calcularTurnoPorHora($ahora),
            'registros_hoy' => $asistenciasHoy->map(function ($a) {
                return [
                    'id' => $a->id,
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
        $hoy = $ahora->format('Y-m-d');
        $horaStr = $ahora->format('H:i:s');

        // Validar contrato
        $contrato = Contrato::where('personal_id', $personal->id)
            ->where('activo', true)
            ->first();

        if (!$contrato) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con un contrato activo registrado para marcar asistencia.',
            ], 422);
        }

        $inicio = $contrato->fecha_inicio ? $contrato->fecha_inicio->format('Y-m-d') : null;
        $fin = $contrato->fecha_fin ? $contrato->fecha_fin->format('Y-m-d') : null;
        if (($inicio && $hoy < $inicio) || ($fin && $hoy > $fin)) {
            return response()->json([
                'success' => false,
                'message' => 'Tu contrato no se encuentra vigente para la fecha actual.',
            ], 422);
        }

        $existentes = Asistencia::where('personal_id', $personal->id)
            ->whereDate('fecha', $hoy)
            ->get();

        $count = $existentes->count();
        if ($count >= 2) {
            return response()->json([
                'success' => false,
                'message' => 'Ya completaste tus 2 marcaciones (Entrada y Salida) del dia de hoy.',
            ], 422);
        }

        $tipo = ($count === 0) ? 'Entrada' : 'Salida';
        $turno = $this->calcularTurnoPorHora($ahora);

        $asistencia = Asistencia::create([
            'personal_id' => $personal->id,
            'fecha' => $hoy,
            'hora' => $horaStr,
            'turno' => $turno,
            'tipo' => $tipo,
            'estado' => 'Presente',
            'notas' => 'Marcacion registrada desde app movil',
        ]);

        return response()->json([
            'success' => true,
            'message' => "Marcacion de {$tipo} registrada exitosamente a las " . $ahora->format('h:i A'),
            'asistencia' => [
                'id' => $asistencia->id,
                'fecha' => $asistencia->fecha->format('Y-m-d'),
                'hora' => Carbon::parse($asistencia->hora)->format('h:i A'),
                'tipo' => $asistencia->tipo,
                'turno' => $asistencia->turno,
                'estado' => $asistencia->estado,
            ],
            'siguiente_tipo' => ($count === 0) ? 'Salida' : 'Completado',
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

    private function calcularTurnoPorHora(Carbon $hora): string
    {
        $h = (int) $hora->format('H');

        if ($h >= 6 && $h < 14) {
            return 'Mañana';
        } elseif ($h >= 14 && $h < 22) {
            return 'Tarde';
        } else {
            return 'Noche';
        }
    }
}
