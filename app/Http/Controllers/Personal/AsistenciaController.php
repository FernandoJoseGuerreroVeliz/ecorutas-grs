<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
use App\Models\Turno;
use App\Services\AsistenciaCicloService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\Facades\DataTables;

class AsistenciaController extends Controller
{
    public function index(): View
    {
        $personales = Personal::where('estado', 'Activo')
            ->whereHas('contratoActivo')
            ->with('contratoActivo')
            ->orderBy('nombres')
            ->get();

        return view('personal.asistencias', compact('personales'));
    }

    /**
     * Vista dedicada en página aparte para Marcación Diaria (DNI + Clave).
     */
    public function vistaMarcacion(): View
    {
        return view('personal.marcacion');
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Asistencia::with(['personal.tipoPersonal'])->select('asistencias.*');

        $fechaInicio = $request->filled('fecha_inicio') ? $request->fecha_inicio : Carbon::today()->format('Y-m-d');
        $fechaFin = $request->filled('fecha_fin') ? $request->fecha_fin : Carbon::today()->format('Y-m-d');

        $query->whereBetween('fecha', [$fechaInicio, $fechaFin]);

        if ($request->filled('buscar_empleado')) {
            $like = '%' . mb_strtolower(trim($request->buscar_empleado)) . '%';
            $query->whereHas('personal', function ($q) use ($like): void {
                $q->where('dni', 'like', $like)
                    ->orWhereRaw('LOWER(nombres) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(apellidos) LIKE ?', [$like]);
            });
        }

        return DataTables::of($query)
            ->addColumn('dni_personal', function (Asistencia $a) {
                return '<span style="font-family: monospace; font-weight: 700;">' . e($a->personal->dni ?? 'N/A') . '</span>';
            })
            ->addColumn('empleado_nombre', function (Asistencia $a) {
                return '<strong>' . e($a->personal ? $a->personal->nombre_completo : 'Desconocido') . '</strong>';
            })
            ->addColumn('fecha_hora_formatted', function (Asistencia $a) {
                $fecha = $a->fecha ? $a->fecha->format('d/m/Y') : '';
                $hora = $a->hora ? Carbon::parse($a->hora)->format('h:i A') : '';
                return '<div style="font-weight: 700;">' . e($fecha) . '</div><span style="font-size: 0.78rem; font-weight: 700; color: #15803d;">' . e($hora) . '</span>';
            })
            ->orderColumn('dni_personal', function ($query, $order) {
                $query->orderBy(
                    Personal::select('dni')->whereColumn('personals.id', 'asistencias.personal_id')->limit(1),
                    $order
                );
            })
            ->orderColumn('empleado_nombre', function ($query, $order) {
                $query->orderBy(
                    Personal::select('nombres')->whereColumn('personals.id', 'asistencias.personal_id')->limit(1),
                    $order
                );
            })
            ->orderColumn('fecha_hora_formatted', function ($query, $order) {
                $query->orderBy('fecha', $order)->orderBy('hora', $order)->orderBy('id', $order);
            })
            ->editColumn('tipo', function (Asistencia $a) {
                $style = $a->tipo === 'Entrada'
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;';
                return '<span style="display: inline-block; padding: 2px 10px; border-radius: 6px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($a->tipo) . '</span>';
            })
            ->editColumn('estado', function (Asistencia $a) {
                $styles = [
                    'Presente' => 'background: #dcfce7; color: #166534; border: 1px solid #86efac;',
                    'Ausente' => 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;',
                ];
                $style = $styles[$a->estado] ?? 'background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;';
                return '<span style="display: inline-block; padding: 2px 10px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($a->estado) . '</span>';
            })
            ->editColumn('turno', function (Asistencia $a) {
                return '<span style="background: #f1f5f9; color: #334155; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600;">' . e($a->turno) . '</span>';
            })
            ->editColumn('notas', function (Asistencia $a) {
                $notas = $a->notas ?: '-';
                return '<span title="' . e($notas) . '" style="display: inline-block; max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom;">' . e($notas) . '</span>';
            })
            ->addColumn('acciones', function (Asistencia $a) {
                $editBtn = '<button type="button" class="btn-action-edit" title="Editar" onclick="editarAsistencia(' . htmlspecialchars(json_encode($a->loadMissing('personal')), ENT_QUOTES, 'UTF-8') . ')"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete" title="Eliminar" onclick="eliminarAsistencia(' . $a->id . ')"><i class="fa-solid fa-trash-can"></i></button>';
                return '<div class="table-actions-btns">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['dni_personal', 'empleado_nombre', 'fecha_hora_formatted', 'tipo', 'estado', 'turno', 'notas', 'acciones'])
            ->make(true);
    }

    /**
     * Datos del colaborador y tipo sugerido (Entrada/Salida) según los registros del turno activo.
     */
    public function registrosDia(Request $request, Personal $personal): JsonResponse
    {
        $request->validate(['fecha' => 'nullable|date']);

        $ahora = Carbon::now();
        $fecha = $request->filled('fecha')
            ? Carbon::parse($request->fecha)->format('Y-m-d')
            : $ahora->format('Y-m-d');

        $ciclo = AsistenciaCicloService::determinarCicloTurno($personal, $ahora);
        if ($request->filled('fecha')) {
            $ciclo['fecha_ciclo'] = $fecha;
        }

        $asistenciasTurno = AsistenciaCicloService::obtenerAsistenciasTurno($personal->id, $ciclo);
        $estado = AsistenciaCicloService::calcularEstadoCiclo($asistenciasTurno, $personal->id);

        return response()->json([
            'success' => true,
            'registros_count' => $asistenciasTurno->count(),
            'siguiente_tipo' => $estado['siguiente_tipo'],
            'esta_dentro' => $estado['esta_dentro'],
            'estado_jornada' => $estado['estado_jornada'],
            'estado_mensaje' => $estado['estado_mensaje'],
            'turno_default' => $ciclo['turno_nombre'],
            'turno_horario' => $ciclo['horario_texto'],
            'fecha' => $fecha,
            'hora_ahora' => $ahora->format('H:i'),
            'personal' => [
                'id' => $personal->id,
                'nombre_completo' => $personal->nombre_completo,
                'dni' => $personal->dni,
                'email' => $personal->email,
                'telefono' => $personal->telefono ?? 'No registrado',
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'personal_id' => 'required|exists:personals,id',
            'fecha' => 'required|date',
            'hora' => 'required',
            'turno' => 'required|string',
            'tipo' => 'required|in:Entrada,Salida',
            'estado' => 'required|in:Presente,Ausente',
            'notas' => 'nullable|string|max:500',
        ], [
            'personal_id.required' => 'Debe seleccionar un colaborador.',
            'fecha.required' => 'La fecha es obligatoria.',
            'hora.required' => 'La hora es obligatoria.',
            'tipo.in' => 'El tipo debe ser Entrada o Salida.',
            'estado.in' => 'El estado debe ser Presente o Ausente.',
        ]);

        $fechaFmt = Carbon::parse($validated['fecha'])->format('Y-m-d');

        if ($errorContrato = $this->validarContratoVigente((int) $validated['personal_id'], $fechaFmt)) {
            return $errorContrato;
        }

        // Evaluar alternancia dentro del turno seleccionado
        $turnoNombre = $validated['turno'];
        $turnoObj = Turno::where('nombre', $turnoNombre)->first();
        $cruza = $turnoObj ? (bool) $turnoObj->cruza_medianoche : false;

        $ciclo = [
            'turno_nombre' => $turnoNombre,
            'fecha_ciclo' => $fechaFmt,
            'fecha_siguiente' => Carbon::parse($fechaFmt)->addDay()->format('Y-m-d'),
            'cruza_medianoche' => $cruza,
        ];

        $asistenciasTurno = AsistenciaCicloService::obtenerAsistenciasTurno((int) $validated['personal_id'], $ciclo);

        if ($error = AsistenciaCicloService::validarSecuencia($asistenciasTurno, $validated['tipo'], (int) $validated['personal_id'])) {
            return response()->json([
                'success' => false,
                'message' => $error,
            ], 422);
        }

        $asistencia = Asistencia::create([
            'personal_id' => $validated['personal_id'],
            'fecha' => $validated['fecha'],
            'hora' => $validated['hora'],
            'turno' => $validated['turno'],
            'tipo' => $validated['tipo'],
            'estado' => $validated['estado'],
            'notas' => isset($validated['notas']) ? trim($validated['notas']) : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Asistencia registrada correctamente.',
            'data' => $asistencia->load('personal'),
        ]);
    }

    public function update(Request $request, Asistencia $asistencia): JsonResponse
    {
        $validated = $request->validate([
            'fecha' => 'required|date',
            'hora' => 'required',
            'turno' => 'required|string',
            'tipo' => 'required|in:Entrada,Salida',
            'estado' => 'required|in:Presente,Ausente',
            'notas' => 'nullable|string|max:500',
        ], [
            'tipo.in' => 'El tipo debe ser Entrada o Salida.',
            'estado.in' => 'El estado debe ser Presente o Ausente.',
        ]);

        $fechaFmt = Carbon::parse($validated['fecha'])->format('Y-m-d');

        if ($errorContrato = $this->validarContratoVigente((int) $asistencia->personal_id, $fechaFmt)) {
            return $errorContrato;
        }

        $asistencia->fecha = $validated['fecha'];
        $asistencia->hora = $validated['hora'];
        $asistencia->turno = $validated['turno'];
        $asistencia->tipo = $validated['tipo'];
        $asistencia->estado = $validated['estado'];
        $asistencia->notas = isset($validated['notas']) ? trim($validated['notas']) : null;
        $asistencia->save();

        return response()->json([
            'success' => true,
            'message' => 'Registro de asistencia actualizado correctamente.',
            'data' => $asistencia->load('personal'),
        ]);
    }

    /**
     * Marcación Diaria Rápida desde modal global (DNI + Contraseña)
     * Soporta múltiples marcaciones por turno y reinicio automático al cambiar de turno.
     */
    public function marcacionRapida(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'dni' => 'required|digits:8',
            'password' => 'required|string',
        ], [
            'dni.required' => 'Ingrese su DNI.',
            'dni.digits' => 'El DNI debe tener 8 dígitos.',
            'password.required' => 'Ingrese su contraseña.',
        ]);

        $personal = Personal::where('dni', $validated['dni'])->first();

        if (!$personal) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró ningún colaborador con el DNI ingresado.',
            ], 404);
        }

        if ($personal->estado !== 'Activo') {
            return response()->json([
                'success' => false,
                'message' => 'El colaborador se encuentra en estado Inactivo.',
            ], 422);
        }

        if (!Hash::check($validated['password'], $personal->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Contraseña incorrecta. Verifique sus credenciales.',
            ], 422);
        }

        $ahora = Carbon::now();
        $hoy = $ahora->format('Y-m-d');
        $horaStr = $ahora->format('H:i:s');

        if ($errorContrato = $this->validarContratoVigente((int) $personal->id, $hoy)) {
            return $errorContrato;
        }

        $ciclo = AsistenciaCicloService::determinarCicloTurno($personal, $ahora);
        $asistenciasTurno = AsistenciaCicloService::obtenerAsistenciasTurno($personal->id, $ciclo);
        $estado = AsistenciaCicloService::calcularEstadoCiclo($asistenciasTurno, $personal->id);

        $tipoCalculado = $estado['siguiente_tipo'];
        $turnoCalculado = $ciclo['turno_nombre'];

        $asistencia = Asistencia::create([
            'personal_id' => $personal->id,
            'fecha' => $hoy,
            'hora' => $horaStr,
            'turno' => $turnoCalculado,
            'tipo' => $tipoCalculado,
            'estado' => 'Presente',
            'notas' => 'Marcación registrada mediante Módulo de Marcación Rápida',
        ]);

        return response()->json([
            'success' => true,
            'message' => "¡Marcación registrada correctamente! Hola {$personal->nombres}, tu marcación de " . strtoupper($tipoCalculado) . " (Turno {$turnoCalculado}) ha sido guardada a las " . $ahora->format('h:i A') . ".",
            'data' => $asistencia->load('personal'),
        ]);
    }

    public function destroy(Asistencia $asistencia): JsonResponse
    {
        $asistencia->delete();

        return response()->json([
            'success' => true,
            'message' => 'Registro de asistencia eliminado.',
        ]);
    }

    /**
     * Verifica que el colaborador tenga un contrato activo y vigente para la fecha de la asistencia.
     */
    private function validarContratoVigente(int $personalId, string $fecha): ?JsonResponse
    {
        $contrato = Contrato::where('personal_id', $personalId)
            ->where('activo', true)
            ->first();

        if (!$contrato) {
            return response()->json([
                'success' => false,
                'message' => 'El colaborador no cuenta con un contrato activo registrado. Solo el personal contratado puede marcar asistencia.',
            ], 422);
        }

        $inicio = $contrato->fecha_inicio ? $contrato->fecha_inicio->format('Y-m-d') : null;
        $fin = $contrato->fecha_fin ? $contrato->fecha_fin->format('Y-m-d') : null;

        if (($inicio && $fecha < $inicio) || ($fin && $fecha > $fin)) {
            return response()->json([
                'success' => false,
                'message' => 'El contrato activo del colaborador no se encuentra vigente para la fecha ' . Carbon::parse($fecha)->format('d/m/Y') . '. Solo el personal con contrato vigente puede marcar asistencia.',
            ], 422);
        }

        return null;
    }
}
