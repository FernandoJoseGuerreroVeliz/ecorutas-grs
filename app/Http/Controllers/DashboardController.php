<?php

namespace App\Http\Controllers;

use App\Models\Asistencia;
use App\Models\Motivo;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use App\Models\ProgramacionDetalleCambio;
use App\Models\Turno;
use App\Models\Vacacion;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $fecha = $request->filled('fecha') ? $request->fecha : Carbon::today()->format('Y-m-d');
        $turnoSeleccionado = $request->filled('turno') ? $request->turno : 'Todos';

        try {
            $turnos = array_keys(Turno::mapaTurnos());
        } catch (\Throwable) {
            $turnos = ['Mañana', 'Tarde', 'Noche'];
        }
        if (empty($turnos)) {
            $turnos = ['Mañana', 'Tarde', 'Noche'];
        }

        $query = ProgramacionDetalle::with([
            'zona',
            'vehiculo',
            'conductor.tipoPersonal',
            'ayudantes.tipoPersonal',
            'programacion.grupoPersonal',
        ])->whereDate('fecha', $fecha);

        if ($turnoSeleccionado !== 'Todos') {
            $query->where('turno', $turnoSeleccionado);
        }

        $detalles = $query->orderBy('id')->get();

        $cards = [];
        $totalProgramaciones = $detalles->count();
        $programacionesCompletas = 0;
        $programacionesIncompletas = 0;
        $totalPersonalFaltante = 0;

        foreach ($detalles as $detalle) {
            $evaluacion = $this->evaluarAsistenciaDetalle($detalle);

            if ($evaluacion['es_completo']) {
                $programacionesCompletas++;
            } else {
                $programacionesIncompletas++;
            }

            $totalPersonalFaltante += $evaluacion['faltantes_count'];

            $grupoNombre = '—';
            if ($detalle->programacion && $detalle->programacion->grupo_nombre) {
                $grupoNombre = $detalle->programacion->grupo_nombre;
            } elseif ($detalle->programacion && $detalle->programacion->grupoPersonal) {
                $grupoNombre = $detalle->programacion->grupoPersonal->nombre;
            }

            $cards[] = [
                'detalle_id' => $detalle->id,
                'zona_nombre' => $detalle->zona ? $detalle->zona->nombre : 'Zona sin asignar',
                'turno' => $detalle->turno,
                'grupo_nombre' => $grupoNombre,
                'vehiculo_placa' => $detalle->vehiculo ? $detalle->vehiculo->placa : '—',
                'vehiculo_modelo' => $detalle->vehiculo ? ($detalle->vehiculo->modelo ?? '') : '',
                'es_completo' => $evaluacion['es_completo'],
                'presentes_count' => $evaluacion['presentes_count'],
                'faltantes_count' => $evaluacion['faltantes_count'],
                'total_personal' => $evaluacion['total_personal'],
                'estado' => $detalle->estado,
            ];
        }

        $stats = [
            'total' => $totalProgramaciones,
            'completas' => $programacionesCompletas,
            'incompletas' => $programacionesIncompletas,
            'faltantes' => $totalPersonalFaltante,
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'stats' => $stats,
                'cards' => $cards,
            ]);
        }

        $motivos = $this->obtenerMotivosCatalogo();

        return view('dashboard', compact(
            'fecha',
            'turnoSeleccionado',
            'turnos',
            'stats',
            'cards',
            'motivos'
        ));
    }

    public function getDetalle(ProgramacionDetalle $detalle): JsonResponse
    {
        $detalle->loadMissing([
            'zona',
            'vehiculo',
            'conductor.tipoPersonal',
            'ayudantes.tipoPersonal',
            'programacion.grupoPersonal',
        ]);

        $evaluacion = $this->evaluarAsistenciaDetalle($detalle);

        $fechaStr = $detalle->fecha->format('Y-m-d');
        $turnoStr = $detalle->turno;

        $tripulacionActual = array_values(array_filter(array_merge([$detalle->conductor_id], $detalle->ayudantes->pluck('id')->all())));

        $disponiblesConductores = $this->obtenerPersonalDisponible('Conductor', $fechaStr, $turnoStr, $tripulacionActual, $detalle->id);
        $disponiblesAyudantes = $this->obtenerPersonalDisponible('Ayudante', $fechaStr, $turnoStr, $tripulacionActual, $detalle->id);
        $motivos = $this->obtenerMotivosCatalogo();

        $grupoNombre = '—';
        if ($detalle->programacion && $detalle->programacion->grupo_nombre) {
            $grupoNombre = $detalle->programacion->grupo_nombre;
        } elseif ($detalle->programacion && $detalle->programacion->grupoPersonal) {
            $grupoNombre = $detalle->programacion->grupoPersonal->nombre;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'detalle_id' => $detalle->id,
                'fecha_formatted' => $detalle->fecha->format('d/m/Y'),
                'turno' => $detalle->turno,
                'zona_nombre' => $detalle->zona ? $detalle->zona->nombre : 'Sin zona',
                'grupo_nombre' => $grupoNombre,
                'vehiculo' => $detalle->vehiculo ? trim(($detalle->vehiculo->placa ?? '') . ' - ' . ($detalle->vehiculo->modelo ?? ''), ' -') : 'Sin vehículo',
                'conductor' => $evaluacion['conductor'],
                'ayudantes' => $evaluacion['ayudantes'],
                'es_completo' => $evaluacion['es_completo'],
                'presentes_count' => $evaluacion['presentes_count'],
                'faltantes_count' => $evaluacion['faltantes_count'],
                'disponibles_conductores' => $disponiblesConductores,
                'disponibles_ayudantes' => $disponiblesAyudantes,
                'motivos' => $motivos,
            ],
        ]);
    }

    public function cambiarPersonal(Request $request, ProgramacionDetalle $detalle): JsonResponse
    {
        if (in_array($detalle->estado, ['Finalizado', 'Cancelado'], true)) {
            return response()->json([
                'success' => false,
                'message' => "No se puede modificar un día en estado {$detalle->estado}.",
            ], 422);
        }

        $validated = $request->validate([
            'id_anterior' => ['required', 'integer'],
            'id_nuevo' => ['required', 'integer', 'exists:personals,id'],
            'rol' => ['required', 'in:Conductor,Ayudante'],
            'motivo' => ['required', 'string'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'id_anterior.required' => 'Especifique el colaborador a sustituir.',
            'id_nuevo.required' => 'Seleccione el personal de reemplazo.',
            'id_nuevo.exists' => 'El colaborador seleccionado no es válido.',
            'rol.required' => 'El rol es obligatorio.',
            'motivo.required' => 'Debe seleccionar un motivo para el cambio.',
        ]);

        $idAnterior = (int) $validated['id_anterior'];
        $idNuevo = (int) $validated['id_nuevo'];
        $rol = $validated['rol'];
        $motivoTexto = trim($validated['motivo'] . ' - ' . ($validated['descripcion'] ?? ''), ' -');

        $nuevoPersonal = Personal::with('tipoPersonal')->find($idNuevo);
        if (! $nuevoPersonal || $nuevoPersonal->estado !== 'Activo') {
            return response()->json([
                'success' => false,
                'message' => 'El personal seleccionado no se encuentra activo.',
            ], 422);
        }

        $fechaStr = $detalle->fecha->format('Y-m-d');
        $turnoStr = $detalle->turno;

        // Validar si tiene vacaciones aprobadas
        $tieneVacaciones = Vacacion::where('estado', 'Aprobado')
            ->where('personal_id', $idNuevo)
            ->whereDate('fecha_inicio', '<=', $fechaStr)
            ->whereDate('fecha_fin', '>=', $fechaStr)
            ->exists();

        if ($tieneVacaciones) {
            return response()->json([
                'success' => false,
                'message' => "El colaborador {$nuevoPersonal->nombre_completo} tiene vacaciones aprobadas para esta fecha.",
            ], 422);
        }

        // Validar que haya marcado asistencia en la fecha y turno
        if (! $this->tieneAsistenciaEnTurno($idNuevo, $fechaStr, $turnoStr)) {
            return response()->json([
                'success' => false,
                'message' => "El colaborador {$nuevoPersonal->nombre_completo} no ha marcado su asistencia para la fecha y turno seleccionados.",
            ], 422);
        }

        // Validar cruce con otra programacion en el mismo turno
        $cruce = ProgramacionDetalle::where('id', '!=', $detalle->id)
            ->whereDate('fecha', $fechaStr)
            ->where(function ($q) use ($turnoStr) {
                $q->where('turno', $turnoStr)
                    ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turnoStr)]);
            })
            ->whereIn('estado', ['Programado', 'Reprogramado', 'En Curso', 'Finalizado'])
            ->where(function ($q) use ($idNuevo) {
                $q->where('conductor_id', $idNuevo)
                    ->orWhereHas('ayudantes', fn ($sub) => $sub->where('personals.id', $idNuevo));
            })
            ->first();

        if ($cruce) {
            return response()->json([
                'success' => false,
                'message' => "El colaborador {$nuevoPersonal->nombre_completo} ya se encuentra programado en este turno para otra zona.",
            ], 422);
        }

        DB::transaction(function () use ($detalle, $idAnterior, $idNuevo, $rol, $nuevoPersonal, $motivoTexto) {
            $nombreAnterior = 'Sin asignar';

            if ($rol === 'Conductor') {
                $conductorActual = $detalle->conductor;
                $nombreAnterior = $conductorActual ? $conductorActual->nombre_completo : 'Conductor anterior';
                $detalle->conductor_id = $idNuevo;
            } else {
                $ayudanteActual = Personal::find($idAnterior);
                $nombreAnterior = $ayudanteActual ? $ayudanteActual->nombre_completo : 'Ayudante anterior';

                $ayudantesIds = $detalle->ayudantes->pluck('id')->all();
                $ayudantesIds = array_diff($ayudantesIds, [$idAnterior]);
                $ayudantesIds[] = $idNuevo;
                $detalle->ayudantes()->sync(array_values(array_unique($ayudantesIds)));
            }

            ProgramacionDetalleCambio::create([
                'programacion_detalle_id' => $detalle->id,
                'user_id' => auth()->id(),
                'tipo' => 'Personal',
                'origen' => 'dashboard',
                'valor_anterior' => $nombreAnterior,
                'valor_nuevo' => $nuevoPersonal->nombre_completo,
                'motivo' => $motivoTexto,
            ]);

            $detalle->estado = 'Reprogramado';
            $detalle->save();
        });

        return response()->json([
            'success' => true,
            'message' => "Personal {$nuevoPersonal->nombre_completo} asignado correctamente en reemplazo.",
        ]);
    }

    private function evaluarAsistenciaDetalle(ProgramacionDetalle $detalle): array
    {
        $fecha = $detalle->fecha->format('Y-m-d');
        $turno = $detalle->turno;

        $conductorInfo = null;
        $presentesCount = 0;
        $faltantesCount = 0;

        if ($detalle->conductor) {
            $c = $detalle->conductor;
            $esPresente = $this->tieneAsistenciaEnTurno($c->id, $fecha, $turno);

            if ($esPresente) {
                $presentesCount++;
            } else {
                $faltantesCount++;
            }

            $conductorInfo = [
                'id' => $c->id,
                'nombre' => $c->nombre_completo,
                'dni' => $c->dni,
                'rol' => 'Conductor',
                'presente' => $esPresente,
            ];
        } else {
            $faltantesCount++;
        }

        $ayudantesList = [];
        foreach ($detalle->ayudantes as $ayudante) {
            $esPresente = $this->tieneAsistenciaEnTurno($ayudante->id, $fecha, $turno);

            if ($esPresente) {
                $presentesCount++;
            } else {
                $faltantesCount++;
            }

            $ayudantesList[] = [
                'id' => $ayudante->id,
                'nombre' => $ayudante->nombre_completo,
                'dni' => $ayudante->dni,
                'rol' => 'Ayudante',
                'presente' => $esPresente,
            ];
        }

        $totalPersonal = ($conductorInfo ? 1 : 0) + count($ayudantesList);
        $esCompleto = ($faltantesCount === 0 && $totalPersonal > 0);

        return [
            'conductor' => $conductorInfo,
            'ayudantes' => $ayudantesList,
            'total_personal' => $totalPersonal,
            'presentes_count' => $presentesCount,
            'faltantes_count' => $faltantesCount,
            'es_completo' => $esCompleto,
        ];
    }

    private function aplicarFiltroTurnoAsistencia($query, ?string $turno): void
    {
        if (empty($turno) || $turno === 'Todos') {
            return;
        }

        $turnoLimpio = trim($turno);
        $turnoPrefijo = explode(' ', $turnoLimpio)[0];

        $query->where(function ($q) use ($turnoLimpio, $turnoPrefijo) {
            $q->where('turno', $turnoLimpio)
                ->orWhere('turno', 'like', $turnoPrefijo . '%')
                ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turnoLimpio)])
                ->orWhereRaw('LOWER(turno) LIKE ?', [mb_strtolower($turnoPrefijo) . '%']);
        });
    }

    private function tieneAsistenciaEnTurno(int $personalId, string $fecha, ?string $turno): bool
    {
        $query = Asistencia::where('personal_id', $personalId)
            ->whereDate('fecha', $fecha)
            ->where('tipo', 'Entrada')
            ->where('estado', 'Presente');

        $this->aplicarFiltroTurnoAsistencia($query, $turno);

        return $query->exists();
    }

    private function obtenerPersonalDisponible(string $tipo, string $fecha, string $turno, array|int $excluirIds, ?int $detalleId = null): array
    {
        $excluirArray = array_values(array_filter(is_array($excluirIds) ? $excluirIds : [$excluirIds]));

        $candidatos = Personal::where('estado', 'Activo')
            ->whereHas('tipoPersonal', fn ($q) => $q->where('nombre', $tipo))
            ->whereNotIn('id', $excluirArray)
            ->get();

        if ($candidatos->isEmpty()) {
            return [];
        }

        $candidatosIds = $candidatos->pluck('id')->all();

        // 1. Filtrar personal que haya marcado su asistencia de Entrada en la fecha y turno
        $asistentesQuery = Asistencia::whereIn('personal_id', $candidatosIds)
            ->whereDate('fecha', $fecha)
            ->where('tipo', 'Entrada')
            ->where('estado', 'Presente');

        $this->aplicarFiltroTurnoAsistencia($asistentesQuery, $turno);

        $asistentesIds = $asistentesQuery->pluck('personal_id')->unique()->all();

        if (empty($asistentesIds)) {
            return [];
        }

        // 2. Filtrar personal que este en otra programacion
        $programadosQuery = ProgramacionDetalle::whereDate('fecha', $fecha)
            ->whereIn('estado', ['Programado', 'Reprogramado', 'En Curso', 'Finalizado']);

        if ($detalleId) {
            $programadosQuery->where('id', '!=', $detalleId);
        }

        if (!empty($turno) && $turno !== 'Todos') {
            $programadosQuery->where(function ($q) use ($turno) {
                $q->where('turno', $turno)
                    ->orWhereRaw('LOWER(turno) = ?', [mb_strtolower($turno)]);
            });
        }

        $programadosIds = $programadosQuery->with('ayudantes:id')
            ->get()
            ->flatMap(function (ProgramacionDetalle $p) {
                return array_merge([$p->conductor_id], $p->ayudantes->pluck('id')->all());
            })
            ->filter()
            ->unique()
            ->all();

        // 3. Filtrar vacaciones aprobadas
        $vacacionadosIds = Vacacion::where('estado', 'Aprobado')
            ->whereIn('personal_id', $asistentesIds)
            ->whereDate('fecha_inicio', '<=', $fecha)
            ->whereDate('fecha_fin', '>=', $fecha)
            ->pluck('personal_id')
            ->all();

        $ocupados = array_unique(array_merge($vacacionadosIds, $programadosIds, $excluirArray));

        return $candidatos->whereIn('id', $asistentesIds)
            ->reject(fn ($c) => in_array($c->id, $ocupados, true))
            ->map(fn ($c) => [
                'id' => $c->id,
                'dni' => $c->dni,
                'nombre' => $c->nombre_completo,
                'label' => trim(($c->dni ?? '') . ' - ' . $c->nombre_completo, ' -'),
            ])
            ->values()
            ->all();
    }

    private function obtenerMotivosCatalogo()
    {
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('motivos')) {
                $motivos = Motivo::activos()->orderBy('nombre')->get(['id', 'nombre']);
                if ($motivos->isNotEmpty()) {
                    return $motivos;
                }
            }
        } catch (\Throwable) {
        }

        return collect([
            (object) ['id' => 1, 'nombre' => 'IMPREVISTOS'],
            (object) ['id' => 2, 'nombre' => 'REPROGRAMACIÓN'],
            (object) ['id' => 3, 'nombre' => 'OTRO MOTIVOS'],
            (object) ['id' => 4, 'nombre' => 'FALLA MECÁNICA'],
            (object) ['id' => 5, 'nombre' => 'FALTA INJUSTIFICADA'],
            (object) ['id' => 6, 'nombre' => 'DESCANSO MÉDICO'],
        ]);
    }
}
