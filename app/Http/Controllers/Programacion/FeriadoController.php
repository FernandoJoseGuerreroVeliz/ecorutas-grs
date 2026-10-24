<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use App\Models\Feriado;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Throwable;
use Yajra\DataTables\Facades\DataTables;

class FeriadoController extends Controller
{
    private const API_FERIADOS = 'https://date.nager.at/api/v3/PublicHolidays';

    public function index(): View
    {
        $anios = Feriado::pluck('fecha')
            ->map(fn ($fecha) => (int) $fecha->format('Y'))
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values();

        return view('programacion.feriados', compact('anios'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Feriado::query()->select('feriados.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('anio') && $request->anio !== 'Todos') {
            $query->whereYear('fecha', (int) $request->anio);
        }

        if ($request->filled('mes') && $request->mes !== 'Todos') {
            $query->whereMonth('fecha', (int) $request->mes);
        }

        $proximo = Feriado::where('estado', 'Activo')
            ->whereDate('fecha', '>=', now()->toDateString())
            ->orderBy('fecha')
            ->first();

        return DataTables::of($query)
            ->with('resumen', [
                'total' => Feriado::count(),
                'activos' => Feriado::where('estado', 'Activo')->count(),
                'inactivos' => Feriado::where('estado', 'Inactivo')->count(),
                'proximo' => $proximo ? $proximo->descripcion : 'Sin próximos feriados',
                'proximo_fecha' => $proximo ? $proximo->fecha->format('d/m/Y') : '',
            ])
            ->editColumn('fecha', function (Feriado $f) {
                return '<strong>'.e($f->fecha->format('d/m/Y')).'</strong>';
            })
            ->addColumn('dia', function (Feriado $f) {
                return e(ucfirst($f->fecha->locale('es')->isoFormat('dddd')));
            })
            ->editColumn('descripcion', function (Feriado $f) {
                return e($f->descripcion);
            })
            ->addColumn('estado_badge', function (Feriado $f) {
                $style = $f->estado === 'Activo'
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #e2e8f0; color: #475569; border: 1px solid #cbd5e1;';

                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; '.$style.'">'.e($f->estado).'</span>';
            })
            ->addColumn('acciones', function (Feriado $f) {
                $nombre = e($f->descripcion);
                $feriadoData = [
                    'id' => $f->id,
                    'fecha' => $f->fecha->format('Y-m-d'),
                    'descripcion' => $f->descripcion,
                    'estado' => $f->estado,
                ];
                $jsonAttr = htmlspecialchars(json_encode($feriadoData), ENT_QUOTES, 'UTF-8');

                $esActivo = $f->estado === 'Activo';
                $toggleTitle = $esActivo ? 'Desactivar feriado' : 'Activar feriado';
                $toggleClass = $esActivo ? 'btn-vac-reject' : 'btn-vac-approve';
                $toggleIcon = $esActivo ? 'fa-ban' : 'fa-check';

                $toggleBtn = '<button type="button" class="'.$toggleClass.' btn-toggle-feriado" data-id="'.$f->id.'" data-nombre="'.$nombre.'" data-activo="'.($esActivo ? '1' : '0').'" title="'.$toggleTitle.'"><i class="fa-solid '.$toggleIcon.'"></i></button>';
                $editBtn = '<button type="button" class="btn-action-edit btn-editar-feriado" data-feriado="'.$jsonAttr.'" title="Editar feriado"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-feriado" data-id="'.$f->id.'" data-nombre="'.$nombre.'" title="Eliminar feriado"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$toggleBtn.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['fecha', 'descripcion', 'estado_badge', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->reglas(), $this->mensajes());

        $feriado = Feriado::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Feriado registrado correctamente.',
            'data' => $feriado,
        ]);
    }

    public function update(Request $request, Feriado $feriado): JsonResponse
    {
        $validated = $request->validate($this->reglas($feriado), $this->mensajes());

        $feriado->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Feriado actualizado correctamente.',
            'data' => $feriado,
        ]);
    }

    public function toggleEstado(Feriado $feriado): JsonResponse
    {
        $feriado->estado = $feriado->estado === 'Activo' ? 'Inactivo' : 'Activo';
        $feriado->save();

        return response()->json([
            'success' => true,
            'message' => $feriado->estado === 'Activo'
                ? 'Feriado activado. Se considerará en la programación de rutas.'
                : 'Feriado desactivado. Ya no se considerará en las validaciones.',
            'estado' => $feriado->estado,
        ]);
    }

    public function destroy(Feriado $feriado): JsonResponse
    {
        $feriado->delete();

        return response()->json([
            'success' => true,
            'message' => 'Feriado eliminado correctamente.',
        ]);
    }

    /**
     * Importa los feriados nacionales del año actual desde Nager.Date.
     * Las fechas que ya existen se conservan sin modificarse.
     */
    public function cargar(): JsonResponse
    {
        $anio = (int) now()->format('Y');

        try {
            $respuesta = Http::timeout(15)->get(self::API_FERIADOS."/{$anio}/PE");
        } catch (Throwable $e) {
            report($e);

            return $this->errorDeCarga();
        }

        $feriadosApi = $respuesta->json();

        if ($respuesta->failed() || ! is_array($feriadosApi) || $feriadosApi === []) {
            return $this->errorDeCarga();
        }

        $nuevos = 0;
        $existentes = 0;

        foreach ($feriadosApi as $item) {
            if (empty($item['date']) || empty($item['localName'])) {
                continue;
            }

            $feriado = Feriado::firstOrCreate(
                ['fecha' => $item['date']],
                ['descripcion' => mb_substr($item['localName'], 0, 150), 'estado' => 'Activo'],
            );

            $feriado->wasRecentlyCreated ? $nuevos++ : $existentes++;
        }

        return response()->json([
            'success' => true,
            'message' => $nuevos > 0
                ? "Se cargaron {$nuevos} feriado(s) del año {$anio}.".($existentes > 0 ? " {$existentes} ya estaban registrados." : '')
                : "Los feriados del año {$anio} ya estaban registrados.",
            'nuevos' => $nuevos,
            'existentes' => $existentes,
        ]);
    }

    private function errorDeCarga(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'No se pudieron obtener los feriados. Verifique su conexión a internet e intente nuevamente.',
        ], 502);
    }

    /**
     * @return array<string, mixed>
     */
    private function reglas(?Feriado $feriado = null): array
    {
        return [
            'fecha' => ['required', 'date_format:Y-m-d', Rule::unique('feriados', 'fecha')->ignore($feriado?->id)],
            'descripcion' => ['required', 'string', 'max:150'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'fecha.required' => 'La fecha del feriado es obligatoria.',
            'fecha.date_format' => 'Ingrese una fecha válida.',
            'fecha.unique' => 'Ya existe un feriado registrado en esa fecha.',
            'descripcion.required' => 'La descripción del feriado es obligatoria.',
            'descripcion.max' => 'La descripción no puede exceder los 150 caracteres.',
            'estado.required' => 'Debe seleccionar un estado.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
