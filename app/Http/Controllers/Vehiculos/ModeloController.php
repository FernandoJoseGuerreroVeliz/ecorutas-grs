<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ModeloController extends Controller
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Modelo::with('marca')->withCount('vehiculos')->select('modelos.*');

        return DataTables::of($query)
            ->editColumn('nombre', function (Modelo $m) {
                return '<strong>'.e($m->nombre).'</strong>';
            })
            ->addColumn('marca_badge', function (Modelo $m) {
                return '<span style="background-color: #f1f5f9; padding: 2px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">'.e($m->marca_nombre).'</span>';
            })
            ->editColumn('descripcion', function (Modelo $m) {
                return '<span style="color: #7A7A5C;">'.e($m->descripcion ?? 'Sin descripción adicional').'</span>';
            })
            ->addColumn('created_at', function (Modelo $m) {
                return $m->created_at->format('d/m/Y H:i');
            })
            ->addColumn('updated_at', function (Modelo $m) {
                return $m->updated_at->format('d/m/Y H:i');
            })
            ->addColumn('acciones', function (Modelo $m) {
                return '<div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                    <button type="button" class="btn-action-edit" onclick="editarModeloModal(this)" data-id="'.$m->id.'" data-nombre="'.e($m->nombre).'" data-marca-id="'.e($m->marca_id ?? '').'" data-marca-nombre="'.e($m->marca ?? '').'" data-descripcion="'.e($m->descripcion ?? '').'"></button>
                    <button type="button" class="btn-action-delete" onclick="eliminarModelo('.$m->id.', \''.addslashes($m->nombre).'\')"></button>
                </div>';
            })
            ->rawColumns(['nombre', 'marca_badge', 'descripcion', 'created_at', 'updated_at', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('marca_id') && empty($request->input('marca_id'))) {
            $request->merge(['marca_id' => null]);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:modelos,nombre'],
            'marca_id' => ['nullable', 'exists:marcas,id'],
            'marca' => ['nullable', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['marca_id'])) {
            $marca = Marca::find($validated['marca_id']);
            if ($marca) {
                $validated['marca'] = $marca->nombre;
            }
        }

        $modelo = Modelo::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Modelo registrado correctamente',
                'modelo' => $modelo,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'modelos'])->with('success_modelo', 'Modelo registrado correctamente.');
    }

    public function update(Request $request, Modelo $modelo): RedirectResponse|JsonResponse
    {
        if ($request->has('marca_id') && empty($request->input('marca_id'))) {
            $request->merge(['marca_id' => null]);
        }

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:modelos,nombre,'.$modelo->id],
            'marca_id' => ['nullable', 'exists:marcas,id'],
            'marca' => ['nullable', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($validated['marca_id'])) {
            $marca = Marca::find($validated['marca_id']);
            if ($marca) {
                $validated['marca'] = $marca->nombre;
            }
        } else {
            $validated['marca'] = null;
        }

        $modelo->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Modelo actualizado correctamente',
                'modelo' => $modelo,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'modelos'])->with('success_modelo', 'Modelo actualizado correctamente.');
    }

    public function destroy(Request $request, Modelo $modelo): RedirectResponse|JsonResponse
    {
        if ($modelo->vehiculos()->count() > 0) {
            $msg = 'No se puede eliminar el modelo porque está asociado a vehículos registrados.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('vehiculos.catalogos', ['tab' => 'modelos'])->withErrors(['modelo' => $msg]);
        }

        $modelo->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Modelo eliminado correctamente',
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'modelos'])->with('success_modelo', 'Modelo eliminado correctamente.');
    }
}
