<?php

namespace App\Http\Controllers\Programacion;

use App\Http\Controllers\Controller;
use App\Models\Contrato;
use App\Models\Feriado;
use App\Models\GrupoPersonal;
use App\Models\Personal;
use App\Models\Programacion;
use App\Models\ProgramacionHistorial;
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
        $grupos = GrupoPersonal::with(['zona:id,nombre', 'vehiculo:id,placa,modelo', 'conductor', 'ayudantes'])
            ->orderBy('nombre')
            ->get()
            ->map(fn (GrupoPersonal $g) => [
                'id' => $g->id,
                'nombre' => $g->nombre,
                'turno' => $g->turno,
                'horario' => GrupoPersonal::TURNOS[$g->turno] ?? '',
                'zona_id' => $g->zona_id,
                'zona_label' => $g->zona->nombre ?? '',
                'vehiculo_label' => trim(($g->vehiculo->placa ?? '').' - '.($g->vehiculo->modelo ?? ''), ' -'),
                'dias' => $g->dias,
                'conductor_id' => $g->conductor_id,
                'conductor_label' => $g->conductor->nombre_completo ?? '',
                'ayudantes' => $g->ayudantes->map(fn (Personal $p) => ['id' => $p->id, 'label' => $p->nombre_completo])->values(),
            ]);

        return view('programacion.index', [
            'grupos' => $grupos,
            'zonas' => Zona::orderBy('nombre')->get(['id', 'nombre']),
            'conductores' => $this->personalActivoDeTipo('Conductor'),
            'ayudantes' => $this->personalActivoDeTipo('Ayudante'),
            'turnos' => GrupoPersonal::TURNOS,
            'dias' => GrupoPersonal::DIAS,
        ]);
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
                $horario = GrupoPersonal::TURNOS[$p->turno] ?? '';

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
                    'horario' => GrupoPersonal::TURNOS[$p->turno] ?? '',
                    'zona_label' => $p->zona->nombre ?? '',
                    'vehiculo_label' => $p->vehiculo->placa ?? '',
                    'dias' => $p->dias,
                    'conductor_id' => $p->conductor_id,
                    'conductor_label' => $p->conductor->nombre_completo ?? '',
                    'ayudantes' => $p->ayudantes->map(fn (Personal $a) => ['id' => $a->id, 'label' => $a->nombre_completo])->values(),
                ];
                $jsonAttr = htmlspecialchars(json_encode($data), ENT_QUOTES, 'UTF-8');

                $historialBtn = '<button type="button" class="btn-action-view btn-historial-programacion" data-id="'.$p->id.'" data-nombre="'.$nombre.'" title="Ver historial de cambios"><i class="fa-solid fa-clock-rotate-left"></i></button>';

                if ($p->estado !== 'Programada') {
                    return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$historialBtn.'</div>';
                }

                $finalizarBtn = '<button type="button" class="btn-vac-approve btn-finalizar-programacion" data-id="'.$p->id.'" data-nombre="'.$nombre.'" title="Finalizar programación"><i class="fa-solid fa-flag-checkered"></i></button>';
                $editBtn = '<button type="button" class="btn-action-edit btn-editar-programacion" data-programacion="'.$jsonAttr.'" title="Modificar programación"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-eliminar-programacion" data-id="'.$p->id.'" data-nombre="'.$nombre.'" title="Eliminar programación"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$finalizarBtn.$historialBtn.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['codigo', 'turno', 'vehiculo_placa', 'dias_chips', 'ayudantes_nombres', 'estado_badge', 'acciones'])
            ->make(true);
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

        return response()->json([
            'success' => true,
            'valido' => collect($resultados)->every(fn (array $r) => $r['errores'] === []),
            'resultados' => array_map(fn (array $r) => [
                'grupo' => $r['grupo']->nombre,
                'errores' => $r['errores'],
                'avisos' => $r['avisos'],
                'sugerencias' => $r['sugerencias'] ?? [],
                'total_fechas' => count($r['fechas']),
            ], $resultados),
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
        } else {
            $detalle = 'La programación fue marcada como finalizada.';
            $programacion->update(['estado' => 'Finalizada']);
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
        // TODO: Cargar catálogo de turnos operativos
        return view('programacion.turnos');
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
     * Valida el formulario individual y arma la propuesta: lo editable viene del formulario y
     * turno, zona y vehículo del grupo (o de la programación cuando se está modificando).
     *
     * @return array{0: array<string, mixed>, 1: ?GrupoPersonal}
     */
    private function propuestaIndividual(Request $request): array
    {
        $enEdicion = $this->programacionEnEdicion($request);

        $datos = $request->validate([
            'grupo_personal_id' => [$enEdicion ? 'nullable' : 'required', 'exists:grupos_personal,id'],
            ...$this->reglasFechas($enEdicion === null),
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => ['integer', 'between:1,7', 'distinct'],
            'conductor_id' => ['required', 'exists:personals,id'],
            'ayudantes' => ['required', 'array', 'min:1'],
            'ayudantes.*' => ['integer', 'distinct', 'exists:personals,id'],
        ], $this->mensajes());

        $grupo = $enEdicion ? null : GrupoPersonal::find($datos['grupo_personal_id']);
        $base = $enEdicion ?? $grupo;

        return [[
            'grupo_personal_id' => $enEdicion?->grupo_personal_id ?? $grupo?->id,
            'grupo_nombre' => $enEdicion?->grupo_nombre ?? $grupo?->nombre,
            'fecha_inicio' => $datos['fecha_inicio'],
            'fecha_fin' => $datos['fecha_fin'],
            'turno' => $base->turno,
            'zona_id' => $base->zona_id,
            'vehiculo_id' => $base->vehiculo_id,
            'dias' => $this->normalizarDias($datos['dias']),
            'conductor_id' => (int) $datos['conductor_id'],
            'ayudantes' => array_map('intval', $datos['ayudantes']),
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
        $datos = $request->validate([
            ...$this->reglasFechas(true),
            'grupos' => ['required', 'array', 'min:1'],
            'grupos.*' => ['integer', 'distinct', 'exists:grupos_personal,id'],
        ], $this->mensajes());

        $resultados = [];
        $pendientes = [];

        foreach (GrupoPersonal::with('ayudantes:id')->whereIn('id', $datos['grupos'])->orderBy('nombre')->get() as $grupo) {
            $propuesta = [
                'grupo_personal_id' => $grupo->id,
                'grupo_nombre' => $grupo->nombre,
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'],
                'turno' => $grupo->turno,
                'zona_id' => $grupo->zona_id,
                'vehiculo_id' => $grupo->vehiculo_id,
                'dias' => $this->normalizarDias($grupo->dias),
                'conductor_id' => $grupo->conductor_id,
                'ayudantes' => $grupo->ayudantes->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ];

            $resultado = $this->evaluar($propuesta, null, $pendientes);
            $pendientes[] = [
                'etiqueta' => "el grupo \"{$grupo->nombre}\" de esta programación masiva",
                'turno' => $grupo->turno,
                'zona_id' => $grupo->zona_id,
                'fechas' => $resultado['fechas'],
                'vehiculo_id' => $grupo->vehiculo_id,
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
        $omitidas = array_values(array_intersect($fechas, $feriados->keys()->all()));

        if ($omitidas !== []) {
            $detalle = collect($omitidas)->map(fn (string $f) => Carbon::parse($f)->format('d/m/Y').' ('.$feriados[$f].')')->implode(', ');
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

        $personalIds = [$p['conductor_id'], ...$p['ayudantes']];
        $personal = Personal::with('tipoPersonal:id,nombre')->whereIn('id', $personalIds)->get()->keyBy('id');

        foreach ([[$p['conductor_id'], 'Conductor', 'conductor']] as [$id, $tipo, $rol]) {
            $errs = $this->revisarPersonal($personal->get($id), $tipo, $rol);
            if ($errs !== []) {
                $errores = [...$errores, ...$errs];
                if ($personal->get($id)) {
                    $personasConConflicto[$id] = ['personal' => $personal->get($id), 'tipo' => $tipo];
                }
            }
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
            return ["El {$rol} seleccionado no existe."];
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

        $this->registrarHistorial(
            $programacion,
            'Creada',
            "Programación generada para el grupo \"{$propuesta['grupo_nombre']}\" del ".Carbon::parse($propuesta['fecha_inicio'])->format('d/m/Y').' al '.Carbon::parse($propuesta['fecha_fin'])->format('d/m/Y').'.'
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
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'Ingrese una fecha de inicio válida.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date_format' => 'Ingrese una fecha de fin válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
            'dias.required' => 'Debe seleccionar al menos un día de la semana.',
            'dias.min' => 'Debe seleccionar al menos un día de la semana.',
            'conductor_id.required' => 'Debe seleccionar un conductor.',
            'conductor_id.exists' => 'El conductor seleccionado no es válido.',
            'ayudantes.required' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.min' => 'Debe seleccionar al menos un ayudante.',
            'ayudantes.*.exists' => 'Uno de los ayudantes seleccionados no es válido.',
            'ayudantes.*.distinct' => 'No repita ayudantes en la programación.',
            'grupos.required' => 'Debe seleccionar al menos un grupo de personal.',
            'grupos.min' => 'Debe seleccionar al menos un grupo de personal.',
            'grupos.*.exists' => 'Uno de los grupos seleccionados no es válido.',
        ];
    }
}
