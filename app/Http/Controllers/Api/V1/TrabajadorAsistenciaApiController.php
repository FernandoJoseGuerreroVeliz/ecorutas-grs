<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\ProgramacionDetalleTurnoPersonal;
use App\Services\AsistenciaCicloService;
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
        $contratoInfo = $this->validarContrato($personal, $ahora);

        $ciclo = AsistenciaCicloService::determinarCicloTurno($personal, $ahora);
        $asistenciasTurno = AsistenciaCicloService::obtenerAsistenciasTurno($personal->id, $ciclo);
        $estado = AsistenciaCicloService::calcularEstadoCiclo($asistenciasTurno, $personal->id);

        if ($asistenciasTurno->isEmpty() && $estado['esta_dentro']) {
            $ultimaGlobal = AsistenciaCicloService::obtenerUltimaAsistenciaGlobal($personal->id);
            if ($ultimaGlobal) {
                $asistenciasTurno = collect([$ultimaGlobal]);
            }
        }

        $registrosFormateados = $asistenciasTurno->map(function ($a) {
            return [
                'id' => $a->id,
                'fecha' => $a->fecha ? $a->fecha->format('Y-m-d') : '',
                'hora' => Carbon::parse($a->hora)->format('h:i A'),
                'hora_24h' => $a->hora,
                'tipo' => $a->tipo,
                'turno' => $a->turno,
                'estado' => $a->estado,
            ];
        })->values();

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
            'registros_count' => $asistenciasTurno->count(),
            'siguiente_tipo' => $estado['siguiente_tipo'],
            'estado_jornada' => $estado['estado_jornada'],
            'estado_mensaje' => $estado['estado_mensaje'],
            'esta_dentro' => $estado['esta_dentro'],
            'turno_sugerido' => $ciclo['turno_nombre'],
            'registros_turno' => $registrosFormateados,
            'registros_hoy' => $registrosFormateados,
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

        $ciclo = AsistenciaCicloService::determinarCicloTurno($personal, $ahora);
        $asistenciasTurno = AsistenciaCicloService::obtenerAsistenciasTurno($personal->id, $ciclo);
        $estado = AsistenciaCicloService::calcularEstadoCiclo($asistenciasTurno, $personal->id);

        $tipoARegistrar = $estado['siguiente_tipo'];

        if ($request->filled('tipo')) {
            $tipoSolicitado = trim($request->input('tipo'));

            if (!in_array($tipoSolicitado, ['Entrada', 'Salida'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El tipo de marcación debe ser "Entrada" o "Salida".',
                ], 422);
            }

            if ($error = AsistenciaCicloService::validarSecuencia($asistenciasTurno, $tipoSolicitado, $personal->id)) {
                return response()->json([
                    'success' => false,
                    'message' => $error,
                ], 422);
            }

            $tipoARegistrar = $tipoSolicitado;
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

        if ($tipoARegistrar === 'Entrada') {
            ProgramacionDetalleTurnoPersonal::where('personal_id', $personal->id)
                ->where('estado', 'Pendiente')
                ->whereHas('detalle', function ($q) {
                    $q->where('estado', 'En Curso')
                        ->whereDate('fecha', today());
                })
                ->update([
                    'estado' => 'En Curso',
                    'hora_inicio' => $ahora,
                ]);
        }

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

        $asistencias = Asistencia::where('personal_id', $personal->id)
            ->orderByDesc('fecha')
            ->orderByDesc('hora')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $data = $asistencias->map(function ($a) {
            return [
                'id' => $a->id,
                'fecha' => $a->fecha ? $a->fecha->format('d/m/Y') : '',
                'fecha_iso' => $a->fecha ? $a->fecha->format('Y-m-d') : '',
                'hora' => $a->hora ? Carbon::parse($a->hora)->format('h:i A') : '',
                'tipo' => $a->tipo,
                'turno' => $a->turno,
                'estado' => $a->estado,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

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
}
