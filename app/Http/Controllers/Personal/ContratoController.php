<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Personal;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ContratoController extends Controller
{
    public function index(): View
    {
        $personales = Personal::with('tipoPersonal')->where('estado', 'Activo')->orderBy('nombres')->get();
        return view('personal.contratos', compact('personales'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Contrato::with(['personal.tipoPersonal'])->select('contratos.*');

        if ($request->filled('tipo_contrato') && $request->tipo_contrato !== 'Todos') {
            $query->where('tipo_contrato', $request->tipo_contrato);
        }

        if ($request->filled('activo') && $request->activo !== 'Todos') {
            $query->where('activo', $request->activo === 'Activo');
        }

        return DataTables::of($query)
            ->editColumn('personal.dni', function (Contrato $c) {
                return '<span style="font-family: monospace; font-weight: 700;">' . e($c->personal->dni ?? 'N/A') . '</span>';
            })
            ->addColumn('empleado_nombre', function (Contrato $c) {
                return '<strong>' . e($c->personal ? $c->personal->nombre_completo : 'Desconocido') . '</strong>';
            })
            ->editColumn('tipo_contrato', function (Contrato $c) {
                $styles = [
                    'Permanente' => 'background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd;',
                    'Nombrado' => 'background: #f3e8ff; color: #6b21a8; border: 1px solid #d8b4fe;',
                    'Temporal' => 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
                ];
                $style = $styles[$c->tipo_contrato] ?? 'background: #f1f5f9; color: #475569;';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($c->tipo_contrato) . '</span>';
            })
            ->editColumn('fecha_inicio', function (Contrato $c) {
                return $c->fecha_inicio ? $c->fecha_inicio->format('d/m/Y') : '-';
            })
            ->editColumn('fecha_fin', function (Contrato $c) {
                return $c->fecha_fin ? $c->fecha_fin->format('d/m/Y') : '-';
            })
            ->editColumn('salario', function (Contrato $c) {
                return '<strong>S/ ' . number_format($c->salario, 2) . '</strong>';
            })
            ->addColumn('posicion', function (Contrato $c) {
                $pos = $c->personal && $c->personal->tipoPersonal ? $c->personal->tipoPersonal->nombre : 'N/A';
                return e($pos);
            })
            ->editColumn('activo_badge', function (Contrato $c) {
                $style = $c->activo
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;';
                $text = $c->activo ? 'Activo' : 'Inactivo';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . $text . '</span>';
            })
            ->addColumn('acciones', function (Contrato $c) {
                $editBtn = '<button type="button" class="btn-action-edit" onclick="editarContrato(' . htmlspecialchars(json_encode($c->load('personal')), ENT_QUOTES, 'UTF-8') . ')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete" onclick="eliminarContrato(' . $c->id . ')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['personal.dni', 'empleado_nombre', 'tipo_contrato', 'salario', 'activo_badge', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'personal_id' => 'required|exists:personals,id',
            'tipo_contrato' => 'required|in:Permanente,Nombrado,Temporal',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required_if:tipo_contrato,Temporal|nullable|date|after_or_equal:fecha_inicio',
            'salario' => 'required|numeric|min:0',
            'activo' => 'required|boolean',
        ], [
            'personal_id.required' => 'Debe seleccionar a un colaborador.',
            'tipo_contrato.required' => 'El tipo de contrato es obligatorio.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required_if' => 'Para contratos temporales se debe especificar la fecha de finalización.',
            'fecha_fin.after_or_equal' => 'La fecha de finalización debe ser posterior a la fecha de inicio.',
            'salario.required' => 'El salario es obligatorio.',
            'salario.numeric' => 'El salario debe ser un número válido.',
        ]);

        $personal = Personal::findOrFail($validated['personal_id']);
        $fechaInicio = Carbon::parse($validated['fecha_inicio']);
        $isTemporal = $validated['tipo_contrato'] === 'Temporal';
        $fechaFin = $isTemporal ? Carbon::parse($validated['fecha_fin']) : null;
        $isActivo = filter_var($validated['activo'], FILTER_VALIDATE_BOOLEAN);

        // Validar 1: No tener 2 contratos activos simultáneos si este nuevo está activo
        if ($isActivo) {
            $contratoActivoExistente = Contrato::where('personal_id', $personal->id)
                ->where('activo', true)
                ->first();

            if ($contratoActivoExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este colaborador ya cuenta con un contrato activo registrado. Desactive el contrato anterior antes de registrar uno nuevo.',
                ], 422);
            }
        }

        // Validar 2: No solapamiento de fechas con contratos anteriores
        $solapado = Contrato::where('personal_id', $personal->id)
            ->where(function ($q) use ($fechaInicio, $fechaFin) {
                $q->where(function ($sub) use ($fechaInicio, $fechaFin) {
                    $sub->where('fecha_inicio', '<=', $fechaFin ?? '9999-12-31')
                        ->where(function ($s2) use ($fechaInicio) {
                            $s2->whereNull('fecha_fin')
                               ->orWhere('fecha_fin', '>=', $fechaInicio);
                        });
                });
            })->exists();

        if ($solapado) {
            return response()->json([
                'success' => false,
                'message' => 'Las fechas de este contrato se cruzan (solapan) con un contrato registrado anteriormente para este colaborador.',
            ], 422);
        }

        // Validar 3: Regla de los 2 meses para contratos temporales / eventuales
        if ($isTemporal) {
            $ultimoTemporalTerminado = Contrato::where('personal_id', $personal->id)
                ->where('tipo_contrato', 'Temporal')
                ->whereNotNull('fecha_fin')
                ->orderBy('fecha_fin', 'desc')
                ->first();

            if ($ultimoTemporalTerminado) {
                $fechaTerminoUltimo = Carbon::parse($ultimoTemporalTerminado->fecha_fin);
                $fechaMinimaRecontratacion = $fechaTerminoUltimo->copy()->addMonths(2);

                if ($fechaInicio->lt($fechaMinimaRecontratacion)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Para contratos temporales, deben transcurrir al menos 2 meses (60 días) desde la finalización del último contrato temporal (concluyó el ' . $fechaTerminoUltimo->format('d/m/Y') . '). Fecha mínima permitida de inicio: ' . $fechaMinimaRecontratacion->format('d/m/Y') . '.',
                    ], 422);
                }
            }
        }

        $contrato = Contrato::create([
            'personal_id' => $personal->id,
            'tipo_contrato' => $validated['tipo_contrato'],
            'fecha_inicio' => $fechaInicio->format('Y-m-d'),
            'fecha_fin' => $fechaFin ? $fechaFin->format('Y-m-d') : null,
            'salario' => $validated['salario'],
            'activo' => $isActivo,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Contrato registrado correctamente.',
            'data' => $contrato->load('personal'),
        ]);
    }

    public function update(Request $request, Contrato $contrato): JsonResponse
    {
        $validated = $request->validate([
            'personal_id' => 'required|exists:personals,id',
            'tipo_contrato' => 'required|in:Permanente,Nombrado,Temporal',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required_if:tipo_contrato,Temporal|nullable|date|after_or_equal:fecha_inicio',
            'salario' => 'required|numeric|min:0',
            'activo' => 'required|boolean',
        ], [
            'fecha_fin.required_if' => 'Para contratos temporales se debe especificar la fecha de finalización.',
            'fecha_fin.after_or_equal' => 'La fecha de finalización debe ser posterior a la fecha de inicio.',
        ]);

        $fechaInicio = Carbon::parse($validated['fecha_inicio']);
        $isTemporal = $validated['tipo_contrato'] === 'Temporal';
        $fechaFin = $isTemporal ? Carbon::parse($validated['fecha_fin']) : null;
        $isActivo = filter_var($validated['activo'], FILTER_VALIDATE_BOOLEAN);

        // Validar 1: No tener 2 contratos activos simultáneos
        if ($isActivo) {
            $contratoActivoExistente = Contrato::where('personal_id', $validated['personal_id'])
                ->where('activo', true)
                ->where('id', '!=', $contrato->id)
                ->first();

            if ($contratoActivoExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'Este colaborador ya cuenta con otro contrato activo registrado.',
                ], 422);
            }
        }

        $contrato->personal_id = $validated['personal_id'];
        $contrato->tipo_contrato = $validated['tipo_contrato'];
        $contrato->fecha_inicio = $fechaInicio->format('Y-m-d');
        $contrato->fecha_fin = $fechaFin ? $fechaFin->format('Y-m-d') : null;
        $contrato->salario = $validated['salario'];
        $contrato->activo = $isActivo;
        $contrato->save();

        return response()->json([
            'success' => true,
            'message' => 'Contrato actualizado correctamente.',
            'data' => $contrato->load('personal'),
        ]);
    }

    public function toggleEstado(Contrato $contrato): JsonResponse
    {
        $nuevoEstado = !$contrato->activo;

        if ($nuevoEstado) {
            $activoExistente = Contrato::where('personal_id', $contrato->personal_id)
                ->where('activo', true)
                ->where('id', '!=', $contrato->id)
                ->exists();

            if ($activoExistente) {
                return response()->json([
                    'success' => false,
                    'message' => 'El colaborador ya cuenta con un contrato activo.',
                ], 422);
            }
        }

        $contrato->activo = $nuevoEstado;
        $contrato->save();

        return response()->json([
            'success' => true,
            'message' => 'Estado del contrato actualizado.',
            'activo' => $contrato->activo,
        ]);
    }

    public function destroy(Contrato $contrato): JsonResponse
    {
        $contrato->delete();

        return response()->json([
            'success' => true,
            'message' => 'Contrato eliminado correctamente.',
        ]);
    }
}

