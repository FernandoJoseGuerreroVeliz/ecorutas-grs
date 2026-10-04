<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Asistencia;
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
        $personales = Personal::where('estado', 'Activo')->orderBy('nombres')->get();
        return view('personal.asistencias', compact('personales'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Asistencia::with(['personal.tipoPersonal'])->select('asistencias.*');

        // Filtro por rango de fechas (Por defecto fecha de hoy)
        $fechaInicio = $request->filled('fecha_inicio') ? $request->fecha_inicio : Carbon::today()->format('Y-m-d');
        $fechaFin = $request->filled('fecha_fin') ? $request->fecha_fin : Carbon::today()->format('Y-m-d');

        $query->whereBetween('fecha', [$fechaInicio, $fechaFin]);

        if ($request->filled('buscar_empleado')) {
            $buscar = trim($request->buscar_empleado);
            $query->whereHas('personal', function ($q) use ($buscar) {
                $q->where('dni', 'like', "%{$buscar}%")
                  ->orWhere('nombres', 'like', "%{$buscar}%")
                  ->orWhere('apellidos', 'like', "%{$buscar}%");
            });
        }

        $query->orderBy('fecha', 'desc')->orderBy('hora', 'desc');

        return DataTables::of($query)
            ->editColumn('personal.dni', function (Asistencia $a) {
                return '<span style="font-family: monospace; font-weight: 700;">' . e($a->personal->dni ?? 'N/A') . '</span>';
            })
            ->addColumn('empleado_nombre', function (Asistencia $a) {
                return '<strong>' . e($a->personal ? $a->personal->nombre_completo : 'Desconocido') . '</strong>';
            })
            ->addColumn('fecha_hora_formatted', function (Asistencia $a) {
                $f = $a->fecha ? $a->fecha->format('d/m/Y') : '';
                $h = substr($a->hora, 0, 5);
                return '<div>' . $f . '</div><span style="font-size:0.75rem; color:#64748b;">' . $h . '</span>';
            })
            ->editColumn('tipo', function (Asistencia $a) {
                $isEntrada = $a->tipo === 'Entrada';
                $style = $isEntrada
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($a->tipo) . '</span>';
            })
            ->editColumn('estado', function (Asistencia $a) {
                $isPresente = $a->estado === 'Presente';
                $style = $isPresente
                    ? 'background: #e0f2fe; color: #0369a1; border: 1px solid #7dd3fc;'
                    : 'background: #fef3c7; color: #92400e; border: 1px solid #fcd34d;';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($a->estado) . '</span>';
            })
            ->editColumn('turno', function (Asistencia $a) {
                return '<span style="background: #f1f5f9; color: #334155; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem;">' . e($a->turno) . '</span>';
            })
            ->editColumn('notas', function (Asistencia $a) {
                return e($a->notas ?? '-');
            })
            ->addColumn('acciones', function (Asistencia $a) {
                $editBtn = '<button type="button" class="btn-action-edit" onclick="editarAsistencia(' . htmlspecialchars(json_encode($a->load('personal')), ENT_QUOTES, 'UTF-8') . ')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete" onclick="eliminarAsistencia(' . $a->id . ')"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">' . $editBtn . $deleteBtn . '</div>';
            })
            ->rawColumns(['personal.dni', 'empleado_nombre', 'fecha_hora_formatted', 'tipo', 'estado', 'turno', 'acciones'])
            ->make(true);
    }

    public function registrosDia(Personal $personal): JsonResponse
    {
        $hoy = Carbon::today()->format('Y-m-d');
        $registros = Asistencia::where('personal_id', $personal->id)
            ->where('fecha', $hoy)
            ->orderBy('hora', 'asc')
            ->get();

        $count = $registros->count();
        $siguienteTipo = ($count % 2 === 0) ? 'Entrada' : 'Salida';

        $horaActual = Carbon::now();
        $turnoDefault = $this->calcularTurnoPorHora($horaActual);

        return response()->json([
            'success' => true,
            'registros_count' => $count,
            'siguiente_tipo' => $siguienteTipo,
            'turno_default' => $turnoDefault,
            'fecha_hoy' => $hoy,
            'hora_ahora' => $horaActual->format('H:i'),
            'personal' => [
                'id' => $personal->id,
                'nombre_completo' => $personal->nombre_completo,
                'dni' => $personal->dni,
                'email' => $personal->email,
                'telefono' => $personal->telefono ?? 'No registrado',
            ]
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
        ]);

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
        ]);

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

        // Alternancia automática Entrada / Salida
        $countDia = Asistencia::where('personal_id', $personal->id)->where('fecha', $hoy)->count();
        $tipoCalculado = ($countDia % 2 === 0) ? 'Entrada' : 'Salida';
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
}

