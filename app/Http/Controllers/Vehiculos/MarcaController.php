<?php

namespace App\Http\Controllers\Vehiculos;

use App\Http\Controllers\Controller;
use App\Models\Marca;
use App\Services\SupabaseStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class MarcaController extends Controller
{
    public function __construct(
        protected SupabaseStorageService $storage
    ) {}

    public function datatable(Request $request): JsonResponse
    {
        $query = Marca::withCount(['modelos', 'vehiculos'])->select('marcas.*');

        return DataTables::of($query)
            ->addColumn('logo_html', function (Marca $m) {
                if ($m->logo_url) {
                    $url = e($m->logo_url);
                    $alt = e($m->nombre);

                    return '<img src="'.$url.'" alt="'.$alt.'" style="width: 44px; height: 32px; object-fit: contain; border-radius: 6px; border: 1px solid #edebe1; background: #ffffff; padding: 2px;">';
                }

                return '<span style="display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 32px; border-radius: 6px; background: #f1f5f9; color: #94a3b8; font-size: 0.7rem; font-weight: 700;">N/A</span>';
            })
            ->editColumn('nombre', function (Marca $m) {
                return '<strong>'.e($m->nombre).'</strong>';
            })
            ->editColumn('pais', function (Marca $m) {
                return e($m->pais ?? 'Internacional');
            })
            ->editColumn('descripcion', function (Marca $m) {
                return '<span style="color: #7A7A5C;">'.e($m->descripcion ?? 'Sin descripción adicional').'</span>';
            })
            ->addColumn('modelos_count', function (Marca $m) {
                return '<span class="badge-count-pill">'.$m->modelos_count.' modelos</span>';
            })
            ->addColumn('vehiculos_count', function (Marca $m) {
                return '<span class="badge-count-pill">'.$m->vehiculos_count.' vehículos</span>';
            })
            ->addColumn('acciones', function (Marca $m) {
                return '<div style="display: inline-flex; gap: 0.4rem; justify-content: flex-end;">
                    <button type="button" class="btn-action-edit" onclick="editarMarcaModal(this)" data-id="'.$m->id.'" data-nombre="'.e($m->nombre).'" data-pais="'.e($m->pais ?? '').'" data-descripcion="'.e($m->descripcion ?? '').'" data-logo="'.e($m->logo_url ?? '').'">Editar</button>
                    <button type="button" class="btn-action-delete" onclick="eliminarMarca('.$m->id.', \''.addslashes($m->nombre).'\')">Eliminar</button>
                </div>';
            })
            ->rawColumns(['logo_html', 'nombre', 'descripcion', 'modelos_count', 'vehiculos_count', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:marcas,nombre'],
            'pais' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo'] = $this->storage->upload($request->file('logo'), 'marcas');
        }

        $marca = Marca::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca registrada correctamente',
                'marca' => $marca,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'marcas'])->with('success_marca', 'Marca registrada correctamente.');
    }

    public function update(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', 'unique:marcas,nombre,'.$marca->id],
            'pais' => ['nullable', 'string', 'max:60'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'logo' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'eliminar_logo' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('eliminar_logo') && $marca->logo) {
            $this->storage->delete($marca->logo);
            $validated['logo'] = null;
        } elseif ($request->hasFile('logo')) {
            $this->storage->delete($marca->logo);
            $validated['logo'] = $this->storage->upload($request->file('logo'), 'marcas');
        }

        $marca->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca actualizada correctamente',
                'marca' => $marca,
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'marcas'])->with('success_marca', 'Marca actualizada correctamente.');
    }

    public function destroy(Request $request, Marca $marca): RedirectResponse|JsonResponse
    {
        if ($marca->modelos()->count() > 0 || $marca->vehiculos()->count() > 0) {
            $msg = 'No se puede eliminar la marca porque tiene modelos o vehículos asociados.';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->route('vehiculos.catalogos', ['tab' => 'marcas'])->withErrors(['marca' => $msg]);
        }

        $this->storage->delete($marca->logo);
        $marca->delete();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Marca eliminada correctamente',
            ]);
        }

        return redirect()->route('vehiculos.catalogos', ['tab' => 'marcas'])->with('success_marca', 'Marca eliminada correctamente.');
    }
}
