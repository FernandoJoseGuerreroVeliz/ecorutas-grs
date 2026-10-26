<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Turno;
use App\Models\Vehiculo;
use App\Models\Zona;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class GrupoPersonalController extends Controller
{
    /** Letras con las que se muestra cada día en la tabla. */
    private const DIAS_CORTOS = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];

    public function index(): View
    {
        $zonas = Zona::where('estado', 'Activa')->orderBy('nombre')->get(['id', 'codigo', 'nombre']);
        $vehiculos = Vehiculo::where('estado', 'Disponible')->orderBy('placa')->get(['id', 'placa', 'modelo', 'tipo']);
        $conductores = $this->personalActivoDeTipo('Conductor');
        $ayudantes = $this->personalActivoDeTipo('Ayudante');

        return view('programacion.grupos-personal', [
            'zonas' => $zonas,
            'vehiculos' => $vehiculos,
            'conductores' => $conductores,
            'ayudantes' => $ayudantes,
            'turnos' => Turno::mapaTurnos(),
            'dias' => GrupoPersonal::DIAS,
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = GrupoPersonal::with(['zona:id,nombre', 'vehiculo:id,placa,modelo', 'conductor', 'ayudantes'])
            ->select('grupos_personal.*');

        if ($request->filled('turno') && $request->turno !== 'Todos') {
            $query->where('turno', $request->turno);
        }

        if ($request->filled('zona_id') && $request->zona_id !== 'Todas') {
            $query->where('zona_id', (int) $request->zona_id);
        }

        return DataTables::of($query)
            ->editColumn('nombre', function (GrupoPersonal $g) {
                return '<strong>'.e($g->nombre).'</strong>';
            })
            ->editColumn('turno', function (GrupoPersonal $g) {
                $horario = Turno::mapaTurnos()[$g->turno] ?? (GrupoPersonal::TURNOS[$g->turno] ?? '');

                return '<strong>'.e($g->turno).'</strong><br><small style="color: #7A7A5C;">'.e($horario).'</small>';
            })
            ->addColumn('zona_nombre', function (GrupoPersonal $g) {
                return e($g->zona->nombre ?? '—');
            })
            ->addColumn('vehiculo_placa', function (GrupoPersonal $g) {
                return '<span style="font-family: monospace; font-weight: 700; background: #f8fafc; color: #334155; padding: 3px 10px; border-radius: 6px; border: 1px solid #cbd5e1; display: inline-block;">'.e($g->vehiculo->placa ?? '—').'</span>';
            })
            ->addColumn('dias_chips', function (GrupoPersonal $g) {
                $html = '<div style="display: flex; gap: 3px; justify-content: center;">';
                foreach (self::DIAS_CORTOS as $numero => $letra) {
                    $activo = in_array($numero, $g->dias ?? [], true);
                    $style = $activo
                        ? 'background: #6B8F47; color: #ffffff; border: 1px solid #55733a;'
                        : 'background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0;';
                    $html .= '<span title="'.e(GrupoPersonal::DIAS[$numero]).'" style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; '.$style.'">'.$letra.'</span>';
                }

                return $html.'</div>';
            })
            ->addColumn('conductor_nombre', function (GrupoPersonal $g) {
                return e($g->conductor->nombre_completo ?? '—');
            })
            ->addColumn('ayudantes_nombres', function (GrupoPersonal $g) {
                return $g->ayudantes->map(fn (Personal $p) => '<div>'.e($p->nombre_completo).'</div>')->implode('') ?: '—';
            })
            ->filterColumn('nombre', function ($query, $keyword) {
                $query->whereRaw('LOWER(grupos_personal.nombre) LIKE ?', ['%'.mb_strtolower($keyword).'%']);
            })
            ->addColumn('acciones', function (GrupoPersonal $g) {
                $nombre = e($g->nombre);
                $grupoData = [
                    'id' => $g->id,
                    'nombre' => $g->nombre,
                    'turno' => $g->turno,
                    'zona_id' => $g->zona_id,
                    'zona_label' => $g->zona->nombre ?? '',
                    'vehiculo_id' => $g->vehiculo_id,
                    'vehiculo_label' => trim(($g->vehiculo->placa ?? '').' - '.($g->vehiculo->modelo ?? ''), ' -'),
                    'dias' => $g->dias,
                    'conductor_id' => $g->conductor_id,
                    'conductor_label' => $g->conductor->nombre_completo ?? '',
                    'ayudantes' => $g->ayudantes->map(fn (Personal $p) => ['id' => $p->id, 'label' => $p->nombre_completo])->values(),
                ];
                $jsonAttr = htmlspecialchars(json_encode($grupoData), ENT_QUOTES, 'UTF-8');

                $editBtn = '<button type="button" class="btn-action-edit btn-editar-grupo" data-grupo="'.$jsonAttr.'" title="Editar grupo"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-grupo" data-id="'.$g->id.'" data-nombre="'.$nombre.'" title="Eliminar grupo"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['nombre', 'turno', 'vehiculo_placa', 'dias_chips', 'ayudantes_nombres', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());
        $this->validarConflictos($validated);

        $grupo = DB::transaction(function () use ($validated) {
            $grupo = GrupoPersonal::create($this->atributos($validated));
            $grupo->ayudantes()->sync($validated['ayudantes']);

            return $grupo;
        });

        return response()->json([
            'success' => true,
            'message' => 'Grupo de personal registrado correctamente.',
            'data' => $grupo,
        ]);
    }

    public function update(Request $request, GrupoPersonal $grupo): JsonResponse
    {
        $validated = $request->validate($this->reglas($grupo), $this->mensajes());
        $this->validarConflictos($validated, $grupo);

        DB::transaction(function () use ($grupo, $validated) {
            $grupo->update($this->atributos($validated));
            $grupo->ayudantes()->sync($validated['ayudantes']);
        });

        return response()->json([
            'success' => true,
            'message' => 'Grupo de personal actualizado correctamente.',
            'data' => $grupo,
        ]);
    }

    public function destroy(GrupoPersonal $grupo): JsonResponse
    {
        $grupo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Grupo de personal eliminado correctamente.',
        ]);
    }

    /**
     * Un conductor, ayudante o vehículo no puede estar en dos grupos que coincidan en turno y en algún día.
     *
     * @param  array<string, mixed>  $validated
     *
     * @throws ValidationException
     */
    private function validarConflictos(array $validated, ?GrupoPersonal $grupoActual = null): void
    {
        $dias = array_map('intval', $validated['dias']);
        $conductorId = (int) $validated['conductor_id'];
        $vehiculoId = (int) $validated['vehiculo_id'];
        $ayudantesIds = array_map('intval', $validated['ayudantes']);

        $errores = [];

        $otros = GrupoPersonal::with('ayudantes:id')
            ->where('turno', $validated['turno'])
            ->when($grupoActual, fn ($q) => $q->where('id', '!=', $grupoActual->id))
            ->get();

        foreach ($otros as $otro) {
            $diasEnComun = array_values(array_intersect($dias, $otro->dias ?? []));

            if ($diasEnComun === []) {
                continue;
            }

            $nombresDias = implode(', ', array_map(fn (int $d) => GrupoPersonal::DIAS[$d], $diasEnComun));
            $detalle = "al grupo \"{$otro->nombre}\" en el turno {$otro->turno} ({$nombresDias}).";
            $personalDelOtro = [$otro->conductor_id, ...$otro->ayudantes->pluck('id')->all()];

            if ($otro->vehiculo_id === $vehiculoId) {
                $errores['vehiculo_id'] ??= 'El vehículo ya está asignado '.$detalle;
            }

            if (in_array($conductorId, $personalDelOtro, true)) {
                $errores['conductor_id'] ??= 'El conductor ya está asignado '.$detalle;
            }

            $repetidos = array_values(array_intersect($ayudantesIds, $personalDelOtro));
            if ($repetidos !== []) {
                $nombres = Personal::whereIn('id', $repetidos)->get()->map(fn (Personal $p) => $p->nombre_completo)->implode(', ');
                $errores['ayudantes'] ??= "Ya está asignado {$nombres} ".$detalle;
            }
        }

        if ($errores !== []) {
            throw ValidationException::withMessages($errores);
        }
    }

    /**
     * @return Collection<int, Personal>
     */
    private function personalActivoDeTipo(string $tipo)
    {
        return Personal::where('estado', 'Activo')
            ->whereHas('tipoPersonal', fn ($q) => $q->where('nombre', $tipo))
            ->orderBy('nombres')
            ->orderBy('apellidos')
            ->get(['id', 'dni', 'nombres', 'apellidos']);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function atributos(array $validated): array
    {
        $dias = array_values(array_unique(array_map('intval', $validated['dias'])));
        sort($dias);

        return [
            'nombre' => trim($validated['nombre']),
            'turno' => $validated['turno'],
            'zona_id' => $validated['zona_id'],
            'vehiculo_id' => $validated['vehiculo_id'],
            'dias' => $dias,
            'conductor_id' => $validated['conductor_id'],
        ];
    }

    /**
     * Personal activo del tipo indicado.
     */
    private function reglaPersonal(string $tipo): Exists
    {
        return Rule::exists('personals', 'id')->where(function (Builder $q) use ($tipo) {
            $q->where('estado', 'Activo')->whereIn(
                'tipo_personal_id',
                DB::table('tipos_personal')->where('nombre', $tipo)->select('id')
            );
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function reglas(?GrupoPersonal $grupo = null): array
    {
        return [
            'nombre' => ['required', 'string', 'max:120', Rule::unique('grupos_personal', 'nombre')->ignore($grupo?->id)],
            'turno' => ['required', Rule::in(array_keys(Turno::mapaTurnos()))],
            'zona_id' => ['required', Rule::exists('zonas', 'id')->where(function (Builder $q) use ($grupo) {
                $q->where(fn (Builder $w) => $w->where('estado', 'Activa')->when($grupo, fn ($w) => $w->orWhere('id', $grupo->zona_id)));
            })],
            'vehiculo_id' => ['required', Rule::exists('vehiculos', 'id')->where(function (Builder $q) use ($grupo) {
                $q->where(fn (Builder $w) => $w->where('estado', 'Disponible')->when($grupo, fn ($w) => $w->orWhere('id', $grupo->vehiculo_id)));
            })],
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['integer', Rule::in(array_keys(GrupoPersonal::DIAS)), 'distinct'],
            'conductor_id' => ['required', $this->reglaPersonal('Conductor')],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['integer', 'distinct', $this->reglaPersonal('Ayudante')],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'nombre.required' => 'El nombre del grupo es obligatorio.',
            'nombre.max' => 'El nombre no puede exceder los 120 caracteres.',
            'nombre.unique' => 'Ya existe un grupo de personal con ese nombre.',
            'turno.required' => 'Debe seleccionar un turno.',
            'turno.in' => 'El turno seleccionado no es válido.',
            'zona_id.required' => 'Debe seleccionar una zona.',
            'zona_id.exists' => 'La zona seleccionada no está disponible.',
            'vehiculo_id.required' => 'Debe seleccionar un vehículo.',
            'vehiculo_id.exists' => 'El vehículo seleccionado no está disponible.',
            'dias.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias.min' => 'Debe seleccionar al menos un día de la semana.',
            'dias.*.in' => 'Uno de los días seleccionados no es válido.',
            'dias.*.distinct' => 'No repita los días de la semana.',
            'conductor_id.required' => 'Debe seleccionar un conductor.',
            'conductor_id.exists' => 'El conductor seleccionado no está activo o no es de tipo Conductor.',
            'ayudantes.required' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.min' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.*.exists' => 'Uno de los ayudantes seleccionados no está activo o no es de tipo Ayudante.',
            'ayudantes.*.distinct' => 'No repita ayudantes en el grupo.',
        ];
    }
}
