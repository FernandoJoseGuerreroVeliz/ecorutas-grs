<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\IncidenciaRuta;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\ProgramacionDetalle;
use App\Models\ProgramacionDetalleCambio;
use App\Models\ProgramacionHistorial;
use App\Models\Turno;
use App\Models\Vacacion;
use App\Models\Vehiculo;
use App\Models\Zona;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * ============================================================================
 * MÓDULO: PROGRAMACIÓN (Menú Lateral: "Programación")
 * ============================================================================
 *
 * Responsabilidad:
 * - Lista de programaciones: registro individual, masivo, modificación, eliminación,
 *   historial de cambios y finalización.
 * - Definición de turnos operativos (Mañana, Tarde, Noche).
 * - Monitoreo del inicio y cierre de recorridos diarios.
 *
 * Dónde trabajar / Qué modificar:
 * - Vistas asociadas en: resources/views/programacion/
 * - Rutas asociadas en: routes/modules/programacion.php
 */
class ProgramacionController extends Controller
{
    /** Letras con las que se muestra cada día en la tabla. */
    private const DIAS_CORTOS = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];

    /**
     * Lista de programaciones.
     * Vista: resources/views/programacion/index.blade.php
     * Ruta: GET /programacion (nombre: programacion.index)
     */
    public function index(): View
    {
        $grupos = GrupoPersonal::with(['zona:id,nombre', 'vehiculo:id,placa,modelo,capacidad,capacidad_personas', 'conductor', 'ayudantes'])
            ->orderBy('nombre')
            ->get()
            ->map(fn (GrupoPersonal $g) => [
                'id' => $g->id,
                'nombre' => $g->nombre,
                'turno' => $g->turno,
                'horario' => Turno::mapaTurnos()[$g->turno] ?? (GrupoPersonal::TURNOS[$g->turno] ?? ''),
                'zona_id' => $g->zona_id,
                'zona_label' => $g->zona->nombre ?? '',
                'vehiculo_id' => $g->vehiculo_id,
                'vehiculo_label' => trim(($g->vehiculo->placa ?? '').' - '.($g->vehiculo->modelo ?? ''), ' -'),
                'vehiculo_capacidad' => $g->vehiculo->capacidad_personas ?? 3,
                'dias' => $g->dias,
                'conductor_id' => $g->conductor_id,
                'conductor_label' => $g->conductor->nombre_completo ?? '',
                'ayudantes' => $g->ayudantes->map(fn (Personal $p) => ['id' => $p->id, 'label' => $p->nombre_completo])->values(),
            ]);

        $vehiculos = Vehiculo::where('estado', '!=', 'Mantenimiento')
            ->orderBy('placa')
            ->get(['id', 'placa', 'modelo', 'capacidad', 'capacidad_personas'])
            ->map(fn (Vehiculo $v) => [
                'id' => $v->id,
                'placa' => $v->placa,
                'modelo' => $v->modelo ?? '',
                'capacidad' => $v->capacidad_personas ?? 3,
                'label' => trim(($v->placa ?? '').' - '.($v->modelo ?? ''), ' -'),
            ]);

        $motivosPredefinidos = [
            'Turno' => [
                'Imprevistos',
                'Obras en la vía',
                'Restricción de horario',
                'Reasignación operativa',
                'Otro',
            ],
            'Vehiculo' => [
                'Falla mecánica',
                'Mantenimiento preventivo',
                'Falta de combustible',
                'Reasignación operativa',
                'Otro',
            ],
            'Personal' => [
                'Descanso médico',
                'Permiso personal',
                'Falta injustificada',
                'Capacitación',
                'Reasignación operativa',
                'Otro',
            ],
        ];

        try {
            $motivosDb = \App\Models\Motivo::activos()->orderBy('nombre')->pluck('nombre')->all();
            if (! empty($motivosDb)) {
                $motivosPredefinidos = [
                    'Turno' => $motivosDb,
                    'Vehiculo' => $motivosDb,
                    'Personal' => $motivosDb,
                ];
            }
        } catch (\Throwable $e) {
            // Usa motivos por defecto si la tabla aun no existe
        }

        return view('programacion.index', [
            'grupos' => $grupos,
            'zonas' => Zona::orderBy('nombre')->get(['id', 'nombre']),
            'conductores' => $this->personalActivoDeTipo('Conductor'),
            'ayudantes' => $this->personalActivoDeTipo('Ayudante'),
            'vehiculos' => $vehiculos,
            'turnos' => Turno::mapaTurnos(),
            'dias' => GrupoPersonal::DIAS,
            'motivosPredefinidos' => $motivosPredefinidos,
            'googleKey' => config('services.google_maps.key'),
            'googleMapId' => config('services.google_maps.map_id'),
        ]);
    }

    public function feriadosEnRango(Request $request): JsonResponse
    {
        $inicio = $request->query('inicio');
        $fin = $request->query('fin');

        if (! $inicio || ! $fin) {
            return response()->json(['success' => true, 'feriados' => []]);
        }

        $feriados = Feriado::where('estado', 'Activo')
            ->whereBetween('fecha', [$inicio, $fin])
            ->orderBy('fecha')
            ->get(['id', 'fecha', 'descripcion'])
            ->map(fn (Feriado $f) => [
                'id' => $f->id,
                'fecha' => $f->fecha->format('d/m/Y'),
                'fecha_iso' => $f->fecha->format('Y-m-d'),
                'descripcion' => $f->descripcion,
            ]);

        return response()->json(['success' => true, 'feriados' => $feriados]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Programacion::with(['zona:id,nombre', 'vehiculo:id,placa', 'conductor', 'ayudantes'])
            ->select('programaciones.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('turno') && $request->turno !== 'Todos') {
            $query->where('turno', $request->turno);
        }

        if ($request->filled('zona_id') && $request->zona_id !== 'Todas') {
            $query->where('zona_id', (int) $request->zona_id);
        }

        return DataTables::of($query)
            ->editColumn('codigo', fn (Programacion $p) => '<strong>'.e($p->codigo).'</strong>')
            ->editColumn('grupo_nombre', fn (Programacion $p) => e($p->grupo_nombre))
            ->addColumn('periodo', fn (Programacion $p) => e($p->fecha_inicio->format('d/m/Y')).' - '.e($p->fecha_fin->format('d/m/Y')))
            ->orderColumn('periodo', fn ($query, $order) => $query->orderBy('fecha_inicio', $order))
            ->editColumn('turno', function (Programacion $p) {
                $horario = Turno::mapaTurnos()[$p->turno] ?? (GrupoPersonal::TURNOS[$p->turno] ?? '');

                return '<strong>'.e($p->turno).'</strong><br><small style="color: #7A7A5C;">'.e($horario).'</small>';
            })
            ->addColumn('zona_nombre', fn (Programacion $p) => e($p->zona->nombre ?? '—'))
            ->addColumn('vehiculo_placa', function (Programacion $p) {
                return '<span style="font-family: monospace; font-weight: 700; background: #f8fafc; color: #334155; padding: 3px 10px; border-radius: 6px; border: 1px solid #cbd5e1; display: inline-block;">'.e($p->vehiculo->placa ?? '—').'</span>';
            })
            ->addColumn('dias_chips', function (Programacion $p) {
                $html = '<div style="display: flex; gap: 3px; justify-content: center;">';
                foreach (self::DIAS_CORTOS as $numero => $letra) {
                    $style = in_array($numero, $p->dias ?? [], true)
                        ? 'background: #6B8F47; color: #ffffff; border: 1px solid #55733a;'
                        : 'background: #f1f5f9; color: #94a3b8; border: 1px solid #e2e8f0;';
                    $html .= '<span title="'.e(GrupoPersonal::DIAS[$numero]).'" style="display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; font-size: 0.7rem; font-weight: 700; '.$style.'">'.$letra.'</span>';
                }

                return $html.'</div>';
            })
            ->addColumn('conductor_nombre', fn (Programacion $p) => e($p->conductor->nombre_completo ?? '—'))
            ->addColumn('ayudantes_nombres', function (Programacion $p) {
                return $p->ayudantes->map(fn (Personal $a) => '<div>'.e($a->nombre_completo).'</div>')->implode('') ?: '—';
            })
            ->addColumn('estado_badge', function (Programacion $p) {
                $style = $p->estado === 'Programada'
                    ? 'background: #dbeafe; color: #1e40af; border: 1px solid #93c5fd;'
                    : 'background: #dcfce7; color: #166534; border: 1px solid #86efac;';

                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; '.$style.'">'.e($p->estado).'</span>';
            })
            ->addColumn('acciones', function (Programacion $p) {
                $nombre = e($p->codigo);
                $data = [
                    'id' => $p->id,
                    'codigo' => $p->codigo,
                    'grupo_personal_id' => $p->grupo_personal_id,
                    'grupo_nombre' => $p->grupo_nombre,
                    'fecha_inicio' => $p->fecha_inicio->format('Y-m-d'),
                    'fecha_fin' => $p->fecha_fin->format('Y-m-d'),
                    'turno' => $p->turno,
                    'horario' => Turno::mapaTurnos()[$p->turno] ?? (GrupoPersonal::TURNOS[$p->turno] ?? ''),
                    'zona_label' => $p->zona->nombre ?? '',
                    'vehiculo_label' => $p->vehiculo->placa ?? '',
                    'dias' => $p->dias,
                    'conductor_id' => $p->conductor_id,
                    'conductor_label' => $p->conductor->nombre_completo ?? '',
                    'ayudantes' => $p->ayudantes->map(fn (Personal $a) => ['id' => $a->id, 'label' => $a->nombre_completo])->values(),
                ];
                $jsonAttr = htmlspecialchars(json_encode($data), ENT_QUOTES, 'UTF-8');

                $verBtn = '<button type="button" class="btn-action-view btn-ver-detalle-lote" data-id="'.$p->id.'" title="Ver desglose y detalles"><i class="fa-solid fa-eye"></i></button>';
                $verDiasBtn = '<button type="button" class="btn-action-view btn-ver-dias-lote" data-id="'.$p->id.'" title="Ver días de esta programación"><i class="fa-solid fa-calendar-day"></i></button>';
                $historialBtn = '<button type="button" class="btn-action-view btn-historial-programacion" data-id="'.$p->id.'" data-nombre="'.$nombre.'" title="Ver historial de cambios"><i class="fa-solid fa-clock-rotate-left"></i></button>';

                if ($p->estado !== 'Programada') {
                    return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$verBtn.$verDiasBtn.$historialBtn.'</div>';
                }

                $editBtn = '<button type="button" class="btn-action-edit btn-editar-programacion" data-programacion="'.$jsonAttr.'" title="Modificar programación"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-programacion" data-id="'.$p->id.'" data-nombre="'.$nombre.'" title="Eliminar programación"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$verBtn.$verDiasBtn.$historialBtn.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['codigo', 'turno', 'vehiculo_placa', 'dias_chips', 'ayudantes_nombres', 'estado_badge', 'acciones'])
            ->make(true);
    }

    public function datatableDias(Request $request): JsonResponse
    {
        $query = ProgramacionDetalle::with(['programacion:id,codigo,grupo_nombre', 'zona:id,nombre', 'vehiculo:id,placa,modelo', 'conductor', 'ayudantes', 'cambios'])
            ->select('programacion_detalles.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('turno') && $request->turno !== 'Todos') {
            $query->where('turno', $request->turno);
        }

        if ($request->filled('zona_id') && $request->zona_id !== 'Todas') {
            $query->where('zona_id', (int) $request->zona_id);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        if ($request->filled('programacion_id')) {
            $query->where('programacion_id', (int) $request->programacion_id);
        }

        return DataTables::of($query)
            ->addColumn('checkbox', function (ProgramacionDetalle $d) {
                if (in_array($d->estado, ['Finalizado', 'Cancelado'], true)) {
                    return '<input type="checkbox" class="check-dia-item" value="'.$d->id.'" disabled style="cursor: not-allowed; opacity: 0.5;">';
                }

                return '<input type="checkbox" class="check-dia-item" value="'.$d->id.'" style="cursor: pointer;">';
            })
            ->editColumn('fecha', function (ProgramacionDetalle $d) {
                $diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
                $diaNombre = $diasSemana[$d->fecha->dayOfWeekIso] ?? '';

                return '<strong>'.e($d->fecha->format('d/m/Y')).'</strong><br><small style="color: #7A7A5C; font-weight: 600;">'.e($diaNombre).'</small>';
            })
            ->orderColumn('fecha', fn ($query, $order) => $query->orderBy('fecha', $order))
            ->addColumn('estado_badge', function (ProgramacionDetalle $d) {
                if ($d->estado === 'En Curso') {
                    return '<span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 6px; font-size: 0.76rem; font-weight: 800; background: #dcfce7; color: #166534; border: 1px solid #86efac;"><span style="width: 8px; height: 8px; border-radius: 50%; background: #16a34a; box-shadow: 0 0 0 2px rgba(22,163,74,0.3); display: inline-block;"></span>En Curso</span>';
                }
                $badges = [
                    'Programado' => 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;',
                    'Reprogramado' => 'background: #fffbeb; color: #b45309; border: 1px solid #fde68a;',
                    'Finalizado' => 'background: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0;',
                    'Cancelado' => 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;',
                ];
                $style = $badges[$d->estado] ?? 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';

                return '<span style="display: inline-block; padding: 4px 10px; border-radius: 6px; font-size: 0.76rem; font-weight: 700; '.$style.'">'.e($d->estado).'</span>';
            })
            ->addColumn('zona_nombre', fn (ProgramacionDetalle $d) => e($d->zona->nombre ?? '—'))
            ->addColumn('turno_badge', function (ProgramacionDetalle $d) {
                $horario = Turno::mapaTurnos()[$d->turno] ?? (GrupoPersonal::TURNOS[$d->turno] ?? '');
                $color = match ($d->turno) {
                    'Mañana' => '#0284c7',
                    'Tarde' => '#d97706',
                    'Noche' => '#475569',
                    default => '#55733a',
                };

                return '<span style="font-weight: 700; color: '.$color.';">'.e($d->turno).'</span><br><small style="color: #7A7A5C;">'.e($horario).'</small>';
            })
            ->addColumn('vehiculo_label', function (ProgramacionDetalle $d) {
                $placa = $d->vehiculo->placa ?? '—';
                $modelo = $d->vehiculo->modelo ?? '';

                return '<span style="font-family: monospace; font-weight: 700; background: #f8fafc; color: #334155; padding: 2px 8px; border-radius: 6px; border: 1px solid #cbd5e1; display: inline-block;">'.e($placa).'</span>'.($modelo ? '<br><small style="color: #64748b;">'.e($modelo).'</small>' : '');
            })
            ->addColumn('conductor_nombre', fn (ProgramacionDetalle $d) => e($d->conductor->nombre_completo ?? '—'))
            ->addColumn('ayudantes_nombres', function (ProgramacionDetalle $d) {
                return $d->ayudantes->map(fn (Personal $a) => '<div>'.e($a->nombre_completo).'</div>')->implode('') ?: '—';
            })
            ->addColumn('acciones', function (ProgramacionDetalle $d) {
                $verBtn = '<button type="button" class="btn-action-view btn-ver-detalle-dia" data-id="'.$d->id.'" title="Ver detalles del grupo e historial"><i class="fa-solid fa-eye"></i></button>';
                $recorridoUrl = route('programacion.dias.monitoreo', $d->id);
                $recorridoBtn = '<a href="'.$recorridoUrl.'" target="_blank" class="btn-action-view" title="Abrir Centro de Control en Vivo" style="background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; text-decoration: none; display: inline-flex; align-items: center; justify-content: center;"><i class="fa-solid fa-map-location-dot"></i></a>';

                $mostrarRecorrido = in_array($d->estado, ['En Curso', 'Finalizado'], true);

                if (in_array($d->estado, ['Finalizado', 'Cancelado'], true)) {
                    $botones = $verBtn . ($mostrarRecorrido ? $recorridoBtn : '');
                    return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$botones.'</div>';
                }

                $editBtn = '<button type="button" class="btn-action-edit btn-modificar-dia" data-id="'.$d->id.'" title="Modificar programación de este día"><i class="fa-solid fa-pen-to-square"></i></button>';
                $finalizarBtn = '<button type="button" class="btn-vac-approve btn-finalizar-dia-btn" data-id="'.$d->id.'" data-fecha="'.$d->fecha->format('d/m/Y').'" title="Finalizar día"><i class="fa-solid fa-flag-checkered"></i></button>';
                $cancelarBtn = '<button type="button" class="btn-action-delete btn-cancelar-dia-btn" data-id="'.$d->id.'" data-fecha="'.$d->fecha->format('d/m/Y').'" title="Cancelar día"><i class="fa-solid fa-ban"></i></button>';

                $botones = $verBtn . ($mostrarRecorrido ? $recorridoBtn : '') . $editBtn . $finalizarBtn . $cancelarBtn;

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$botones.'</div>';
            })
            ->rawColumns(['checkbox', 'fecha', 'estado_badge', 'turno_badge', 'vehiculo_label', 'ayudantes_nombres', 'acciones'])
            ->make(true);
    }

    /**
     * Devuelve los datos del recorrido GPS en vivo o histórico para el visor de mapa.
     */
    public function recorridoDia(ProgramacionDetalle $detalle): JsonResponse
    {
        try {
            // Auto-enlazar incidencias huérfanas creadas por la cuadrilla asignada en esta fecha
            $crewIds = collect([$detalle->conductor_id])
                ->concat($detalle->ayudantes()->pluck('personals.id'))
                ->filter()
                ->unique()
                ->values();

            $fechaStr = $detalle->fecha instanceof Carbon ? $detalle->fecha->toDateString() : Carbon::parse($detalle->fecha)->toDateString();

            if ($crewIds->isNotEmpty()) {
                IncidenciaRuta::whereNull('programacion_detalle_id')
                    ->whereIn('personal_id', $crewIds)
                    ->whereDate('created_at', $fechaStr)
                    ->update(['programacion_detalle_id' => $detalle->id]);
            }

            $detalle->load([
                'programacion:id,codigo,grupo_nombre',
                'zona.rutas.cacheOptimizada',
                'zona.rutas.puntos',
                'vehiculo:id,placa,modelo',
                'conductor:id,nombres,apellidos,telefono',
                'ayudantes:id,nombres,apellidos',
                'incidencias' => fn ($q) => $q->orderBy('created_at', 'desc')->with('personal'),
                'ubicaciones' => fn ($q) => $q->orderBy('registrado_en', 'asc'),
            ]);

            $zona = $detalle->zona;
            $ruta = $zona?->rutas?->first();
            $cache = $ruta?->cacheOptimizada;
            if ($ruta && (!$cache || empty($cache->trazado_polyline) || $cache->esta_expirada)) {
                try {
                    $res = app(\App\Services\GoogleRoutesService::class)->obtenerOActualizarCache($ruta);
                    $cache = $res['cache'] ?? $cache;
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning("No se pudo autogenerar caché en recorridoDia para ruta {$ruta->id}: " . $e->getMessage());
                }
            }

            $ubicaciones = $detalle->ubicaciones ?? collect();
            $puntosRecorridos = $ubicaciones->map(fn ($pt) => [
                'lat' => (float) $pt->lat,
                'lng' => (float) $pt->lng,
                'velocidad_kmh' => (float) ($pt->velocidad_kmh ?? 0),
                'rumbo' => (float) ($pt->rumbo ?? 0),
                'hora' => $pt->registrado_en ? Carbon::parse($pt->registrado_en)->format('h:i:s A') : null,
            ]);

            $incidencias = ($detalle->incidencias ?? collect())->map(fn ($inc) => [
                'id' => $inc->id,
                'tipo' => $inc->tipo,
                'descripcion' => $inc->descripcion,
                'lat' => $inc->lat ? (float) $inc->lat : null,
                'lng' => $inc->lng ? (float) $inc->lng : null,
                'foto_url' => $inc->foto_url,
                'estado' => $inc->estado ?? 'en_revision',
                'es_critica' => (bool) $inc->es_critica,
                'resuelta' => (bool) $inc->resuelta,
                'autor_nombre' => $inc->autor_nombre ?: ($inc->personal ? $inc->personal->nombre_completo : 'Personal en Ruta'),
                'creado_en' => $inc->created_at ? $inc->created_at->format('d/m/Y - h:i A') : '',
                'hace_tiempo' => $inc->created_at ? $inc->created_at->diffForHumans() : '',
            ]);

            $tieneSos = ($detalle->incidencias ?? collect())
                ->where('es_critica', true)
                ->where('resuelta', false)
                ->isNotEmpty();

            $fechaFormateada = $detalle->fecha instanceof Carbon
                ? $detalle->fecha->format('d/m/Y')
                : Carbon::parse($detalle->fecha)->format('d/m/Y');

            $puntosPlanificados = $cache?->puntos_ordenados;
            if (empty($puntosPlanificados) && $ruta && $ruta->puntos) {
                $puntosPlanificados = $ruta->puntos->map(fn ($p) => [
                    'lat' => (float) $p->lat,
                    'lng' => (float) $p->lng,
                    'orden' => $p->orden,
                    'tipo' => $p->tipo,
                ])->values()->all();
            }

            return response()->json([
                'success' => true,
                'detalle' => [
                    'id' => $detalle->id,
                    'fecha' => $fechaFormateada,
                    'turno' => $detalle->turno,
                    'estado' => $detalle->estado,
                    'es_en_curso' => $detalle->estado === 'En Curso',
                    'es_finalizado' => $detalle->estado === 'Finalizado',
                    'hora_inicio' => $detalle->hora_inicio_recorrido ? Carbon::parse($detalle->hora_inicio_recorrido)->format('h:i A') : '—',
                    'hora_fin' => $detalle->hora_fin_recorrido ? Carbon::parse($detalle->hora_fin_recorrido)->format('h:i A') : '—',
                    'ultima_posicion' => ($detalle->ultima_lat && $detalle->ultima_lng) ? [
                        'lat' => (float) $detalle->ultima_lat,
                        'lng' => (float) $detalle->ultima_lng,
                        'velocidad_kmh' => (float) ($detalle->velocidad_kmh ?? 0),
                        'rumbo' => (float) ($detalle->rumbo ?? 0),
                        'actualizado_en' => $detalle->ubicacion_actualizada_en ? Carbon::parse($detalle->ubicacion_actualizada_en)->diffForHumans() : 'Sin transmisión',
                    ] : null,
                    'vehiculo' => $detalle->vehiculo ? [
                        'placa' => $detalle->vehiculo->placa,
                        'modelo' => $detalle->vehiculo->modelo,
                    ] : null,
                    'conductor' => $detalle->conductor ? [
                        'nombre' => $detalle->conductor->nombre_completo,
                        'telefono' => $detalle->conductor->telefono,
                    ] : null,
                    'zona' => $zona ? [
                        'id' => $zona->id,
                        'nombre' => $zona->nombre,
                    ] : null,
                    'ruta_planificada' => $ruta ? [
                        'codigo' => $ruta->codigo ?? '',
                        'nombre' => $ruta->nombre ?? '',
                        'polyline' => $cache?->trazado_polyline,
                        'distancia_m' => $cache?->distancia_total_m ?? $ruta->distancia_m,
                        'duracion_s' => $cache?->duracion_estimada_s ?? $ruta->duracion_s,
                        'puntos' => $puntosPlanificados,
                    ] : null,
                    'incidencias' => $incidencias,
                    'tiene_sos_activo' => $tieneSos,
                    'trazado_real' => $puntosRecorridos,
                    'total_puntos_recorridos' => $puntosRecorridos->count(),
                ],
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Error en recorridoDia: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Error al cargar el recorrido: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Muestra la pantalla dedicada a pantalla completa para el monitoreo del recorrido en vivo.
     */
    public function monitoreoDia(ProgramacionDetalle $detalle): View
    {
        // Auto-enlazar incidencias huérfanas creadas por la cuadrilla asignada en esta fecha
        $crewIds = collect([$detalle->conductor_id])
            ->concat($detalle->ayudantes()->pluck('personals.id'))
            ->filter()
            ->unique()
            ->values();

        $fechaStr = $detalle->fecha instanceof Carbon ? $detalle->fecha->toDateString() : Carbon::parse($detalle->fecha)->toDateString();

        if ($crewIds->isNotEmpty()) {
            IncidenciaRuta::whereNull('programacion_detalle_id')
                ->whereIn('personal_id', $crewIds)
                ->whereDate('created_at', $fechaStr)
                ->update(['programacion_detalle_id' => $detalle->id]);
        }

        $detalle->load([
            'programacion:id,codigo,grupo_nombre',
            'zona.rutas.cacheOptimizada',
            'zona.rutas.puntos',
            'vehiculo:id,placa,modelo,capacidad',
            'conductor:id,nombres,apellidos,dni,telefono',
            'ayudantes:id,nombres,apellidos,dni',
            'incidencias' => fn ($q) => $q->orderBy('created_at', 'desc')->with('personal'),
            'ubicaciones' => fn ($q) => $q->orderBy('registrado_en', 'asc'),
        ]);

        return view('programacion.monitoreo', [
            'detalle' => $detalle,
            'googleKey' => config('services.google_maps.key'),
            'googleMapId' => config('services.google_maps.map_id'),
        ]);
    }

    /**
     * Actualiza el estado de una incidencia/novedad desde el panel de monitoreo en vivo.
     */
    public function actualizarEstadoIncidencia(Request $request, ProgramacionDetalle $detalle, IncidenciaRuta $incidencia): JsonResponse
    {
        $validated = $request->validate([
            'estado' => 'required|string|in:en_revision,atendida,descartada',
        ]);

        $incidencia->update([
            'estado' => $validated['estado'],
            'resuelta' => $validated['estado'] === 'atendida',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Estado de la novedad actualizado.',
            'estado' => $validated['estado'],
            'resuelta' => $incidencia->resuelta,
        ]);
    }

    public function exportExcelDias(Request $request): StreamedResponse
    {
        $query = ProgramacionDetalle::with([
            'programacion:id,codigo,grupo_nombre',
            'zona:id,nombre',
            'vehiculo:id,placa,modelo',
            'conductor:id,nombres,apellidos,dni',
            'ayudantes:id,nombres,apellidos,dni',
            'cambios',
        ]);

        if ($request->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->ids)));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        } else {
            if ($request->filled('estado') && $request->estado !== 'Todos') {
                $query->where('estado', $request->estado);
            }

            if ($request->filled('turno') && $request->turno !== 'Todos') {
                $query->where('turno', $request->turno);
            }

            if ($request->filled('zona_id') && $request->zona_id !== 'Todas') {
                $query->where('zona_id', (int) $request->zona_id);
            }

            if ($request->filled('fecha_desde')) {
                $query->whereDate('fecha', '>=', $request->fecha_desde);
            }

            if ($request->filled('fecha_hasta')) {
                $query->whereDate('fecha', '<=', $request->fecha_hasta);
            }

            if ($request->filled('programacion_id')) {
                $query->where('programacion_id', (int) $request->programacion_id);
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $pattern = '%'.strtolower($search).'%';
                $query->where(function ($q) use ($pattern) {
                    $q->whereRaw('LOWER(estado) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(turno) LIKE ?', [$pattern])
                        ->orWhereHas('zona', fn ($zq) => $zq->whereRaw('LOWER(nombre) LIKE ?', [$pattern]))
                        ->orWhereHas('vehiculo', fn ($vq) => $vq->whereRaw('LOWER(placa) LIKE ?', [$pattern])->orWhereRaw('LOWER(modelo) LIKE ?', [$pattern]))
                        ->orWhereHas('conductor', fn ($cq) => $cq->whereRaw('LOWER(nombres) LIKE ?', [$pattern])->orWhereRaw('LOWER(apellidos) LIKE ?', [$pattern])->orWhereRaw('LOWER(dni) LIKE ?', [$pattern]))
                        ->orWhereHas('ayudantes', fn ($aq) => $aq->whereRaw('LOWER(nombres) LIKE ?', [$pattern])->orWhereRaw('LOWER(apellidos) LIKE ?', [$pattern])->orWhereRaw('LOWER(dni) LIKE ?', [$pattern]))
                        ->orWhereHas('programacion', fn ($pq) => $pq->whereRaw('LOWER(codigo) LIKE ?', [$pattern])->orWhereRaw('LOWER(grupo_nombre) LIKE ?', [$pattern]));
                });
            }
        }

        $dias = $query->orderBy('fecha', 'asc')->orderBy('id', 'asc')->get();
        $diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
        $mapaTurnos = Turno::mapaTurnos();

        if (class_exists(Spreadsheet::class)) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Días Programados');

            $spreadsheet->getDefaultStyle()->getFont()->setName('Segoe UI')->setSize(10);

            // Banner superior
            $sheet->mergeCells('A1:O1');
            $sheet->setCellValue('A1', 'REPORTE DE PROGRAMACIÓN DE RECORRIDOS OPERATIVOS - ECORUTAS');
            $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('2D5A27');
            $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(1)->setRowHeight(30);

            // Subtítulo con metadata
            $sheet->mergeCells('A2:O2');
            $sheet->setCellValue('A2', 'Generado el: '.now()->format('d/m/Y H:i:s').' | Total de registros: '.$dias->count());
            $sheet->getStyle('A2')->getFont()->setSize(9)->setItalic(true)->getColor()->setRGB('475569');
            $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet->getRowDimension(2)->setRowHeight(20);

            $sheet->getRowDimension(3)->setRowHeight(8);

            // Encabezados de tabla
            $headers = [
                'A4' => '#',
                'B4' => 'Fecha',
                'C4' => 'Día',
                'D4' => 'Estado',
                'E4' => 'Turno',
                'F4' => 'Horario',
                'G4' => 'Zona',
                'H4' => 'Placa Vehículo',
                'I4' => 'Modelo Vehículo',
                'J4' => 'Conductor',
                'K4' => 'DNI Conductor',
                'L4' => 'Ayudantes',
                'M4' => 'Código Prog.',
                'N4' => 'Grupo Cuadrilla',
                'O4' => 'Observaciones / Cambios',
            ];

            foreach ($headers as $cell => $text) {
                $sheet->setCellValue($cell, $text);
            }

            $sheet->getStyle('A4:O4')->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A4:O4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('3B6324');
            $sheet->getStyle('A4:O4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
            $sheet->getRowDimension(4)->setRowHeight(26);

            $row = 5;
            foreach ($dias as $index => $d) {
                $diaNombre = $diasSemana[$d->fecha->dayOfWeekIso] ?? '';
                $horario = $mapaTurnos[$d->turno] ?? (GrupoPersonal::TURNOS[$d->turno] ?? '—');
                $ayudantes = $d->ayudantes->map(fn (Personal $a) => $a->nombre_completo)->filter()->implode(', ') ?: '—';

                $cambiosText = '';
                if ($d->cambios && $d->cambios->isNotEmpty()) {
                    $primer = $d->cambios->first();
                    $motivo = is_string($primer->motivo) ? $primer->motivo : ($primer->motivo->nombre ?? ($primer->motivo_nombre ?? ''));
                    $cambiosText = 'Reprogramado'.($motivo ? ": {$motivo}" : '').($primer->observacion ? " ({$primer->observacion})" : '');
                } elseif ($d->observaciones) {
                    $cambiosText = $d->observaciones;
                }

                $sheet->setCellValue("A{$row}", $index + 1);
                $sheet->setCellValue("B{$row}", $d->fecha ? $d->fecha->format('d/m/Y') : '—');
                $sheet->setCellValue("C{$row}", $diaNombre);
                $sheet->setCellValue("D{$row}", $d->estado);
                $sheet->setCellValue("E{$row}", $d->turno);
                $sheet->setCellValue("F{$row}", $horario);
                $sheet->setCellValue("G{$row}", $d->zona->nombre ?? '—');
                $sheet->setCellValue("H{$row}", $d->vehiculo->placa ?? '—');
                $sheet->setCellValue("I{$row}", $d->vehiculo->modelo ?? '—');
                $sheet->setCellValue("J{$row}", $d->conductor ? $d->conductor->nombre_completo : '—');
                $sheet->setCellValueExplicit("K{$row}", (string) ($d->conductor->dni ?? '—'), DataType::TYPE_STRING);
                $sheet->setCellValue("L{$row}", $ayudantes);
                $sheet->setCellValue("M{$row}", $d->programacion->codigo ?? '—');
                $sheet->setCellValue("N{$row}", $d->programacion->grupo_nombre ?? '—');
                $sheet->setCellValue("O{$row}", $cambiosText ?: '—');

                if ($row % 2 === 0) {
                    $sheet->getStyle("A{$row}:O{$row}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAF6');
                }

                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("B{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("I{$row}:J{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("K{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("L{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $sheet->getStyle("M{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("N{$row}:O{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);

                $sheet->getStyle("A{$row}:O{$row}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
                $sheet->getRowDimension($row)->setRowHeight(22);

                $row++;
            }

            $sheet->getStyle('A4:O4')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('2D5A27');

            foreach (range('A', 'O') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $filename = 'programacion_dias_'.now()->format('Y-m-d_His').'.xlsx';

            return response()->streamDownload(function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]);
        }

        $filename = 'programacion_dias_'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($dias, $diasSemana, $mapaTurnos) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                '#', 'Fecha', 'Dia', 'Estado', 'Turno', 'Horario', 'Zona',
                'Placa Vehiculo', 'Modelo Vehiculo', 'Conductor', 'DNI Conductor',
                'Ayudantes', 'Codigo Programacion', 'Grupo', 'Observaciones / Cambios',
            ]);

            foreach ($dias as $index => $d) {
                $diaNombre = $diasSemana[$d->fecha->dayOfWeekIso] ?? '';
                $horario = $mapaTurnos[$d->turno] ?? (GrupoPersonal::TURNOS[$d->turno] ?? '');
                $ayudantes = $d->ayudantes->map(fn (Personal $a) => $a->nombre_completo)->filter()->implode(', ');

                $cambiosText = '';
                if ($d->cambios && $d->cambios->isNotEmpty()) {
                    $primer = $d->cambios->first();
                    $motivo = is_string($primer->motivo) ? $primer->motivo : ($primer->motivo->nombre ?? ($primer->motivo_nombre ?? ''));
                    $cambiosText = 'Reprogramado'.($motivo ? ": {$motivo}" : '').($primer->observacion ? " ({$primer->observacion})" : '');
                } elseif ($d->observaciones) {
                    $cambiosText = $d->observaciones;
                }

                fputcsv($handle, [
                    $index + 1,
                    $d->fecha ? $d->fecha->format('d/m/Y') : '',
                    $diaNombre,
                    $d->estado,
                    $d->turno,
                    $horario,
                    $d->zona->nombre ?? '',
                    $d->vehiculo->placa ?? '',
                    $d->vehiculo->modelo ?? '',
                    $d->conductor ? $d->conductor->nombre_completo : '',
                    $d->conductor->dni ?? '',
                    $ayudantes,
                    $d->programacion->codigo ?? '',
                    $d->programacion->grupo_nombre ?? '',
                    $cambiosText,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    public function imprimirDias(Request $request): View
    {
        $query = ProgramacionDetalle::with([
            'programacion:id,codigo,grupo_nombre',
            'zona:id,nombre,codigo',
            'vehiculo:id,placa,modelo',
            'conductor:id,nombres,apellidos,dni',
            'ayudantes:id,nombres,apellidos,dni',
            'cambios',
        ]);

        $filtrosAplicados = [];

        if ($request->filled('ids')) {
            $ids = array_filter(array_map('intval', explode(',', (string) $request->ids)));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
                $filtrosAplicados[] = 'Registros seleccionados: ' . count($ids);
            }
        } else {
            if ($request->filled('estado') && $request->estado !== 'Todos') {
                $query->where('estado', $request->estado);
                $filtrosAplicados[] = 'Estado: ' . $request->estado;
            }

            if ($request->filled('turno') && $request->turno !== 'Todos') {
                $query->where('turno', $request->turno);
                $filtrosAplicados[] = 'Turno: ' . $request->turno;
            }

            if ($request->filled('zona_id') && $request->zona_id !== 'Todas') {
                $query->where('zona_id', (int) $request->zona_id);
                $zonaNombre = Zona::find((int) $request->zona_id)?->nombre ?? $request->zona_id;
                $filtrosAplicados[] = 'Zona: ' . $zonaNombre;
            }

            if ($request->filled('fecha_desde')) {
                $query->whereDate('fecha', '>=', $request->fecha_desde);
                $filtrosAplicados[] = 'Desde: ' . Carbon::parse($request->fecha_desde)->format('d/m/Y');
            }

            if ($request->filled('fecha_hasta')) {
                $query->whereDate('fecha', '<=', $request->fecha_hasta);
                $filtrosAplicados[] = 'Hasta: ' . Carbon::parse($request->fecha_hasta)->format('d/m/Y');
            }

            if ($request->filled('programacion_id')) {
                $query->where('programacion_id', (int) $request->programacion_id);
            }

            if ($request->filled('search')) {
                $search = trim((string) $request->search);
                $pattern = '%'.strtolower($search).'%';
                $filtrosAplicados[] = 'Búsqueda: "' . $search . '"';
                $query->where(function ($q) use ($pattern) {
                    $q->whereRaw('LOWER(estado) LIKE ?', [$pattern])
                        ->orWhereRaw('LOWER(turno) LIKE ?', [$pattern])
                        ->orWhereHas('zona', fn ($zq) => $zq->whereRaw('LOWER(nombre) LIKE ?', [$pattern]))
                        ->orWhereHas('vehiculo', fn ($vq) => $vq->whereRaw('LOWER(placa) LIKE ?', [$pattern])->orWhereRaw('LOWER(modelo) LIKE ?', [$pattern]))
                        ->orWhereHas('conductor', fn ($cq) => $cq->whereRaw('LOWER(nombres) LIKE ?', [$pattern])->orWhereRaw('LOWER(apellidos) LIKE ?', [$pattern])->orWhereRaw('LOWER(dni) LIKE ?', [$pattern]))
                        ->orWhereHas('ayudantes', fn ($aq) => $aq->whereRaw('LOWER(nombres) LIKE ?', [$pattern])->orWhereRaw('LOWER(apellidos) LIKE ?', [$pattern])->orWhereRaw('LOWER(dni) LIKE ?', [$pattern]))
                        ->orWhereHas('programacion', fn ($pq) => $pq->whereRaw('LOWER(codigo) LIKE ?', [$pattern])->orWhereRaw('LOWER(grupo_nombre) LIKE ?', [$pattern]));
                });
            }
        }

        $dias = $query->orderBy('fecha', 'asc')->orderBy('id', 'asc')->get();
        $diasSemana = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
        $mapaTurnos = Turno::mapaTurnos();

        return view('programacion.imprimir', compact('dias', 'diasSemana', 'mapaTurnos', 'filtrosAplicados'));
    }

    public function getDetalleLote(Programacion $programacion): JsonResponse
    {
        $programacion->load([
            'zona:id,codigo,nombre',
            'vehiculo:id,placa,modelo,capacidad,capacidad_personas',
            'conductor:id,nombres,apellidos,dni',
            'ayudantes:id,nombres,apellidos,dni',
            'detalles' => function ($query) {
                $query->with([
                    'zona:id,codigo,nombre',
                    'vehiculo:id,placa,modelo',
                    'conductor:id,nombres,apellidos,dni',
                    'ayudantes:id,nombres,apellidos,dni',
                    'cambios:id,programacion_detalle_id',
                ])->orderBy('fecha', 'asc');
            },
        ]);

        $diasNombres = [
            1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles',
            4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo',
        ];

        $diasLabels = collect($programacion->dias ?? [])
            ->map(fn ($d) => $diasNombres[(int) $d] ?? "Día {$d}")
            ->values();

        $detalles = $programacion->detalles->map(function (ProgramacionDetalle $d) use ($diasNombres) {
            $diaSemana = $diasNombres[$d->fecha->dayOfWeekIso] ?? '';

            return [
                'id' => $d->id,
                'fecha' => $d->fecha->format('d/m/Y'),
                'fecha_iso' => $d->fecha->format('Y-m-d'),
                'dia_semana' => $diaSemana,
                'turno' => $d->turno,
                'zona_nombre' => $d->zona->nombre ?? '—',
                'vehiculo_placa' => $d->vehiculo->placa ?? '—',
                'vehiculo_label' => trim(($d->vehiculo->placa ?? '').' '.($d->vehiculo->modelo ?? '')),
                'conductor_nombre' => $d->conductor ? $d->conductor->nombre_completo : '—',
                'conductor_dni' => $d->conductor->dni ?? '',
                'ayudantes' => $d->ayudantes->map(fn (Personal $a) => [
                    'id' => $a->id,
                    'nombre' => $a->nombre_completo,
                    'dni' => $a->dni,
                ])->values(),
                'estado' => $d->estado,
                'total_cambios' => $d->cambios->count(),
            ];
        });

        $conteoEstados = [
            'total' => $detalles->count(),
            'programados' => $detalles->where('estado', 'Programado')->count(),
            'reprogramados' => $detalles->where('estado', 'Reprogramado')->count(),
            'finalizados' => $detalles->where('estado', 'Finalizado')->count(),
            'cancelados' => $detalles->where('estado', 'Cancelado')->count(),
        ];

        return response()->json([
            'success' => true,
            'programacion' => [
                'id' => $programacion->id,
                'codigo' => $programacion->codigo,
                'grupo_nombre' => $programacion->grupo_nombre,
                'periodo' => $programacion->fecha_inicio->format('d/m/Y').' al '.$programacion->fecha_fin->format('d/m/Y'),
                'fecha_inicio' => $programacion->fecha_inicio->format('d/m/Y'),
                'fecha_fin' => $programacion->fecha_fin->format('d/m/Y'),
                'turno' => $programacion->turno,
                'horario' => Turno::mapaTurnos()[$programacion->turno] ?? (GrupoPersonal::TURNOS[$programacion->turno] ?? ''),
                'zona_nombre' => ($programacion->zona && $programacion->zona->codigo ? $programacion->zona->codigo.' - ' : '').($programacion->zona->nombre ?? '—'),
                'vehiculo_label' => trim(($programacion->vehiculo->placa ?? '—').' - '.($programacion->vehiculo->modelo ?? '')),
                'vehiculo_capacidad' => $programacion->vehiculo->capacidad ?? '—',
                'dias' => $diasLabels,
                'conductor_nombre' => $programacion->conductor ? $programacion->conductor->nombre_completo : '—',
                'conductor_dni' => $programacion->conductor->dni ?? '',
                'ayudantes' => $programacion->ayudantes->map(fn (Personal $a) => [
                    'id' => $a->id,
                    'nombre' => $a->nombre_completo,
                    'dni' => $a->dni,
                ])->values(),
                'estado' => $programacion->estado,
                'conteo_estados' => $conteoEstados,
                'detalles' => $detalles,
            ],
        ]);
    }

    public function getDetalle(ProgramacionDetalle $detalle): JsonResponse
    {
        $detalle->load(['programacion', 'zona', 'vehiculo', 'conductor', 'ayudantes', 'cambios.usuario']);

        $personalAsignado = [];
        if ($detalle->conductor) {
            $personalAsignado[] = [
                'id' => $detalle->conductor->id,
                'rol' => 'Conductor',
                'nombre' => $detalle->conductor->nombre_completo,
                'dni' => $detalle->conductor->dni,
            ];
        }
        foreach ($detalle->ayudantes as $ayudante) {
            $personalAsignado[] = [
                'id' => $ayudante->id,
                'rol' => 'Ayudante',
                'nombre' => $ayudante->nombre_completo,
                'dni' => $ayudante->dni,
            ];
        }

        $historial = $detalle->cambios->map(fn (ProgramacionDetalleCambio $c) => [
            'id' => $c->id,
            'fecha' => $c->created_at ? $c->created_at->format('d/m/Y H:i') : '—',
            'tipo' => $c->tipo,
            'origen' => $c->origen ?? 'individual',
            'anterior' => $c->valor_anterior,
            'nuevo' => $c->valor_nuevo,
            'motivo' => $c->motivo,
            'usuario' => $c->usuario->name ?? 'Sistema',
        ]);

        return response()->json([
            'success' => true,
            'detalle' => [
                'id' => $detalle->id,
                'programacion_codigo' => $detalle->programacion->codigo ?? '—',
                'grupo_nombre' => $detalle->programacion->grupo_nombre ?? '—',
                'fecha' => $detalle->fecha->format('d/m/Y'),
                'fecha_iso' => $detalle->fecha->format('Y-m-d'),
                'estado' => $detalle->estado,
                'turno' => $detalle->turno,
                'horario' => Turno::mapaTurnos()[$detalle->turno] ?? (GrupoPersonal::TURNOS[$detalle->turno] ?? ''),
                'zona' => $detalle->zona->nombre ?? '—',
                'zona_id' => $detalle->zona_id,
                'vehiculo_id' => $detalle->vehiculo_id,
                'vehiculo_label' => trim(($detalle->vehiculo->placa ?? '').' - '.($detalle->vehiculo->modelo ?? ''), ' -'),
                'conductor_id' => $detalle->conductor_id,
                'conductor_nombre' => $detalle->conductor->nombre_completo ?? '—',
                'ayudantes' => $detalle->ayudantes->map(fn (Personal $a) => ['id' => $a->id, 'nombre' => $a->nombre_completo])->values(),
            ],
            'personal_asignado' => $personalAsignado,
            'historial_cambios' => $historial,
        ]);
    }

    public function validarCambioDia(Request $request, ProgramacionDetalle $detalle): JsonResponse
    {
        $request->validate([
            'cambios' => ['required', 'array', 'min:1'],
            'cambios.*.tipo' => ['required', 'in:Turno,Vehículo,Personal'],
            'cambios.*.nuevo_id' => ['required'],
        ]);

        $resultado = $this->evaluarCambioDia($detalle, $request->cambios);

        return response()->json([
            'success' => true,
            'valido' => $resultado['valido'],
            'errores' => $resultado['errores'],
            'avisos' => $resultado['avisos'],
        ]);
    }

    public function guardarCambiosDia(Request $request, ProgramacionDetalle $detalle): JsonResponse
    {
        if (in_array($detalle->estado, ['Finalizado', 'Cancelado'], true)) {
            return response()->json([
                'success' => false,
                'message' => "No se puede modificar un día en estado {$detalle->estado}.",
            ], 422);
        }

        $request->validate([
            'cambios' => ['required', 'array', 'min:1'],
            'cambios.*.tipo' => ['required', 'in:Turno,Vehículo,Personal'],
            'cambios.*.valor_anterior' => ['required', 'string'],
            'cambios.*.valor_nuevo' => ['required', 'string'],
            'cambios.*.motivo' => ['required', 'string'],
            'cambios.*.nuevo_id' => ['required'],
        ]);

        $resultado = $this->evaluarCambioDia($detalle, $request->cambios);
        if (! $resultado['valido']) {
            return response()->json([
                'success' => false,
                'message' => 'Existen inconsistencias con los recursos seleccionados para este día.',
                'errores' => $resultado['errores'],
            ], 422);
        }

        DB::transaction(function () use ($detalle, $request) {
            $descripciones = [];

            foreach ($request->cambios as $cambio) {
                $tipo = $cambio['tipo'];
                $motivoCompleto = trim(($cambio['motivo'] ?? '').' - '.($cambio['descripcion'] ?? ''), ' -');

                if ($tipo === 'Turno') {
                    $detalle->turno = $cambio['nuevo_id'];
                } elseif ($tipo === 'Vehículo') {
                    $detalle->vehiculo_id = (int) $cambio['nuevo_id'];
                } elseif ($tipo === 'Personal') {
                    $idAnterior = (int) ($cambio['id_anterior'] ?? 0);
                    $idNuevo = (int) $cambio['nuevo_id'];
                    $rol = $cambio['rol'] ?? null;

                    if ($rol === 'Conductor' || ($idAnterior > 0 && $idAnterior === $detalle->conductor_id)) {
                        $detalle->conductor_id = $idNuevo;
                    } else {
                        $ayudantes = $detalle->ayudantes->pluck('id')->all();
                        if ($idAnterior > 0) {
                            $ayudantes = array_diff($ayudantes, [$idAnterior]);
                        } elseif (! empty($ayudantes)) {
                            array_shift($ayudantes);
                        }
                        $ayudantes[] = $idNuevo;
                        $detalle->ayudantes()->sync(array_values(array_unique($ayudantes)));
                    }
                }

                ProgramacionDetalleCambio::create([
                    'programacion_detalle_id' => $detalle->id,
                    'user_id' => auth()->id(),
                    'tipo' => $tipo,
                    'origen' => 'individual',
                    'valor_anterior' => $cambio['valor_anterior'],
                    'valor_nuevo' => $cambio['valor_nuevo'],
                    'motivo' => $motivoCompleto,
                ]);

                $descripciones[] = "{$tipo}: {$cambio['valor_anterior']} → {$cambio['valor_nuevo']} ({$motivoCompleto})";
            }

            $detalle->estado = 'Reprogramado';
            $detalle->save();

            if ($detalle->programacion) {
                $this->registrarHistorial(
                    $detalle->programacion,
                    'Reprogramada',
                    "Día {$detalle->fecha->format('d/m/Y')} reprogramado:\n".implode("\n", $descripciones)
                );
            }
        });

        return response()->json([
            'success' => true,
            'message' => 'La programación del día fue actualizada y cambió su estado a Reprogramado.',
        ]);
    }

    public function validarCambioMasivoDias(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:programacion_detalles,id'],
            'cambios' => ['required', 'array', 'min:1'],
            'cambios.*.tipo' => ['required', 'in:Turno,Vehículo,Personal'],
            'cambios.*.nuevo_id' => ['required'],
        ]);

        $detalles = ProgramacionDetalle::with(['programacion', 'ayudantes', 'conductor', 'vehiculo'])
            ->whereIn('id', $request->ids)
            ->get();

        $todosErrores = [];
        $todosAvisos = [];

        foreach ($detalles as $detalle) {
            if (in_array($detalle->estado, ['Finalizado', 'Cancelado'], true)) {
                $todosErrores[] = "Fecha {$detalle->fecha->format('d/m/Y')}: No se puede modificar un día en estado {$detalle->estado}.";
                continue;
            }

            $resultado = $this->evaluarCambioDia($detalle, $request->cambios);
            if (! $resultado['valido']) {
                foreach ($resultado['errores'] as $err) {
                    $todosErrores[] = "Fecha {$detalle->fecha->format('d/m/Y')}: {$err}";
                }
            }
            foreach ($resultado['avisos'] as $avi) {
                $todosAvisos[] = "Fecha {$detalle->fecha->format('d/m/Y')}: {$avi}";
            }
        }

        $todosErrores = array_values(array_unique($todosErrores));
        $todosAvisos = array_values(array_unique($todosAvisos));

        return response()->json([
            'success' => true,
            'valido' => $todosErrores === [],
            'total_dias' => $detalles->count(),
            'errores' => $todosErrores,
            'avisos' => $todosAvisos,
        ]);
    }

    public function guardarCambiosMasivoDias(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:programacion_detalles,id'],
            'cambios' => ['required', 'array', 'min:1'],
            'cambios.*.tipo' => ['required', 'in:Turno,Vehículo,Personal'],
            'cambios.*.valor_anterior' => ['nullable', 'string'],
            'cambios.*.valor_nuevo' => ['required', 'string'],
            'cambios.*.motivo' => ['required', 'string'],
            'cambios.*.descripcion' => ['nullable', 'string'],
            'cambios.*.nuevo_id' => ['required'],
        ]);

        $detalles = ProgramacionDetalle::with(['programacion', 'ayudantes', 'conductor', 'vehiculo'])
            ->whereIn('id', $request->ids)
            ->get();

        $todosErrores = [];
        foreach ($detalles as $detalle) {
            if (in_array($detalle->estado, ['Finalizado', 'Cancelado'], true)) {
                $todosErrores[] = "Fecha {$detalle->fecha->format('d/m/Y')}: No se puede modificar un día en estado {$detalle->estado}.";
                continue;
            }

            $resultado = $this->evaluarCambioDia($detalle, $request->cambios);
            if (! $resultado['valido']) {
                foreach ($resultado['errores'] as $err) {
                    $todosErrores[] = "Fecha {$detalle->fecha->format('d/m/Y')}: {$err}";
                }
            }
        }

        if ($todosErrores !== []) {
            return response()->json([
                'success' => false,
                'message' => 'Existen inconsistencias con los recursos seleccionados para algunas fechas.',
                'errores' => array_values(array_unique($todosErrores)),
            ], 422);
        }

        DB::transaction(function () use ($detalles, $request) {
            foreach ($detalles as $detalle) {
                $descripciones = [];

                foreach ($request->cambios as $cambio) {
                    $tipo = $cambio['tipo'];
                    $motivoCompleto = trim(($cambio['motivo'] ?? '').' - '.($cambio['descripcion'] ?? ''), ' -');
                    $valorAnteriorReal = '';

                    if ($tipo === 'Turno') {
                        $valorAnteriorReal = $detalle->turno;
                        $detalle->turno = (string) $cambio['nuevo_id'];
                    } elseif ($tipo === 'Vehículo') {
                        $valorAnteriorReal = trim(($detalle->vehiculo->placa ?? '').' - '.($detalle->vehiculo->modelo ?? ''), ' -');
                        $detalle->vehiculo_id = (int) $cambio['nuevo_id'];
                    } elseif ($tipo === 'Personal') {
                        $idNuevo = (int) $cambio['nuevo_id'];
                        $rol = $cambio['rol'] ?? 'Conductor';

                        if ($rol === 'Conductor' || ! empty($cambio['es_conductor'])) {
                            $valorAnteriorReal = $detalle->conductor->nombre_completo ?? 'Conductor no asignado';
                            $detalle->conductor_id = $idNuevo;
                        } else {
                            $idAnterior = (int) ($cambio['id_anterior'] ?? 0);
                            $ayudantes = $detalle->ayudantes->pluck('id')->all();
                            if ($idAnterior && in_array($idAnterior, $ayudantes, true)) {
                                $anteriorPers = Personal::find($idAnterior);
                                $valorAnteriorReal = $anteriorPers->nombre_completo ?? 'Ayudante';
                                $ayudantes = array_diff($ayudantes, [$idAnterior]);
                            } else {
                                $valorAnteriorReal = 'Ayudante (Reemplazo masivo)';
                                if (count($ayudantes) > 0) {
                                    array_pop($ayudantes);
                                }
                            }
                            $ayudantes[] = $idNuevo;
                            $detalle->ayudantes()->sync(array_values(array_unique($ayudantes)));
                        }
                    }

                    ProgramacionDetalleCambio::create([
                        'programacion_detalle_id' => $detalle->id,
                        'user_id' => auth()->id(),
                        'tipo' => $tipo,
                        'origen' => 'masivo',
                        'valor_anterior' => $valorAnteriorReal ?: ($cambio['valor_anterior'] ?? 'Anterior'),
                        'valor_nuevo' => $cambio['valor_nuevo'],
                        'motivo' => $motivoCompleto,
                    ]);

                    $descripciones[] = "{$tipo}: {$valorAnteriorReal} → {$cambio['valor_nuevo']} ({$motivoCompleto})";
                }

                $detalle->estado = 'Reprogramado';
                $detalle->save();

                if ($detalle->programacion) {
                    $this->registrarHistorial(
                        $detalle->programacion,
                        'Reprogramada',
                        "Día {$detalle->fecha->format('d/m/Y')} reprogramado masivamente:\n".implode("\n", $descripciones)
                    );
                }
            }
        });

        return response()->json([
            'success' => true,
            'message' => "Se actualizaron y reprogramaron exitosamente {$detalles->count()} día(s) seleccionado(s).",
        ]);
    }

    public function cambiarEstadoDia(Request $request, ProgramacionDetalle $detalle): JsonResponse
    {
        $request->validate([
            'estado' => ['required', 'in:Programado,Reprogramado,Finalizado,Cancelado'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $estadoAnterior = $detalle->estado;
        $nuevoEstado = $request->estado;

        $datosUpdate = [
            'estado' => $nuevoEstado,
            'observaciones' => $request->motivo ?: $detalle->observaciones,
        ];
        if ($nuevoEstado === 'Finalizado') {
            $datosUpdate['hora_fin_recorrido'] = $detalle->hora_fin_recorrido ?? now();
            $datosUpdate['velocidad_kmh'] = 0;
        }
        $detalle->update($datosUpdate);

        if ($detalle->programacion) {
            $motivoTexto = $request->motivo ? " Motivo: {$request->motivo}." : '';
            $this->registrarHistorial(
                $detalle->programacion,
                $nuevoEstado,
                "Día {$detalle->fecha->format('d/m/Y')} cambió de {$estadoAnterior} a {$nuevoEstado}.{$motivoTexto}"
            );
        }

        return response()->json([
            'success' => true,
            'message' => "El día {$detalle->fecha->format('d/m/Y')} ahora tiene estado {$nuevoEstado}.",
        ]);
    }

    private function evaluarCambioDia(ProgramacionDetalle $detalle, array $cambios): array
    {
        $errores = [];
        $avisos = [];
        $fecha = $detalle->fecha->format('Y-m-d');
        $turno = $detalle->turno;
        $vehiculoId = (int) $detalle->vehiculo_id;
        $conductorId = (int) $detalle->conductor_id;
        $ayudantesIds = $detalle->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($cambios as $cambio) {
            $tipo = $cambio['tipo'] ?? '';
            $nuevoId = $cambio['nuevo_id'] ?? null;

            if ($tipo === 'Turno') {
                $turno = (string) $nuevoId;
            } elseif ($tipo === 'Vehículo') {
                $vehiculoId = (int) $nuevoId;
            } elseif ($tipo === 'Personal') {
                $idAnterior = (int) ($cambio['id_anterior'] ?? 0);
                $idNuevo = (int) $nuevoId;
                $rol = $cambio['rol'] ?? null;

                if ($rol === 'Conductor' || ($idAnterior > 0 && $idAnterior === $conductorId)) {
                    $conductorId = $idNuevo;
                } else {
                    if ($idAnterior > 0) {
                        $ayudantesIds = array_diff($ayudantesIds, [$idAnterior]);
                    } elseif (! empty($ayudantesIds)) {
                        array_shift($ayudantesIds);
                    }
                    $ayudantesIds[] = $idNuevo;
                    $ayudantesIds = array_values(array_unique($ayudantesIds));
                }
            }
        }

        // 1. Validar vehículo
        $vehiculo = Vehiculo::find($vehiculoId);
        if (! $vehiculo || $vehiculo->estado === 'Mantenimiento') {
            $errores[] = 'El vehículo '.($vehiculo->placa ?? '—').' se encuentra en mantenimiento.';
        } else {
            $ocupadoVeh = ProgramacionDetalle::where('id', '!=', $detalle->id)
                ->where('fecha', $fecha)
                ->where('turno', $turno)
                ->where('vehiculo_id', $vehiculoId)
                ->whereIn('estado', ['Programado', 'Reprogramado', 'Finalizado', 'En Curso'])
                ->first();

            if ($ocupadoVeh) {
                $errores[] = "El vehículo {$vehiculo->placa} ya está asignado a otra programación en la fecha {$detalle->fecha->format('d/m/Y')} en el turno {$turno}.";
            }
        }

        // 2. Validar personal (conductor y ayudantes)
        $personalIds = [$conductorId, ...$ayudantesIds];
        $personales = Personal::with('tipoPersonal:id,nombre')->whereIn('id', $personalIds)->get()->keyBy('id');

        $conductor = $personales->get($conductorId);
        $errsCond = $this->revisarPersonal($conductor, 'Conductor', 'conductor');
        $errores = [...$errores, ...$errsCond];

        foreach ($ayudantesIds as $aydId) {
            $ayd = $personales->get($aydId);
            $errsAyd = $this->revisarPersonal($ayd, 'Ayudante', 'ayudante');
            $errores = [...$errores, ...$errsAyd];
        }

        // Validar vacaciones aprobadas para la fecha
        $vacacionados = Vacacion::where('estado', 'Aprobado')
            ->whereIn('personal_id', $personalIds)
            ->whereDate('fecha_inicio', '<=', $fecha)
            ->whereDate('fecha_fin', '>=', $fecha)
            ->get();

        foreach ($vacacionados as $vac) {
            $p = $personales->get($vac->personal_id);
            $errores[] = ($p?->nombre_completo ?? 'El colaborador')." tiene vacaciones aprobadas para la fecha {$detalle->fecha->format('d/m/Y')}.";
        }

        // Validar contratos vigentes para la fecha
        if (Schema::hasTable('contratos')) {
            $contratos = Contrato::whereIn('personal_id', $personalIds)->where('activo', true)->get()->keyBy('personal_id');
            foreach ($personalIds as $pId) {
                $p = $personales->get($pId);
                $contrato = $contratos->get($pId);
                if (! $contrato || ($contrato->fecha_inicio && $fecha < $contrato->fecha_inicio->format('Y-m-d')) || ($contrato->fecha_fin && $fecha > $contrato->fecha_fin->format('Y-m-d'))) {
                    $errores[] = ($p?->nombre_completo ?? 'El colaborador')." no cuenta con contrato vigente para la fecha {$detalle->fecha->format('d/m/Y')}.";
                }
            }
        }

        // Validar cruce de personal con otros detalles en la misma fecha y turno
        $ocupadosPers = ProgramacionDetalle::where('id', '!=', $detalle->id)
            ->where('fecha', $fecha)
            ->where('turno', $turno)
            ->whereIn('estado', ['Programado', 'Reprogramado', 'Finalizado', 'En Curso'])
            ->where(function ($q) use ($personalIds) {
                $q->whereIn('conductor_id', $personalIds)
                    ->orWhereHas('ayudantes', fn ($sq) => $sq->whereIn('personals.id', $personalIds));
            })
            ->with(['conductor', 'ayudantes'])
            ->get();

        foreach ($ocupadosPers as $op) {
            if (in_array($op->conductor_id, $personalIds, true)) {
                $p = $personales->get($op->conductor_id);
                $errores[] = ($p?->nombre_completo ?? 'El colaborador')." ya está asignado como conductor en el turno {$turno} de la fecha {$detalle->fecha->format('d/m/Y')}.";
            }
            foreach ($op->ayudantes as $ayd) {
                if (in_array($ayd->id, $personalIds, true)) {
                    $p = $personales->get($ayd->id);
                    $errores[] = ($p?->nombre_completo ?? 'El colaborador')." ya está asignado como ayudante en el turno {$turno} de la fecha {$detalle->fecha->format('d/m/Y')}.";
                }
            }
        }

        $errores = array_values(array_unique($errores));

        return [
            'valido' => empty($errores),
            'errores' => $errores,
            'avisos' => $avisos,
        ];
    }

    /**
     * Revisa la disponibilidad de una programación individual (nueva o en edición) sin guardarla.
     */
    public function validar(Request $request): JsonResponse
    {
        [$propuesta] = $this->propuestaIndividual($request);
        $resultado = $this->evaluar($propuesta, $this->programacionEnEdicion($request));

        return response()->json([
            'success' => true,
            'valido' => $resultado['errores'] === [],
            'errores' => $resultado['errores'],
            'avisos' => $resultado['avisos'],
            'sugerencias' => $resultado['sugerencias'] ?? [],
            'total_fechas' => count($resultado['fechas']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        [$propuesta, $grupo] = $this->propuestaIndividual($request);
        $resultado = $this->evaluar($propuesta);

        if ($resultado['errores'] !== []) {
            return $this->respuestaConInconsistencias($resultado['errores'], $resultado['sugerencias'] ?? []);
        }

        $programacion = DB::transaction(fn () => $this->crear($propuesta, $grupo));

        return response()->json([
            'success' => true,
            'message' => "Programación {$programacion->codigo} registrada correctamente con ".count($resultado['fechas']).' fecha(s) programada(s).',
            'avisos' => $resultado['avisos'],
        ]);
    }

    public function update(Request $request, Programacion $programacion): JsonResponse
    {
        if ($programacion->estado !== 'Programada') {
            return response()->json(['success' => false, 'message' => 'Solo se pueden modificar programaciones en estado Programada.'], 422);
        }

        $request->merge(['programacion_id' => $programacion->id]);
        [$propuesta] = $this->propuestaIndividual($request);
        $resultado = $this->evaluar($propuesta, $programacion);

        if ($resultado['errores'] !== []) {
            return $this->respuestaConInconsistencias($resultado['errores'], $resultado['sugerencias'] ?? []);
        }

        DB::transaction(function () use ($programacion, $propuesta) {
            $cambios = $this->describirCambios($programacion, $propuesta);

            $programacion->update([
                'fecha_inicio' => $propuesta['fecha_inicio'],
                'fecha_fin' => $propuesta['fecha_fin'],
                'dias' => $propuesta['dias'],
                'conductor_id' => $propuesta['conductor_id'],
            ]);
            $programacion->ayudantes()->sync($propuesta['ayudantes']);

            $this->registrarHistorial($programacion, 'Modificada', $cambios ?: 'Se guardó la programación sin cambios en los datos.');
        });

        return response()->json([
            'success' => true,
            'message' => "Programación {$programacion->codigo} actualizada correctamente.",
            'avisos' => $resultado['avisos'],
        ]);
    }

    public function validarMasiva(Request $request): JsonResponse
    {
        $resultados = $this->evaluarMasiva($request);

        $totalErrores = 0;
        $totalAvisos = 0;
        $detallesGrupos = [];

        foreach ($resultados as $r) {
            $errCount = count($r['errores']);
            $avCount = count($r['avisos']);
            $totalErrores += $errCount;
            $totalAvisos += $avCount;

            $detallesGrupos[] = [
                'grupo_id' => $r['grupo']->id,
                'grupo' => $r['grupo']->nombre,
                'turno' => $r['propuesta']['turno'],
                'zona_id' => $r['propuesta']['zona_id'],
                'vehiculo_id' => $r['propuesta']['vehiculo_id'],
                'dias' => $r['propuesta']['dias'],
                'errores' => $r['errores'],
                'avisos' => $r['avisos'],
                'sugerencias' => $r['sugerencias'] ?? [],
                'total_fechas' => count($r['fechas']),
                'conductor_id' => $r['propuesta']['conductor_id'],
                'ayudantes_ids' => $r['propuesta']['ayudantes'],
            ];
        }

        return response()->json([
            'success' => true,
            'valido' => collect($resultados)->every(fn (array $r) => $r['errores'] === []),
            'total_errores' => $totalErrores,
            'total_avisos' => $totalAvisos,
            'resultados' => $detallesGrupos,
        ]);
    }

    public function storeMasiva(Request $request): JsonResponse
    {
        $resultados = $this->evaluarMasiva($request);

        if (collect($resultados)->contains(fn (array $r) => $r['errores'] !== [])) {
            return response()->json([
                'success' => false,
                'message' => 'Existen inconsistencias. Corríjalas o quite los grupos con problemas para poder guardar.',
            ], 422);
        }

        DB::transaction(function () use ($resultados) {
            foreach ($resultados as $resultado) {
                $this->crear($resultado['propuesta'], $resultado['grupo']);
            }
        });

        return response()->json([
            'success' => true,
            'message' => count($resultados).' programación(es) registrada(s) correctamente.',
        ]);
    }

    public function finalizar(Programacion $programacion): JsonResponse
    {
        if ($programacion->estado !== 'Programada') {
            return response()->json(['success' => false, 'message' => 'La programación ya se encuentra finalizada.'], 422);
        }

        $hoy = Carbon::now()->startOfDay();
        $fechaInicio = $programacion->fecha_inicio->startOfDay();
        $fechaFin = $programacion->fecha_fin->startOfDay();

        if ($hoy->lt($fechaFin)) {
            $nuevaFin = $hoy->gte($fechaInicio) ? $hoy : $fechaInicio;
            $detalle = "La programación fue marcada como finalizada anticipadamente. Se cerró al {$nuevaFin->format('d/m/Y')}.";
            $programacion->update([
                'estado' => 'Finalizada',
                'fecha_fin' => $nuevaFin->format('Y-m-d'),
            ]);
            $programacion->detalles()->whereDate('fecha', '<=', $nuevaFin->format('Y-m-d'))->whereIn('estado', ['Programado', 'Reprogramado'])->update(['estado' => 'Finalizado']);
            $programacion->detalles()->whereDate('fecha', '>', $nuevaFin->format('Y-m-d'))->whereIn('estado', ['Programado', 'Reprogramado'])->update(['estado' => 'Cancelado']);
        } else {
            $detalle = 'La programación fue marcada como finalizada.';
            $programacion->update(['estado' => 'Finalizada']);
            $programacion->detalles()->whereIn('estado', ['Programado', 'Reprogramado'])->update(['estado' => 'Finalizado']);
        }

        $this->registrarHistorial($programacion, 'Finalizada', $detalle);

        return response()->json([
            'success' => true,
            'message' => "Programación {$programacion->codigo} finalizada correctamente.",
        ]);
    }

    public function destroy(Programacion $programacion): JsonResponse
    {
        if ($programacion->estado !== 'Programada') {
            return response()->json(['success' => false, 'message' => 'Solo se pueden eliminar programaciones en estado Programada.'], 422);
        }

        $programacion->delete();

        return response()->json([
            'success' => true,
            'message' => 'Programación eliminada correctamente.',
        ]);
    }

    public function historial(Programacion $programacion): JsonResponse
    {
        $eventos = $programacion->historial()->with('usuario:id,name')->get()->map(fn (ProgramacionHistorial $h) => [
            'accion' => $h->accion,
            'detalle' => $h->detalle,
            'usuario' => $h->usuario->name ?? 'Sistema',
            'fecha' => $h->created_at->format('d/m/Y H:i'),
        ]);

        return response()->json(['success' => true, 'codigo' => $programacion->codigo, 'eventos' => $eventos]);
    }

    /**
     * Muestra la configuración de turnos operativos y franjas horarias.
     * Vista: resources/views/programacion/turnos.blade.php
     * Ruta: GET /programacion/turnos (nombre: programacion.turnos)
     */
    public function turnos(Request $request): View
    {
        return app(TurnoController::class)->index();
    }

    /**
     * Despacho y confirmación del inicio de recorrido del día.
     * Vista: resources/views/programacion/iniciar-recorrido.blade.php
     * Ruta: GET /programacion/iniciar-recorrido (nombre: programacion.iniciar)
     */
    public function iniciarRecorrido(Request $request): View
    {
        // TODO: Validar marcación del personal y checklists de vehículos antes de iniciar
        return view('programacion.iniciar-recorrido');
    }

    /**
     * @return Collection<int, Personal>
     */
    private function personalActivoDeTipo(string $tipo)
    {
        return Personal::where('estado', 'Activo')
            ->whereHas('tipoPersonal', fn ($q) => $q->where('nombre', $tipo))
            ->orderBy('nombres')
            ->orderBy('apellidos')
            ->get(['id', 'dni', 'nombres', 'apellidos']);
    }

    private function programacionEnEdicion(Request $request): ?Programacion
    {
        return $request->filled('programacion_id') ? Programacion::find($request->programacion_id) : null;
    }

    /**
     * Valida el formulario (sea para un día en específico o para programación masiva en rango)
     * y arma la propuesta: los campos configurados en el formulario prevalecen sobre la plantilla.
     *
     * @return array{0: array<string, mixed>, 1: ?GrupoPersonal}
     */
    private function propuestaIndividual(Request $request): array
    {
        $enEdicion = $this->programacionEnEdicion($request);
        $esDiaUnico = $request->filled('fecha') && ! $request->filled('fecha_inicio');

        $rules = [
            'grupo_personal_id' => [($enEdicion || $esDiaUnico) ? 'nullable' : 'required', 'exists:grupos_personal,id'],
            'conductor_id' => ['required', 'exists:personals,id'],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['integer', 'distinct', 'exists:personals,id'],
            'turno' => ['nullable', 'string', Rule::in(array_keys(Turno::mapaTurnos()))],
            'zona_id' => ['nullable', 'integer', 'exists:zonas,id'],
            'vehiculo_id' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'incluir_feriados' => ['nullable', 'boolean'],
        ];

        if ($esDiaUnico) {
            $rules['fecha'] = ['required', 'date_format:Y-m-d', ...($enEdicion === null ? ['after_or_equal:today'] : [])];
        } else {
            $rules = array_merge($rules, $this->reglasFechas($enEdicion === null));
            $rules['dias'] = ['required', 'array', 'min:1'];
            $rules['dias.*'] = ['integer', 'between:1,7', 'distinct'];
        }

        $datos = $request->validate($rules, $this->mensajes());

        $grupo = ! empty($datos['grupo_personal_id']) ? GrupoPersonal::find($datos['grupo_personal_id']) : null;
        $base = $enEdicion ?? $grupo;

        if ($esDiaUnico) {
            $fechaInicio = $datos['fecha'];
            $fechaFin = $datos['fecha'];
            $diaSemana = Carbon::parse($datos['fecha'])->dayOfWeekIso;
            $dias = [$diaSemana];
        } else {
            $fechaInicio = $datos['fecha_inicio'];
            $fechaFin = $datos['fecha_fin'];
            $dias = $this->normalizarDias($datos['dias']);
        }

        $turno = $datos['turno'] ?? ($base->turno ?? null);
        $zonaId = isset($datos['zona_id']) ? (int) $datos['zona_id'] : ($base->zona_id ?? null);
        $vehiculoId = isset($datos['vehiculo_id']) ? (int) $datos['vehiculo_id'] : ($base->vehiculo_id ?? null);

        if (! $turno) {
            throw ValidationException::withMessages(['turno' => 'Debe seleccionar un turno.']);
        }
        if (! $zonaId) {
            throw ValidationException::withMessages(['zona_id' => 'Debe seleccionar una zona.']);
        }
        if (! $vehiculoId) {
            throw ValidationException::withMessages(['vehiculo_id' => 'Debe seleccionar un vehículo.']);
        }

        $grupoNombre = $enEdicion?->grupo_nombre
            ?? ($grupo?->nombre ?? ($esDiaUnico ? 'Programación Puntual' : 'Programación Masiva'));

        return [[
            'grupo_personal_id' => $enEdicion?->grupo_personal_id ?? $grupo?->id,
            'grupo_nombre' => $grupoNombre,
            'fecha_inicio' => $fechaInicio,
            'fecha_fin' => $fechaFin,
            'turno' => $turno,
            'zona_id' => $zonaId,
            'vehiculo_id' => $vehiculoId,
            'dias' => $dias,
            'conductor_id' => (int) $datos['conductor_id'],
            'ayudantes' => array_map('intval', $datos['ayudantes']),
            'incluir_feriados' => (bool) ($datos['incluir_feriados'] ?? false),
            'es_dia_unico' => $esDiaUnico,
        ], $grupo];
    }

    /**
     * Evalúa cada grupo seleccionado con los datos de su plantilla; los grupos ya evaluados cuentan
     * como ocupados para los siguientes.
     *
     * @return array<int, array{grupo: GrupoPersonal, propuesta: array<string, mixed>, errores: array<int, string>, avisos: array<int, string>, fechas: array<int, string>}>
     */
    private function evaluarMasiva(Request $request): array
    {
        $esNueva = ! $request->filled('programacion_id');

        $datos = $request->validate([
            ...$this->reglasFechas($esNueva),
            'grupos' => ['required', 'array', 'min:1'],
            'grupos.*' => ['integer', 'distinct', 'exists:grupos_personal,id'],
            'tripulacion' => ['nullable', 'array'],
            'tripulacion.*.conductor_id' => ['nullable', 'integer', 'exists:personals,id'],
            'tripulacion.*.ayudantes' => ['nullable', 'array'],
            'tripulacion.*.ayudantes.*' => ['nullable', 'integer', 'exists:personals,id'],
            'tripulacion.*.turno' => ['nullable', 'string', Rule::in(array_keys(Turno::mapaTurnos()))],
            'tripulacion.*.zona_id' => ['nullable', 'integer', 'exists:zonas,id'],
            'tripulacion.*.vehiculo_id' => ['nullable', 'integer', 'exists:vehiculos,id'],
            'tripulacion.*.dias' => ['nullable', 'array'],
            'tripulacion.*.dias.*' => ['integer', 'between:1,7'],
            'tripulacion.*.dias_enviados' => ['nullable'],
            'incluir_feriados' => ['nullable', 'boolean'],
            'control_feriados' => ['nullable'],
            'feriados_omitir' => ['nullable', 'array'],
            'feriados_omitir.*' => ['string'],
        ], $this->mensajes());

        $resultados = [];
        $pendientes = [];
        $incluirFeriados = (bool) ($request->input('incluir_feriados') ?? false);
        $feriadosOmitir = $request->has('control_feriados')
            ? ($request->input('feriados_omitir') ?? [])
            : $request->input('feriados_omitir');

        foreach (GrupoPersonal::with(['ayudantes:id', 'vehiculo:id,capacidad,capacidad_personas'])->whereIn('id', $datos['grupos'])->orderBy('nombre')->get() as $grupo) {
            $conductorId = (int) ($request->input("tripulacion.{$grupo->id}.conductor_id") ?: $grupo->conductor_id);
            $ayudantesInput = $request->input("tripulacion.{$grupo->id}.ayudantes");
            $ayudantesIds = is_array($ayudantesInput)
                ? array_map('intval', array_filter($ayudantesInput))
                : $grupo->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all();

            if (empty($ayudantesIds) && $grupo->ayudantes->isNotEmpty()) {
                $ayudantesIds = $grupo->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all();
            }

            $turno = $request->input("tripulacion.{$grupo->id}.turno") ?: $grupo->turno;
            $zonaId = (int) ($request->input("tripulacion.{$grupo->id}.zona_id") ?: $grupo->zona_id);
            $vehiculoId = (int) ($request->input("tripulacion.{$grupo->id}.vehiculo_id") ?: $grupo->vehiculo_id);

            $diasInput = $request->input("tripulacion.{$grupo->id}.dias");
            if (is_array($diasInput)) {
                $dias = $this->normalizarDias(array_map('intval', $diasInput));
            } elseif ($request->has("tripulacion.{$grupo->id}.dias_enviados")) {
                $dias = [];
            } else {
                $dias = $this->normalizarDias($grupo->dias);
            }

            $propuesta = [
                'grupo_personal_id' => $grupo->id,
                'grupo_nombre' => $grupo->nombre,
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'],
                'turno' => $turno,
                'zona_id' => $zonaId,
                'vehiculo_id' => $vehiculoId,
                'dias' => $dias,
                'conductor_id' => $conductorId,
                'ayudantes' => $ayudantesIds,
                'incluir_feriados' => $incluirFeriados,
                'feriados_omitir' => $feriadosOmitir,
            ];

            $resultado = $this->evaluar($propuesta, null, $pendientes);
            $pendientes[] = [
                'etiqueta' => "el grupo \"{$grupo->nombre}\" de esta programación masiva",
                'turno' => $turno,
                'zona_id' => $zonaId,
                'fechas' => $resultado['fechas'],
                'vehiculo_id' => $vehiculoId,
                'personal_ids' => [$propuesta['conductor_id'], ...$propuesta['ayudantes']],
            ];

            $resultados[] = ['grupo' => $grupo, 'propuesta' => $propuesta] + array_intersect_key($resultado, array_flip(['errores', 'avisos', 'sugerencias', 'fechas']));
        }

        return $resultados;
    }

    /**
     * Revisa que el vehículo, el conductor y los ayudantes puedan cubrir las fechas de la programación.
     * Los feriados activos no son un error: esas fechas simplemente se omiten.
     *
     * @param  array<string, mixed>  $p
     * @param  array<int, array{etiqueta: string, turno: string, zona_id?: int, fechas: array<int, string>, vehiculo_id: int, personal_ids: array<int, int>}>  $pendientes
     * @return array{errores: array<int, string>, avisos: array<int, string>, sugerencias: array<int, string>, fechas: array<int, string>}
     */
    private function evaluar(array $p, ?Programacion $excluir = null, array $pendientes = []): array
    {
        $errores = [];
        $avisos = [];
        $sugerencias = [];
        $personasConConflicto = [];

        $inicio = Carbon::parse($p['fecha_inicio']);
        $fin = Carbon::parse($p['fecha_fin']);
        $fechas = Programacion::fechasProgramadas($inicio, $fin, $p['dias']);

        $feriados = Feriado::where('estado', 'Activo')->whereBetween('fecha', [$inicio->format('Y-m-d'), $fin->format('Y-m-d')])->get()
            ->mapWithKeys(fn (Feriado $f) => [$f->fecha->format('Y-m-d') => $f->descripcion]);

        $omitidas = [];
        if (isset($p['feriados_omitir']) && is_array($p['feriados_omitir'])) {
            $omitidas = array_values(array_intersect($fechas, $p['feriados_omitir']));
        } elseif (empty($p['incluir_feriados'])) {
            $omitidas = array_values(array_intersect($fechas, $feriados->keys()->all()));
        }

        if ($omitidas !== []) {
            $detalle = collect($omitidas)->map(fn (string $f) => Carbon::parse($f)->format('d/m/Y').(isset($feriados[$f]) ? ' ('.$feriados[$f].')' : ''))->implode(', ');
            $avisos[] = 'Se omitirán '.count($omitidas)." fecha(s) por feriado: {$detalle}.";
            $fechas = array_values(array_diff($fechas, $omitidas));
        }

        if ($fechas === []) {
            $errores[] = 'En el rango indicado no hay ninguna fecha programable con los días seleccionados.';

            return ['errores' => $errores, 'avisos' => $avisos, 'sugerencias' => [], 'fechas' => []];
        }

        $zona = DB::table('zonas')->where('id', $p['zona_id'])->first(['nombre', 'estado']);
        if (! $zona || $zona->estado !== 'Activa') {
            $errores[] = 'La zona "'.($zona->nombre ?? '—').'" no se encuentra activa.';
        }

        $vehiculo = Vehiculo::select('id', 'placa', 'estado')->find($p['vehiculo_id']);
        if (! $vehiculo || $vehiculo->estado === 'Mantenimiento') {
            $errores[] = 'El vehículo '.($vehiculo->placa ?? '—').' se encuentra en mantenimiento.';
        }

        $personalIds = array_values(array_filter([$p['conductor_id'] ?? null, ...($p['ayudantes'] ?? [])]));
        $personal = Personal::with('tipoPersonal:id,nombre')->whereIn('id', $personalIds)->get()->keyBy('id');

        if (empty($p['conductor_id'])) {
            $nombreGrupo = ! empty($p['grupo_nombre']) ? " para el grupo \"{$p['grupo_nombre']}\"" : '';
            $errores[] = "Debe asignar un conductor{$nombreGrupo}.";
        } else {
            $conductor = $personal->get($p['conductor_id']);
            $errs = $this->revisarPersonal($conductor, 'Conductor', 'conductor');
            if ($errs !== []) {
                $errores = [...$errores, ...$errs];
                if ($conductor) {
                    $personasConConflicto[$p['conductor_id']] = ['personal' => $conductor, 'tipo' => 'Conductor'];
                }
            }
        }

        $ayudantesIds = array_values(array_map('intval', array_filter($p['ayudantes'] ?? [])));

        if (empty($ayudantesIds)) {
            $nombreGrupo = ! empty($p['grupo_nombre']) ? " para el grupo \"{$p['grupo_nombre']}\"" : '';
            $errores[] = "Debe asignar al menos un ayudante{$nombreGrupo}.";
        } else {
            if (count($ayudantesIds) !== count(array_unique($ayudantesIds))) {
                $nombreGrupo = ! empty($p['grupo_nombre']) ? " para el grupo \"{$p['grupo_nombre']}\"" : '';
                $errores[] = "No puede asignar al mismo ayudante más de una vez{$nombreGrupo}.";
            }

            if (! empty($p['conductor_id']) && in_array((int) $p['conductor_id'], $ayudantesIds, true)) {
                $nombreGrupo = ! empty($p['grupo_nombre']) ? " del grupo \"{$p['grupo_nombre']}\"" : '';
                $errores[] = "El conductor{$nombreGrupo} no puede estar asignado también como ayudante.";
            }

            foreach ($p['ayudantes'] as $id) {
                $errs = $this->revisarPersonal($personal->get($id), 'Ayudante', 'ayudante');
                if ($errs !== []) {
                    $errores = [...$errores, ...$errs];
                    if ($personal->get($id)) {
                        $personasConConflicto[$id] = ['personal' => $personal->get($id), 'tipo' => 'Ayudante'];
                    }
                }
            }
        }

        // Validación de contratos activos
        if (Schema::hasTable('contratos')) {
            $contratos = Contrato::whereIn('personal_id', $personalIds)->where('activo', true)->get()->keyBy('personal_id');
            foreach ($personalIds as $id) {
                $colab = $personal->get($id);
                if (! $colab) {
                    continue;
                }
                $contrato = $contratos->get($id);

                $sinContrato = array_values(array_filter($fechas, function (string $f) use ($contrato) {
                    if (! $contrato) {
                        return true;
                    }
                    if ($contrato->fecha_inicio && $f < $contrato->fecha_inicio->format('Y-m-d')) {
                        return true;
                    }
                    if ($contrato->fecha_fin && $f > $contrato->fecha_fin->format('Y-m-d')) {
                        return true;
                    }

                    return false;
                }));

                if ($sinContrato !== []) {
                    $errores[] = "{$colab->nombre_completo}: Empleado no disponible por razones de contrato (afecta {$this->resumirFechas($sinContrato)}).";
                    $personasConConflicto[$id] = [
                        'personal' => $colab,
                        'tipo' => ($id === (int) $p['conductor_id'] ? 'Conductor' : 'Ayudante'),
                    ];
                }
            }
        }

        // Validación de vacaciones aprobadas
        $vacaciones = Vacacion::where('estado', 'Aprobado')
            ->whereIn('personal_id', $personalIds)
            ->whereDate('fecha_inicio', '<=', $fin->format('Y-m-d'))
            ->whereDate('fecha_fin', '>=', $inicio->format('Y-m-d'))
            ->get();

        foreach ($vacaciones as $vacacion) {
            $desde = $vacacion->fecha_inicio->format('Y-m-d');
            $hasta = $vacacion->fecha_fin->format('Y-m-d');
            $afectadas = array_values(array_filter($fechas, fn (string $f) => $f >= $desde && $f <= $hasta));

            if ($afectadas !== []) {
                $colab = $personal->get($vacacion->personal_id);
                $nombre = $colab?->nombre_completo ?? 'Un colaborador';
                $periodoVac = $vacacion->fecha_inicio->format('Y-m-d') === $vacacion->fecha_fin->format('Y-m-d')
                    ? "para la fecha {$vacacion->fecha_inicio->format('d/m/Y')}"
                    : "del {$vacacion->fecha_inicio->format('d/m/Y')} al {$vacacion->fecha_fin->format('d/m/Y')}";

                $errores[] = "{$nombre}: Tiene vacaciones aprobadas {$periodoVac} (afecta {$this->resumirFechas($afectadas)}).";
                if ($colab) {
                    $personasConConflicto[$colab->id] = [
                        'personal' => $colab,
                        'tipo' => ($colab->id === (int) $p['conductor_id'] ? 'Conductor' : 'Ayudante'),
                    ];
                }
            }
        }

        // Cruce con otras programaciones activas (o finalizadas para fechas coincidentes)
        if (Schema::hasTable('programacion_detalles') && ProgramacionDetalle::exists()) {
            $detalles = ProgramacionDetalle::with(['programacion:id,codigo', 'ayudantes:id'])
                ->whereIn('estado', ['Programado', 'Reprogramado', 'Finalizado', 'En Curso'])
                ->where('turno', $p['turno'])
                ->whereIn('fecha', $fechas)
                ->when($excluir, fn ($q) => $q->where('programacion_id', '!=', $excluir->id))
                ->get();

            $ocupados = [];
            foreach ($detalles->groupBy('programacion_id') as $progId => $grupoDetalles) {
                $primerDetalle = $grupoDetalles->first();
                $progCodigo = $primerDetalle->programacion->codigo ?? "Lote #{$progId}";
                $fechasGrupo = $grupoDetalles->pluck('fecha')->map(fn ($f) => $f->format('Y-m-d'))->unique()->values()->all();
                $personalIdsGrupo = $grupoDetalles->flatMap(fn ($d) => [$d->conductor_id, ...$d->ayudantes->pluck('id')->all()])->unique()->values()->all();

                $ocupados[] = [
                    'etiqueta' => "la programación {$progCodigo}",
                    'turno' => $primerDetalle->turno,
                    'zona_id' => $primerDetalle->zona_id,
                    'fechas' => $fechasGrupo,
                    'vehiculo_id' => $primerDetalle->vehiculo_id,
                    'personal_ids' => $personalIdsGrupo,
                ];
            }
        } else {
            $ocupados = Programacion::with('ayudantes:id')
                ->whereIn('estado', ['Programada', 'Finalizada'])
                ->where('turno', $p['turno'])
                ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir->id))
                ->whereDate('fecha_inicio', '<=', $fin->format('Y-m-d'))
                ->whereDate('fecha_fin', '>=', $inicio->format('Y-m-d'))
                ->get()
                ->map(fn (Programacion $o) => [
                    'etiqueta' => "la programación {$o->codigo}",
                    'turno' => $o->turno,
                    'zona_id' => $o->zona_id,
                    'fechas' => Programacion::fechasProgramadas($o->fecha_inicio, $o->fecha_fin, $o->dias ?? []),
                    'vehiculo_id' => $o->vehiculo_id,
                    'personal_ids' => [$o->conductor_id, ...$o->ayudantes->pluck('id')->all()],
                ])
                ->all();
        }

        foreach ([...$ocupados, ...array_filter($pendientes, fn (array $o) => $o['turno'] === $p['turno'])] as $otro) {
            $enComun = array_values(array_intersect($fechas, $otro['fechas']));
            if ($enComun === []) {
                continue;
            }

            $cuando = "en el turno {$p['turno']} ({$this->resumirFechas($enComun)})";

            if ($otro['vehiculo_id'] === (int) $p['vehiculo_id']) {
                $errores[] = 'El vehículo '.($vehiculo->placa ?? '').' ya está asignado a '.$otro['etiqueta']." {$cuando}.";
            }

            foreach (array_intersect($personalIds, $otro['personal_ids']) as $id) {
                $colab = $personal->get($id);
                $nombre = $colab?->nombre_completo ?? 'Un colaborador';
                $errores[] = "{$nombre}: Ya está asignado a {$otro['etiqueta']} {$cuando}.";
                if ($colab) {
                    $personasConConflicto[$id] = [
                        'personal' => $colab,
                        'tipo' => ($id === (int) $p['conductor_id'] ? 'Conductor' : 'Ayudante'),
                    ];
                }
            }

            if (isset($otro['zona_id']) && $otro['zona_id'] === (int) $p['zona_id'] && $otro['vehiculo_id'] !== (int) $p['vehiculo_id']) {
                $zonaNombre = $zona->nombre ?? '—';
                $errores[] = "La zona \"{$zonaNombre}\" ya cuenta con servicio programado en {$otro['etiqueta']} {$cuando}.";
            }
        }

        // Generar sugerencias de reemplazo para el personal en conflicto
        $excluidosDeSugerencia = [...$personalIds];
        foreach ($personasConConflicto as $info) {
            $afectado = $info['personal'];
            $tipo = $info['tipo'];
            $reemplazo = $this->buscarCandidatoReemplazo($tipo, $fechas, $p['turno'], $excluidosDeSugerencia, $excluir);
            if ($reemplazo) {
                $excluidosDeSugerencia[] = $reemplazo->id;
                $sugerencias[] = "Sugerencia: Reemplazar a {$afectado->nombre_completo} con {$reemplazo->nombre_completo}";
            }
        }

        return [
            'errores' => array_values(array_unique($errores)),
            'avisos' => $avisos,
            'sugerencias' => array_values(array_unique($sugerencias)),
            'fechas' => $fechas,
        ];
    }

    /**
     * Busca un candidato disponible del mismo tipo que no tenga conflictos de vacaciones,
     * contratos ni programaciones para las fechas y turno indicados.
     *
     * @param  array<int, string>  $fechas
     * @param  array<int, int>  $excluirIds
     */
    private function buscarCandidatoReemplazo(string $tipo, array $fechas, string $turno, array $excluirIds, ?Programacion $excluir = null): ?Personal
    {
        $candidatos = Personal::where('estado', 'Activo')
            ->whereHas('tipoPersonal', fn ($q) => $q->where('nombre', $tipo))
            ->whereNotIn('id', $excluirIds)
            ->orderBy('nombres')
            ->get();

        if ($candidatos->isEmpty()) {
            return null;
        }

        $inicio = Carbon::parse(min($fechas));
        $fin = Carbon::parse(max($fechas));

        // Filtrar candidatos con vacaciones aprobadas en las fechas
        $vacacionadosIds = Vacacion::where('estado', 'Aprobado')
            ->whereIn('personal_id', $candidatos->pluck('id'))
            ->whereDate('fecha_inicio', '<=', $fin->format('Y-m-d'))
            ->whereDate('fecha_fin', '>=', $inicio->format('Y-m-d'))
            ->get()
            ->filter(function (Vacacion $v) use ($fechas) {
                $desde = $v->fecha_inicio->format('Y-m-d');
                $hasta = $v->fecha_fin->format('Y-m-d');

                return array_filter($fechas, fn ($f) => $f >= $desde && $f <= $hasta) !== [];
            })
            ->pluck('personal_id')
            ->all();

        // Filtrar candidatos con otra programación en el mismo turno y fechas
        if (Schema::hasTable('programacion_detalles') && ProgramacionDetalle::exists()) {
            $programadosIds = ProgramacionDetalle::with('ayudantes:id')
                ->whereIn('estado', ['Programado', 'Reprogramado', 'Finalizado', 'En Curso'])
                ->where('turno', $turno)
                ->whereIn('fecha', $fechas)
                ->when($excluir, fn ($q) => $q->where('programacion_id', '!=', $excluir->id))
                ->get()
                ->flatMap(fn (ProgramacionDetalle $prog) => [$prog->conductor_id, ...$prog->ayudantes->pluck('id')->all()])
                ->all();
        } else {
            $programadosIds = Programacion::with('ayudantes:id')
                ->whereIn('estado', ['Programada', 'Finalizada'])
                ->where('turno', $turno)
                ->when($excluir, fn ($q) => $q->where('id', '!=', $excluir->id))
                ->whereDate('fecha_inicio', '<=', $fin->format('Y-m-d'))
                ->whereDate('fecha_fin', '>=', $inicio->format('Y-m-d'))
                ->get()
                ->filter(function (Programacion $prog) use ($fechas) {
                    $fechasProg = Programacion::fechasProgramadas($prog->fecha_inicio, $prog->fecha_fin, $prog->dias ?? []);

                    return array_intersect($fechas, $fechasProg) !== [];
                })
                ->flatMap(fn (Programacion $prog) => [$prog->conductor_id, ...$prog->ayudantes->pluck('id')->all()])
                ->all();
        }

        // Verificar contratos vigentes si la tabla existe
        $contratosValidos = [];
        if (Schema::hasTable('contratos')) {
            $contratos = Contrato::whereIn('personal_id', $candidatos->pluck('id'))
                ->where('activo', true)
                ->get()
                ->keyBy('personal_id');

            foreach ($candidatos as $cand) {
                $c = $contratos->get($cand->id);
                if (! $c) {
                    continue;
                }
                if ($c->fecha_inicio && min($fechas) < $c->fecha_inicio->format('Y-m-d')) {
                    continue;
                }
                if ($c->fecha_fin && max($fechas) > $c->fecha_fin->format('Y-m-d')) {
                    continue;
                }
                $contratosValidos[$cand->id] = true;
            }
        } else {
            foreach ($candidatos as $cand) {
                $contratosValidos[$cand->id] = true;
            }
        }

        return $candidatos->first(function (Personal $cand) use ($vacacionadosIds, $programadosIds, $contratosValidos) {
            return ! in_array($cand->id, $vacacionadosIds, true)
                && ! in_array($cand->id, $programadosIds, true)
                && isset($contratosValidos[$cand->id]);
        });
    }

    /**
     * @return array<int, string>
     */
    private function revisarPersonal(?Personal $personal, string $tipo, string $rol): array
    {
        if (! $personal) {
            return ["Debe asignar un {$rol} válido."];
        }

        $errores = [];
        if ($personal->estado !== 'Activo') {
            $errores[] = "El {$rol} {$personal->nombre_completo} no se encuentra activo.";
        }
        if (($personal->tipoPersonal->nombre ?? null) !== $tipo) {
            $errores[] = "{$personal->nombre_completo} no es personal de tipo {$tipo}.";
        }

        return $errores;
    }

    /**
     * @param  array<int, string>  $fechas
     */
    private function resumirFechas(array $fechas): string
    {
        $primeras = collect($fechas)->take(3)->map(fn (string $f) => Carbon::parse($f)->format('d/m/Y'))->implode(', ');
        $restantes = count($fechas) - 3;

        return $restantes > 0 ? "{$primeras} y {$restantes} días más" : $primeras;
    }

    /**
     * @param  array<int, int|string>  $dias
     * @return array<int, int>
     */
    private function normalizarDias(array $dias): array
    {
        $dias = array_values(array_unique(array_map('intval', $dias)));
        sort($dias);

        return $dias;
    }

    /**
     * @param  array<string, mixed>  $propuesta
     */
    private function crear(array $propuesta, ?GrupoPersonal $grupo): Programacion
    {
        $programacion = Programacion::create([
            'grupo_personal_id' => $grupo?->id,
            'grupo_nombre' => $propuesta['grupo_nombre'],
            'fecha_inicio' => $propuesta['fecha_inicio'],
            'fecha_fin' => $propuesta['fecha_fin'],
            'turno' => $propuesta['turno'],
            'zona_id' => $propuesta['zona_id'],
            'vehiculo_id' => $propuesta['vehiculo_id'],
            'conductor_id' => $propuesta['conductor_id'],
            'dias' => $propuesta['dias'],
            'estado' => 'Programada',
        ]);
        $programacion->ayudantes()->sync($propuesta['ayudantes']);

        // Generar detalle diario para cada fecha programada
        $fechas = Programacion::fechasProgramadas(
            Carbon::parse($propuesta['fecha_inicio']),
            Carbon::parse($propuesta['fecha_fin']),
            $propuesta['dias']
        );

        if (isset($propuesta['feriados_omitir']) && is_array($propuesta['feriados_omitir'])) {
            $fechas = array_values(array_diff($fechas, $propuesta['feriados_omitir']));
        } elseif (empty($propuesta['incluir_feriados'])) {
            $feriadosActivos = Feriado::where('estado', 'Activo')
                ->whereBetween('fecha', [$propuesta['fecha_inicio'], $propuesta['fecha_fin']])
                ->pluck('fecha')
                ->map(fn ($f) => $f->format('Y-m-d'))
                ->all();

            $fechas = array_values(array_diff($fechas, $feriadosActivos));
        }

        foreach ($fechas as $fecha) {
            $detalle = ProgramacionDetalle::create([
                'programacion_id' => $programacion->id,
                'fecha' => $fecha,
                'turno' => $propuesta['turno'],
                'zona_id' => $propuesta['zona_id'],
                'vehiculo_id' => $propuesta['vehiculo_id'],
                'conductor_id' => $propuesta['conductor_id'],
                'estado' => 'Programado',
            ]);
            $detalle->ayudantes()->sync($propuesta['ayudantes']);
        }

        $this->registrarHistorial(
            $programacion,
            'Creada',
            "Programación generada para el grupo \"{$propuesta['grupo_nombre']}\" del ".Carbon::parse($propuesta['fecha_inicio'])->format('d/m/Y').' al '.Carbon::parse($propuesta['fecha_fin'])->format('d/m/Y').' con '.count($fechas).' día(s) programado(s).'
        );

        return $programacion;
    }

    /**
     * @param  array<string, mixed>  $propuesta
     */
    private function describirCambios(Programacion $programacion, array $propuesta): string
    {
        $cambios = [];

        $periodoAnterior = $programacion->fecha_inicio->format('d/m/Y').' - '.$programacion->fecha_fin->format('d/m/Y');
        $periodoNuevo = Carbon::parse($propuesta['fecha_inicio'])->format('d/m/Y').' - '.Carbon::parse($propuesta['fecha_fin'])->format('d/m/Y');
        if ($periodoAnterior !== $periodoNuevo) {
            $cambios[] = "Fechas: {$periodoAnterior} → {$periodoNuevo}";
        }

        $nombresDias = fn (array $dias) => collect($dias)->map(fn (int $d) => GrupoPersonal::DIAS[$d])->implode(', ');
        if ($this->normalizarDias($programacion->dias) !== $propuesta['dias']) {
            $cambios[] = 'Días: '.$nombresDias($this->normalizarDias($programacion->dias)).' → '.$nombresDias($propuesta['dias']);
        }

        if ($programacion->conductor_id !== $propuesta['conductor_id']) {
            $nuevo = Personal::find($propuesta['conductor_id'])?->nombre_completo;
            $cambios[] = 'Conductor: '.($programacion->conductor->nombre_completo ?? '—')." → {$nuevo}";
        }

        $idsAnteriores = $programacion->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $idsNuevos = collect($propuesta['ayudantes'])->sort()->values()->all();
        if ($idsAnteriores !== $idsNuevos) {
            $nombres = fn (array $ids) => Personal::whereIn('id', $ids)->get()->map(fn (Personal $a) => $a->nombre_completo)->implode(', ');
            $cambios[] = 'Ayudantes: '.$nombres($idsAnteriores).' → '.$nombres($idsNuevos);
        }

        return implode("\n", $cambios);
    }

    private function registrarHistorial(Programacion $programacion, string $accion, string $detalle): void
    {
        ProgramacionHistorial::create([
            'programacion_id' => $programacion->id,
            'user_id' => auth()->id(),
            'accion' => $accion,
            'detalle' => $detalle,
        ]);
    }

    /**
     * @param  array<int, string>  $errores
     * @param  array<int, string>  $sugerencias
     */
    private function respuestaConInconsistencias(array $errores, array $sugerencias = []): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Existen inconsistencias. Corríjalas y vuelva a validar la disponibilidad para poder guardar.',
            'errores' => $errores,
            'sugerencias' => $sugerencias,
        ], 422);
    }

    /**
     * @return array<string, mixed>
     */
    private function reglasFechas(bool $esNueva): array
    {
        return [
            'fecha_inicio' => ['required', 'date_format:Y-m-d', ...($esNueva ? ['after_or_equal:today'] : [])],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after_or_equal:fecha_inicio', function (string $attribute, mixed $value, \Closure $fail) {
                $inicio = request('fecha_inicio');
                if ($inicio && strtotime((string) $value) > strtotime($inicio.' +1 year')) {
                    $fail('El rango de fechas no puede superar 1 año.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function mensajes(): array
    {
        return [
            'grupo_personal_id.required' => 'Debe seleccionar un grupo de personal.',
            'grupo_personal_id.exists' => 'El grupo de personal seleccionado no es válido.',
            'fecha.required' => 'La fecha es obligatoria.',
            'fecha.date_format' => 'Ingrese una fecha válida.',
            'fecha.after_or_equal' => 'La fecha no puede ser anterior a hoy.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'Ingrese una fecha de inicio válida.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date_format' => 'Ingrese una fecha de fin válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
            'dias.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias.min' => 'Debe seleccionar al menos un día de la semana.',
            'turno.required' => 'Debe seleccionar un turno.',
            'zona_id.required' => 'Debe seleccionar una zona.',
            'zona_id.exists' => 'La zona seleccionada no es válida.',
            'vehiculo_id.required' => 'Debe seleccionar un vehículo.',
            'vehiculo_id.exists' => 'El vehículo seleccionado no es válido.',
            'conductor_id.required' => 'Debe seleccionar un conductor.',
            'conductor_id.exists' => 'El conductor seleccionado no es válido.',
            'ayudantes.required' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.min' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.*.exists' => 'Uno de los ayudantes seleccionados no es válido.',
            'ayudantes.*.distinct' => 'No repita ayudantes en la programación.',
            'tripulacion.*.ayudantes.*.distinct' => 'No puede asignar al mismo ayudante más de una vez en un grupo.',
            'grupos.required' => 'Debe seleccionar al menos un grupo de personal.',
            'grupos.min' => 'Debe seleccionar al menos un grupo de personal.',
            'grupos.*.exists' => 'Uno de los grupos seleccionados no es válido.',
        ];
    }
}
