<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\Vacacion;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class VacacionController extends Controller
{
    public function index(): View
    {
        $personales = Personal::with(['tipoPersonal', 'contratoActivo'])
            ->where('estado', 'Activo')
            ->orderBy('nombres')
            ->get()
            ->map(function (Personal $p) {
                $p->dias_disponibles = $p->diasVacacionesDisponibles((int) now()->format('Y'));
                return $p;
            });

        return view('personal.vacaciones', compact('personales'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Vacacion::with(['personal.tipoPersonal', 'personal.contratoActivo'])->select('vacaciones.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        return DataTables::of($query)
            ->addColumn('dni_personal', function (Vacacion $v) {
                $dni = $v->personal->dni ?? 'N/A';
                return '<span style="font-family: monospace; font-weight: 700; background: #f8fafc; color: #334155; padding: 3px 10px; border-radius: 6px; border: 1px solid #cbd5e1; display: inline-block;">' . e($dni) . '</span>';
            })
            ->addColumn('empleado_nombre', function (Vacacion $v) {
                return '<strong>' . e($v->personal ? $v->personal->nombre_completo : 'Desconocido') . '</strong>';
            })
            ->filterColumn('dni_personal', function ($query, $keyword) {
                $query->whereHas('personal', function ($q) use ($keyword): void {
                    $q->where('dni', 'like', "%{$keyword}%");
                });
            })
            ->filterColumn('empleado_nombre', function ($query, $keyword) {
                $like = '%' . mb_strtolower($keyword) . '%';
                $query->whereHas('personal', function ($q) use ($like): void {
                    $q->whereRaw('LOWER(nombres) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(apellidos) LIKE ?', [$like]);
                });
            })
            ->orderColumn('dni_personal', function ($query, $order) {
                $query->orderBy(
                    Personal::select('dni')->whereColumn('personals.id', 'vacaciones.personal_id')->limit(1),
                    $order
                );
            })
            ->orderColumn('empleado_nombre', function ($query, $order) {
                $query->orderBy(
                    Personal::select('nombres')->whereColumn('personals.id', 'vacaciones.personal_id')->limit(1),
                    $order
                );
            })
            ->editColumn('fecha_solicitud', function (Vacacion $v) {
                return $v->fecha_solicitud ? $v->fecha_solicitud->format('d/m/Y') : '-';
            })
            ->editColumn('fecha_inicio', function (Vacacion $v) {
                return $v->fecha_inicio ? $v->fecha_inicio->format('d/m/Y') : '-';
            })
            ->editColumn('fecha_fin', function (Vacacion $v) {
                return $v->fecha_fin ? $v->fecha_fin->format('d/m/Y') : '-';
            })
            ->editColumn('dias_solicitados', function (Vacacion $v) {
                return '<span style="display: inline-block; min-width: 30px; text-align: center; background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; padding: 2px 8px; border-radius: 6px; font-weight: 700; font-size: 0.78rem;">' . (int) $v->dias_solicitados . '</span>';
            })
            ->addColumn('estado_badge', function (Vacacion $v) {
                $styles = [
                    'Pendiente' => 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
                    'Aprobado' => 'background: #dcfce7; color: #166534; border: 1px solid #86efac;',
                    'Rechazado' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
                    'Cancelado' => 'background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1;',
                ];
                $style = $styles[$v->estado] ?? 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';
                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($v->estado) . '</span>';
            })
            ->editColumn('dias_restantes', function (Vacacion $v) {
                $anio = $v->fecha_inicio ? (int) $v->fecha_inicio->format('Y') : (int) now()->format('Y');
                $restantes = $v->personal ? $v->personal->diasVacacionesDisponibles($anio) : (int) $v->dias_restantes;
                return '<span style="display: inline-block; min-width: 30px; text-align: center; background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1; padding: 2px 8px; border-radius: 6px; font-weight: 700; font-size: 0.78rem;">' . $restantes . '</span>';
            })
            ->editColumn('notas', function (Vacacion $v) {
                $notas = $v->notas ?: '';
                if (!$notas) {
                    return '<span style="color: #94a3b8;">-</span>';
                }
                return '<span title="' . e($notas) . '" style="display: inline-block; max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom;">' . e($notas) . '</span>';
            })
            ->addColumn('acciones', function (Vacacion $v) {
                if ($v->estado !== 'Pendiente') {
                    return '<span style="color: #cbd5e1;">-</span>';
                }

                $vacacionData = [
                    'id' => $v->id,
                    'personal_id' => $v->personal_id,
                    'dias_solicitados' => $v->dias_solicitados,
                    'fecha_inicio' => $v->fecha_inicio ? $v->fecha_inicio->format('Y-m-d') : '',
                    'fecha_fin' => $v->fecha_fin ? $v->fecha_fin->format('Y-m-d') : '',
                    'notas' => $v->notas,
                    'personal' => $v->personal ? [
                        'id' => $v->personal->id,
                        'nombres' => $v->personal->nombres,
                        'apellidos' => $v->personal->apellidos,
                        'dni' => $v->personal->dni,
                    ] : null,
                ];
                $jsonAttr = htmlspecialchars(json_encode($vacacionData), ENT_QUOTES, 'UTF-8');
                $nombre = e($v->personal ? $v->personal->nombre_completo : 'Colaborador');

                $approveBtn = '<button type="button" class="btn-vac-approve btn-aprobar-vacacion" data-id="' . $v->id . '" data-nombre="' . $nombre . '" data-dias="' . (int) $v->dias_solicitados . '" title="Aprobar solicitud"><i class="fa-solid fa-check"></i></button>';
                $rejectBtn = '<button type="button" class="btn-vac-reject btn-rechazar-vacacion" data-id="' . $v->id . '" data-nombre="' . $nombre . '" title="Rechazar solicitud"><i class="fa-solid fa-xmark"></i></button>';
                $editBtn = '<button type="button" class="btn-action-edit btn-editar-vacacion" data-vacacion="' . $jsonAttr . '" title="Editar solicitud"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-vacacion" data-id="' . $v->id . '" data-nombre="' . $nombre . '" title="Eliminar solicitud"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">' . $approveBtn . $rejectBtn . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['dni_personal', 'empleado_nombre', 'dias_solicitados', 'estado_badge', 'dias_restantes', 'notas', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());

        $diasSolicitados = (int) $validated['dias_solicitados'];
        $fechaInicio = Carbon::parse($validated['fecha_inicio'])->startOfDay();
        $fechaFin = $fechaInicio->copy()->addDays($diasSolicitados - 1);

        if ($error = $this->validarReglasDeNegocio((int) $validated['personal_id'], $diasSolicitados, $fechaInicio, $fechaFin)) {
            return $error;
        }

        $personal = Personal::findOrFail($validated['personal_id']);
        $diasDisponibles = $personal->diasVacacionesDisponibles((int) $fechaInicio->format('Y'));

        $vacacion = Vacacion::create([
            'personal_id' => $personal->id,
            'fecha_solicitud' => Carbon::today()->format('Y-m-d'),
            'fecha_inicio' => $fechaInicio->format('Y-m-d'),
            'fecha_fin' => $fechaFin->format('Y-m-d'),
            'dias_solicitados' => $diasSolicitados,
            'dias_restantes' => $diasDisponibles,
            'estado' => 'Pendiente',
            'notas' => isset($validated['notas']) && trim($validated['notas']) !== '' ? trim($validated['notas']) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones registrada correctamente en estado Pendiente.',
            'data' => $vacacion->load('personal'),
        ]);
    }

    public function update(Request $request, Vacacion $vacacion): JsonResponse
    {
        if ($vacacion->estado !== 'Pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo las solicitudes en estado Pendiente pueden ser editadas.',
            ], 422);
        }

        $validated = $request->validate($this->reglas(), $this->mensajes());

        $diasSolicitados = (int) $validated['dias_solicitados'];
        $fechaInicio = Carbon::parse($validated['fecha_inicio'])->startOfDay();
        $fechaFin = $fechaInicio->copy()->addDays($diasSolicitados - 1);

        if ($error = $this->validarReglasDeNegocio((int) $validated['personal_id'], $diasSolicitados, $fechaInicio, $fechaFin, $vacacion)) {
            return $error;
        }

        $personal = Personal::findOrFail($validated['personal_id']);
        $diasDisponibles = $personal->diasVacacionesDisponibles((int) $fechaInicio->format('Y'));

        $vacacion->update([
            'personal_id' => $personal->id,
            'fecha_inicio' => $fechaInicio->format('Y-m-d'),
            'fecha_fin' => $fechaFin->format('Y-m-d'),
            'dias_solicitados' => $diasSolicitados,
            'dias_restantes' => $diasDisponibles,
            'notas' => isset($validated['notas']) && trim($validated['notas']) !== '' ? trim($validated['notas']) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones actualizada correctamente.',
            'data' => $vacacion->load('personal'),
        ]);
    }

    public function aprobar(Vacacion $vacacion): JsonResponse
    {
        if ($vacacion->estado !== 'Pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden aprobar solicitudes que se encuentren en estado Pendiente.',
            ], 422);
        }

        $personal = $vacacion->personal;
        if (!$personal) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró al colaborador asociado a la solicitud.',
            ], 404);
        }

        $anio = $vacacion->fecha_inicio ? (int) $vacacion->fecha_inicio->format('Y') : (int) now()->format('Y');
        $diasDisponibles = $personal->diasVacacionesDisponibles($anio);

        if ($vacacion->dias_solicitados > $diasDisponibles) {
            return response()->json([
                'success' => false,
                'message' => "No se puede aprobar la solicitud. El colaborador solo cuenta con {$diasDisponibles} día(s) disponible(s) en el año {$anio} y solicita {$vacacion->dias_solicitados} días.",
            ], 422);
        }

        $solapado = Vacacion::where('personal_id', $personal->id)
            ->where('id', '!=', $vacacion->id)
            ->where('estado', 'Aprobado')
            ->where('fecha_inicio', '<=', $vacacion->fecha_fin->format('Y-m-d'))
            ->where('fecha_fin', '>=', $vacacion->fecha_inicio->format('Y-m-d'))
            ->exists();

        if ($solapado) {
            return response()->json([
                'success' => false,
                'message' => 'Las fechas de esta solicitud coinciden con otra solicitud ya aprobada para este colaborador.',
            ], 422);
        }

        if (class_exists(Programacion::class) && \Illuminate\Support\Facades\Schema::hasTable('programaciones')) {
            $programacionConflicto = Programacion::whereIn('estado', ['Programada', 'En Curso'])
                ->where(function ($q) use ($personal) {
                    $q->where('conductor_id', $personal->id)
                        ->orWhereHas('ayudantes', fn ($sq) => $sq->where('personals.id', $personal->id));
                })
                ->whereDate('fecha_inicio', '<=', $vacacion->fecha_fin->format('Y-m-d'))
                ->whereDate('fecha_fin', '>=', $vacacion->fecha_inicio->format('Y-m-d'))
                ->get()
                ->first(function (Programacion $p) use ($vacacion) {
                    $fechasProg = Programacion::fechasProgramadas($p->fecha_inicio, $p->fecha_fin, $p->dias ?? []);
                    $desde = $vacacion->fecha_inicio->format('Y-m-d');
                    $hasta = $vacacion->fecha_fin->format('Y-m-d');

                    return array_filter($fechasProg, fn ($f) => $f >= $desde && $f <= $hasta) !== [];
                });

            if ($programacionConflicto) {
                return response()->json([
                    'success' => false,
                    'message' => "No se puede aprobar la solicitud: el colaborador {$personal->nombre_completo} está asignado a la programación {$programacionConflicto->codigo} en este rango de fechas. Debe reasignar al colaborador antes de aprobar sus vacaciones.",
                ], 422);
            }
        }

        $nuevosRestantes = max(0, $diasDisponibles - $vacacion->dias_solicitados);

        $vacacion->estado = 'Aprobado';
        $vacacion->dias_restantes = $nuevosRestantes;
        $vacacion->save();

        // Sincronizar días restantes del año en las solicitudes del colaborador
        Vacacion::where('personal_id', $personal->id)
            ->whereYear('fecha_inicio', $anio)
            ->update(['dias_restantes' => $nuevosRestantes]);

        return response()->json([
            'success' => true,
            'message' => "Solicitud aprobada. Se descontaron {$vacacion->dias_solicitados} día(s); le quedan {$nuevosRestantes} día(s) disponible(s) en el año {$anio}.",
            'dias_restantes' => $nuevosRestantes,
        ]);
    }

    public function rechazar(Vacacion $vacacion): JsonResponse
    {
        if ($vacacion->estado !== 'Pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo se pueden rechazar solicitudes que se encuentren en estado Pendiente.',
            ], 422);
        }

        $anio = $vacacion->fecha_inicio ? (int) $vacacion->fecha_inicio->format('Y') : (int) now()->format('Y');
        $diasDisponibles = $vacacion->personal ? $vacacion->personal->diasVacacionesDisponibles($anio) : $vacacion->dias_restantes;

        $vacacion->estado = 'Rechazado';
        $vacacion->dias_restantes = $diasDisponibles;
        $vacacion->save();

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones rechazada. No se descontaron días de su saldo disponible.',
        ]);
    }

    public function destroy(Vacacion $vacacion): JsonResponse
    {
        if ($vacacion->estado !== 'Pendiente') {
            return response()->json([
                'success' => false,
                'message' => 'Solo las solicitudes en estado Pendiente pueden ser eliminadas.',
            ], 422);
        }

        $vacacion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Solicitud de vacaciones eliminada correctamente.',
        ]);
    }

    private function reglas(): array
    {
        return [
            'personal_id' => 'required|exists:personals,id',
            'dias_solicitados' => 'required|integer|min:1|max:30',
            'fecha_inicio' => 'required|date',
            'notas' => 'nullable|string|max:500',
        ];
    }

    private function mensajes(): array
    {
        return [
            'personal_id.required' => 'Debe seleccionar a un colaborador.',
            'personal_id.exists' => 'El colaborador seleccionado no es válido.',
            'dias_solicitados.required' => 'Debe ingresar el número de días solicitados.',
            'dias_solicitados.integer' => 'El número de días debe ser un valor entero.',
            'dias_solicitados.min' => 'Debe solicitar al menos 1 día de vacaciones.',
            'dias_solicitados.max' => 'No se pueden solicitar más de 30 días de vacaciones por año.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date' => 'Ingrese una fecha de inicio válida.',
        ];
    }

    /**
     * Valida las reglas de negocio para registrar o actualizar una solicitud de vacaciones.
     */
    private function validarReglasDeNegocio(
        int $personalId,
        int $diasSolicitados,
        Carbon $fechaInicio,
        Carbon $fechaFin,
        ?Vacacion $vacacionActual = null
    ): ?JsonResponse {
        // Regla 1: Solo personal nombrado y de contrato permanente puede solicitar vacaciones
        $contratoElegible = Contrato::where('personal_id', $personalId)
            ->where('activo', true)
            ->whereIn('tipo_contrato', ['Nombrado', 'Permanente'])
            ->first();

        if (!$contratoElegible) {
            return response()->json([
                'success' => false,
                'message' => 'Solo el personal nombrado o con contrato permanente activo puede solicitar vacaciones.',
            ], 422);
        }

        // Regla 2: No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes
        $coincidencia = Vacacion::where('personal_id', $personalId)
            ->whereIn('estado', ['Pendiente', 'Aprobado'])
            ->when($vacacionActual, fn ($q) => $q->where('id', '!=', $vacacionActual->id))
            ->where('fecha_inicio', '<=', $fechaFin->format('Y-m-d'))
            ->where('fecha_fin', '>=', $fechaInicio->format('Y-m-d'))
            ->exists();

        if ($coincidencia) {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes del colaborador.',
            ], 422);
        }

        // Regla 3: Validar que no supere los días disponibles en el año
        $personal = Personal::find($personalId);
        $anio = (int) $fechaInicio->format('Y');
        $diasDisponibles = $personal ? $personal->diasVacacionesDisponibles($anio) : 30;

        if ($diasSolicitados > $diasDisponibles) {
            return response()->json([
                'success' => false,
                'message' => "El colaborador solo dispone de {$diasDisponibles} día(s) de vacaciones disponibles para el año {$anio}.",
            ], 422);
        }

        return null;
    }
}

