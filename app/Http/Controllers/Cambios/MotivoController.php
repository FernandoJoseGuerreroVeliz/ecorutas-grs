<?php

namespace App\Http\Controllers\Cambios;

use App\Http\Controllers\Controller;
use App\Models\Motivo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class MotivoController extends Controller
{
    public function index(): View
    {
        return view('cambios.motivos.index');
    }

    public function datatable(): JsonResponse
    {
        $query = Motivo::query()->select(['id', 'nombre', 'descripcion', 'activo', 'created_at', 'updated_at']);

        return DataTables::of($query)
            ->addColumn('nombre_formateado', function (Motivo $motivo) {
                return '<span class="motivo-nombre-badge">' . e(mb_strtoupper($motivo->nombre)) . '</span>';
            })
            ->addColumn('descripcion_formateada', function (Motivo $motivo) {
                return e($motivo->descripcion ?: '—');
            })
            ->addColumn('fecha_creacion_formatted', function (Motivo $motivo) {
                return $motivo->created_at ? $motivo->created_at->format('d/m/Y H:i') : '—';
            })
            ->addColumn('fecha_actualizacion_formatted', function (Motivo $motivo) {
                return $motivo->updated_at ? $motivo->updated_at->format('d/m/Y H:i') : '—';
            })
            ->addColumn('acciones', function (Motivo $motivo) {
                $nombreEscapado = htmlspecialchars($motivo->nombre, ENT_QUOTES, 'UTF-8');
                return '
                    <div style="display: flex; gap: 0.4rem; justify-content: center; align-items: center;">
                        <button type="button" class="btn-action-edit" onclick="editMotivo(' . $motivo->id . ')" title="Editar motivo">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        <button type="button" class="btn-action-delete" onclick="deleteMotivo(' . $motivo->id . ', \'' . $nombreEscapado . '\')" title="Eliminar motivo">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </div>
                ';
            })
            ->rawColumns(['nombre_formateado', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:motivos,nombre'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'El nombre del motivo es obligatorio.',
            'nombre.unique' => 'Ya existe un motivo registrado con este nombre.',
            'nombre.max' => 'El nombre no debe exceder 150 caracteres.',
            'descripcion.max' => 'La descripción no debe exceder 500 caracteres.',
        ]);

        $motivo = Motivo::create([
            'nombre' => trim($validated['nombre']),
            'descripcion' => isset($validated['descripcion']) ? trim($validated['descripcion']) : null,
            'activo' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Motivo registrado exitosamente.',
            'data' => $motivo,
        ]);
    }

    public function show(Motivo $motivo): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $motivo,
        ]);
    }

    public function update(Request $request, Motivo $motivo): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:150', 'unique:motivos,nombre,' . $motivo->id],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'nombre.required' => 'El nombre del motivo es obligatorio.',
            'nombre.unique' => 'Ya existe un motivo registrado con este nombre.',
            'nombre.max' => 'El nombre no debe exceder 150 caracteres.',
            'descripcion.max' => 'La descripción no debe exceder 500 caracteres.',
        ]);

        $motivo->update([
            'nombre' => trim($validated['nombre']),
            'descripcion' => isset($validated['descripcion']) ? trim($validated['descripcion']) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Motivo actualizado exitosamente.',
            'data' => $motivo,
        ]);
    }

    public function destroy(Motivo $motivo): JsonResponse
    {
        $motivo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Motivo eliminado correctamente.',
        ]);
    }
}
