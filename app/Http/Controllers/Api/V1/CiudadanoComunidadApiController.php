<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Ciudadano;
use App\Models\ComunidadPublicacion;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CiudadanoComunidadApiController extends Controller
{
    /**
     * Lista las publicaciones vecinales del sector o generales.
     */
    public function index(Request $request): JsonResponse
    {
        $query = ComunidadPublicacion::with('zona:id,nombre')
            ->where('estado', 'activo')
            ->orderBy('created_at', 'desc');

        if ($request->filled('zona_id')) {
            $query->where('zona_id', $request->input('zona_id'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        $posts = $query->limit(60)->get();

        $formateados = $posts->map(function (ComunidadPublicacion $p) {
            return [
                'id' => $p->id,
                'author' => $p->autor_nombre,
                'text' => $p->contenido,
                'time' => $p->created_at ? $p->created_at->diffForHumans() : 'Recientemente',
                'created_at' => $p->created_at?->toIso8601String(),
                'tag' => $p->tipo,
                'photo_url' => $p->foto_url,
                'likes' => (int) $p->likes_count,
                'zona' => $p->zona?->nombre,
            ];
        });

        return response()->json([
            'success' => true,
            'data' => $formateados,
        ]);
    }

    /**
     * Publica un nuevo comentario, aviso o punto crítico vecinal.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'contenido' => 'required|string|max:1500',
            'tipo' => 'nullable|string|max:60',
            'zona_id' => 'nullable|exists:zonas,id',
            'autor_nombre' => 'nullable|string|max:120',
            'foto' => 'nullable|image|max:10240',
        ]);

        $ciudadano = $request->user();
        $ciudadanoId = null;
        $autorNombre = $validated['autor_nombre'] ?? 'Vecino EcoRutas';
        $zonaId = $validated['zona_id'] ?? null;

        if ($ciudadano instanceof Ciudadano) {
            $ciudadanoId = $ciudadano->id;
            $autorNombre = trim("{$ciudadano->nombres} {$ciudadano->apellidos}");
            if (!$zonaId) {
                $zonaId = $ciudadano->zona_id;
            }
        }

        $fotoUrl = null;
        if ($request->hasFile('foto')) {
            $archivo = $request->file('foto');
            $ext = $archivo->getClientOriginalExtension() ?: 'jpg';
            $nombreArchivo = 'comunidad_' . time() . '_' . uniqid() . '.' . $ext;
            $path = $archivo->storeAs('comunidad', $nombreArchivo, 'public');
            $fotoUrl = 'storage/' . $path;
            $rawBytes = @file_get_contents($archivo->getRealPath());
            if ($rawBytes !== false) {
                \App\Models\StorageFile::guardar('comunidad/' . $nombreArchivo, $rawBytes, $archivo->getMimeType() ?: 'image/jpeg');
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
                    $nombreArchivo = 'comunidad_' . time() . '_' . uniqid() . '.' . $type;
                    Storage::disk('public')->put('comunidad/' . $nombreArchivo, $imageData);
                    \App\Models\StorageFile::guardar('comunidad/' . $nombreArchivo, $imageData, 'image/' . ($type === 'jpg' ? 'jpeg' : $type));
                    $fotoUrl = 'storage/comunidad/' . $nombreArchivo;
                }
            } catch (\Throwable $e) {
                // Continuar sin foto si falla base64
            }
        }

        $post = ComunidadPublicacion::create([
            'ciudadano_id' => $ciudadanoId,
            'zona_id' => $zonaId,
            'autor_nombre' => $autorNombre,
            'tipo' => $validated['tipo'] ?? 'Comentario',
            'contenido' => $validated['contenido'],
            'foto_url' => $fotoUrl,
            'likes_count' => 0,
            'estado' => 'activo',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Publicación compartida con los vecinos.',
            'data' => [
                'id' => $post->id,
                'author' => $post->autor_nombre,
                'text' => $post->contenido,
                'time' => 'Hace un momento',
                'created_at' => $post->created_at->toIso8601String(),
                'tag' => $post->tipo,
                'photo_url' => $post->foto_url,
                'likes' => 0,
            ],
        ], 201);
    }

    /**
     * Da like a una publicación vecinal.
     */
    public function like(int $id): JsonResponse
    {
        $post = ComunidadPublicacion::find($id);
        if (!$post) {
            return response()->json(['success' => false, 'message' => 'Publicación no encontrada.'], 404);
        }

        $post->increment('likes_count');

        return response()->json([
            'success' => true,
            'likes' => (int) $post->likes_count,
        ]);
    }
}
