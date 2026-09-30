<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Color;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use App\Models\VehiculoImagen;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehiculoController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $query = Vehiculo::with(['imagenes', 'modeloRelacion', 'colorRelacion', 'tipoRelacion']);

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $query->where(function ($q) use ($buscar): void {
                $q->where('placa', 'like', "%{$buscar}%")
                    ->orWhere('modelo', 'like', "%{$buscar}%")
                    ->orWhere('codigo', 'like', "%{$buscar}%")
                    ->orWhere('color', 'like', "%{$buscar}%")
                    ->orWhere('tipo', 'like', "%{$buscar}%")
                    ->orWhereHas('modeloRelacion', function ($mq) use ($buscar): void {
                        $mq->where('nombre', 'like', "%{$buscar}%");
                    })
                    ->orWhereHas('tipoRelacion', function ($tq) use ($buscar): void {
                        $tq->where('nombre', 'like', "%{$buscar}%");
                    });
            });
        }

        $vehiculos = $query->orderBy('placa', 'asc')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'vehiculos' => $vehiculos,
                'total' => $vehiculos->count(),
            ]);
        }

        $totalRegistrados = Vehiculo::count();
        $estadosDisponibles = ['Todos', 'Disponible', 'En recorrido', 'Mantenimiento'];
        $modelos = Modelo::orderBy('nombre')->get();
        $colores = Color::orderBy('nombre')->get();
        $tipos = TipoVehiculo::orderBy('nombre')->get();

        return view('vehiculos.index', compact('vehiculos', 'totalRegistrados', 'estadosDisponibles', 'modelos', 'colores', 'tipos'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->has('placa')) {
            $request->merge(['placa' => strtoupper(trim((string) $request->placa))]);
        }
        if ($request->filled('codigo')) {
            $request->merge(['codigo' => strtoupper(trim((string) $request->codigo))]);
        }

        $validated = $request->validate([
            'codigo' => ['nullable', 'string', 'max:50', 'unique:vehiculos,codigo'],
            'placa' => [
                'required',
                'string',
                'regex:/^([A-Za-z0-9]{6}|[A-Za-z0-9]{2}-[A-Za-z0-9]{4}|[A-Za-z0-9]{3}-[A-Za-z0-9]{3})$/',
                'unique:vehiculos,placa',
            ],
            'modelo_id' => ['nullable', 'exists:modelos,id'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'color_id' => ['nullable', 'exists:colores,id'],
            'color' => ['nullable', 'string', 'max:60'],
            'tipo_id' => ['nullable', 'exists:tipos_vehiculo,id'],
            'tipo' => ['nullable', 'string', 'max:100'],
            'anio' => ['nullable', 'integer', 'min:1950', 'max:'.date('Y')],
            'capacidad' => ['required', 'string', 'max:50'],
            'estado' => ['required', 'string', 'in:Disponible,En recorrido,Mantenimiento'],
            'imagenes' => ['nullable', 'array'],
            'imagenes.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'principal_imagen_index' => ['nullable', 'integer'],
        ], [
            'codigo.unique' => 'El código interno ingresado ya pertenece a otro vehículo.',
            'placa.required' => 'La placa del vehículo es obligatoria.',
            'placa.regex' => 'El formato de la placa debe ser XXXXXX, XX-XXXX o XXX-XXX (ej: ABC123, AB-4589, EAB-123).',
            'placa.unique' => 'La placa ingresada ya se encuentra registrada en otro vehículo.',
            'anio.max' => 'El año de fabricación no puede ser mayor al año actual ('.date('Y').').',
            'anio.min' => 'El año de fabricación debe ser a partir de 1950.',
        ]);

        if (! empty($validated['modelo_id'])) {
            $m = Modelo::find($validated['modelo_id']);
            if ($m) {
                $validated['modelo'] = $m->nombre;
            }
        }

        if (! empty($validated['color_id'])) {
            $c = Color::find($validated['color_id']);
            if ($c) {
                $validated['color'] = $c->nombre;
            }
        }

        if (! empty($validated['tipo_id'])) {
            $t = TipoVehiculo::find($validated['tipo_id']);
            if ($t) {
                $validated['tipo'] = $t->nombre;
            }
        }

        if (! empty($validated['capacidad'])) {
            $cleanCapacidad = trim(str_ireplace(['m³', 'm3'], '', (string) $validated['capacidad']));
            if (is_numeric($cleanCapacidad)) {
                $validated['capacidad'] = $cleanCapacidad.' m³';
            }
        }

        $vehiculo = Vehiculo::create($validated);

        if ($request->hasFile('imagenes')) {
            $principalIndex = (int) $request->input('principal_imagen_index', 0);
            foreach ($request->file('imagenes') as $index => $file) {
                $path = $file->store('images/vehiculos', 'public');
                VehiculoImagen::create([
                    'vehiculo_id' => $vehiculo->id,
                    'ruta' => $path,
                    'es_principal' => ($index === $principalIndex),
                    'orden' => $index + 1,
                ]);
            }
        } else {
            VehiculoImagen::create([
                'vehiculo_id' => $vehiculo->id,
                'ruta' => 'images/default-vehicle.jpg',
                'es_principal' => true,
                'orden' => 1,
            ]);
        }

        $vehiculo->load(['imagenes', 'modeloRelacion', 'colorRelacion']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Vehículo registrado correctamente',
                'vehiculo' => $vehiculo,
            ]);
        }

        return redirect()->route('vehiculos.index')->with('success', 'Vehículo registrado correctamente.');
    }

    public function show(Vehiculo $vehiculo): JsonResponse
    {
        $vehiculo->load(['imagenes', 'modeloRelacion', 'colorRelacion', 'tipoRelacion']);

        return response()->json([
            'success' => true,
            'vehiculo' => [
                'id' => $vehiculo->id,
                'codigo' => $vehiculo->codigo,
                'placa' => $vehiculo->placa,
                'modelo_id' => $vehiculo->modelo_id,
                'modelo' => $vehiculo->modelo_nombre,
                'color_id' => $vehiculo->color_id,
                'color' => $vehiculo->color_nombre,
                'color_hex' => $vehiculo->color_hex,
                'tipo_id' => $vehiculo->tipo_id,
                'tipo' => $vehiculo->tipo_nombre,
                'anio' => $vehiculo->anio,
                'capacidad' => $vehiculo->capacidad_numero ?: $vehiculo->capacidad,
                'estado' => $vehiculo->estado,
                'imagen_url' => $vehiculo->imagen_url,
                'imagenes' => $vehiculo->imagenes->map(fn ($img) => [
                    'id' => $img->id,
                    'ruta' => $img->ruta,
                    'url' => $img->url,
                    'es_principal' => $img->es_principal,
                ]),
            ],
        ]);
    }

    public function update(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        if ($request->has('placa')) {
            $request->merge(['placa' => strtoupper(trim((string) $request->placa))]);
        }
        if ($request->filled('codigo')) {
            $request->merge(['codigo' => strtoupper(trim((string) $request->codigo))]);
        }

        $validated = $request->validate([
            'codigo' => ['nullable', 'string', 'max:50', 'unique:vehiculos,codigo,'.$vehiculo->id],
            'placa' => [
                'required',
                'string',
                'regex:/^([A-Za-z0-9]{6}|[A-Za-z0-9]{2}-[A-Za-z0-9]{4}|[A-Za-z0-9]{3}-[A-Za-z0-9]{3})$/',
                'unique:vehiculos,placa,'.$vehiculo->id,
            ],
            'modelo_id' => ['nullable', 'exists:modelos,id'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'color_id' => ['nullable', 'exists:colores,id'],
            'color' => ['nullable', 'string', 'max:60'],
            'tipo_id' => ['nullable', 'exists:tipos_vehiculo,id'],
            'tipo' => ['nullable', 'string', 'max:100'],
            'anio' => ['nullable', 'integer', 'min:1950', 'max:'.date('Y')],
            'capacidad' => ['required', 'string', 'max:50'],
            'estado' => ['required', 'string', 'in:Disponible,En recorrido,Mantenimiento'],
            'imagenes' => ['nullable', 'array'],
            'imagenes.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'set_principal_imagen_id' => ['nullable', 'integer'],
            'eliminar_imagen_ids' => ['nullable', 'array'],
            'eliminar_imagen_ids.*' => ['integer'],
        ], [
            'codigo.unique' => 'El código interno ingresado ya pertenece a otro vehículo.',
            'placa.required' => 'La placa del vehículo es obligatoria.',
            'placa.regex' => 'El formato de la placa debe ser XXXXXX, XX-XXXX o XXX-XXX (ej: ABC123, AB-4589, EAB-123).',
            'placa.unique' => 'La placa ingresada ya se encuentra registrada en otro vehículo.',
            'anio.max' => 'El año de fabricación no puede ser mayor al año actual ('.date('Y').').',
            'anio.min' => 'El año de fabricación debe ser a partir de 1950.',
        ]);

        if (! empty($validated['modelo_id'])) {
            $m = Modelo::find($validated['modelo_id']);
            if ($m) {
                $validated['modelo'] = $m->nombre;
            }
        }

        if (! empty($validated['color_id'])) {
            $c = Color::find($validated['color_id']);
            if ($c) {
                $validated['color'] = $c->nombre;
            }
        }

        if (! empty($validated['tipo_id'])) {
            $t = TipoVehiculo::find($validated['tipo_id']);
            if ($t) {
                $validated['tipo'] = $t->nombre;
            }
        }

        if (! empty($validated['capacidad'])) {
            $cleanCapacidad = trim(str_ireplace(['m³', 'm3'], '', (string) $validated['capacidad']));
            if (is_numeric($cleanCapacidad)) {
                $validated['capacidad'] = $cleanCapacidad.' m³';
            }
        }

        $vehiculo->update($validated);

        if ($request->has('eliminar_imagen_ids')) {
            foreach ($request->eliminar_imagen_ids as $imgId) {
                $img = VehiculoImagen::where('vehiculo_id', $vehiculo->id)->find($imgId);
                if ($img) {
                    $this->borrarImagenArchivo($img->ruta);
                    $img->delete();
                }
            }
        }

        if ($request->hasFile('imagenes')) {
            $hasPrincipal = $vehiculo->imagenes()->where('es_principal', true)->exists();
            $maxOrden = (int) $vehiculo->imagenes()->max('orden');

            foreach ($request->file('imagenes') as $index => $file) {
                $path = $file->store('images/vehiculos', 'public');
                VehiculoImagen::create([
                    'vehiculo_id' => $vehiculo->id,
                    'ruta' => $path,
                    'es_principal' => ! $hasPrincipal && $index === 0,
                    'orden' => $maxOrden + $index + 1,
                ]);
                $hasPrincipal = true;
            }
        }

        if ($request->filled('set_principal_imagen_id')) {
            $vehiculo->imagenes()->update(['es_principal' => false]);
            $vehiculo->imagenes()->where('id', $request->set_principal_imagen_id)->update(['es_principal' => true]);
        }

        if ($vehiculo->imagenes()->exists() && ! $vehiculo->imagenes()->where('es_principal', true)->exists()) {
            $vehiculo->imagenes()->first()->update(['es_principal' => true]);
        }

        $vehiculo->load(['imagenes', 'modeloRelacion', 'colorRelacion']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Vehículo actualizado correctamente',
                'vehiculo' => $vehiculo,
            ]);
        }

        return redirect()->route('vehiculos.index')->with('success', 'Vehículo actualizado correctamente.');
    }

    public function destroy(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        foreach ($vehiculo->imagenes as $img) {
            $this->borrarImagenArchivo($img->ruta);
        }

        $vehiculo->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Vehículo eliminado correctamente',
            ]);
        }

        return redirect()->route('vehiculos.index')->with('success', 'Vehículo eliminado correctamente.');
    }

    public function cambiarEstado(Request $request, Vehiculo $vehiculo): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'estado' => ['required', 'string', 'in:Disponible,En recorrido,Mantenimiento'],
        ]);

        $vehiculo->update(['estado' => $validated['estado']]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Estado actualizado correctamente',
                'estado' => $vehiculo->estado,
            ]);
        }

        return redirect()->route('vehiculos.index')->with('success', 'Estado actualizado correctamente.');
    }

    public function setPrincipalImagen(Vehiculo $vehiculo, VehiculoImagen $imagen): JsonResponse
    {
        if ($imagen->vehiculo_id !== $vehiculo->id) {
            return response()->json(['success' => false, 'message' => 'Imagen no pertenece al vehículo'], 403);
        }

        $vehiculo->imagenes()->update(['es_principal' => false]);
        $imagen->update(['es_principal' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Imagen de portada actualizada',
            'imagen_id' => $imagen->id,
            'url' => $imagen->url,
        ]);
    }

    public function destroyImagen(Vehiculo $vehiculo, VehiculoImagen $imagen): JsonResponse
    {
        if ($imagen->vehiculo_id !== $vehiculo->id) {
            return response()->json(['success' => false, 'message' => 'Imagen no pertenece al vehículo'], 403);
        }

        $eraPrincipal = $imagen->es_principal;
        $this->borrarImagenArchivo($imagen->ruta);
        $imagen->delete();

        $nuevaPrincipal = null;
        if ($eraPrincipal) {
            $nuevaPrincipal = $vehiculo->imagenes()->first();
            if ($nuevaPrincipal) {
                $nuevaPrincipal->update(['es_principal' => true]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Imagen eliminada correctamente',
            'nueva_principal_id' => $nuevaPrincipal?->id,
            'nueva_principal_url' => $nuevaPrincipal?->url,
            'default_url' => asset('storage/images/default-vehicle.jpg'),
            'total_imagenes' => $vehiculo->imagenes()->count(),
        ]);
    }

    public function catalogos(Request $request): View
    {
        $marcas = Marca::withCount(['modelos', 'vehiculos'])->orderBy('nombre')->get();
        $modelos = Modelo::with('marcaRelacion')->withCount('vehiculos')->orderBy('nombre')->get();
        $colores = Color::withCount('vehiculos')->orderBy('nombre')->get();
        $tipos = TipoVehiculo::withCount('vehiculos')->orderBy('nombre')->get();

        return view('vehiculos.catalogos', compact('marcas', 'modelos', 'colores', 'tipos'));
    }

    private function borrarImagenArchivo(?string $path): void
    {
        if ($path && str_starts_with($path, 'images/vehiculos/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
