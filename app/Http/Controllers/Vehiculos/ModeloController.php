<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use App\Models\Modelo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ModeloController extends Controller
{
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
