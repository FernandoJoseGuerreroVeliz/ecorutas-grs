<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Color;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ColorController extends Controller
{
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
