<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\TipoPersonal;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class TipoPersonalController extends Controller
{
    public function index(): View
    {
        return view('personal.tipos.index');
    }

    public function datatable(): JsonResponse
    {
        $query = TipoPersonal::query()->orderBy('id', 'asc');

        return DataTables::of($query)
            ->editColumn('nombre', function (TipoPersonal $tipo) {
                $badge = $tipo->es_protegido
                    ? ' <span style="font-size: 0.7rem; background: #e0e7ff; color: #3730a3; padding: 2px 6px; border-radius: 4px; font-weight: 600;">Predefinido</span>'
                    : '';
                return '<strong>' . e($tipo->nombre) . '</strong>' . $badge;
            })
            ->editColumn('descripcion', function (TipoPersonal $tipo) {
                return e($tipo->descripcion ?? 'Sin descripción');
            })
            ->editColumn('created_at', function (TipoPersonal $tipo) {
                return $tipo->created_at ? $tipo->created_at->format('d/m/Y H:i') : '-';
            })
            ->editColumn('updated_at', function (TipoPersonal $tipo) {
                return $tipo->updated_at ? $tipo->updated_at->format('d/m/Y H:i') : '-';
            })
            ->addColumn('acciones', function (TipoPersonal $tipo) {
                $editBtn = '<button type="button" class="btn-action-edit" onclick="editarTipo(' . htmlspecialchars(json_encode($tipo), ENT_QUOTES, 'UTF-8') . ')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>';

                if ($tipo->es_protegido) {
                    $deleteBtn = '<button type="button" class="btn-action-delete disabled" style="opacity:0.4; cursor:not-allowed;" title="Tipo predefinido protegido contra eliminación" disabled><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';
                } else {
                    $deleteBtn = '<button type="button" class="btn-action-delete" onclick="eliminarTipo(' . $tipo->id . ', \'' . addslashes($tipo->nombre) . '\')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';
                }

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['nombre', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100|unique:tipos_personal,nombre',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'nombre.required' => 'El nombre del tipo de personal es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de personal registrado con este nombre.',
        ]);

        $tipo = TipoPersonal::create([
            'nombre' => trim($validated['nombre']),
            'descripcion' => isset($validated['descripcion']) ? trim($validated['descripcion']) : null,
            'es_protegido' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tipo de personal registrado correctamente.',
            'data' => $tipo,
        ]);
    }

    public function update(Request $request, TipoPersonal $tipo): JsonResponse
    {
        $rules = [
            'descripcion' => 'nullable|string|max:500',
        ];

        if (!$tipo->es_protegido) {
            $rules['nombre'] = 'required|string|max:100|unique:tipos_personal,nombre,' . $tipo->id;
        }

        $validated = $request->validate($rules, [
            'nombre.required' => 'El nombre del tipo de personal es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de personal registrado con este nombre.',
        ]);

        if (!$tipo->es_protegido && isset($validated['nombre'])) {
            $tipo->nombre = trim($validated['nombre']);
        }
        $tipo->descripcion = isset($validated['descripcion']) ? trim($validated['descripcion']) : null;
        $tipo->save();

        return response()->json([
            'success' => true,
            'message' => 'Tipo de personal actualizado correctamente.',
            'data' => $tipo,
        ]);
    }

    public function destroy(TipoPersonal $tipo): JsonResponse
    {
        if ($tipo->es_protegido) {
            return response()->json([
                'success' => false,
                'message' => 'No se pueden eliminar los tipos de personal predefinidos (Conductor y Ayudante).',
            ], 422);
        }

        if ($tipo->personals()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar este tipo de personal porque tiene colaboradores asignados.',
            ], 422);
        }

        $tipo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tipo de personal eliminado correctamente.',
        ]);
    }
}

