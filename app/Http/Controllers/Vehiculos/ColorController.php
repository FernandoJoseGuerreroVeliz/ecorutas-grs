<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class ColorController extends Controller
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Color::withCount('vehiculos')->select('colores.*');

        return DataTables::of($query)
            ->addColumn('color_preview', function (Color $c) {
                return '<div class="color-preview-box">
                    <span class="color-swatch-circle" style="background-color: '.e($c->hex).';"></span>
                    <strong>'.e($c->nombre).'</strong>
                </div>';
            })
            ->editColumn('hex', function (Color $c) {
                return '<code style="background-color: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem;">'.e($c->hex).'</code>';
            })
            ->addColumn('created_at', function (Color $c) {
                return $c->created_at->format('d/m/Y H:i');
            })
            ->addColumn('updated_at', function (Color $c) {
                return $c->updated_at->format('d/m/Y H:i');
            })
            ->addColumn('acciones', function (Color $c) {
                return '<div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                    <button type="button" class="btn-action-edit" onclick="editarColorModal(this)" data-id="'.$c->id.'" data-nombre="'.e($c->nombre).'" data-hex="'.e($c->hex).'"></button>
                    <button type="button" class="btn-action-delete" onclick="eliminarColor('.$c->id.', \''.addslashes($c->nombre).'\')"></button>
                </div>';
            })
            ->rawColumns(['color_preview', 'hex', 'created_at', 'updated_at', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:colores,nombre'],
            'hex' => ['required', 'string', 'max:20'],
        ]);

        $color = Color::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Color registrado correctamente',
                'color' => $color,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'colores'])->with('success_color', 'Color registrado correctamente.');
    }

    public function update(Request $request, Color $color): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:60', 'unique:colores,nombre,'.$color->id],
            'hex' => ['required', 'string', 'max:20'],
        ]);

        $color->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Color actualizado correctamente',
                'color' => $color,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'colores'])->with('success_color', 'Color actualizado correctamente.');
    }

    public function destroy(Request $request, Color $color): RedirectResponse|JsonResponse
    {
        if ($color->vehiculos()->count() > 0) {
            $msg = 'No se puede eliminar el color porque está asociado a vehículos registrados.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('vehiculos.catalogos', ['tab' => 'colores'])->withErrors(['color' => $msg]);
        }

        $color->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Color eliminado correctamente',
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'colores'])->with('success_color', 'Color eliminado correctamente.');
    }
}
