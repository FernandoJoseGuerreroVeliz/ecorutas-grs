<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'apellidos',
        'dni',
        'fecha_nacimiento',
        'email',
        'telefono',
        'licencia',
        'tipo_usuario_id',
        'tipo_usuario',
        'direccion',
        'estado',
        'password',
        'profile_photo_path',
        'permisos',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
        'foto_url',
        'nombre_completo',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'fecha_nacimiento' => 'date:Y-m-d',
            'password' => 'hashed',
            'permisos' => 'array',
        ];
    }

    public function tipoUsuarioRel(): BelongsTo
    {
        return $this->belongsTo(TipoUsuario::class, 'tipo_usuario_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim(($this->name ?? '').' '.($this->apellidos ?? ''));
    }

    public function getFotoUrlAttribute(): string
    {
        $version = $this->updated_at ? $this->updated_at->timestamp : time();

        if ($this->profile_photo_path) {
            if (str_starts_with($this->profile_photo_path, 'http://') || str_starts_with($this->profile_photo_path, 'https://')) {
                return "{$this->profile_photo_path}?v={$version}";
            }
            if (file_exists(public_path('storage/'.$this->profile_photo_path))) {
                return asset('storage/'.$this->profile_photo_path)."?v={$version}";
            }

            return "{$this->profile_photo_path}?v={$version}";
        }

        $name = urlencode($this->nombre_completo ?: 'Usuario');

        return "https://ui-avatars.com/api/?name={$name}&background=2d3b23&color=ffffff&size=200";
    }

    /**
     * Verifica si el usuario cuenta con un permiso específico.
     * Si `permisos` es null y es un usuario Administrador (o cuenta inicial sin configurar),
     * se le otorgan todos los permisos por defecto hasta que se le personalicen en la vista de Permisos.
     */
    public function hasPermission(string $permission): bool
    {
        if (is_array($this->permisos)) {
            if (in_array('*', $this->permisos, true) || in_array($permission, $this->permisos, true)) {
                return true;
            }

            // Compatibilidad retroactiva para cuentas guardadas antes de separar `{submodulo}.menu`
            if (str_ends_with($permission, '.menu')) {
                $hasAnyMenuKey = false;
                foreach ($this->permisos as $k) {
                    if (is_string($k) && str_ends_with($k, '.menu')) {
                        $hasAnyMenuKey = true;
                        break;
                    }
                }
                if (! $hasAnyMenuKey) {
                    $prefix = substr($permission, 0, -5);

                    return in_array("{$prefix}.view", $this->permisos, true);
                }
            }

            return false;
        }

        $tipo = mb_strtoupper(trim((string) ($this->tipo_usuario ?? 'ADMINISTRADOR')));

        return $tipo === '' || $tipo === 'ADMINISTRADOR';
    }

    /**
     * Verifica si el usuario posee al menos uno de los permisos indicados.
     *
     * @param  array<int, string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        if (empty($permissions)) {
            return true;
        }

        foreach ($permissions as $perm) {
            if ($this->hasPermission($perm)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retorna las banderas de permisos para ocultar/mostrar elementos de interfaz
     * automáticamente en la ruta actual sin necesidad de editar cada vista HTML.
     *
     * @return array<string, mixed>
     */
    public function uiFlagsForRoute(?string $routeName): array
    {
        $prefixes = PermissionCatalog::prefixesForRoute($routeName);

        if (empty($prefixes)) {
            return [
                'view' => true,
                'create' => true,
                'edit' => true,
                'delete' => true,
                'detail' => true,
                'manage' => $this->hasPermission('users.manage'),
                'manage_images' => $this->hasPermission('vehicles.manage-images'),
                'map_view' => $this->hasPermission('zones.map-view'),
                'daily_clock' => $this->hasPermission('attendances.daily-clock'),
                'catalogs' => [],
            ];
        }

        $canView = false;
        $canCreate = false;
        $canEdit = false;
        $canDelete = false;
        $canDetail = false;

        foreach ($prefixes as $prefix) {
            if ($prefix === 'dashboard') {
                $canView = $canView || $this->hasAnyPermission(['dashboard.menu', 'dashboard.view']);
                $canDetail = $canDetail || $this->hasPermission('dashboard.view');
                $canCreate = $canCreate || $this->hasAnyPermission(['scheduling-changes.create', 'scheduling.edit']);
                $canEdit = $canEdit || $this->hasAnyPermission(['scheduling-changes.create', 'scheduling.edit']);
            } else {
                $canView = $canView || $this->hasPermission("{$prefix}.menu");
                $canDetail = $canDetail || ($this->hasPermission("{$prefix}.menu") && $this->hasPermission("{$prefix}.view"));
                $canCreate = $canCreate || ($this->hasPermission("{$prefix}.menu") && $this->hasPermission("{$prefix}.create"));
                $canEdit = $canEdit || ($this->hasPermission("{$prefix}.menu") && $this->hasPermission("{$prefix}.edit"));
                $canDelete = $canDelete || ($this->hasPermission("{$prefix}.menu") && $this->hasPermission("{$prefix}.delete"));
            }
        }

        return [
            'view' => $canView,
            'create' => $canCreate,
            'edit' => $canEdit,
            'delete' => $canDelete,
            'detail' => $canDetail,
            'manage' => $this->hasPermission('users.manage'),
            'manage_images' => $this->hasPermission('vehicles.manage-images'),
            'map_view' => $this->hasPermission('zones.map-view'),
            'daily_clock' => $this->hasPermission('attendances.daily-clock'),
            'catalogs' => [
                'marcas' => [
                    'view' => $this->hasPermission('brands.menu') && $this->hasPermission('brands.view'),
                    'create' => $this->hasPermission('brands.menu') && $this->hasPermission('brands.create'),
                    'edit' => $this->hasPermission('brands.menu') && $this->hasPermission('brands.edit'),
                    'delete' => $this->hasPermission('brands.menu') && $this->hasPermission('brands.delete'),
                ],
                'modelos' => [
                    'view' => $this->hasPermission('brandmodels.menu') && $this->hasPermission('brandmodels.view'),
                    'create' => $this->hasPermission('brandmodels.menu') && $this->hasPermission('brandmodels.create'),
                    'edit' => $this->hasPermission('brandmodels.menu') && $this->hasPermission('brandmodels.edit'),
                    'delete' => $this->hasPermission('brandmodels.menu') && $this->hasPermission('brandmodels.delete'),
                ],
                'colores' => [
                    'view' => $this->hasPermission('colors.menu') && $this->hasPermission('colors.view'),
                    'create' => $this->hasPermission('colors.menu') && $this->hasPermission('colors.create'),
                    'edit' => $this->hasPermission('colors.menu') && $this->hasPermission('colors.edit'),
                    'delete' => $this->hasPermission('colors.menu') && $this->hasPermission('colors.delete'),
                ],
                'tipos' => [
                    'view' => $this->hasPermission('vehicletypes.menu') && $this->hasPermission('vehicletypes.view'),
                    'create' => $this->hasPermission('vehicletypes.menu') && $this->hasPermission('vehicletypes.create'),
                    'edit' => $this->hasPermission('vehicletypes.menu') && $this->hasPermission('vehicletypes.edit'),
                    'delete' => $this->hasPermission('vehicletypes.menu') && $this->hasPermission('vehicletypes.delete'),
                ],
            ],
        ];
    }

    /**
     * Retorna el nombre de la primera ruta accesible para el usuario cuando no tiene acceso al dashboard.
     */
    public function firstAccessibleRouteName(): string
    {
        $map = [
            'dashboard.view' => 'dashboard',
            'vehicles.view' => 'vehiculos.index',
            'brands.view' => 'vehiculos.catalogos',
            'brandmodels.view' => 'vehiculos.catalogos',
            'colors.view' => 'vehiculos.catalogos',
            'vehicletypes.view' => 'vehiculos.catalogos',
            'employeetypes.view' => 'personal.tipos.index',
            'employees.view' => 'personal.index',
            'contracts.view' => 'personal.contratos.index',
            'attendances.view' => 'personal.asistencias',
            'vacations.view' => 'personal.vacaciones.index',
            'zones.view' => 'zonas.index',
            'shifts.view' => 'programacion.turnos',
            'scheduling.view' => 'programacion.index',
            'holidays.view' => 'programacion.feriados.index',
            'employeegroups.view' => 'programacion.grupos.index',
            'reasons.view' => 'motivos.index',
            'scheduling-changes.view' => 'cambios.index',
            'users.view' => 'usuarios.index',
            'attendances.daily-clock' => 'personal.asistencias.marcacion.vista',
        ];

        foreach ($map as $perm => $routeName) {
            if ($perm === 'attendances.daily-clock') {
                if ($this->hasPermission('attendances.daily-clock')) {
                    return $routeName;
                }

                continue;
            }
            $prefix = explode('.', $perm)[0];
            if (in_array($prefix, ['brands', 'brandmodels', 'colors', 'vehicletypes'], true)) {
                if ($this->hasPermission("{$prefix}.menu") && $this->hasPermission($perm)) {
                    return $routeName;
                }
            } elseif ($this->hasPermission("{$prefix}.menu")) {
                return $routeName;
            }
        }

        return 'profile.show';
    }

    /**
     * Guarda en disco local (sin consultas a BD) el estado actual de permisos del usuario
     * para sincronización en tiempo real en los clientes conectados.
     *
     * @return array<string, mixed>
     */
    public function syncPermissionSnapshot(): array
    {
        $dir = storage_path('app/perms_sync');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $tipo = mb_strtoupper(trim((string) ($this->tipo_usuario ?? 'ADMINISTRADOR')));
        $isFullAdmin = ! is_array($this->permisos) && ($tipo === '' || $tipo === 'ADMINISTRADOR');

        $firstRoute = $this->firstAccessibleRouteName();
        $firstUrl = \Illuminate\Support\Facades\Route::has($firstRoute)
            ? route($firstRoute)
            : url('/dashboard');

        $payload = [
            'user_id' => (int) $this->id,
            'estado' => $this->estado ?? 'Activo',
            'is_full_admin' => $isFullAdmin,
            'permisos' => is_array($this->permisos) ? array_values($this->permisos) : ['*'],
            'first_accessible_url' => $firstUrl,
            'updated_at_ms' => (int) round(microtime(true) * 1000),
        ];

        @file_put_contents(
            "{$dir}/user_{$this->id}.json",
            json_encode($payload, JSON_UNESCAPED_UNICODE)
        );

        return $payload;
    }

    /**
     * Lee el snapshot local de permisos de un usuario sin golpear la base de datos remota.
     *
     * @return array<string, mixed>|null
     */
    public static function readPermissionSnapshot(int $userId): ?array
    {
        $file = storage_path("app/perms_sync/user_{$userId}.json");
        if (! is_file($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if (! $raw) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }
}
