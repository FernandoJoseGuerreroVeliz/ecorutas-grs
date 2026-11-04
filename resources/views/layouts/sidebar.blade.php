@php
    $authUser = auth()->user();
    $canDashboard = !$authUser || $authUser->hasPermission('dashboard.menu');

    $canVehiculosCatalogos = !$authUser
        || ($authUser->hasPermission('brands.menu') && $authUser->hasAnyPermission(['brands.view', 'brands.create']))
        || ($authUser->hasPermission('brandmodels.menu') && $authUser->hasAnyPermission(['brandmodels.view', 'brandmodels.create']))
        || ($authUser->hasPermission('colors.menu') && $authUser->hasAnyPermission(['colors.view', 'colors.create']))
        || ($authUser->hasPermission('vehicletypes.menu') && $authUser->hasAnyPermission(['vehicletypes.view', 'vehicletypes.create']));
    $canVehiculosIndex = !$authUser || $authUser->hasPermission('vehicles.menu');
    $canMenuVehiculos = $canVehiculosCatalogos || $canVehiculosIndex;

    $canPersonalTipos = !$authUser || $authUser->hasPermission('employeetypes.menu');
    $canPersonalIndex = !$authUser || $authUser->hasPermission('employees.menu');
    $canPersonalContratos = !$authUser || $authUser->hasPermission('contracts.menu');
    $canPersonalAsistencias = !$authUser || $authUser->hasPermission('attendances.menu');
    $canPersonalVacaciones = !$authUser || $authUser->hasPermission('vacations.menu');
    $canMenuPersonal = $canPersonalTipos || $canPersonalIndex || $canPersonalContratos || $canPersonalAsistencias || $canPersonalVacaciones;

    $canZonas = !$authUser || $authUser->hasAnyPermission(['zones.menu', 'zones.map-view']);
    $canMenuZonas = $canZonas;

    $canTurnos = !$authUser || $authUser->hasPermission('shifts.menu');
    $canProgramaciones = !$authUser || $authUser->hasPermission('scheduling.menu');
    $canFeriados = !$authUser || $authUser->hasPermission('holidays.menu');
    $canGrupos = !$authUser || $authUser->hasPermission('employeegroups.menu');
    $canMenuProgramacion = $canTurnos || $canProgramaciones || $canFeriados || $canGrupos;

    $canMotivos = !$authUser || $authUser->hasPermission('reasons.menu');
    $canCambios = !$authUser || $authUser->hasPermission('scheduling-changes.menu');
    $canMenuCambios = $canMotivos || $canCambios;

    $canUsuarios = !$authUser || $authUser->hasAnyPermission(['users.menu', 'users.manage']);
@endphp

<aside class="app-sidebar" id="appSidebar">
    <!-- Navigation Menu -->
    <nav class="sidebar-nav">
        <!-- Dashboard Item -->
        <a href="{{ url('/dashboard') }}"
           data-perm-any="dashboard.menu"
           class="nav-item nav-item-pill {{ request()->is('dashboard') || request()->is('/') ? 'active' : '' }}"
           style="{{ !$canDashboard ? 'display: none !important;' : '' }}">
            <span class="nav-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M1 2.5A1.5 1.5 0 0 1 2.5 1h3A1.5 1.5 0 0 1 7 2.5v3A1.5 1.5 0 0 1 5.5 7h-3A1.5 1.5 0 0 1 1 5.5v-3zm8 0A1.5 1.5 0 0 1 10.5 1h3A1.5 1.5 0 0 1 15 2.5v3A1.5 1.5 0 0 1 13.5 7h-3A1.5 1.5 0 0 1 9 5.5v-3zm-8 8A1.5 1.5 0 0 1 2.5 9h3A1.5 1.5 0 0 1 7 10.5v3A1.5 1.5 0 0 1 5.5 15h-3A1.5 1.5 0 0 1 1 13.5v-3zm8 0A1.5 1.5 0 0 1 10.5 9h3a1.5 1.5 0 0 1 1.5 1.5v3a1.5 1.5 0 0 1-1.5 1.5h-3A1.5 1.5 0 0 1 9 13.5v-3z"/>
                </svg>
            </span>
            <span class="nav-label">Dashboard</span>
        </a>

        <!-- 1. Vehículos -->
        <div class="nav-dropdown {{ request()->routeIs('vehiculos.*') ? 'open' : 'open' }}"
             data-perm-group="vehiculos"
             style="{{ !$canMenuVehiculos ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                    </svg>
                </span>
                <span class="nav-label">Vehículos</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('vehiculos.catalogos') }}"
                   data-perm-any="brands.menu,brandmodels.menu,colors.menu,vehicletypes.menu"
                   class="nav-submenu-item {{ request()->routeIs('vehiculos.catalogos') ? 'active' : '' }}"
                   style="{{ !$canVehiculosCatalogos ? 'display: none !important;' : '' }}">Catálogos Base</a>
                <a href="{{ route('vehiculos.index') }}"
                   data-perm-any="vehicles.menu"
                   class="nav-submenu-item {{ request()->routeIs('vehiculos.index') ? 'active' : '' }}"
                   style="{{ !$canVehiculosIndex ? 'display: none !important;' : '' }}">Registro de Vehículos</a>
            </div>
        </div>

        <!-- 2. Personal -->
        <div class="nav-dropdown {{ request()->routeIs('personal.*') ? 'open' : 'open' }}"
             data-perm-group="personal"
             style="{{ !$canMenuPersonal ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </span>
                <span class="nav-label">Personal</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('personal.tipos.index') }}"
                   data-perm-any="employeetypes.menu"
                   class="nav-submenu-item {{ request()->routeIs('personal.tipos.*') ? 'active' : '' }}"
                   style="display: {{ $canPersonalTipos ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h10M7 12h10M7 17h10"/></svg>
                    <span>Tipos de Personal</span>
                </a>
                <a href="{{ route('personal.index') }}"
                   data-perm-any="employees.menu"
                   class="nav-submenu-item {{ request()->routeIs('personal.index') ? 'active' : '' }}"
                   style="display: {{ $canPersonalIndex ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span>Personal</span>
                </a>
                <a href="{{ route('personal.contratos.index') }}"
                   data-perm-any="contracts.menu"
                   class="nav-submenu-item {{ request()->routeIs('personal.contratos.*') ? 'active' : '' }}"
                   style="display: {{ $canPersonalContratos ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Contratos</span>
                </a>
                <a href="{{ route('personal.asistencias') }}"
                   data-perm-any="attendances.menu"
                   class="nav-submenu-item {{ request()->routeIs('personal.asistencias*') ? 'active' : '' }}"
                   style="display: {{ $canPersonalAsistencias ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Asistencias</span>
                </a>
                <a href="{{ route('personal.vacaciones.index') }}"
                   data-perm-any="vacations.menu"
                   class="nav-submenu-item {{ request()->routeIs('personal.vacaciones.*') ? 'active' : '' }}"
                   style="display: {{ $canPersonalVacaciones ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    <span>Vacaciones</span>
                </a>
            </div>
        </div>

        <!-- 3. Zonas y Rutas -->
        <div class="nav-dropdown {{ request()->routeIs('zonas.*') ? 'open' : 'open' }}"
             data-perm-group="zonas"
             style="{{ !$canMenuZonas ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                </span>
                <span class="nav-label">Zonas y Rutas</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('zonas.index') }}"
                   data-perm-any="zones.menu,zones.map-view"
                   class="nav-submenu-item {{ request()->routeIs('zonas.index') ? 'active' : '' }}"
                   style="{{ !$canZonas ? 'display: none !important;' : '' }}">Zonas y Perímetros</a>
                <a href="{{ route('zonas.rutas') }}"
                   data-perm-any="zones.menu,zones.map-view"
                   class="nav-submenu-item {{ request()->routeIs('zonas.rutas') ? 'active' : '' }}"
                   style="{{ !$canZonas ? 'display: none !important;' : '' }}">Rutas de Recojo</a>
            </div>
        </div>

        <!-- 4. Programación -->
        <div class="nav-dropdown {{ request()->routeIs('programacion.*') ? 'open' : 'open' }}"
             data-perm-group="programacion"
             style="{{ !$canMenuProgramacion ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </span>
                <span class="nav-label">Programación</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('programacion.turnos') }}"
                   data-perm-any="shifts.menu"
                   class="nav-submenu-item {{ request()->routeIs('programacion.turnos') ? 'active' : '' }}"
                   style="{{ !$canTurnos ? 'display: none !important;' : '' }}">Turnos Operativos</a>
                <a href="{{ route('programacion.index') }}"
                   data-perm-any="scheduling.menu"
                   class="nav-submenu-item {{ request()->routeIs('programacion.index') ? 'active' : '' }}"
                   style="{{ !$canProgramaciones ? 'display: none !important;' : '' }}">Programaciones</a>
                <a href="{{ route('programacion.iniciar') }}"
                   data-perm-any="scheduling.menu"
                   class="nav-submenu-item {{ request()->routeIs('programacion.iniciar') ? 'active' : '' }}"
                   style="{{ !$canProgramaciones ? 'display: none !important;' : '' }}">Iniciar Recorrido</a>
                <a href="{{ route('programacion.feriados.index') }}"
                   data-perm-any="holidays.menu"
                   class="nav-submenu-item {{ request()->routeIs('programacion.feriados.*') ? 'active' : '' }}"
                   style="{{ !$canFeriados ? 'display: none !important;' : '' }}">Feriados</a>
                <a href="{{ route('programacion.grupos.index') }}"
                   data-perm-any="employeegroups.menu"
                   class="nav-submenu-item {{ request()->routeIs('programacion.grupos.*') ? 'active' : '' }}"
                   style="{{ !$canGrupos ? 'display: none !important;' : '' }}">Grupos de Personal</a>
            </div>
        </div>

        <!-- 5. Gestión de cambios -->
        <div class="nav-dropdown {{ request()->routeIs('motivos.*') || request()->routeIs('cambios.*') ? 'open' : 'open' }}"
             data-perm-group="cambios"
             style="{{ !$canMenuCambios ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                </span>
                <span class="nav-label">Gestión de cambios</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('motivos.index') }}"
                   data-perm-any="reasons.menu"
                   class="nav-submenu-item {{ request()->routeIs('motivos.*') ? 'active' : '' }}"
                   style="display: {{ $canMotivos ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>Motivos</span>
                </a>
                <a href="{{ route('cambios.index') }}"
                   data-perm-any="scheduling-changes.menu"
                   class="nav-submenu-item {{ request()->routeIs('cambios.*') ? 'active' : '' }}"
                   style="display: {{ $canCambios ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    <span>Cambios</span>
                </a>
            </div>
        </div>

        <!-- 6. Gestión de usuarios -->
        <div class="nav-dropdown {{ request()->routeIs('usuarios.*') ? 'open' : 'open' }}"
             data-perm-group="usuarios"
             style="{{ !$canUsuarios ? 'display: none !important;' : '' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </span>
                <span class="nav-label">Gestión de usuarios</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('usuarios.index') }}"
                   data-perm-any="users.menu,users.manage"
                   class="nav-submenu-item {{ request()->routeIs('usuarios.*') ? 'active' : '' }}"
                   style="display: {{ $canUsuarios ? 'flex' : 'none !important' }}; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                    <span>Lista de Usuarios</span>
                </a>
            </div>
        </div>

        <!-- 7. Comentarios y Reportes -->
        <div class="nav-dropdown {{ request()->routeIs('reportes.*') ? 'open' : 'open' }}">
            <a href="#" class="nav-item nav-dropdown-toggle">
                <span class="nav-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </span>
                <span class="nav-label">Comentarios y Reportes</span>
                <span class="dropdown-arrow">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                </span>
            </a>
            <div class="nav-submenu">
                <a href="{{ route('reportes.ciudadanos') }}" class="nav-submenu-item {{ request()->routeIs('reportes.ciudadanos') ? 'active' : '' }}">Comentarios de Ciudadanos</a>
                <a href="{{ route('reportes.trabajadores') }}" class="nav-submenu-item {{ request()->routeIs('reportes.trabajadores') ? 'active' : '' }}">Reportes de Trabajadores</a>
            </div>
        </div>

        <!-- 8. Mi Perfil (Jetstream) -->
        <a href="{{ route('profile.show') }}" class="nav-item nav-item-pill {{ request()->routeIs('profile.show') ? 'active' : '' }}" style="margin-top: 1rem;">
            <span class="nav-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </span>
            <span class="nav-label">Mi Perfil</span>
        </a>
    </nav>
</aside>
