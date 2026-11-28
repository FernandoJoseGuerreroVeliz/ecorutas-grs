<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IncidenciaRuta;
use App\Models\Personal;
use App\Models\ProgramacionDetalle;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TrabajadorIncidenciaApiController extends Controller
{
    /**
     * Lista las incidencias reportadas en la ruta/turno actual.
     */
    public function index(Request $request): JsonResponse
    {
        $query = IncidenciaRuta::with(['ruta:id,codigo,nombre', 'personal:id,nombres,apellidos'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('programacion_detalle_id')) {
            $query->where('programacion_detalle_id', $request->input('programacion_detalle_id'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        $incidencias = $query->limit(50)->get();

        $formateadas = $incidencias->map(function (IncidenciaRuta $inc) {
            return [
                'id' => (string) $inc->id,
                'tipo' => $inc->tipo,
                'descripcion' => $inc->descripcion,
                'hora' => $inc->created_at ? $inc->created_at->format('h:i a') : '',
                'created_at' => $inc->created_at?->toIso8601String(),
                'lat' => $inc->lat,
                'lng' => $inc->lng,
                'estado' => $inc->estado,
                'author' => $inc->autor_nombre ?? ($inc->personal ? "{$inc->personal->nombres} {$inc->personal->apellidos}" : 'Personal'),
                'tag' => $inc->tipo,
                'route' => $inc->ruta ? "{$inc->ruta->codigo} - {$inc->ruta->nombre}" : null,
                'photo' => !empty($inc->foto_url),
                'photo_url' => $inc->foto_url,
                'critical' => (bool) $inc->es_critica,
                'resolved' => (bool) $inc->resuelta,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formateadas,
        ]);
    }

    /**
     * Registra una nueva incidencia u obstáculo en la ruta.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tipo' => 'required|string|max:80',
            'descripcion' => 'required|string',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'programacion_detalle_id' => 'nullable|exists:programacion_detalles,id',
            'ruta_id' => 'nullable|exists:rutas,id',
            'foto' => 'nullable|image|max:10240', // Hasta 10MB
            'critical' => 'nullable|boolean',
            'es_critica' => 'nullable|boolean',
        ]);

        $personal = $request->user();
        $autorNombre = 'Personal de Cuadrilla';
        $personalId = null;

        if ($personal instanceof Personal) {
            $personalId = $personal->id;
            $autorNombre = trim("{$personal->nombres} {$personal->apellidos}");
        } elseif ($request->filled('author')) {
            $autorNombre = $request->input('author');
        }

        $rutaId = $validated['ruta_id'] ?? null;
        $detalleId = $validated['programacion_detalle_id'] ?? null;

        if (!$detalleId && $personal instanceof Personal) {
            $hoy = now()->toDateString();
            $detalleActivo = ProgramacionDetalle::where(function ($q) use ($personal) {
                $q->where('conductor_id', $personal->id)
                  ->orWhereHas('ayudantes', fn ($a) => $a->where('personals.id', $personal->id));
            })
            ->where('estado', '!=', 'Cancelado')
            ->orderByRaw("CASE WHEN estado = 'En Curso' THEN 1 WHEN estado = 'Programado' THEN 2 ELSE 3 END")
            ->orderByRaw("CASE WHEN fecha = ? THEN 1 ELSE 2 END", [$hoy])
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->first();

            if ($detalleActivo) {
                $detalleId = $detalleActivo->id;
                $rutaId = $rutaId ?: ($detalleActivo->zona?->rutas?->first()?->id);
            }
        } elseif (!$rutaId && $detalleId) {
            $detalle = ProgramacionDetalle::find($detalleId);
            $rutaId = $detalle?->ruta_id;
        }

        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $archivo = $request->file('foto');
            $ext = $archivo->getClientOriginalExtension() ?: 'jpg';
            $nombreArchivo = 'incidencia_' . time() . '_' . uniqid() . '.' . $ext;
            $path = $archivo->storeAs('incidencias', $nombreArchivo, 'public');
            $fotoUrl = 'storage/' . $path;
            $rawBytes = @file_get_contents($archivo->getRealPath());
            if ($rawBytes !== false) {
                \App\Models\StorageFile::guardar('incidencias/' . $nombreArchivo, $rawBytes, $archivo->getMimeType() ?: 'image/jpeg');
            }
        } elseif ($request->filled('foto_base64')) {
            try {
                $base64Image = $request->input('foto_base64');
                if (preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
                    $base64Image = substr($base64Image, strpos($base64Image, ',') + 1);
                    $type = strtolower($type[1]);
                } else {
                    $type = 'jpg';
                }
                $imageData = base64_decode($base64Image);
                if ($imageData !== false) {
                    $nombreArchivo = 'incidencia_' . time() . '_' . uniqid() . '.' . $type;
                    Storage::disk('public')->put('incidencias/' . $nombreArchivo, $imageData);
                    \App\Models\StorageFile::guardar('incidencias/' . $nombreArchivo, $imageData, 'image/' . ($type === 'jpg' ? 'jpeg' : $type));
                    $fotoUrl = 'storage/incidencias/' . $nombreArchivo;
                }
            } catch (\Throwable $e) {
                // Si falla decodificación base64, continuar sin foto
            }
        }

        $esCritica = $validated['es_critica'] ?? $validated['critical'] ?? false;

        $incidencia = IncidenciaRuta::create([
            'programacion_detalle_id' => $detalleId,
            'ruta_id' => $rutaId,
            'personal_id' => $personalId,
            'autor_nombre' => $autorNombre,
            'tipo' => $validated['tipo'],
            'descripcion' => $validated['descripcion'],
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
            'foto_url' => $fotoUrl,
            'estado' => 'en_revision',
            'es_critica' => (bool) $esCritica,
            'resuelta' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Incidencia registrada exitosamente.',
            'data' => [
                'id' => (string) $incidencia->id,
                'tipo' => $incidencia->tipo,
                'descripcion' => $incidencia->descripcion,
                'hora' => Carbon::now()->format('h:i a'),
                'created_at' => $incidencia->created_at->toIso8601String(),
                'lat' => $incidencia->lat,
                'lng' => $incidencia->lng,
                'estado' => $incidencia->estado,
                'author' => $incidencia->autor_nombre,
                'tag' => $incidencia->tipo,
                'photo' => !empty($incidencia->foto_url),
                'photo_url' => $incidencia->foto_url,
                'critical' => (bool) $incidencia->es_critica,
                'resolved' => false,
            ],
        ], 201);
    }
}
