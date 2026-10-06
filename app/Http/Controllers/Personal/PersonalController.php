<?php

namespace App\Http\Controllers\Personal;

use App\Http\Controllers\Controller;
use App\Models\Personal;
use App\Models\TipoPersonal;
use App\Services\SupabaseStorageService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;

class PersonalController extends Controller
{
    public function __construct(
        protected SupabaseStorageService $storage
    ) {}

    public function index(Request $request): View
    {
        $tipos = TipoPersonal::orderBy('nombre')->get();

        $query = Personal::with('tipoPersonal');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('tipo_id')) {
            $query->where('tipo_personal_id', $request->tipo_id);
        }

        if ($request->filled('buscar')) {
            $like = '%'.mb_strtolower(trim($request->buscar)).'%';
            $query->where(function ($q) use ($like): void {
                $q->where('dni', 'like', $like)
                    ->orWhereRaw('LOWER(nombres) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(apellidos) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$like]);
            });
        }

        $personales = $query->orderBy('apellidos')->orderBy('nombres')->paginate(12)->withQueryString();

        return view('personal.index', compact('tipos', 'personales'));
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = Personal::with(['tipoPersonal'])->select('personals.*');

        if ($request->filled('estado') && $request->estado !== 'Todos') {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('tipo_id')) {
            $query->where('tipo_personal_id', $request->tipo_id);
        }

        return DataTables::of($query)
            ->addColumn('foto_html', function (Personal $p) {
                $fotoUrl = e($p->foto_url);
                $defaultUrl = e('https://ui-avatars.com/api/?name='.urlencode($p->nombre_completo ?: 'Usuario').'&background=2d3b23&color=ffffff&size=200');

                return '<img src="'.$fotoUrl.'" alt="'.e($p->nombre_completo).'" style="width: 36px; height: 36px; object-fit: cover; border-radius: 50%; border: 1px solid #d5e0cd; background: #f8fafc;" onerror="this.onerror=null;this.src=\''.$defaultUrl.'\';">';
            })
            ->editColumn('dni', function (Personal $p) {
                return '<span style="font-family: monospace; font-weight: 700; color: #1e293b;">' . e($p->dni) . '</span>';
            })
            ->addColumn('nombre_completo', function (Personal $p) {
                return '<strong>' . e($p->nombres) . '</strong>';
            })
            ->editColumn('apellidos', function (Personal $p) {
                return e($p->apellidos);
            })
            ->editColumn('email', function (Personal $p) {
                return e($p->email);
            })
            ->addColumn('tipo_nombre', function (Personal $p) {
                $nombre = $p->tipoPersonal ? $p->tipoPersonal->nombre : 'N/A';
                return '<span style="background: #e0f2fe; color: #0369a1; padding: 2px 8px; border-radius: 4px; font-weight: 600; font-size: 0.75rem;">' . e($nombre) . '</span>';
            })
            ->editColumn('estado_badge', function (Personal $p) {
                $isActivo = $p->estado === 'Activo';
                $style = $isActivo
                    ? 'background: #dcfce7; color: #166534; border: 1px solid #86efac;'
                    : 'background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5;';
                return '<span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ' . $style . '">' . e($p->estado) . '</span>';
            })
            ->editColumn('created_at', function (Personal $p) {
                return $p->created_at ? $p->created_at->format('d/m/Y H:i') : '-';
            })
            ->addColumn('acciones', function (Personal $p) {
                $personalJson = htmlspecialchars(json_encode($p->load('tipoPersonal')), ENT_QUOTES, 'UTF-8');
                $editBtn = '<button type="button" class="btn-action-edit btn-edit-personal" data-personal="'.$personalJson.'"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>';
                $deleteBtn = '<button type="button" class="btn-action-delete btn-delete-personal" data-id="'.$p->id.'" data-nombre="'.e($p->nombre_completo).'"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>';

                return '<div style="display: flex; gap: 0.4rem; justify-content: center;">'.$editBtn.$deleteBtn.'</div>';
            })
            ->rawColumns(['foto_html', 'dni', 'nombre_completo', 'tipo_nombre', 'estado_badge', 'acciones'])
            ->make(true);
    }

    public function store(Request $request): JsonResponse
    {
        $maxFechaNacimiento = Carbon::now()->subYears(18)->format('Y-m-d');

        $validated = $request->validate([
            'dni' => 'required|digits:8|unique:personals,dni',
            'tipo_personal_id' => 'required|exists:tipos_personal,id',
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'fecha_nacimiento' => 'required|date|before_or_equal:' . $maxFechaNacimiento,
            'telefono' => 'nullable|string|max:20',
            'email' => 'required|email|max:150|unique:personals,email',
            'estado' => 'required|in:Activo,Inactivo',
            'password' => 'required|string|min:6',
            'direccion' => 'required|string|min:10|max:500',
            'licencia' => ['nullable', 'string', 'regex:/^[A-Za-z][0-9]{8}$/'],
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'dni.required' => 'El DNI es obligatorio.',
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Ya existe un colaborador registrado con este DNI.',
            'tipo_personal_id.required' => 'Debe seleccionar un tipo de personal.',
            'nombres.required' => 'El nombre es obligatorio.',
            'apellidos.required' => 'Los apellidos son obligatorios.',
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.before_or_equal' => 'El colaborador debe ser mayor de edad (al menos 18 años).',
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingrese una dirección de correo electrónico válida.',
            'email.unique' => 'Ya existe un colaborador registrado con este correo.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'direccion.required' => 'La dirección es obligatoria.',
            'direccion.min' => 'La dirección debe tener al menos 10 caracteres.',
            'licencia.regex' => 'El formato de licencia deber ser 1 letra seguida de 8 números (Ej. Q12345678).',
        ]);

        

        $personal = Personal::create([
            'dni' => $validated['dni'],
            'tipo_personal_id' => $validated['tipo_personal_id'],
            'nombres' => trim($validated['nombres']),
            'apellidos' => trim($validated['apellidos']),
            'fecha_nacimiento' => $validated['fecha_nacimiento'],
            'telefono' => $validated['telefono'] ? trim($validated['telefono']) : null,
            'email' => strtolower(trim($validated['email'])),
            'estado' => $validated['estado'],
            'password' => Hash::make($validated['password']),
            'direccion' => trim($validated['direccion']),
            'licencia' => isset($validated['licencia']) && $validated['licencia'] ? strtoupper(trim($validated['licencia'])) : null,
            'foto' => null,
        ]);


        if ($request->hasFile('foto')) {
            $fotoPath = $this->storage->upload(
                $request->file('foto'),
                'personal',
                'personal',
                'personal_'.$personal->id
            );
            $personal->update(['foto' => $fotoPath]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Colaborador registrado correctamente.',
            'data' => $personal->load('tipoPersonal'),
        ]);

    }

    public function show(Personal $personal): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $personal->load(['tipoPersonal', 'contratoActivo', 'contratos']),
        ]);
    }


    public function update(Request $request, Personal $personal): JsonResponse
    {
        $maxFechaNacimiento = Carbon::now()->subYears(18)->format('Y-m-d');

        $validated = $request->validate([
            'dni' => 'required|digits:8|unique:personals,dni,'.$personal->id,
            'tipo_personal_id' => 'required|exists:tipos_personal,id',
            'nombres' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'fecha_nacimiento' => 'required|date|before_or_equal:'.$maxFechaNacimiento,
            'telefono' => 'nullable|string|max:20',
            'email' => 'required|email|max:150|unique:personals,email,'.$personal->id,
            'estado' => 'required|in:Activo,Inactivo',
            'password' => 'nullable|string|min:6',
            'direccion' => 'required|string|min:10|max:500',
            'licencia' => ['nullable', 'string', 'regex:/^[A-Za-z][0-9]{8}$/'],
            'foto' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'dni.required' => 'El DNI es obligatorio.',
            'dni.digits' => 'El DNI debe tener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Ya existe un colaborador registrado con este DNI.',
            'fecha_nacimiento.before_or_equal' => 'El colaborador debe ser mayor de edad (al menos 18 años).',
            'email.unique' => 'Ya existe un colaborador registrado con este correo.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'direccion.min' => 'La dirección debe tener al menos 10 caracteres.',
            'licencia.regex' => 'El formato de licencia deber ser 1 letra seguida de 8 números (Ej. Q12345678).',
        ]);

        if ($request->hasFile('foto')) {
            $personal->foto = $this->storage->upload(
                $request->file('foto'),
                'personal',
                'personal',
                'personal_'.$personal->id
            );
        }

        $personal->dni = $validated['dni'];
        $personal->tipo_personal_id = $validated['tipo_personal_id'];
        $personal->nombres = trim($validated['nombres']);
        $personal->apellidos = trim($validated['apellidos']);
        $personal->fecha_nacimiento = $validated['fecha_nacimiento'];
        $personal->telefono = $validated['telefono'] ? trim($validated['telefono']) : null;
        $personal->email = strtolower(trim($validated['email']));
        $personal->estado = $validated['estado'];
        $personal->direccion = trim($validated['direccion']);
        $personal->licencia = isset($validated['licencia']) && $validated['licencia'] ? strtoupper(trim($validated['licencia'])) : null;

        if (!empty($validated['password'])) {
            $personal->password = Hash::make($validated['password']);
        }

        $personal->save();

        return response()->json([
            'success' => true,
            'message' => 'Colaborador actualizado correctamente.',
            'data' => $personal->load('tipoPersonal'),
        ]);
    }

    public function destroy(Personal $personal): JsonResponse
    {
        if ($personal->foto) {
            $this->storage->delete($personal->foto);
        }

        $personal->delete();

        return response()->json([
            'success' => true,
            'message' => 'Colaborador eliminado correctamente.',
        ]);
    }

}

