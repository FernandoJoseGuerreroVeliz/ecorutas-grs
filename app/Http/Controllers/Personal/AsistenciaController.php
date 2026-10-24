<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
use App\Models\Contrato;
use App\Models\Personal;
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

    public function datatable(Request $request): JsonResponse
    {
        $query = Asistencia::with(['personal.tipoPersonal'])->select('asistencias.*');

        // Rango de fechas (por defecto: fecha actual / hoy)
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
            // Ordenar por datos del colaborador y por fecha + hora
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
                $query->orderBy('fecha', $order)->orderBy('hora', $order);
            })
            ->editColumn('tipo', function (Asistencia $a) {
                $style = $a->tipo === 'Entrada'
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #e2e8f0; color: #334155; border: 1px solid #cbd5e1;';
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

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['dni_personal', 'empleado_nombre', 'fecha_hora_formatted', 'tipo', 'estado', 'turno', 'notas', 'acciones'])
            ->make(true);
    }

    /**
     * Datos del colaborador y tipo sugerido (Entrada/Salida) según los registros de la fecha indicada
     * (por defecto, hoy).
     */
    public function registrosDia(Request $request, Personal $personal): JsonResponse
    {
        $request->validate(['fecha' => 'nullable|date']);

        $fecha = $request->filled('fecha')
            ? Carbon::parse($request->fecha)->format('Y-m-d')
            : Carbon::today()->format('Y-m-d');

        $registros = Asistencia::where('personal_id', $personal->id)
            ->where('fecha', $fecha)
            ->orderBy('hora', 'asc')
            ->get();

        $count = $registros->count();
        if ($count === 0) {
            $siguienteTipo = 'Entrada';
        } elseif ($count === 1) {
            $siguienteTipo = 'Salida';
        } else {
            $siguienteTipo = 'Completado';
        }

        $horaActual = Carbon::now();

        return response()->json([
            'success' => true,
            'registros_count' => $count,
            'siguiente_tipo' => $siguienteTipo,
            'turno_default' => $this->calcularTurnoPorHora($horaActual),
            'fecha' => $fecha,
            'hora_ahora' => $horaActual->format('H:i'),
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

        $existentes = Asistencia::where('personal_id', $validated['personal_id'])
            ->where('fecha', $fechaFmt)
            ->get();

        $count = $existentes->count();

        // Regla: En 1 día solo se permite 1 Entrada y 1 Salida (máximo 2 registros)
        if ($count >= 2) {
            return response()->json([
                'success' => false,
                'message' => 'El colaborador ya completó sus 2 marcaciones (Entrada y Salida) para el día ' . Carbon::parse($fechaFmt)->format('d/m/Y') . '. No se permiten más registros en un mismo día.',
            ], 422);
        }

        if ($count === 0 && $validated['tipo'] !== 'Entrada') {
            return response()->json([
                'success' => false,
                'message' => 'El primer registro del día para el colaborador debe ser una Entrada.',
            ], 422);
        }

        if ($count === 1) {
            $primerRegistro = $existentes->first();
            if ($primerRegistro->tipo === 'Entrada' && $validated['tipo'] === 'Entrada') {
                return response()->json([
                    'success' => false,
                    'message' => 'El colaborador ya cuenta con una Entrada registrada el día ' . Carbon::parse($fechaFmt)->format('d/m/Y') . '. La siguiente marcación debe ser Salida.',
                ], 422);
            }
            if ($primerRegistro->tipo === 'Salida' && $validated['tipo'] === 'Salida') {
                return response()->json([
                    'success' => false,
                    'message' => 'El colaborador ya cuenta con una Salida registrada el día ' . Carbon::parse($fechaFmt)->format('d/m/Y') . '.',
                ], 422);
            }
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

        $existentes = Asistencia::where('personal_id', $asistencia->personal_id)
            ->where('fecha', $fechaFmt)
            ->where('id', '!=', $asistencia->id)
            ->get();

        if ($existentes->count() >= 2) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existen 2 registros de asistencia para este colaborador en la fecha seleccionada.',
            ], 422);
        }

        if ($existentes->count() === 1) {
            $otro = $existentes->first();
            if ($otro->tipo === $validated['tipo']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ya existe un registro de ' . $validated['tipo'] . ' para este colaborador en la fecha seleccionada.',
                ], 422);
            }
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

        $existentes = Asistencia::where('personal_id', $personal->id)->where('fecha', $hoy)->get();
        $countDia = $existentes->count();

        if ($countDia >= 2) {
            return response()->json([
                'success' => false,
                'message' => 'Hola ' . $personal->nombres . ', ya registraste tu Entrada y Salida de hoy (' . $ahora->format('d/m/Y') . '). No se permiten más de 2 marcaciones al día.',
            ], 422);
        }

        $tipoCalculado = ($countDia === 0) ? 'Entrada' : 'Salida';
        $turnoCalculado = $this->calcularTurnoPorHora($ahora);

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
            'message' => "¡Marcación registrada correctamente! Hola " . $personal->nombres . ", tu marcación de " . strtoupper($tipoCalculado) . " ha sido guardada a las " . $ahora->format('H:i:s') . ".",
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

    private function calcularTurnoPorHora(Carbon $hora): string
    {
        $h = (int) $hora->format('H');

        if ($h >= 6 && $h < 14) {
            return 'Mañana (06:00 - 14:00)';
        } elseif ($h >= 14 && $h < 22) {
            return 'Tarde (14:00 - 22:00)';
        } else {
            return 'Noche (22:00 - 06:00)';
        }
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