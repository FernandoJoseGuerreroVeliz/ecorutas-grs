<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MarcaController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:marcas,nombre'],
            'pais' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $request->file('logo')->store('images/marcas', 'public');
        }

        $marca = Marca::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca registrada correctamente',
                'marca' => $marca,
            ]);
        }

        return redirect()->route('vehiculos.catalogos')->with('success_marca', 'Marca registrada correctamente.');
    }

    public function update(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:marcas,nombre,'.$marca->id],
            'pais' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'eliminar_logo' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('eliminar_logo') && $marca->logo) {
            $this->borrarLogoArchivo($marca->logo);
            $validated['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $this->borrarLogoArchivo($marca->logo);
            $validated['logo'] = $request->file('logo')->store('images/marcas', 'public');
        }

        $marca->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca actualizada correctamente',
                'marca' => $marca,
            ]);
        }

        return redirect()->route('vehiculos.catalogos')->with('success_marca', 'Marca actualizada correctamente.');
    }

    public function destroy(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        if ($marca->modelos()->count() > 0 || $marca->vehiculos()->count() > 0) {
            $msg = 'No se puede eliminar la marca porque tiene modelos o vehículos asociados.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('vehiculos.catalogos')->withErrors(['marca' => $msg]);
        }

        $this->borrarLogoArchivo($marca->logo);
        $marca->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca eliminada correctamente',
            ]);
        }

        return redirect()->route('vehiculos.catalogos')->with('success_marca', 'Marca eliminada correctamente.');
    }

    private function borrarLogoArchivo(?string $path): void
    {
        if ($path && str_starts_with($path, 'images/marcas/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
