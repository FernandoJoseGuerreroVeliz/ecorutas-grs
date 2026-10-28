<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Color;
use App\Models\Marca;
use App\Models\Modelo;
use App\Models\TipoVehiculo;
use App\Models\Vehiculo;
use App\Models\VehiculoImagen;
use App\Services\FileStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Yajra\DataTables\Facades\DataTables;

class VehiculoController extends Controller
{
    public function __construct(
        protected FileStorageService $storage
    ) {}

    public function datatable(Request $request): JsonResponse
    {
        $query = Vehiculo::with(['imagenes', 'modeloRelacion.marca', 'colorRelacion', 'tipoRelacion'])
            ->select('vehiculos.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        return DataTables::of($query)
            ->addColumn('foto_html', function (Vehiculo $v) {
                $imgUrl = e($v->imagen_url);
                $defaultUrl = e(asset('storage/images/default-vehicle.jpg'));

                return '<img src="'.$imgUrl.'" alt="'.e($v->placa).'" style="width: 48px; height: 36px; object-fit: cover; border-radius: 6px; border: 1px solid #d5e0cd; background: #ffffff;" onerror="this.onerror=null;this.src=\''.$defaultUrl.'\';">';
            })
            ->editColumn('codigo', function (Vehiculo $v) {
                return '<strong>'.e($v->codigo).'</strong>';
            })
            ->editColumn('placa', function (Vehiculo $v) {
                return '<span style="font-family: monospace; font-weight: 700; color: #166534; background: #dcfce7; padding: 2px 6px; border-radius: 4px; border: 1px solid #bbf7d0;">'.e($v->placa).'</span>';
            })
            ->addColumn('modelo_nombre', function (Vehiculo $v) {
                $marca = $v->marca_nombre ? '<span style="color: #7A7A5C; font-size: 0.78rem; display: block;">'.e($v->marca_nombre).'</span>' : '';

                return '<div><strong>'.e($v->modelo_nombre).'</strong>'.$marca.'</div>';
            })
            ->editColumn('tipo', function (Vehiculo $v) {
                return e($v->tipo ?? 'N/A');
            })
            ->addColumn('color_badge', function (Vehiculo $v) {
                $hex = $v->colorRelacion ? $v->colorRelacion->hex : '#94a3b8';
                $nom = e($v->color ?? 'No especificado');

                return '<div style="display: inline-flex; align-items: center; gap: 0.4rem;">
                    <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background-color: '.$hex.'; border: 1px solid #cbd5e1;"></span>
                    <span>'.$nom.'</span>
                </div>';
            })
            ->editColumn('estado_badge', function (Vehiculo $v) {
                $statusColors = [
                    'Disponible' => 'background: #dcfce7; color: #166534; border: 1px solid #86efac;',
                    'En recorrido' => 'background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd;',
                    'Mantenimiento' => 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;',
                    'Fuera de servicio' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
                ];
                $style = $statusColors[$v->estado] ?? 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';

                return '<span style="display: inline-block; padding: 3px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; '.$style.'">'.e($v->estado).'</span>';
            })
            ->addColumn('acciones', function (Vehiculo $v) {
                return '<div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                    <button type="button" class="btn-action-view btn-view-vehiculo" data-id="'.$v->id.'" title="Ver detalles del vehículo" style="cursor: pointer;">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                    <button type="button" class="btn-action-edit btn-edit-vehiculo" data-id="'.$v->id.'" title="Editar vehículo" style="cursor: pointer;">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <button type="button" class="btn-action-delete btn-delete-vehiculo" data-id="'.$v->id.'" data-placa="'.e($v->placa).'" data-modelo="'.e($v->modelo_nombre).'" title="Eliminar vehículo" style="cursor: pointer;">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>';
            })
            ->rawColumns(['foto_html', 'codigo', 'placa', 'modelo_nombre', 'color_badge', 'estado_badge', 'acciones'])
            ->make(true);
    }

    public function index(Request $request): View|JsonResponse
    {
        $query = Vehiculo::with(['imagenes', 'modeloRelacion.marca', 'colorRelacion', 'tipoRelacion']);

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('buscar')) {
            $like = '%'.mb_strtolower(trim($request->buscar)).'%';

            $query->where(function ($q) use ($like): void {
                $q->whereRaw('LOWER(placa) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(modelo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(codigo) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(color) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(tipo) LIKE ?', [$like])
                    ->orWhereHas('modeloRelacion', function ($mq) use ($like): void {
                        $mq->whereRaw('LOWER(nombre) LIKE ?', [$like])
                            ->orWhereRaw('LOWER(marca) LIKE ?', [$like]);
                    })
                    ->orWhereHas('tipoRelacion', function ($tq) use ($like): void {
                        $tq->whereRaw('LOWER(nombre) LIKE ?', [$like]);
                    });
            });
        }

        $vehiculos = $query->orderBy('placa', 'asc')->paginate(12)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'vehiculos' => $vehiculos->items(),
                'total' => $vehiculos->total(),
            ]);
        }

        $totalRegistrados = $vehiculos->total();
        $estadosDisponibles = ['Todos', 'Disponible', 'En recorrido', 'Mantenimiento'];
        $modelos = $this->cachedDropdown('vehiculos.dropdown.modelos', fn () => Modelo::orderBy('nombre')->get(['id', 'nombre', 'marca']));
        $colores = $this->cachedDropdown('vehiculos.dropdown.colores', fn () => Color::orderBy('nombre')->get(['id', 'nombre', 'hex']));
        $tipos = $this->cachedDropdown('vehiculos.dropdown.tipos', fn () => TipoVehiculo::orderBy('nombre')->get(['id', 'nombre']));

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

        foreach (['capacidad_carga_tn', 'capacidad_combustible', 'capacidad_compactacion'] as $campo) {
            if ($request->filled($campo)) {
                $val = str_replace(',', '.', trim((string) $request->input($campo)));
                $val = trim(str_ireplace(['l', 'tn', 't', 'm3', 'm³'], '', $val));
                $request->merge([$campo => $val]);
            }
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
            'capacidad_carga_tn' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'capacidad_combustible' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'capacidad_compactacion' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'capacidad_personas' => ['nullable', 'integer', 'min:1', 'max:20'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'estado' => ['required', 'string', 'in:Disponible,En recorrido,Mantenimiento'],
            'imagenes' => ['nullable', 'array'],
            'imagenes.*' => ['file', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'principal_imagen_index' => ['nullable', 'integer'],
            'principal_imagen_name' => ['nullable', 'string', 'max:255'],
            'principal_imagen_identifier' => ['nullable', 'string', 'max:255'],
        ], [
            'codigo.unique' => 'El código interno ingresado ya pertenece a otro vehículo.',
            'placa.required' => 'La placa del vehículo es obligatoria.',
            'placa.regex' => 'El formato de la placa debe ser XXXXXX, XX-XXXX o XXX-XXX (ej: ABC123, AB-4589, EAB-123).',
            'placa.unique' => 'La placa ingresada ya se encuentra registrada en otro vehículo.',
            'anio.max' => 'El año de fabricación no puede ser mayor al año actual ('.date('Y').').',
            'anio.min' => 'El año de fabricación debe ser a partir de 1950.',
            'capacidad.required' => 'La capacidad de carga (m³) es obligatoria.',
            'capacidad_combustible.numeric' => 'La capacidad de combustible debe ser un valor numérico.',
            'capacidad_compactacion.numeric' => 'La capacidad de compactación debe ser un valor numérico.',
            'capacidad_personas.integer' => 'La capacidad de personas debe ser un número entero.',
            'capacidad_personas.min' => 'La capacidad de personas debe ser al menos 1.',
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

        $validated['capacidad_combustible'] = $validated['capacidad_combustible'] ?? 60.00;
        $validated['capacidad_compactacion'] = $validated['capacidad_compactacion'] ?? 8.00;
        $validated['capacidad_personas'] = $validated['capacidad_personas'] ?? 3;

        $vehiculo = Vehiculo::create($validated);

        if ($request->hasFile('imagenes')) {
            $files = $request->file('imagenes');
            if (! is_array($files)) {
                $files = [$files];
            }

            $principalIndex = (int) $request->input('principal_imagen_index', 0);
            $principalName = $request->input('principal_imagen_name');

            $matchedPrincipalIndex = -1;
            if ($principalName) {
                foreach ($files as $idx => $f) {
                    if ($f->getClientOriginalName() === $principalName) {
                        $matchedPrincipalIndex = $idx;
                        break;
                    }
                }
            }

            if ($matchedPrincipalIndex === -1) {
                $matchedPrincipalIndex = ($principalIndex >= 0 && $principalIndex < count($files)) ? $principalIndex : 0;
            }

            foreach ($files as $index => $file) {
                $path = $this->storage->upload($file, 'vehiculos');
                VehiculoImagen::create([
                    'vehiculo_id' => $vehiculo->id,
                    'ruta' => $path,
                    'es_principal' => ($index === $matchedPrincipalIndex),
                    'orden' => $index + 1,
                ]);
            }

            if (! $vehiculo->imagenes()->where('es_principal', true)->exists()) {
                $vehiculo->imagenes()->first()?->update(['es_principal' => true]);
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

    public function show(Request $request, Vehiculo $vehiculo): RedirectResponse|JsonResponse
    {
        if (! $request->wantsJson() && ! $request->ajax()) {
            return redirect()->route('vehiculos.index', ['ver' => $vehiculo->id]);
        }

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
                'capacidad_carga_tn' => $vehiculo->capacidad_carga_tn !== null ? (float) $vehiculo->capacidad_carga_tn : null,
                'capacidad_combustible' => $vehiculo->capacidad_combustible !== null ? (float) $vehiculo->capacidad_combustible : null,
                'capacidad_compactacion' => $vehiculo->capacidad_compactacion !== null ? (float) $vehiculo->capacidad_compactacion : null,
                'capacidad_personas' => $vehiculo->capacidad_personas ?? 3,
                'descripcion' => $vehiculo->descripcion,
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

        foreach (['capacidad_carga_tn', 'capacidad_combustible', 'capacidad_compactacion'] as $campo) {
            if ($request->filled($campo)) {
                $val = str_replace(',', '.', trim((string) $request->input($campo)));
                $val = trim(str_ireplace(['l', 'tn', 't', 'm3', 'm³'], '', $val));
                $request->merge([$campo => $val]);
            }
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
            'capacidad_carga_tn' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'capacidad_combustible' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'capacidad_compactacion' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'capacidad_personas' => ['nullable', 'integer', 'min:1', 'max:20'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'estado' => ['required', 'string', 'in:Disponible,En recorrido,Mantenimiento'],
            'imagenes' => ['nullable', 'array'],
            'imagenes.*' => ['file', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'set_principal_imagen_id' => ['nullable', 'integer'],
            'principal_imagen_index' => ['nullable', 'integer'],
            'principal_imagen_name' => ['nullable', 'string', 'max:255'],
            'principal_imagen_identifier' => ['nullable', 'string', 'max:255'],
            'eliminar_imagen_ids' => ['nullable', 'array'],
            'eliminar_imagen_ids.*' => ['integer'],
        ], [
            'codigo.unique' => 'El código interno ingresado ya pertenece a otro vehículo.',
            'placa.required' => 'La placa del vehículo es obligatoria.',
            'placa.regex' => 'El formato de la placa debe ser XXXXXX, XX-XXXX o XXX-XXX (ej: ABC123, AB-4589, EAB-123).',
            'placa.unique' => 'La placa ingresada ya se encuentra registrada en otro vehículo.',
            'anio.max' => 'El año de fabricación no puede ser mayor al año actual ('.date('Y').').',
            'anio.min' => 'El año de fabricación debe ser a partir de 1950.',
            'capacidad.required' => 'La capacidad de carga (m³) es obligatoria.',
            'capacidad_combustible.numeric' => 'La capacidad de combustible debe ser un valor numérico.',
            'capacidad_compactacion.numeric' => 'La capacidad de compactación debe ser un valor numérico.',
            'capacidad_personas.integer' => 'La capacidad de personas debe ser un número entero.',
            'capacidad_personas.min' => 'La capacidad de personas debe ser al menos 1.',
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

        if (! array_key_exists('capacidad_combustible', $validated) || $validated['capacidad_combustible'] === null) {
            $validated['capacidad_combustible'] = $vehiculo->capacidad_combustible ?? 60.00;
        }
        if (! array_key_exists('capacidad_compactacion', $validated) || $validated['capacidad_compactacion'] === null) {
            $validated['capacidad_compactacion'] = $vehiculo->capacidad_compactacion ?? 8.00;
        }
        if (! array_key_exists('capacidad_personas', $validated) || $validated['capacidad_personas'] === null) {
            $validated['capacidad_personas'] = $vehiculo->capacidad_personas ?? 3;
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
            $files = $request->file('imagenes');
            if (! is_array($files)) {
                $files = [$files];
            }

            // Si el vehículo aún tenía la imagen genérica por defecto, removerla
            $vehiculo->imagenes()->whereIn('ruta', [
                'images/default-vehicle.jpg',
                'storage/images/default-vehicle.jpg',
            ])->delete();

            $principalIndex = (int) $request->input('principal_imagen_index', 0);
            $principalName = $request->input('principal_imagen_name');
            $setPrincipalId = $request->input('set_principal_imagen_id');

            $wantsNewAsPrincipal = empty($setPrincipalId) && ($principalIndex >= 0 || ! empty($principalName));
            $hasExistingPrincipal = ! $wantsNewAsPrincipal && $vehiculo->imagenes()->where('es_principal', true)->exists();

            $matchedIndex = -1;
            if ($principalName) {
                foreach ($files as $idx => $f) {
                    if ($f->getClientOriginalName() === $principalName) {
                        $matchedIndex = $idx;
                        break;
                    }
                }
            }
            if ($matchedIndex === -1 && $principalIndex >= 0 && $principalIndex < count($files)) {
                $matchedIndex = $principalIndex;
            }

            if ($wantsNewAsPrincipal && $matchedIndex >= 0) {
                $vehiculo->imagenes()->update(['es_principal' => false]);
            }

            $maxOrden = (int) $vehiculo->imagenes()->max('orden');

            foreach ($files as $index => $file) {
                $isPrincipal = $wantsNewAsPrincipal
                    ? ($index === $matchedIndex)
                    : (! $hasExistingPrincipal && $index === 0);

                $path = $this->storage->upload($file, 'vehiculos');
                VehiculoImagen::create([
                    'vehiculo_id' => $vehiculo->id,
                    'ruta' => $path,
                    'es_principal' => $isPrincipal,
                    'orden' => $maxOrden + $index + 1,
                ]);

                if ($isPrincipal) {
                    $hasExistingPrincipal = true;
                }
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

    /**
     * Cachea el resultado de una consulta de catálogo (dropdown) como un array plano.
     *
     * Se cachea el array (no la Collection de Eloquent) porque el store de cache de este
     * proyecto es "database": serializar modelos Eloquent completos a través de ese store
     * puede corromperse al deserializarlos (propiedades internas, relaciones cargadas, etc.),
     * mientras que un array de columnas simples es seguro de serializar/deserializar siempre.
     *
     * @param  \Closure(): \Illuminate\Database\Eloquent\Collection  $query
     * @return Collection<int, object>
     */
    private function cachedDropdown(string $key, \Closure $query): Collection
    {
        $rows = Cache::remember($key, 3600, fn () => $query()->toArray());

        return collect($rows)->map(fn (array $row) => (object) $row);
    }

    private function borrarImagenArchivo(?string $path): void
    {
        if (! $path) {
            return;
        }

        $defaultImages = [
            'images/default-vehicle.jpg',
            'storage/images/default-vehicle.jpg',
            'images/default-truck-2.jpg',
            'storage/images/default-truck-2.jpg',
        ];

        if (in_array(trim($path, '/'), array_map(fn ($p) => trim($p, '/'), $defaultImages), true)) {
            return;
        }

        $this->storage->delete($path);
    }
}
