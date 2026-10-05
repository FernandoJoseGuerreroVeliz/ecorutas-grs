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
            ->addColumn('dni_personal', function (Contrato $c) {
                return '<span style="font-family: monospace; font-weight: 700;">' . e($c->personal->dni ?? 'N/A') . '</span>';
            })
            ->addColumn('empleado_nombre', function (Contrato $c) {
                return '<strong>' . e($c->personal ? $c->personal->nombre_completo : 'Desconocido') . '</strong>';
            })
            // Búsqueda por DNI, nombres y apellidos del colaborador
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
            // Ordenar por datos del colaborador (columnas que no pertenecen a la tabla contratos)
            ->orderColumn('dni_personal', function ($query, $order) {
                $query->orderBy(
                    Personal::select('dni')->whereColumn('personals.id', 'contratos.personal_id')->limit(1),
                    $order
                );
            })
            ->orderColumn('empleado_nombre', function ($query, $order) {
                $query->orderBy(
                    Personal::select('nombres')->whereColumn('personals.id', 'contratos.personal_id')->limit(1),
                    $order
                );
            })
            ->editColumn('tipo_contrato', function (Contrato $c) {
                $styles = [
                    'Nombrado' => 'background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd;',
                    'Permanente' => 'background: #dcfce7; color: #166534; border: 1px solid #86efac;',
                    'Temporal' => 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
                ];
                $style = $styles[$c->tipo_contrato] ?? 'background: #f1f5f9; color: #475569;';
                return '<span style="display: inline-block; padding: 2px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($c->tipo_contrato) . '</span>';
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
            ->addColumn('activo_badge', function (Contrato $c) {
                $style = $c->activo
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;';
                $text = $c->activo ? 'Activo' : 'Inactivo';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . $text . '</span>';
            })
            ->addColumn('acciones', function (Contrato $c) {
                $editBtn = '<button type="button" class="btn-action-edit" title="Editar" onclick="editarContrato(' . htmlspecialchars(json_encode($c->loadMissing('personal')), ENT_QUOTES, 'UTF-8') . ')"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete" title="Eliminar" onclick="eliminarContrato(' . $c->id . ')"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['dni_personal', 'empleado_nombre', 'tipo_contrato', 'salario', 'activo_badge', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());

        if ($error = $this->validarReglasDeNegocio($validated)) {
            return $error;
        }

        $contrato = Contrato::create($this->datosContrato($validated));

        return response()->json([
            'success' => true,
            'message' => 'Contrato registrado correctamente.',
            'data' => $contrato->load('personal'),
        ]);
    }

    public function update(Request $request, Contrato $contrato): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());

        if ($error = $this->validarReglasDeNegocio($validated, $contrato)) {
            return $error;
        }

        $contrato->update($this->datosContrato($validated));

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

    /**
     * Reglas de validación de formato (las mismas al crear y al editar).
     */
    private function reglas(): array
    {
        return [
            'personal_id' => 'required|exists:personals,id',
            'tipo_contrato' => 'required|in:Permanente,Nombrado,Temporal',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'required_if:tipo_contrato,Temporal|nullable|date|after_or_equal:fecha_inicio',
            'salario' => 'required|numeric|min:0',
            'activo' => 'required|boolean',
        ];
    }

    private function mensajes(): array
    {
        return [
            'personal_id.required' => 'Debe seleccionar a un colaborador.',
            'tipo_contrato.required' => 'El tipo de contrato es obligatorio.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_fin.required_if' => 'Para contratos temporales se debe especificar la fecha de finalización.',
            'fecha_fin.after_or_equal' => 'La fecha de finalización debe ser posterior a la fecha de inicio.',
            'salario.required' => 'El salario es obligatorio.',
            'salario.numeric' => 'El salario debe ser un número válido.',
        ];
    }

    /**
     * Reglas de negocio, compartidas por store() y update().
     * Al editar se excluye el propio contrato de las comparaciones.
     */
    private function validarReglasDeNegocio(array $validated, ?Contrato $contrato = null): ?JsonResponse
    {
        $fechaInicio = Carbon::parse($validated['fecha_inicio']);
        $isTemporal = $validated['tipo_contrato'] === 'Temporal';
        $fechaFin = $isTemporal ? Carbon::parse($validated['fecha_fin']) : null;
        $isActivo = filter_var($validated['activo'], FILTER_VALIDATE_BOOLEAN);

        $otros = Contrato::where('personal_id', $validated['personal_id'])
            ->when($contrato, fn ($q) => $q->where('id', '!=', $contrato->id));

        // Regla 1: un colaborador no puede tener dos contratos activos a la vez
        if ($isActivo && (clone $otros)->where('activo', true)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Este colaborador ya cuenta con otro contrato activo registrado. Desactive el contrato anterior antes de continuar.',
            ], 422);
        }

        // Regla 2: las fechas no pueden cruzarse con las de otro contrato del colaborador
        $solapado = (clone $otros)
            ->where('fecha_inicio', '<=', $fechaFin ? $fechaFin->format('Y-m-d') : '9999-12-31')
            ->where(function ($q) use ($fechaInicio): void {
                $q->whereNull('fecha_fin')
                    ->orWhere('fecha_fin', '>=', $fechaInicio->format('Y-m-d'));
            })
            ->exists();

        if ($solapado) {
            return response()->json([
                'success' => false,
                'message' => 'Las fechas de este contrato se cruzan (solapan) con un contrato registrado anteriormente para este colaborador.',
            ], 422);
        }

        // Regla 3: los contratos temporales solo pueden darse cada 2 meses
        if ($isTemporal) {
            $ultimoTemporal = (clone $otros)
                ->where('tipo_contrato', 'Temporal')
                ->whereNotNull('fecha_fin')
                ->orderBy('fecha_fin', 'desc')
                ->first();

            if ($ultimoTemporal) {
                $fechaTerminoUltimo = Carbon::parse($ultimoTemporal->fecha_fin);
                $fechaMinimaRecontratacion = $fechaTerminoUltimo->copy()->addMonths(2);

                if ($fechaInicio->lt($fechaMinimaRecontratacion)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Para contratos temporales, deben transcurrir al menos 2 meses (60 días) desde la finalización del último contrato temporal (concluyó el ' . $fechaTerminoUltimo->format('d/m/Y') . '). Fecha mínima permitida de inicio: ' . $fechaMinimaRecontratacion->format('d/m/Y') . '.',
                    ], 422);
                }
            }
        }

        return null;
    }

    private function datosContrato(array $validated): array
    {
        $isTemporal = $validated['tipo_contrato'] === 'Temporal';

        return [
            'personal_id' => $validated['personal_id'],
            'tipo_contrato' => $validated['tipo_contrato'],
            'fecha_inicio' => Carbon::parse($validated['fecha_inicio'])->format('Y-m-d'),
            'fecha_fin' => $isTemporal ? Carbon::parse($validated['fecha_fin'])->format('Y-m-d') : null,
            'salario' => $validated['salario'],
            'activo' => filter_var($validated['activo'], FILTER_VALIDATE_BOOLEAN),
        ];
    }
}