<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class TipoVehiculoController extends Controller
{
    public function datatable(Request $request): JsonResponse
    {
        $query = TipoVehiculo::withCount('vehiculos')->select('tipos_vehiculo.*');

        return DataTables::of($query)
            ->editColumn('nombre', function (TipoVehiculo $t) {
                return '<strong>'.e($t->nombre).'</strong>';
            })
            ->editColumn('descripcion', function (TipoVehiculo $t) {
                return '<span style="color: #7A7A5C;">'.e($t->descripcion ?? 'Sin descripción adicional').'</span>';
            })
            ->addColumn('created_at', function (TipoVehiculo $t) {
                return $t->created_at->format('d/m/Y H:i');
            })
            ->addColumn('updated_at', function (TipoVehiculo $t) {
                return $t->updated_at->format('d/m/Y H:i');
            })
            ->addColumn('acciones', function (TipoVehiculo $t) {
                return '<div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                    <button type="button" class="btn-action-edit" onclick="editarTipoModal(this)" data-id="'.$t->id.'" data-nombre="'.e($t->nombre).'" data-descripcion="'.e($t->descripcion ?? '').'"></button>
                    <button type="button" class="btn-action-delete" onclick="eliminarTipo('.$t->id.', \''.addslashes($t->nombre).'\')"></button>
                </div>';
            })
            ->rawColumns(['nombre', 'descripcion', 'created_at', 'updated_at', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:tipos_vehiculo,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.required' => 'El nombre del tipo de vehículo es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de vehículo registrado con este nombre.',
        ]);

        $tipo = TipoVehiculo::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tipo de vehículo registrado correctamente',
                'tipo' => $tipo,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'tipos'])->with('success_tipo', 'Tipo de vehículo registrado correctamente.');
    }

    public function update(Request $request, TipoVehiculo $tipo): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:tipos_vehiculo,nombre,'.$tipo->id],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.required' => 'El nombre del tipo de vehículo es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de vehículo registrado con este nombre.',
        ]);

        $nombreAnterior = $tipo->nombre;
        $tipo->update($validated);

        if ($nombreAnterior !== $validated['nombre']) {
            Vehiculo::where('tipo_id', $tipo->id)->update(['tipo' => $validated['nombre']]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tipo de vehículo actualizado correctamente',
                'tipo' => $tipo,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'tipos'])->with('success_tipo', 'Tipo de vehículo actualizado correctamente.');
    }

    public function destroy(Request $request, TipoVehiculo $tipo): RedirectResponse|JsonResponse
    {
        if ($tipo->vehiculos()->count() > 0) {
            $msg = 'No se puede eliminar el tipo de vehículo porque tiene vehículos asociados.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('vehiculos.catalogos', ['tab' => 'tipos'])->withErrors(['tipo' => $msg]);
        }

        $tipo->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Tipo de vehículo eliminado correctamente',
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'tipos'])->with('success_tipo', 'Tipo de vehículo eliminado correctamente.');
    }
}
