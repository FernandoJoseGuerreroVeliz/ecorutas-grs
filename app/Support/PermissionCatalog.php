<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class PermissionCatalog
{
    /**
     * Retorna la estructura completa de módulos, submódulos y permisos del sistema,
     * incluyendo auto-detección dinámica si se registran nuevos módulos en las rutas.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function modules(): array
    {
        $modules = [
            [
                'key' => 'mod_usuarios',
                'column' => 'left',
                'title' => 'Gestión de Usuarios',
                'icon' => 'fa-solid fa-users-gear',
                'groups' => [
                    [
                        'key' => 'users',
                        'title' => 'Usuarios',
                        'icon' => 'fa-solid fa-user-shield',
                        'permissions' => [
                            ['key' => 'users.view', 'label' => 'Ver Usuarios', 'type' => 'view'],
                            ['key' => 'users.create', 'label' => 'Crear Usuarios', 'type' => 'create'],
                            ['key' => 'users.edit', 'label' => 'Editar Usuarios', 'type' => 'edit'],
                            ['key' => 'users.delete', 'label' => 'Eliminar Usuarios', 'type' => 'delete'],
                            ['key' => 'users.manage', 'label' => 'Gestionar Permisos de Usuarios', 'type' => 'special', 'icon' => 'fa-solid fa-gear'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'mod_personal',
                'column' => 'left',
                'title' => 'Gestión de Personal',
                'icon' => 'fa-solid fa-users',
                'groups' => [
                    [
                        'key' => 'employeetypes',
                        'title' => 'Tipos de Personal',
                        'icon' => 'fa-solid fa-user-tag',
                        'permissions' => [
                            ['key' => 'employeetypes.view', 'label' => 'Ver Tipos de Personal', 'type' => 'view'],
                            ['key' => 'employeetypes.create', 'label' => 'Crear Tipos de Personal', 'type' => 'create'],
                            ['key' => 'employeetypes.edit', 'label' => 'Editar Tipos de Personal', 'type' => 'edit'],
                            ['key' => 'employeetypes.delete', 'label' => 'Eliminar Tipos de Personal', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'employees',
                        'title' => 'Personal',
                        'icon' => 'fa-solid fa-user-group',
                        'permissions' => [
                            ['key' => 'employees.view', 'label' => 'Ver Personal', 'type' => 'view'],
                            ['key' => 'employees.create', 'label' => 'Crear Personal', 'type' => 'create'],
                            ['key' => 'employees.edit', 'label' => 'Editar Personal', 'type' => 'edit'],
                            ['key' => 'employees.delete', 'label' => 'Eliminar Personal', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'contracts',
                        'title' => 'Contratos',
                        'icon' => 'fa-solid fa-file-contract',
                        'permissions' => [
                            ['key' => 'contracts.view', 'label' => 'Ver Contratos', 'type' => 'view'],
                            ['key' => 'contracts.create', 'label' => 'Crear Contratos', 'type' => 'create'],
                            ['key' => 'contracts.edit', 'label' => 'Editar Contratos', 'type' => 'edit'],
                            ['key' => 'contracts.delete', 'label' => 'Eliminar Contratos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'attendances',
                        'title' => 'Asistencia',
                        'icon' => 'fa-solid fa-clipboard-check',
                        'permissions' => [
                            ['key' => 'attendances.view', 'label' => 'Ver Asistencia', 'type' => 'view'],
                            ['key' => 'attendances.create', 'label' => 'Registrar Asistencia', 'type' => 'create'],
                            ['key' => 'attendances.edit', 'label' => 'Editar Asistencia', 'type' => 'edit'],
                            ['key' => 'attendances.delete', 'label' => 'Eliminar Asistencia', 'type' => 'delete'],
                            ['key' => 'attendances.daily-clock', 'label' => 'Marcación Diaria (DNI + Clave)', 'type' => 'special', 'icon' => 'fa-solid fa-clock'],
                        ],
                    ],
                    [
                        'key' => 'vacations',
                        'title' => 'Vacaciones',
                        'icon' => 'fa-solid fa-umbrella-beach',
                        'permissions' => [
                            ['key' => 'vacations.view', 'label' => 'Ver Vacaciones', 'type' => 'view'],
                            ['key' => 'vacations.create', 'label' => 'Crear Vacaciones', 'type' => 'create'],
                            ['key' => 'vacations.edit', 'label' => 'Editar Vacaciones', 'type' => 'edit'],
                            ['key' => 'vacations.delete', 'label' => 'Eliminar Vacaciones', 'type' => 'delete'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'mod_cambios',
                'column' => 'left',
                'title' => 'Gestión de Cambios',
                'icon' => 'fa-solid fa-arrows-rotate',
                'groups' => [
                    [
                        'key' => 'reasons',
                        'title' => 'Motivos',
                        'icon' => 'fa-solid fa-list-check',
                        'permissions' => [
                            ['key' => 'reasons.view', 'label' => 'Ver Motivos', 'type' => 'view'],
                            ['key' => 'reasons.create', 'label' => 'Crear Motivos', 'type' => 'create'],
                            ['key' => 'reasons.edit', 'label' => 'Editar Motivos', 'type' => 'edit'],
                            ['key' => 'reasons.delete', 'label' => 'Eliminar Motivos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'scheduling-changes',
                        'title' => 'Cambios de Programación',
                        'icon' => 'fa-solid fa-right-left',
                        'permissions' => [
                            ['key' => 'scheduling-changes.view', 'label' => 'Ver Cambios', 'type' => 'view'],
                            ['key' => 'scheduling-changes.create', 'label' => 'Crear Cambios', 'type' => 'create'],
                            ['key' => 'scheduling-changes.edit', 'label' => 'Editar Cambios', 'type' => 'edit'],
                            ['key' => 'scheduling-changes.delete', 'label' => 'Eliminar Cambios', 'type' => 'delete'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'mod_vehiculos',
                'column' => 'right',
                'title' => 'Gestión de Vehículos',
                'icon' => 'fa-solid fa-truck-front',
                'groups' => [
                    [
                        'key' => 'colors',
                        'title' => 'Colores',
                        'icon' => 'fa-solid fa-palette',
                        'permissions' => [
                            ['key' => 'colors.view', 'label' => 'Ver Colores', 'type' => 'view'],
                            ['key' => 'colors.create', 'label' => 'Crear Colores', 'type' => 'create'],
                            ['key' => 'colors.edit', 'label' => 'Editar Colores', 'type' => 'edit'],
                            ['key' => 'colors.delete', 'label' => 'Eliminar Colores', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'brands',
                        'title' => 'Marcas',
                        'icon' => 'fa-solid fa-tags',
                        'permissions' => [
                            ['key' => 'brands.view', 'label' => 'Ver Marcas', 'type' => 'view'],
                            ['key' => 'brands.create', 'label' => 'Crear Marcas', 'type' => 'create'],
                            ['key' => 'brands.edit', 'label' => 'Editar Marcas', 'type' => 'edit'],
                            ['key' => 'brands.delete', 'label' => 'Eliminar Marcas', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'brandmodels',
                        'title' => 'Modelos',
                        'icon' => 'fa-solid fa-car-side',
                        'permissions' => [
                            ['key' => 'brandmodels.view', 'label' => 'Ver Modelos', 'type' => 'view'],
                            ['key' => 'brandmodels.create', 'label' => 'Crear Modelos', 'type' => 'create'],
                            ['key' => 'brandmodels.edit', 'label' => 'Editar Modelos', 'type' => 'edit'],
                            ['key' => 'brandmodels.delete', 'label' => 'Eliminar Modelos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'vehicletypes',
                        'title' => 'Tipos de Vehículos',
                        'icon' => 'fa-solid fa-truck-pickup',
                        'permissions' => [
                            ['key' => 'vehicletypes.view', 'label' => 'Ver Tipos de Vehículos', 'type' => 'view'],
                            ['key' => 'vehicletypes.create', 'label' => 'Crear Tipos de Vehículos', 'type' => 'create'],
                            ['key' => 'vehicletypes.edit', 'label' => 'Editar Tipos de Vehículos', 'type' => 'edit'],
                            ['key' => 'vehicletypes.delete', 'label' => 'Eliminar Tipos de Vehículos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'vehicles',
                        'title' => 'Vehículos',
                        'icon' => 'fa-solid fa-truck',
                        'permissions' => [
                            ['key' => 'vehicles.view', 'label' => 'Ver Vehículos', 'type' => 'view'],
                            ['key' => 'vehicles.create', 'label' => 'Crear Vehículos', 'type' => 'create'],
                            ['key' => 'vehicles.edit', 'label' => 'Editar Vehículos', 'type' => 'edit'],
                            ['key' => 'vehicles.delete', 'label' => 'Eliminar Vehículos', 'type' => 'delete'],
                            ['key' => 'vehicles.manage-images', 'label' => 'Gestionar Imágenes de Vehículos', 'type' => 'special', 'icon' => 'fa-solid fa-images'],
                        ],
                    ],
                    [
                        'key' => 'maintenances',
                        'title' => 'Mantenimientos',
                        'icon' => 'fa-solid fa-screwdriver-wrench',
                        'permissions' => [
                            ['key' => 'maintenances.view', 'label' => 'Ver Mantenimientos', 'type' => 'view'],
                            ['key' => 'maintenances.create', 'label' => 'Crear Mantenimientos', 'type' => 'create'],
                            ['key' => 'maintenances.edit', 'label' => 'Editar Mantenimientos', 'type' => 'edit'],
                            ['key' => 'maintenances.delete', 'label' => 'Eliminar Mantenimientos', 'type' => 'delete'],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'mod_programacion',
                'column' => 'right',
                'title' => 'Gestión de Programación',
                'icon' => 'fa-solid fa-calendar-check',
                'groups' => [
                    [
                        'key' => 'shifts',
                        'title' => 'Turnos',
                        'icon' => 'fa-solid fa-clock',
                        'permissions' => [
                            ['key' => 'shifts.view', 'label' => 'Ver Turnos', 'type' => 'view'],
                            ['key' => 'shifts.create', 'label' => 'Crear Turnos', 'type' => 'create'],
                            ['key' => 'shifts.edit', 'label' => 'Editar Turnos', 'type' => 'edit'],
                            ['key' => 'shifts.delete', 'label' => 'Eliminar Turnos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'zones',
                        'title' => 'Zonas',
                        'icon' => 'fa-solid fa-map-location-dot',
                        'permissions' => [
                            ['key' => 'zones.view', 'label' => 'Ver Zonas', 'type' => 'view'],
                            ['key' => 'zones.create', 'label' => 'Crear Zonas', 'type' => 'create'],
                            ['key' => 'zones.edit', 'label' => 'Editar Zonas', 'type' => 'edit'],
                            ['key' => 'zones.delete', 'label' => 'Eliminar Zonas', 'type' => 'delete'],
                            ['key' => 'zones.map-view', 'label' => 'Ver Mapa de Zonas', 'type' => 'special', 'icon' => 'fa-solid fa-map'],
                        ],
                    ],
                    [
                        'key' => 'ubigeo',
                        'title' => 'Ubigeo',
                        'icon' => 'fa-solid fa-earth-americas',
                        'permissions' => [
                            ['key' => 'ubigeo.view', 'label' => 'Ver Ubigeo', 'type' => 'view'],
                            ['key' => 'ubigeo.create', 'label' => 'Crear Ubigeo', 'type' => 'create'],
                            ['key' => 'ubigeo.edit', 'label' => 'Editar Ubigeo', 'type' => 'edit'],
                            ['key' => 'ubigeo.delete', 'label' => 'Eliminar Ubigeo', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'holidays',
                        'title' => 'Feriados',
                        'icon' => 'fa-solid fa-calendar-day',
                        'permissions' => [
                            ['key' => 'holidays.view', 'label' => 'Ver Feriados', 'type' => 'view'],
                            ['key' => 'holidays.create', 'label' => 'Crear Feriados', 'type' => 'create'],
                            ['key' => 'holidays.edit', 'label' => 'Editar Feriados', 'type' => 'edit'],
                            ['key' => 'holidays.delete', 'label' => 'Eliminar Feriados', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'employeegroups',
                        'title' => 'Grupos de Personal',
                        'icon' => 'fa-solid fa-people-group',
                        'permissions' => [
                            ['key' => 'employeegroups.view', 'label' => 'Ver Grupos de Personal', 'type' => 'view'],
                            ['key' => 'employeegroups.create', 'label' => 'Crear Grupos', 'type' => 'create'],
                            ['key' => 'employeegroups.edit', 'label' => 'Editar Grupos', 'type' => 'edit'],
                            ['key' => 'employeegroups.delete', 'label' => 'Eliminar Grupos', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'scheduling',
                        'title' => 'Programación',
                        'icon' => 'fa-solid fa-calendar-days',
                        'permissions' => [
                            ['key' => 'scheduling.view', 'label' => 'Ver Programación', 'type' => 'view'],
                            ['key' => 'scheduling.create', 'label' => 'Crear Programación', 'type' => 'create'],
                            ['key' => 'scheduling.edit', 'label' => 'Editar Programación', 'type' => 'edit'],
                            ['key' => 'scheduling.delete', 'label' => 'Eliminar Programación', 'type' => 'delete'],
                        ],
                    ],
                    [
                        'key' => 'dashboard',
                        'title' => 'Dashboard',
                        'icon' => 'fa-solid fa-gauge-high',
                        'permissions' => [
                            ['key' => 'dashboard.view', 'label' => 'Ver Dashboard', 'type' => 'view', 'full_width' => true],
                        ],
                    ],
                ],
            ],
        ];

        // Auto-detección dinámica: si en el futuro se agregan nuevos módulos o prefijos de rutas en routes/modules/*.php,
        // se incorporan automáticamente al listado de permisos sin tener que editar el catálogo manualmente.
        $dynamicGroups = self::discoverDynamicRouteGroups();
        if (! empty($dynamicGroups)) {
            $modules[] = [
                'key' => 'mod_dinamicos',
                'column' => 'left',
                'title' => 'Módulos Adicionales',
                'icon' => 'fa-solid fa-cubes',
                'groups' => $dynamicGroups,
            ];
        }

        return $modules;
    }

    /**
     * Escanea las rutas web protegidas para detectar automáticamente cualquier nuevo módulo agregado al sistema.
     *
     * @return array<int, array<string, mixed>>
     */
    protected static function discoverDynamicRouteGroups(): array
    {
        $ignoredPrefixes = [
            'login', 'logout', 'register', 'password', 'two-factor', 'user-profile-information',
            'user-password', 'profile', 'sanctum', 'livewire', 'ignition', 'storage', 'api',
            'dashboard', 'usuarios', 'vehiculos', 'personal', 'zonas', 'programacion',
            'motivos', 'cambios', 'reportes', 'passkeys', 'current-user', 'other-browser-sessions',
        ];

        $discovered = [];

        try {
            foreach (Route::getRoutes() as $route) {
                $name = $route->getName();
                if (! $name || ! str_contains($name, '.')) {
                    continue;
                }

                $prefix = explode('.', $name)[0];
                if (in_array($prefix, $ignoredPrefixes, true) || isset($discovered[$prefix])) {
                    continue;
                }

                $middlewares = $route->gatherMiddleware();
                if (! in_array('auth', $middlewares, true)) {
                    continue;
                }

                $label = Str::headline($prefix);
                $discovered[$prefix] = [
                    'key' => $prefix,
                    'title' => $label,
                    'icon' => 'fa-solid fa-cube',
                    'permissions' => [
                        ['key' => "{$prefix}.view", 'label' => "Ver {$label}", 'type' => 'view'],
                        ['key' => "{$prefix}.create", 'label' => "Crear {$label}", 'type' => 'create'],
                        ['key' => "{$prefix}.edit", 'label' => "Editar {$label}", 'type' => 'edit'],
                        ['key' => "{$prefix}.delete", 'label' => "Eliminar {$label}", 'type' => 'delete'],
                    ],
                ];
            }
        } catch (\Throwable) {
            // Ignorar si las rutas aún no están inicializadas
        }

        return array_values($discovered);
    }

    /**
     * Retorna una lista plana con todas las claves de permisos válidas del sistema
     * (incluyendo las claves `{submodulo}.menu` para visibilidad de cada submódulo en el menú).
     *
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::modules() as $module) {
            foreach ($module['groups'] as $group) {
                $keys[] = "{$group['key']}.menu";
                foreach ($group['permissions'] as $perm) {
                    $keys[] = $perm['key'];
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Determina el prefijo de permiso (o lista de prefijos) asociado a un nombre de ruta.
     *
     * @return array<int, string>
     */
    public static function prefixesForRoute(?string $routeName): array
    {
        if (! $routeName) {
            return [];
        }

        return match (true) {
            $routeName === 'dashboard' || str_starts_with($routeName, 'dashboard.') => ['dashboard'],
            str_starts_with($routeName, 'usuarios.') => ['users'],
            str_starts_with($routeName, 'vehiculos.marcas.') => ['brands'],
            str_starts_with($routeName, 'vehiculos.modelos.') => ['brandmodels'],
            str_starts_with($routeName, 'vehiculos.colores.') => ['colors'],
            str_starts_with($routeName, 'vehiculos.tipos.') => ['vehicletypes'],
            $routeName === 'vehiculos.catalogos' => ['brands', 'brandmodels', 'colors', 'vehicletypes'],
            str_starts_with($routeName, 'vehiculos.imagenes.') => ['vehicles'],
            str_starts_with($routeName, 'vehiculos.') => ['vehicles'],
            str_starts_with($routeName, 'personal.tipos.') => ['employeetypes'],
            str_starts_with($routeName, 'personal.contratos.') => ['contracts'],
            $routeName === 'personal.asistencias.marcacion.vista' => [],
            str_starts_with($routeName, 'personal.asistencias') => ['attendances'],
            str_starts_with($routeName, 'personal.vacaciones.') => ['vacations'],
            str_starts_with($routeName, 'personal.') => ['employees'],
            str_starts_with($routeName, 'zonas.') => ['zones'],
            str_starts_with($routeName, 'programacion.turnos') => ['shifts'],
            str_starts_with($routeName, 'programacion.feriados.') => ['holidays'],
            str_starts_with($routeName, 'programacion.grupos.') => ['employeegroups'],
            str_starts_with($routeName, 'programacion.') => ['scheduling'],
            str_starts_with($routeName, 'motivos.') => ['reasons'],
            str_starts_with($routeName, 'cambios.') => ['scheduling-changes'],
            default => [],
        };
    }

    /**
     * Retorna los permisos requeridos para una ruta y método HTTP específicos.
     * Si el usuario tiene cualquiera de los permisos devueltos, se permite el acceso.
     *
     * @return array<int, string>
     */
    public static function requiredPermissionsForRequest(?string $routeName, string $method = 'GET'): array
    {
        if (! $routeName) {
            return [];
        }

        // La marcación rápida por DNI + Clave está controlada por el permiso único attendances.daily-clock
        if (in_array($routeName, [
            'personal.asistencias.marcacion.vista',
            'personal.asistencias.marcacion',
            'personal.asistencias.marcacion_rapida',
            'personal.asistencias.registros_dia',
        ], true)) {
            return ['attendances.daily-clock'];
        }

        // Rutas exclusivas de gestión de permisos de usuario o por tipo de usuario
        if (in_array($routeName, [
            'usuarios.permisos',
            'usuarios.permisos.update',
            'usuarios.tipos.permisos',
            'usuarios.tipos.permisos.update',
        ], true)) {
            return ['users.manage'];
        }

        // Rutas exclusivas de imágenes de vehículos
        if (str_starts_with($routeName, 'vehiculos.imagenes.')) {
            return ['vehicles.manage-images', 'vehicles.edit'];
        }

        // Cambio de personal en el dashboard
        if ($routeName === 'dashboard.cambiar-personal') {
            return ['scheduling-changes.create', 'scheduling.edit', 'dashboard.view'];
        }

        // Endpoints POST de solo validación o consulta previa en programación
        if (in_array($routeName, [
            'programacion.validar',
            'programacion.masiva.validar',
            'programacion.dias.validar-cambio',
            'programacion.dias.masiva.validar-cambio',
        ], true)) {
            return ['scheduling.create', 'scheduling.edit', 'scheduling-changes.create'];
        }

        $prefixes = self::prefixesForRoute($routeName);
        if (empty($prefixes)) {
            return [];
        }

        $httpMethod = strtoupper($method);
        $action = match ($httpMethod) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };

        $required = [];
        foreach ($prefixes as $prefix) {
            if ($prefix === 'dashboard') {
                $required[] = 'dashboard.menu';
                $required[] = 'dashboard.view';
            } elseif ($action === 'view') {
                $required[] = "{$prefix}.menu";
            } else {
                $required[] = "{$prefix}.{$action}";
            }
        }

        return array_values(array_unique($required));
    }

    /**
     * Evalúa de forma estricta si un usuario puede ejecutar la petición sobre la ruta y método indicados.
     */
    public static function userCanAccessRequest(\App\Models\User $user, ?string $routeName, string $method = 'GET'): bool
    {
        if (! $routeName) {
            return true;
        }

        if (in_array($routeName, [
            'personal.asistencias.marcacion.vista',
            'personal.asistencias.marcacion',
            'personal.asistencias.marcacion_rapida',
            'personal.asistencias.registros_dia',
        ], true)) {
            return $user->hasPermission('attendances.daily-clock');
        }

        if (in_array($routeName, [
            'usuarios.permisos',
            'usuarios.permisos.update',
            'usuarios.tipos.permisos',
            'usuarios.tipos.permisos.update',
        ], true)) {
            return $user->hasPermission('users.manage');
        }

        if (str_starts_with($routeName, 'vehiculos.imagenes.')) {
            return $user->hasPermission('vehicles.menu')
                && $user->hasAnyPermission(['vehicles.manage-images', 'vehicles.edit']);
        }

        if ($routeName === 'dashboard.cambiar-personal') {
            return $user->hasAnyPermission(['scheduling-changes.create', 'scheduling.edit']);
        }

        if (in_array($routeName, [
            'programacion.validar',
            'programacion.masiva.validar',
            'programacion.dias.validar-cambio',
            'programacion.dias.masiva.validar-cambio',
        ], true)) {
            return $user->hasAnyPermission(['scheduling.create', 'scheduling.edit', 'scheduling-changes.create']);
        }

        if ($routeName === 'vehiculos.catalogos') {
            foreach (['brands', 'brandmodels', 'colors', 'vehicletypes'] as $catPrefix) {
                if ($user->hasPermission("{$catPrefix}.menu") && $user->hasAnyPermission(["{$catPrefix}.view", "{$catPrefix}.create"])) {
                    return true;
                }
            }

            return false;
        }

        $prefixes = self::prefixesForRoute($routeName);
        if (empty($prefixes)) {
            return true;
        }

        $httpMethod = strtoupper($method);
        $action = match ($httpMethod) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };

        foreach ($prefixes as $prefix) {
            if ($prefix === 'dashboard') {
                if ($user->hasAnyPermission(['dashboard.menu', 'dashboard.view'])) {
                    return true;
                }

                continue;
            }

            // En los 4 sub-catálogos de vehículos (marcas, modelos, colores, tipos), tanto el menú como la acción deben estar activos
            if (in_array($prefix, ['brands', 'brandmodels', 'colors', 'vehicletypes'], true)) {
                if ($user->hasPermission("{$prefix}.menu") && $user->hasPermission("{$prefix}.{$action}")) {
                    return true;
                }

                continue;
            }

            $hasMenu = $user->hasPermission("{$prefix}.menu")
                || ($prefix === 'zones' && $action === 'view' && $user->hasPermission('zones.map-view'))
                || ($prefix === 'users' && $action === 'view' && $user->hasPermission('users.manage'));

            if (! $hasMenu) {
                continue;
            }

            if ($action === 'view') {
                // Si es un endpoint AJAX de listado (.data), exigir además el permiso .view
                if (str_ends_with($routeName, '.data')) {
                    if ($user->hasPermission("{$prefix}.view")) {
                        return true;
                    }

                    continue;
                }

                return true;
            }

            if ($user->hasPermission("{$prefix}.{$action}")) {
                return true;
            }
        }

        return false;
    }
}

