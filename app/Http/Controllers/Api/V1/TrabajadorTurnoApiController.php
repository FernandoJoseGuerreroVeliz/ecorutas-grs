<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\ProgramacionDetalleTurnoPersonal;
use App\Models\Turno;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TrabajadorTurnoApiController extends Controller
{
    public function turnoHoy(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $hoy = Carbon::today()->format('Y-m-d');

        // Buscar si el trabajador esta programado hoy como conductor o ayudante
        $detalle = ProgramacionDetalle::whereDate('fecha', $hoy)
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->with([
                'vehiculo:id,placa,modelo,capacidad,capacidad_personas',
                'conductor:id,nombres,apellidos,dni',
                'ayudantes:id,nombres,apellidos,dni',
            ])
            ->first();

        if (!$detalle) {
            return response()->json([
                'success' => true,
                'tiene_programacion' => false,
                'message' => 'No tienes un turno operativo programado para el dia de hoy.',
            ]);
        }

        $zona = null;
        if ($detalle->zona_id) {
            $zona = \App\Models\Zona::conGeoJson()
                ->with(['rutas' => function ($q) {
                    $q->where('estado', 'Activa')->with(['puntos' => function ($qp) {
                        $qp->conCoordenadas()->orderBy('orden');
                    }]);
                }])
                ->find($detalle->zona_id);
        }

        $esConductor = (int) $detalle->conductor_id === (int) $personal->id;
        $rolEnTurno = $esConductor ? 'Conductor' : 'Ayudante';

        // Obtener o inicializar registro individual de turno
        $turnoPersonal = ProgramacionDetalleTurnoPersonal::firstOrCreate(
            [
                'programacion_detalle_id' => $detalle->id,
                'personal_id' => $personal->id,
            ],
            [
                'rol_en_turno' => $rolEnTurno,
                'estado' => 'Pendiente',
            ]
        );

        // Verificar asistencia de entrada del turno o fecha actual
        $turnoLimpio = trim((string) $detalle->turno);
        $turnoPrefijo = explode(' ', $turnoLimpio)[0];

        $asistenciaEntrada = Asistencia::where('personal_id', $personal->id)
            ->where('tipo', 'Entrada')
            ->where(function ($q) use ($turnoLimpio, $turnoPrefijo) {
                $q->where('turno', $turnoLimpio)
                    ->orWhere('turno', 'like', $turnoPrefijo . '%')
                    ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turnoLimpio)])
                    ->orWhereRaw('LOWER(turno) LIKE ?', [mb_strtolower($turnoPrefijo) . '%']);
            })
            ->where(function ($q) use ($detalle, $hoy) {
                $q->whereDate('fecha', $hoy);
                if ($detalle->fecha) {
                    $q->orWhereDate('fecha', $detalle->fecha->format('Y-m-d'));
                }
            })
            ->first();

        $entradaMarcada = $asistenciaEntrada !== null;

        // Horario y color del turno
        $turnoCatalogo = Turno::where('nombre', $detalle->turno)->first();
        $horarioTurno = $turnoCatalogo ? "{$turnoCatalogo->hora_inicio} - {$turnoCatalogo->hora_fin}" : '';
        $colorTurno = $turnoCatalogo ? $turnoCatalogo->color : '#16a34a';

        return response()->json([
            'success' => true,
            'tiene_programacion' => true,
            'programacion_detalle_id' => $detalle->id,
            'fecha' => $detalle->fecha->format('Y-m-d'),
            'turno' => $detalle->turno,
            'horario_turno' => $horarioTurno,
            'color_turno' => $colorTurno,
            'estado_camion' => $detalle->estado,
            'rol_en_turno' => $rolEnTurno,
            'es_conductor' => $esConductor,
            'estado_turno_personal' => $turnoPersonal->estado,
            'hora_inicio_personal' => $turnoPersonal->hora_inicio ? $turnoPersonal->hora_inicio->format('h:i A') : null,
            'hora_fin_personal' => $turnoPersonal->hora_fin ? $turnoPersonal->hora_fin->format('h:i A') : null,
            'asistencia_entrada_marcada' => $entradaMarcada,
            'asistencia_entrada_hora' => $entradaMarcada ? Carbon::parse($asistenciaEntrada->hora)->format('h:i A') : null,
            'puede_iniciar_turno' => $entradaMarcada && $turnoPersonal->estado === 'Pendiente',
            'vehiculo' => $detalle->vehiculo ? [
                'id' => $detalle->vehiculo->id,
                'placa' => $detalle->vehiculo->placa,
                'modelo' => $detalle->vehiculo->modelo ?? '',
                'capacidad' => $detalle->vehiculo->capacidad ?? 0,
            ] : null,
            'conductor' => $detalle->conductor ? [
                'id' => $detalle->conductor->id,
                'nombre' => $detalle->conductor->nombre_completo,
                'dni' => $detalle->conductor->dni,
                'es_el_usuario' => $esConductor,
            ] : null,
            'ayudantes' => $detalle->ayudantes->map(fn ($p) => [
                'id' => $p->id,
                'nombre' => $p->nombre_completo,
                'dni' => $p->dni,
            ]),
            'zona' => $zona ? [
                'id' => $zona->id,
                'nombre' => $zona->nombre,
                'codigo' => $zona->codigo ?? '',
                'perimetro_geojson' => $zona->perimetro_geojson,
                'rutas' => $zona->rutas->map(fn ($r) => [
                    'id' => $r->id,
                    'nombre' => $r->nombre,
                    'codigo' => $r->codigo ?? '',
                    'distancia_m' => $r->distancia_m,
                    'duracion_s' => $r->duracion_s,
                    'puntos' => $r->puntos->map(fn ($pt) => [
                        'id' => $pt->id,
                        'orden' => $pt->orden,
                        'tipo' => $pt->tipo,
                        'direccion' => $pt->direccion ?? '',
                        'lat' => (float) $pt->lat,
                        'lng' => (float) $pt->lng,
                    ]),
                ]),
            ] : null,
        ]);
    }

    public function iniciarTurno(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $hoy = Carbon::today()->format('Y-m-d');

        $detalle = ProgramacionDetalle::whereDate('fecha', $hoy)
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->first();

        if (!$detalle) {
            return response()->json(['success' => false, 'message' => 'No tienes un turno asignado para hoy.'], 404);
        }

        $turnoLimpio = trim((string) $detalle->turno);
        $turnoPrefijo = explode(' ', $turnoLimpio)[0];

        // Validar que haya marcado asistencia de entrada en este turno
        $asistenciaEntrada = Asistencia::where('personal_id', $personal->id)
            ->whereDate('fecha', $hoy)
            ->where('tipo', 'Entrada')
            ->where(function ($q) use ($turnoLimpio, $turnoPrefijo) {
                $q->where('turno', $turnoLimpio)
                    ->orWhere('turno', 'like', $turnoPrefijo . '%')
                    ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turnoLimpio)])
                    ->orWhereRaw('LOWER(turno) LIKE ?', [mb_strtolower($turnoPrefijo) . '%']);
            })
            ->first();

        if (!$asistenciaEntrada) {
            return response()->json([
                'success' => false,
                'message' => 'Primero debes registrar tu asistencia de Entrada antes de iniciar el turno.',
            ], 422);
        }

        $esConductor = (int) $detalle->conductor_id === (int) $personal->id;
        $rolEnTurno = $esConductor ? 'Conductor' : 'Ayudante';

        $turnoPersonal = ProgramacionDetalleTurnoPersonal::firstOrCreate(
            ['programacion_detalle_id' => $detalle->id, 'personal_id' => $personal->id],
            ['rol_en_turno' => $rolEnTurno, 'estado' => 'Pendiente']
        );

        if ($turnoPersonal->estado === 'En Curso') {
            return response()->json([
                'success' => true,
                'message' => 'Tu turno ya se encuentra en curso.',
                'estado' => 'En Curso',
                'es_conductor' => $esConductor,
            ]);
        }

        $ahora = Carbon::now();
        $turnoPersonal->estado = 'En Curso';
        $turnoPersonal->hora_inicio = $ahora;
        $turnoPersonal->save();

        // Si es Conductor, se pone en marcha el recorrido del camion
        if ($esConductor) {
            $detalle->estado = 'En Curso';
            $detalle->hora_inicio_recorrido = $ahora;
            $detalle->save();
        }

        return response()->json([
            'success' => true,
            'message' => $esConductor
                ? 'Turno de Conductor iniciado. La transmision GPS del camion ha sido activada.'
                : 'Turno de Ayudante iniciado exitosamente.',
            'estado' => 'En Curso',
            'es_conductor' => $esConductor,
            'hora_inicio' => $ahora->format('h:i A'),
        ]);
    }

    public function finalizarTurno(Request $request): JsonResponse
    {
        $personal = $request->user();
        if (!$personal instanceof Personal) {
            return response()->json(['success' => false, 'message' => 'Acceso exclusivo para trabajadores.'], 403);
        }

        $hoy = Carbon::today()->format('Y-m-d');

        $detalle = ProgramacionDetalle::whereDate('fecha', $hoy)
            ->where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                    ->orWhereHas('ayudantes', function ($qa) use ($personal) {
                        $qa->where('personal_id', $personal->id);
                    });
            })
            ->first();

        if (!$detalle) {
            return response()->json(['success' => false, 'message' => 'No tienes un turno asignado para hoy.'], 404);
        }

        $esConductor = (int) $detalle->conductor_id === (int) $personal->id;

        $turnoPersonal = ProgramacionDetalleTurnoPersonal::where('programacion_detalle_id', $detalle->id)
            ->where('personal_id', $personal->id)
            ->first();

        $ahora = Carbon::now();
        if ($turnoPersonal) {
            $turnoPersonal->estado = 'Finalizado';
            $turnoPersonal->hora_fin = $ahora;
            $turnoPersonal->save();
        }

        // Si es conductor, se finaliza el recorrido general del camion
        if ($esConductor) {
            $detalle->estado = 'Finalizado';
            $detalle->hora_fin_recorrido = $ahora;
            $detalle->save();
        }

        return response()->json([
            'success' => true,
            'message' => 'Turno finalizado exitosamente. No olvides marcar tu asistencia de Salida.',
            'estado' => 'Finalizado',
            'hora_fin' => $ahora->format('h:i A'),
        ]);
    }
}
