<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Models\TipoUsuario;
use App\Models\User;
use App\Services\FileStorageService;
use App\Support\PermissionCatalog;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Yajra\DataTables\Facades\DataTables;

class UsuarioController extends Controller
{
    public function __construct(
        protected FileStorageService $storage
    ) {}

    public function index(): View
    {
        $tiposUsuario = TipoUsuario::orderByDesc('es_defecto')->orderBy('nombre')->get();

        return view('usuarios.index', compact('tiposUsuario'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = User::with('tipoUsuarioRel')->select('users.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('tipo_usuario') && $request->tipo_usuario !== 'Todos') {
            $query->where('tipo_usuario', $request->tipo_usuario);
        }

        return DataTables::of($query)
            ->addColumn('foto_html', function (User $u) {
                $fotoUrl = e($u->foto_url);
                $defaultUrl = e('https://ui-avatars.com/api/?name='.urlencode($u->nombre_completo ?: 'Usuario').'&background=2d3b23&color=ffffff&size=200');

                return '<img src="'.$fotoUrl.'" alt="'.e($u->nombre_completo).'" style="width: 38px; height: 38px; object-fit: cover; border-radius: 50%; border: 1.5px solid #d5e0cd; background: #f8fafc;" onerror="this.onerror=null;this.src=\''.$defaultUrl.'\';">';
            })
            ->editColumn('name', function (User $u) {
                return '<span class="usr-cell-truncate" title="'.e($u->name).'"><strong>'.e($u->name).'</strong></span>';
            })
            ->editColumn('apellidos', function (User $u) {
                return $u->apellidos
                    ? '<span class="usr-cell-truncate" title="'.e($u->apellidos).'"><strong>'.e($u->apellidos).'</strong></span>'
                    : '<span style="color: #94a3b8;">—</span>';
            })
            ->editColumn('dni', function (User $u) {
                if (! $u->dni) {
                    return '<span style="display: inline-block; width: 64px; height: 8px; background: #f1f5f9; border: 1px solid #cbd5e1; border-radius: 4px;" title="Sin DNI"></span>';
                }

                return '<span style="font-family: monospace; font-weight: 700; color: #334155; background: #f8fafc; border: 1px solid #cbd5e1; border-radius: 6px; padding: 3px 8px; display: inline-block;">'.e($u->dni).'</span>';
            })
            ->editColumn('email', function (User $u) {
                return '<span class="usr-cell-email" title="'.e($u->email).'">'.e($u->email).'</span>';
            })
            ->editColumn('telefono', function (User $u) {
                return $u->telefono ? e($u->telefono) : '<span style="color: #64748b;">N/A</span>';
            })
            ->addColumn('tipo_badge', function (User $u) {
                $tipo = $u->tipoUsuarioRel?->nombre ?? $u->tipo_usuario ?? 'N/A';

                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.73rem; font-weight: 700; text-transform: uppercase; background: #dcfce7; color: #166534; border: 1px solid #86efac;">'.e($tipo).'</span>';
            })
            ->addColumn('estado_badge', function (User $u) {
                $estado = $u->estado ?? 'Activo';
                $isActivo = $estado === 'Activo';
                $style = $isActivo
                    ? 'background: #16a34a; color: #ffffff;'
                    : 'background: #dc2626; color: #ffffff;';

                return '<span style="display: inline-block; padding: 3px 10px; border-radius: 6px; font-size: 0.73rem; font-weight: 700; '.$style.'">'.e($estado).'</span>';
            })
            ->addColumn('updated_at_fmt', function (User $u) {
                if (! $u->updated_at) {
                    return '—';
                }

                return '<div style="line-height: 1.25; text-align: center;">'
                    .'<div style="font-weight: 600; font-size: 0.82rem; color: #334155;">'.$u->updated_at->format('d/m/Y').'</div>'
                    .'<div style="font-size: 0.75rem; color: #64748b;">'.$u->updated_at->format('H:i').'</div>'
                    .'</div>';
            })
            ->addColumn('acciones', function (User $u) {
                $userData = [
                    'id' => $u->id,
                    'name' => $u->name,
                    'apellidos' => $u->apellidos,
                    'dni' => $u->dni,
                    'fecha_nacimiento' => $u->fecha_nacimiento ? $u->fecha_nacimiento->format('Y-m-d') : '',
                    'email' => $u->email,
                    'telefono' => $u->telefono,
                    'licencia' => $u->licencia,
                    'tipo_usuario_id' => $u->tipo_usuario_id,
                    'tipo_usuario' => $u->tipoUsuarioRel?->nombre ?? $u->tipo_usuario,
                    'direccion' => $u->direccion,
                    'estado' => $u->estado ?? 'Activo',
                    'foto_url' => $u->foto_url,
                ];
                $json = htmlspecialchars(json_encode($userData), ENT_QUOTES, 'UTF-8');
                $permisosUrl = route('usuarios.permisos', $u->id);

                $permBtn = '<a href="'.$permisosUrl.'" class="btn-action-permisos" title="Configurar Permisos de Acceso" style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 7px; background: #2563eb; color: #ffffff; text-decoration: none; border: none; transition: all 0.15s;"><i class="fa-solid fa-key" style="font-size: 0.82rem;"></i></a>';
                $editBtn = '<button type="button" class="btn-action-edit" title="Editar Usuario" onclick="editarUsuario('.$json.')" style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 7px;"><i class="fa-solid fa-pen-to-square"></i></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete" title="Eliminar Usuario" onclick="eliminarUsuario('.$u->id.', \''.e(addslashes($u->nombre_completo)).'\')" style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 7px;"><i class="fa-solid fa-trash-can"></i></button>';

                return '<div style="display: flex; gap: 0.35rem; justify-content: center; align-items: center;">'.$permBtn.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['foto_html', 'name', 'apellidos', 'dni', 'email', 'telefono', 'tipo_badge', 'estado_badge', 'updated_at_fmt', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $maxFechaNacimiento = Carbon::now()->subYears(18)->format('Y-m-d');

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'apellidos' => 'required|string|max:120',
            'dni' => 'required|digits:8|unique:users,dni',
            'fecha_nacimiento' => 'required|date|before_or_equal:'.$maxFechaNacimiento,
            'email' => 'required|email|max:150|unique:users,email',
            'telefono' => 'nullable|string|max:30',
            'licencia' => ['nullable', 'string', 'max:20'],
            'tipo_usuario_id' => 'required|exists:tipos_usuario,id',
            'direccion' => 'required|string|min:5|max:500',
            'password' => 'required|string|min:6',
            'estado' => 'required|in:Activo,Inactivo',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], $this->mensajesValidacion());

        $tipoObj = TipoUsuario::findOrFail($validated['tipo_usuario_id']);
        $esAdmin = mb_strtoupper(trim($tipoObj->nombre)) === 'ADMINISTRADOR';
        $permisosIniciales = is_array($tipoObj->permisos)
            ? $tipoObj->permisos
            : ($esAdmin ? PermissionCatalog::allKeys() : ['dashboard.menu', 'dashboard.view']);

        $usuario = User::create([
            'name' => trim($validated['name']),
            'apellidos' => trim($validated['apellidos']),
            'dni' => trim($validated['dni']),
            'fecha_nacimiento' => $validated['fecha_nacimiento'],
            'email' => strtolower(trim($validated['email'])),
            'telefono' => ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
            'licencia' => ! empty($validated['licencia']) ? strtoupper(trim($validated['licencia'])) : null,
            'tipo_usuario_id' => $tipoObj->id,
            'tipo_usuario' => $tipoObj->nombre,
            'direccion' => trim($validated['direccion']),
            'password' => Hash::make($validated['password']),
            'estado' => $validated['estado'],
            'permisos' => $permisosIniciales,
        ]);

        if ($request->hasFile('foto')) {
            $fotoPath = $this->storage->upload(
                $request->file('foto'),
                'personal',
                'usuarios',
                'usuario_'.$usuario->id
            );
            $usuario->update(['profile_photo_path' => $fotoPath]);
        }

        $usuario->syncPermissionSnapshot();

        return response()->json([
            'success' => true,
            'message' => 'Usuario registrado correctamente.',
            'data' => $usuario,
        ]);
    }

    public function update(Request $request, User $usuario): JsonResponse
    {
        $maxFechaNacimiento = Carbon::now()->subYears(18)->format('Y-m-d');

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'apellidos' => 'required|string|max:120',
            'dni' => ['required', 'digits:8', Rule::unique('users', 'dni')->ignore($usuario->id)],
            'fecha_nacimiento' => 'required|date|before_or_equal:'.$maxFechaNacimiento,
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario->id)],
            'telefono' => 'nullable|string|max:30',
            'licencia' => ['nullable', 'string', 'max:20'],
            'tipo_usuario_id' => 'required|exists:tipos_usuario,id',
            'direccion' => 'required|string|min:5|max:500',
            'password' => 'nullable|string|min:6',
            'estado' => 'required|in:Activo,Inactivo',
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], $this->mensajesValidacion());

        $tipoObj = TipoUsuario::findOrFail($validated['tipo_usuario_id']);

        $datos = [
            'name' => trim($validated['name']),
            'apellidos' => trim($validated['apellidos']),
            'dni' => trim($validated['dni']),
            'fecha_nacimiento' => $validated['fecha_nacimiento'],
            'email' => strtolower(trim($validated['email'])),
            'telefono' => ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
            'licencia' => ! empty($validated['licencia']) ? strtoupper(trim($validated['licencia'])) : null,
            'tipo_usuario_id' => $tipoObj->id,
            'tipo_usuario' => $tipoObj->nombre,
            'direccion' => trim($validated['direccion']),
            'estado' => $validated['estado'],
        ];

        if ((int) $usuario->tipo_usuario_id !== (int) $tipoObj->id && is_array($tipoObj->permisos)) {
            $datos['permisos'] = $tipoObj->permisos;
        }

        if (! empty($validated['password'])) {
            $datos['password'] = Hash::make($validated['password']);
        }

        if ($request->hasFile('foto')) {
            $datos['profile_photo_path'] = $this->storage->upload(
                $request->file('foto'),
                'personal',
                'usuarios',
                'usuario_'.$usuario->id
            );
        }

        $usuario->update($datos);
        $usuario->syncPermissionSnapshot();

        return response()->json([
            'success' => true,
            'message' => 'Datos del usuario actualizados correctamente.',
            'data' => $usuario,
        ]);
    }

    public function destroy(Request $request, User $usuario): JsonResponse
    {
        if ($request->user() && $request->user()->id === $usuario->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar tu propia cuenta con la sesión activa.',
            ], 422);
        }

        $usuario->estado = 'Inactivo';
        $usuario->permisos = [];
        $usuario->syncPermissionSnapshot();

        $usuario->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado correctamente.',
        ]);
    }

    /**
     * Normaliza un arreglo de permisos asegurando compatibilidad con las claves `.menu`.
     *
     * @param  array<int, string>  $permisos
     * @return array<int, string>
     */
    private function normalizarPermisosLista(array $permisos): array
    {
        $hasAnyMenuKey = false;
        foreach ($permisos as $k) {
            if (is_string($k) && str_ends_with($k, '.menu')) {
                $hasAnyMenuKey = true;
                break;
            }
        }

        if (! $hasAnyMenuKey) {
            foreach ($permisos as $k) {
                if (is_string($k) && str_ends_with($k, '.view')) {
                    $prefix = substr($k, 0, -5);
                    $permisos[] = "{$prefix}.menu";
                }
            }
        }

        return array_values(array_unique($permisos));
    }

    /**
     * Construye los mapas de usuarios y tipos para cambio instantáneo sin recargar la página.
     *
     * @param  array<int, string>  $allKeys
     * @return array{tiposUsuario: \Illuminate\Support\Collection, todosUsuarios: \Illuminate\Support\Collection, usuariosJsMap: array<int, array<string, mixed>>, tiposJsMap: array<int, array<string, mixed>>}
     */
    private function construirDatosPermisosVista(array $allKeys): array
    {
        $tiposUsuario = TipoUsuario::orderByDesc('es_defecto')->orderBy('nombre')->get();
        $todosUsuarios = User::orderBy('name')->get([
            'id',
            'name',
            'apellidos',
            'email',
            'tipo_usuario',
            'tipo_usuario_id',
            'profile_photo_path',
            'permisos',
        ]);

        $usuariosJsMap = [];
        foreach ($todosUsuarios as $u) {
            $rawPerms = is_array($u->permisos)
                ? $u->permisos
                : ($u->hasPermission('users.manage') ? $allKeys : []);

            $usuariosJsMap[$u->id] = [
                'id' => $u->id,
                'nombre_completo' => $u->nombre_completo,
                'email' => $u->email,
                'foto_url' => $u->foto_url,
                'tipo_usuario' => $u->tipo_usuario ?: 'ADMINISTRADOR',
                'tipo_usuario_id' => $u->tipo_usuario_id,
                'permisos' => $this->normalizarPermisosLista($rawPerms),
                'view_url' => route('usuarios.permisos', $u->id),
                'update_url' => route('usuarios.permisos.update', $u->id),
            ];
        }

        $tiposJsMap = [];
        foreach ($tiposUsuario as $t) {
            $esAdmin = mb_strtoupper(trim($t->nombre)) === 'ADMINISTRADOR';
            if (is_array($t->permisos)) {
                $rawTipoPerms = $t->permisos;
            } elseif ($esAdmin) {
                $rawTipoPerms = $allKeys;
            } else {
                $ejemplo = $todosUsuarios->first(function (User $u) use ($t) {
                    return (int) $u->tipo_usuario_id === (int) $t->id
                        || mb_strtoupper(trim((string) $u->tipo_usuario)) === mb_strtoupper(trim($t->nombre));
                });
                $rawTipoPerms = ($ejemplo && is_array($ejemplo->permisos))
                    ? $ejemplo->permisos
                    : ['dashboard.menu', 'dashboard.view'];
            }

            $tiposJsMap[$t->id] = [
                'id' => $t->id,
                'nombre' => $t->nombre,
                'permisos' => $this->normalizarPermisosLista($rawTipoPerms),
                'view_url' => route('usuarios.tipos.permisos', $t->id),
                'update_url' => route('usuarios.tipos.permisos.update', $t->id),
            ];
        }

        return [
            'tiposUsuario' => $tiposUsuario,
            'todosUsuarios' => $todosUsuarios,
            'usuariosJsMap' => $usuariosJsMap,
            'tiposJsMap' => $tiposJsMap,
        ];
    }

    /**
     * Vista de configuración de permisos de acceso de un usuario.
     */
    public function permisos(Request $request, int $usuario): View
    {
        $authUser = $request->user();
        $usuarioModel = ($authUser && (int) $authUser->id === $usuario)
            ? $authUser
            : User::findOrFail($usuario);

        $modules = PermissionCatalog::modules();
        $allKeys = PermissionCatalog::allKeys();
        $datosVista = $this->construirDatosPermisosVista($allKeys);

        $userPermissions = $datosVista['usuariosJsMap'][$usuarioModel->id]['permisos'] ?? [];
        $primerTipo = $datosVista['tiposUsuario']->firstWhere('nombre', $usuarioModel->tipo_usuario ?? '')
            ?? $datosVista['tiposUsuario']->first();

        return view('usuarios.permisos', [
            'modo' => 'usuario',
            'usuario' => $usuarioModel,
            'tipoActual' => $primerTipo,
            'tiposUsuario' => $datosVista['tiposUsuario'],
            'todosUsuarios' => $datosVista['todosUsuarios'],
            'usuariosJsMap' => $datosVista['usuariosJsMap'],
            'tiposJsMap' => $datosVista['tiposJsMap'],
            'modules' => $modules,
            'userPermissions' => $userPermissions,
            'allKeys' => $allKeys,
        ]);
    }

    /**
     * Vista de configuración de permisos por Tipo de Usuario (ej. AYUDANTE, CONDUCTOR, OPERADOR, etc.).
     */
    public function permisosTipo(Request $request, TipoUsuario $tipo): View
    {
        $modules = PermissionCatalog::modules();
        $allKeys = PermissionCatalog::allKeys();
        $datosVista = $this->construirDatosPermisosVista($allKeys);

        $userPermissions = $datosVista['tiposJsMap'][$tipo->id]['permisos'] ?? [];
        $authUser = $request->user() ?? $datosVista['todosUsuarios']->first();

        return view('usuarios.permisos', [
            'modo' => 'tipo',
            'usuario' => $authUser,
            'tipoActual' => $tipo,
            'tiposUsuario' => $datosVista['tiposUsuario'],
            'todosUsuarios' => $datosVista['todosUsuarios'],
            'usuariosJsMap' => $datosVista['usuariosJsMap'],
            'tiposJsMap' => $datosVista['tiposJsMap'],
            'modules' => $modules,
            'userPermissions' => $userPermissions,
            'allKeys' => $allKeys,
        ]);
    }

    /**
     * Guarda los permisos de un Tipo de Usuario y los aplica automáticamente en tiempo real
     * a todos los usuarios que pertenezcan a ese Tipo de Usuario.
     */
    public function updatePermisosTipo(Request $request, TipoUsuario $tipo): JsonResponse
    {
        $validKeys = PermissionCatalog::allKeys();

        $validated = $request->validate([
            'permisos' => 'nullable|array',
            'permisos.*' => ['string', Rule::in($validKeys)],
        ]);

        $nuevosPermisos = array_values(array_unique($validated['permisos'] ?? []));

        $tipo->update([
            'permisos' => $nuevosPermisos,
        ]);

        $nombreTipoUpper = mb_strtoupper(trim($tipo->nombre));
        $usuariosDelTipo = User::where(function ($q) use ($tipo, $nombreTipoUpper) {
            $q->where('tipo_usuario_id', $tipo->id)
                ->orWhereRaw('UPPER(TRIM(tipo_usuario)) = ?', [$nombreTipoUpper]);

            if ($nombreTipoUpper === 'ADMINISTRADOR') {
                $q->orWhere(function ($sub) {
                    $sub->whereNull('tipo_usuario_id')
                        ->where(function ($s) {
                            $s->whereNull('tipo_usuario')
                                ->orWhereRaw("TRIM(tipo_usuario) = ''");
                        });
                });
            }
        })->get();

        $snapshots = [];
        foreach ($usuariosDelTipo as $u) {
            $u->update([
                'tipo_usuario_id' => $u->tipo_usuario_id ?: $tipo->id,
                'tipo_usuario' => $u->tipo_usuario ?: $tipo->nombre,
                'permisos' => $nuevosPermisos,
            ]);
            $snapshots[] = $u->syncPermissionSnapshot();
        }

        return response()->json([
            'success' => true,
            'message' => 'Permisos del tipo "'.$tipo->nombre.'" guardados y aplicados a '.$usuariosDelTipo->count().' usuario(s) en tiempo real.',
            'total_asignados' => count($nuevosPermisos),
            'usuarios_afectados' => $usuariosDelTipo->count(),
            'snapshots' => $snapshots,
        ]);
    }

    /**
     * Guarda asíncronamente los permisos de acceso de un usuario.
     */
    public function updatePermisos(Request $request, User $usuario): JsonResponse
    {
        $validKeys = PermissionCatalog::allKeys();

        $validated = $request->validate([
            'permisos' => 'nullable|array',
            'permisos.*' => ['string', Rule::in($validKeys)],
        ]);

        $nuevosPermisos = array_values(array_unique($validated['permisos'] ?? []));

        $usuario->update([
            'permisos' => $nuevosPermisos,
        ]);

        $snapshot = $usuario->syncPermissionSnapshot();

        return response()->json([
            'success' => true,
            'message' => 'Permisos de acceso actualizados correctamente para '.$usuario->nombre_completo.'.',
            'total_asignados' => count($nuevosPermisos),
            'snapshot' => $snapshot,
        ]);
    }

    /**
     * Endpoint ultraligero (sin consultas a BD remota) para sincronizar permisos en tiempo real
     * en los navegadores de los usuarios autenticados.
     */
    public function syncCheck(Request $request): JsonResponse
    {
        $uid = (int) $request->query('uid', 0);
        $sig = (string) $request->query('sig', '');

        if ($uid <= 0 || $sig === '') {
            return response()->json(['ok' => false], 401);
        }

        $expected = hash_hmac('sha256', (string) $uid, (string) config('app.key'));
        if (! hash_equals($expected, $sig)) {
            return response()->json(['ok' => false], 403);
        }

        $snapshot = User::readPermissionSnapshot($uid);
        if (! $snapshot) {
            $u = User::find($uid);
            if ($u) {
                $snapshot = $u->syncPermissionSnapshot();
            }
        }

        return response()->json([
            'ok' => true,
            'snapshot' => $snapshot,
        ]);
    }

    /**
     * Mini-CRUD: Crear un nuevo Tipo de Usuario desde el modal de usuarios.
     */
    public function storeTipo(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:80|unique:tipos_usuario,nombre',
            'descripcion' => 'nullable|string|max:255',
        ], [
            'nombre.required' => 'El nombre del tipo de usuario es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de usuario con ese nombre.',
        ]);

        $tipo = TipoUsuario::create([
            'nombre' => mb_strtoupper(trim($validated['nombre'])),
            'descripcion' => ! empty($validated['descripcion']) ? trim($validated['descripcion']) : null,
            'es_defecto' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Tipo de usuario creado correctamente.',
            'data' => $tipo,
        ]);
    }

    /**
     * Mini-CRUD: Actualizar un Tipo de Usuario personalizado.
     */
    public function updateTipo(Request $request, TipoUsuario $tipo): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80', Rule::unique('tipos_usuario', 'nombre')->ignore($tipo->id)],
            'descripcion' => 'nullable|string|max:255',
        ], [
            'nombre.required' => 'El nombre del tipo de usuario es obligatorio.',
            'nombre.unique' => 'Ya existe un tipo de usuario con ese nombre.',
        ]);

        $nuevoNombre = mb_strtoupper(trim($validated['nombre']));

        $tipo->update([
            'nombre' => $nuevoNombre,
            'descripcion' => ! empty($validated['descripcion']) ? trim($validated['descripcion']) : null,
        ]);

        User::where('tipo_usuario_id', $tipo->id)->update(['tipo_usuario' => $nuevoNombre]);

        return response()->json([
            'success' => true,
            'message' => 'Tipo de usuario actualizado correctamente.',
            'data' => $tipo,
        ]);
    }

    /**
     * Mini-CRUD: Eliminar un Tipo de Usuario personalizado.
     */
    public function destroyTipo(TipoUsuario $tipo): JsonResponse
    {
        if (mb_strtoupper(trim($tipo->nombre)) === 'ADMINISTRADOR') {
            return response()->json([
                'success' => false,
                'message' => 'El rol ADMINISTRADOR es principal del sistema y no puede eliminarse.',
            ], 422);
        }

        // Desvincular usuarios que tuvieran este tipo asignado para permitir eliminarlo sin error de clave foránea
        User::where('tipo_usuario_id', $tipo->id)->update([
            'tipo_usuario_id' => null,
        ]);

        $tipo->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tipo de usuario eliminado correctamente.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function mensajesValidacion(): array
    {
        return [
            'name.required' => 'El nombre es obligatorio.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'dni.required' => 'El DNI es obligatorio.',
            'dni.digits' => 'El DNI debe contener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Ya existe un usuario registrado con este DNI.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.before_or_equal' => 'El usuario debe ser mayor de edad (mínimo 18 años).',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingrese un correo electrónico válido.',
            'email.unique' => 'Ya existe un usuario registrado con este correo electrónico.',
            'tipo_usuario_id.required' => 'Debe seleccionar el tipo de usuario.',
            'tipo_usuario_id.exists' => 'El tipo de usuario seleccionado no es válido.',
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.min' => 'La dirección debe tener al menos 5 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
        ];
    }
}

