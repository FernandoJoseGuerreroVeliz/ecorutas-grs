<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use App\Models\GrupoPersonal;
use App\Models\Programacion;
use App\Models\ProgramacionDetalle;
use App\Models\Turno;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class TurnoController extends Controller
{
    public function index(): View
    {
        $total = Turno::count();
        $activos = Turno::where('estado', 'Activo')->count();
        $inactivos = Turno::where('estado', 'Inactivo')->count();
        $nocturnos = Turno::where('cruza_medianoche', true)->count();

        return view('programacion.turnos', compact('total', 'activos', 'inactivos', 'nocturnos'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Turno::query()->withCount('gruposPersonal');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('tipo') && $request->tipo !== 'Todos') {
            if ($request->tipo === 'Nocturno') {
                $query->where('cruza_medianoche', true);
            } elseif ($request->tipo === 'Diurno') {
                $query->where('cruza_medianoche', false);
            }
        }

        return DataTables::of($query)
            ->with('resumen', [
                'total' => Turno::count(),
                'activos' => Turno::where('estado', 'Activo')->count(),
                'inactivos' => Turno::where('estado', 'Inactivo')->count(),
                'nocturnos' => Turno::where('cruza_medianoche', true)->count(),
            ])
            ->editColumn('nombre', function (Turno $t): string {
                $color = e($t->color ?: '#16a34a');
                $badge = $t->es_protegido
                    ? ' <span style="font-size: 0.7rem; background: #e0e7ff; color: #3730a3; padding: 2px 7px; border-radius: 9999px; font-weight: 700; border: 1px solid #c7d2fe;">Predefinido</span>'
                    : '';

                return '<div style="display: flex; align-items: center; gap: 0.6rem;">'
                    .'<span style="display: inline-block; width: 13px; height: 13px; border-radius: 50%; background-color: '.$color.'; flex-shrink: 0; box-shadow: 0 0 0 2px #fff, 0 0 0 3px '.$color.';"></span>'
                    .'<strong style="color: #1e293b;">'.e($t->nombre).'</strong>'
                    .$badge
                    .'</div>';
            })
            ->addColumn('horario', function (Turno $t): string {
                $duracion = number_format((float) $t->total_horas, 1);

                return '<div style="font-weight: 600; color: #334155;">'.e($t->horario).'</div>'
                    .'<small style="color: #64748b; font-weight: 600;">'.$duracion.' hrs de jornada</small>';
            })
            ->addColumn('tipo', function (Turno $t): string {
                if ($t->cruza_medianoche) {
                    return '<span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 3px 9px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;"><i class="fa-solid fa-moon"></i> Nocturno (+1 día)</span>';
                }

                return '<span style="display: inline-flex; align-items: center; gap: 0.35rem; padding: 3px 9px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; background: #fef3c7; color: #92400e; border: 1px solid #fde68a;"><i class="fa-solid fa-sun"></i> Diurno</span>';
            })
            ->addColumn('grupos_count', function (Turno $t): string {
                $count = $t->grupos_personal_count ?? 0;

                return '<span style="display: inline-block; padding: 2px 9px; border-radius: 12px; font-size: 0.75rem; font-weight: 700; background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0;">'.$count.' plantilla(s)</span>';
            })
            ->editColumn('descripcion', function (Turno $t): string {
                return '<span style="color: #64748b; font-size: 0.85rem;">'.e($t->descripcion ?: '—').'</span>';
            })
            ->addColumn('estado_badge', function (Turno $t): string {
                $esActivo = $t->estado === 'Activo';
                $style = $esActivo
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1;';

                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; '.$style.'">'.e($t->estado).'</span>';
            })
            ->addColumn('acciones', function (Turno $t): string {
                $nombre = e($t->nombre);
                $turnoData = [
                    'id' => $t->id,
                    'nombre' => $t->nombre,
                    'hora_inicio' => substr((string) $t->hora_inicio, 0, 5),
                    'hora_fin' => substr((string) $t->hora_fin, 0, 5),
                    'total_horas' => (float) $t->total_horas,
                    'cruza_medianoche' => (bool) $t->cruza_medianoche,
                    'color' => $t->color,
                    'descripcion' => $t->descripcion,
                    'estado' => $t->estado,
                    'es_protegido' => (bool) $t->es_protegido,
                    'grupos_count' => $t->grupos_personal_count ?? 0,
                ];
                $jsonAttr = htmlspecialchars(json_encode($turnoData), ENT_QUOTES, 'UTF-8');

                $esActivo = $t->estado === 'Activo';
                $toggleTitle = $esActivo ? 'Desactivar turno' : 'Activar turno';
                $toggleClass = $esActivo ? 'btn-vac-reject' : 'btn-vac-approve';
                $toggleIcon = $esActivo ? 'fa-ban' : 'fa-check';

                $toggleBtn = '<button type="button" class="'.$toggleClass.' btn-toggle-turno" data-id="'.$t->id.'" data-nombre="'.$nombre.'" data-activo="'.($esActivo ? '1' : '0').'" title="'.$toggleTitle.'"><i class="fa-solid '.$toggleIcon.'"></i></button>';
                $editBtn = '<button type="button" class="btn-action-edit btn-editar-turno" data-turno="'.$jsonAttr.'" title="Editar turno"><i class="fa-solid fa-pen-to-square"></i></button>';

                if ($t->es_protegido) {
                    $deleteBtn = '<button type="button" class="btn-action-delete" style="opacity: 0.45; cursor: not-allowed;" title="Turno predefinido del sistema (protegido)" disabled><i class="fa-solid fa-lock"></i></button>';
                } else {
                    $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-turno" data-id="'.$t->id.'" data-nombre="'.$nombre.'" title="Eliminar turno"><i class="fa-solid fa-trash-can"></i></button>';
                }

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$toggleBtn.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['nombre', 'horario', 'tipo', 'grupos_count', 'descripcion', 'estado_badge', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());

        $turno = Turno::create([
            'nombre' => trim($validated['nombre']),
            'hora_inicio' => $validated['hora_inicio'],
            'hora_fin' => $validated['hora_fin'],
            'color' => $validated['color'] ?: '#16a34a',
            'descripcion' => isset($validated['descripcion']) ? trim($validated['descripcion']) : null,
            'estado' => $validated['estado'],
            'es_protegido' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Turno operativo registrado correctamente.',
            'data' => $turno,
        ]);
    }

    public function show(Turno $turno): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $turno->loadCount(['gruposPersonal', 'programaciones']),
        ]);
    }

    public function update(Request $request, Turno $turno): JsonResponse
    {
        $validated = $request->validate($this->reglas($turno), $this->mensajes());

        $nombreAnterior = $turno->nombre;
        $nombreNuevo = trim($validated['nombre']);

        if ($nombreAnterior !== $nombreNuevo) {
            if (Schema::hasTable('grupos_personal')) {
                GrupoPersonal::where('turno', $nombreAnterior)->update(['turno' => $nombreNuevo]);
            }
            if (Schema::hasTable('programaciones')) {
                Programacion::where('turno', $nombreAnterior)->update(['turno' => $nombreNuevo]);
            }
            if (Schema::hasTable('programacion_detalles')) {
                ProgramacionDetalle::where('turno', $nombreAnterior)->update(['turno' => $nombreNuevo]);
            }
        }

        $turno->update([
            'nombre' => $nombreNuevo,
            'hora_inicio' => $validated['hora_inicio'],
            'hora_fin' => $validated['hora_fin'],
            'color' => $validated['color'] ?: $turno->color,
            'descripcion' => isset($validated['descripcion']) ? trim($validated['descripcion']) : null,
            'estado' => $validated['estado'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Turno operativo actualizado correctamente.',
            'data' => $turno,
        ]);
    }

    public function toggleEstado(Turno $turno): JsonResponse
    {
        $turno->estado = $turno->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $turno->save();

        return response()->json([
            'success' => true,
            'message' => $turno->estado === 'Activo'
                ? 'Turno operativo activado. Disponible para asignación.'
                : 'Turno operativo desactivado. No se podrá seleccionar en nuevas plantillas.',
            'estado' => $turno->estado,
        ]);
    }

    public function destroy(Turno $turno): JsonResponse
    {
        if ($turno->es_protegido) {
            return response()->json([
                'success' => false,
                'message' => "El turno '{$turno->nombre}' es un turno predefinido del sistema y no se puede eliminar. Puede desactivarlo si no requiere utilizarlo.",
            ], 422);
        }

        if (Schema::hasTable('grupos_personal')) {
            $gruposCount = GrupoPersonal::where('turno', $turno->nombre)->count();
            if ($gruposCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "No se puede eliminar el turno '{$turno->nombre}' porque está asignado a {$gruposCount} plantilla(s) de grupos de personal.",
                ], 422);
            }
        }

        $progCount = Schema::hasTable('programaciones') ? Programacion::where('turno', $turno->nombre)->count() : 0;
        $detallesCount = Schema::hasTable('programacion_detalles') ? ProgramacionDetalle::where('turno', $turno->nombre)->count() : 0;
        if ($progCount > 0 || $detallesCount > 0) {
            return response()->json([
                'success' => false,
                'message' => "No se puede eliminar el turno '{$turno->nombre}' porque tiene servicios o programaciones asignadas.",
            ], 422);
        }

        $turno->delete();

        return response()->json([
            'success' => true,
            'message' => 'Turno operativo eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function reglas(?Turno $turno = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:50', Rule::unique('turnos', 'nombre')->ignore($turno?->id)],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'different:hora_inicio'],
            'color' => ['nullable', 'string', 'max:20'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'nombre.required' => 'El nombre del turno es obligatorio.',
            'nombre.max' => 'El nombre del turno no puede superar los 50 caracteres.',
            'nombre.unique' => 'Ya existe un turno registrado con este nombre.',
            'hora_inicio.required' => 'La hora de inicio es obligatoria.',
            'hora_inicio.date_format' => 'El formato de hora de inicio debe ser HH:mm.',
            'hora_fin.required' => 'La hora de fin es obligatoria.',
            'hora_fin.date_format' => 'El formato de hora de fin debe ser HH:mm.',
            'hora_fin.different' => 'La hora de fin debe ser distinta a la hora de inicio.',
            'descripcion.max' => 'La descripción no puede exceder los 500 caracteres.',
            'estado.required' => 'Debe seleccionar un estado.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
