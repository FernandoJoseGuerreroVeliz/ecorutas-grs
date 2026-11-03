@extends('layouts.app')

@section('title', 'Permisos de Usuario')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehiculos/vehiculos.css') }}">
    <style>
        .permisos-user-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            margin-top: 0.35rem;
            color: #475569;
            font-size: 0.9rem;
        }
        .permisos-banner {
            background: linear-gradient(135deg, #2E3B23 0%, #445C30 100%);
            color: #ffffff;
            border-radius: 14px;
            padding: 1.15rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1.35rem;
            box-shadow: 0 6px 18px rgba(46, 59, 35, 0.16);
        }
        .permisos-banner-left {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }
        .permisos-banner-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(246, 217, 152, 0.18);
            color: #F6D998;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            border: 1px solid rgba(246, 217, 152, 0.35);
        }
        .permisos-banner-title {
            font-size: 1.05rem;
            font-weight: 700;
            margin: 0;
            color: #ffffff;
        }
        .permisos-banner-sub {
            font-size: 0.82rem;
            color: #dce7d0;
            margin: 0.15rem 0 0 0;
        }
        .permisos-banner-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }
        .permisos-counter-badge {
            background: rgba(255, 255, 255, 0.14);
            color: #F6D998;
            border: 1px solid rgba(246, 217, 152, 0.35);
            padding: 0.42rem 0.85rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
        }
        .permisos-select-all-box {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            background: rgba(255, 255, 255, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.28);
            padding: 0.48rem 0.95rem;
            border-radius: 10px;
            cursor: pointer;
            user-select: none;
            font-weight: 600;
            font-size: 0.85rem;
            color: #ffffff;
            transition: background 0.18s ease;
        }
        .permisos-select-all-box:hover {
            background: rgba(255, 255, 255, 0.24);
        }
        .permisos-select-all-box input {
            width: 17px;
            height: 17px;
            accent-color: #6B8F47;
            cursor: pointer;
        }
        .permisos-Preset-btn {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.22);
            color: #f8fafc;
            border-radius: 8px;
            padding: 0.38rem 0.7rem;
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .permisos-Preset-btn:hover {
            background: #F6D998;
            color: #2E3B23;
            border-color: #F6D998;
        }
        .permisos-modules-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1.25rem;
            align-items: start;
        }
        .permisos-col {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            min-width: 0;
        }
        @media (max-width: 1100px) {
            .permisos-modules-grid {
                grid-template-columns: 1fr;
            }
        }
        .perm-module-card {
            background: #ffffff;
            border: 1px solid #d5e0cd;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.03);
            overflow: hidden;
            min-width: 0;
        }
        .perm-module-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.9rem 1.15rem;
            background: #f8faf6;
            border-bottom: 1px solid #e2ebe0;
        }
        .perm-module-title-wrap {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }
        .perm-module-title-wrap i {
            color: #2E3B23;
            font-size: 1.05rem;
        }
        .perm-module-title {
            font-size: 0.96rem;
            font-weight: 800;
            color: #1e293b;
            margin: 0;
        }
        .perm-module-count {
            font-size: 0.73rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 999px;
            background: #e7f0df;
            color: #2E3B23;
        }
        .perm-module-todo-label {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-size: 0.83rem;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            user-select: none;
        }
        .perm-module-todo-label input {
            width: 16px;
            height: 16px;
            accent-color: #6B8F47;
            cursor: pointer;
        }
        .perm-module-body {
            padding: 1rem 1.1rem;
            display: flex;
            flex-direction: column;
            gap: 1.15rem;
            min-width: 0;
        }
        .perm-group-section {
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            min-width: 0;
        }
        .perm-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.35rem;
            border-bottom: 1px solid #edf2ea;
        }
        .perm-group-title {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 700;
            color: #2E3B23;
        }
        .perm-group-title i {
            color: #6B8F47;
            font-size: 0.88rem;
        }
        .perm-group-todo-label {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            user-select: none;
            padding: 2px 7px;
            border-radius: 6px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.15s ease;
        }
        .perm-group-todo-label:hover {
            border-color: #6B8F47;
            color: #2E3B23;
            background: #f3f7ee;
        }
        .perm-group-todo-label input {
            width: 14px;
            height: 14px;
            accent-color: #6B8F47;
            cursor: pointer;
        }
        .perm-items-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.55rem;
            width: 100%;
            min-width: 0;
        }
        @media (max-width: 1380px) {
            .perm-items-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 640px) {
            .perm-items-grid {
                grid-template-columns: 1fr;
            }
        }
        .perm-item-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
            padding: 0.58rem 0.65rem;
            border-radius: 10px;
            background: #f8fafc;
            border: 1.5px solid #e2e8f0;
            cursor: pointer;
            user-select: none;
            transition: all 0.16s ease;
            min-width: 0;
            box-sizing: border-box;
        }
        .perm-item-card:hover {
            border-color: #94b475;
            background: #f4f8f0;
        }
        .perm-item-card.is-checked {
            background: #f1f7eb;
            border-color: #6B8F47;
            box-shadow: 0 2px 6px rgba(107, 143, 71, 0.1);
        }
        .perm-item-card.full-width {
            grid-column: 1 / -1;
        }
        .perm-item-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 0;
            flex: 1;
        }
        .perm-badge-icon {
            width: 28px;
            height: 22px;
            min-width: 28px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 0.7rem;
            flex-shrink: 0;
        }
        .perm-badge-view { background: #16a34a; }
        .perm-badge-create { background: #2563eb; }
        .perm-badge-edit { background: #eab308; color: #1e293b; }
        .perm-badge-delete { background: #dc2626; }
        .perm-badge-special { background: #0d9488; }

        .perm-item-texts {
            display: flex;
            flex-direction: column;
            min-width: 0;
            flex: 1;
        }
        .perm-item-label {
            font-size: 0.75rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }
        .perm-item-code {
            font-size: 0.65rem;
            font-family: monospace;
            color: #64748b;
            margin-top: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .perm-item-checkbox {
            width: 16px;
            height: 16px;
            min-width: 16px;
            accent-color: #6B8F47;
            cursor: pointer;
            flex-shrink: 0;
        }
        .permisos-floating-bar {
            position: sticky;
            bottom: 1rem;
            z-index: 90;
            margin-top: 1.5rem;
            background: rgba(46, 59, 35, 0.96);
            backdrop-filter: blur(8px);
            padding: 0.85rem 1.35rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #ffffff;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }
        .permisos-scope-switcher {
            background: #ffffff;
            border: 1px solid #d5e0cd;
            border-radius: 14px;
            padding: 0.9rem 1.25rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 2px 6px rgba(46, 59, 35, 0.04);
        }
        .scope-tabs {
            display: inline-flex;
            background: #f3f7ee;
            padding: 0.3rem;
            border-radius: 10px;
            border: 1px solid #d5e0cd;
            gap: 0.3rem;
        }
        .scope-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.45rem 0.95rem;
            border-radius: 8px;
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            color: #475569;
            transition: all 0.15s ease;
        }
        .scope-tab-btn.active {
            background: #2E3B23;
            color: #F6D998;
            box-shadow: 0 2px 6px rgba(46, 59, 35, 0.18);
        }
        .scope-selector-group {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
        }
        .scope-tipo-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.38rem 0.85rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            text-decoration: none;
            border: 1px solid #d5e0cd;
            background: #f9fbf7;
            color: #2E3B23;
            transition: all 0.15s ease;
        }
        .scope-tipo-pill:hover {
            border-color: #6B8F47;
            background: #edf5e4;
        }
        .scope-tipo-pill.active {
            background: #6B8F47;
            color: #ffffff;
            border-color: #6B8F47;
        }
    </style>
@endpush

@section('content')
    @php
        $esModoTipo = ($modo ?? 'usuario') === 'tipo' && isset($tipoActual) && $tipoActual;
        $tipoInicial = $tipoActual ?? (isset($tiposUsuario) && $tiposUsuario->isNotEmpty()
            ? ($tiposUsuario->firstWhere('nombre', $usuario->tipo_usuario ?? '') ?? $tiposUsuario->first())
            : null);
    @endphp

    <!-- Encabezado -->
    <div class="page-header" style="margin-bottom: 0.85rem;">
        <div>
            <div class="page-title-row">
                <h1 class="page-title" id="permPageTitle">
                    {{ $esModoTipo ? 'Permisos por Tipo de Usuario' : 'Permisos de Usuario' }}
                </h1>
            </div>

            <!-- Info cuando está en modo Tipo de Usuario -->
            <div class="permisos-user-pill" id="pillInfoModoTipo" style="{{ $esModoTipo ? '' : 'display: none;' }}">
                <span style="width: 26px; height: 26px; border-radius: 50%; background: #2E3B23; color: #F6D998; display: inline-flex; align-items: center; justify-content: center; font-size: 0.78rem;">
                    <i class="fa-solid fa-user-tag"></i>
                </span>
                <span>Tipo seleccionado:</span>
                <span id="lblTipoSeleccionadoBadge" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 2px 10px; border-radius: 999px; font-size: 0.76rem; font-weight: 800; text-transform: uppercase;">
                    {{ $tipoInicial->nombre ?? 'ADMINISTRADOR' }}
                </span>
            </div>

            <!-- Info cuando está en modo Usuario Individual -->
            <div class="permisos-user-pill" id="pillInfoModoUsuario" style="{{ !$esModoTipo ? '' : 'display: none;' }}">
                <img id="imgUsuarioSeleccionado" src="{{ $usuario->foto_url }}" alt="{{ $usuario->nombre_completo }}" style="width: 26px; height: 26px; border-radius: 50%; object-fit: cover; border: 1px solid #6B8F47;">
                <strong id="lblUsuarioNombre" style="color: #1e293b;">{{ $usuario->nombre_completo }}</strong>
                <span>•</span>
                <span id="lblUsuarioEmail">{{ $usuario->email }}</span>
                <span id="lblUsuarioRolBadge" style="background: #dcfce7; color: #166534; border: 1px solid #86efac; padding: 1px 8px; border-radius: 999px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">
                    {{ $usuario->tipo_usuario ?: 'ADMINISTRADOR' }}
                </span>
            </div>
        </div>

        <div class="page-header-actions">
            <a href="{{ route('usuarios.index') }}" class="btn-page-secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Volver a Usuarios</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnGuardarPermisosTop">
                <i class="fa-solid fa-floppy-disk"></i>
                <span id="lblBtnGuardarTop">{{ $esModoTipo ? 'Guardar Permisos del Tipo' : 'Guardar Permisos' }}</span>
            </button>
        </div>
    </div>

    <!-- Selector Rápido sin recargar página: Por Usuario Individual vs Por Tipo de Usuario (Rol) -->
    <div class="permisos-scope-switcher">
        <div class="scope-tabs">
            <button type="button" id="btnTabModoUsuario" class="scope-tab-btn {{ !$esModoTipo ? 'active' : '' }}" style="border: none; background: {{ !$esModoTipo ? '#2E3B23' : 'transparent' }}; cursor: pointer;">
                <i class="fa-solid fa-user"></i>
                <span>Por Usuario Individual</span>
            </button>
            @if ($tipoInicial)
                <button type="button" id="btnTabModoTipo" class="scope-tab-btn {{ $esModoTipo ? 'active' : '' }}" style="border: none; background: {{ $esModoTipo ? '#2E3B23' : 'transparent' }}; cursor: pointer;">
                    <i class="fa-solid fa-users-gear"></i>
                    <span>Por Tipo de Usuario (Rol)</span>
                </button>
            @endif
        </div>

        <!-- Selector de Tipos (ComboBox) -->
        <div class="scope-selector-group" id="selectorGrupoTipo" style="{{ $esModoTipo ? '' : 'display: none;' }}">
            @if (isset($tiposUsuario))
                <label for="selectCambiarTipoPermisos" style="font-size: 0.8rem; font-weight: 700; color: #475569;">Seleccionar Tipo:</label>
                <select id="selectCambiarTipoPermisos" class="toolbar-select" style="min-width: 240px; height: 36px; border-radius: 8px; border: 1px solid #d5e0cd; padding: 0 0.65rem; font-size: 0.83rem; font-weight: 600;">
                    @foreach ($tiposUsuario as $tItem)
                        <option value="{{ $tItem->id }}" {{ ($tipoInicial && $tipoInicial->id === $tItem->id) ? 'selected' : '' }}>
                            {{ $tItem->nombre }}
                        </option>
                    @endforeach
                </select>
            @endif
        </div>

        <!-- Selector de Usuario Individual (Dropdown) -->
        <div class="scope-selector-group" id="selectorGrupoUsuario" style="{{ !$esModoTipo ? '' : 'display: none;' }}">
            @if (isset($todosUsuarios))
                <label for="selectCambiarUsuarioPermisos" style="font-size: 0.8rem; font-weight: 700; color: #475569;">Usuario:</label>
                <select id="selectCambiarUsuarioPermisos" class="toolbar-select" style="min-width: 240px; height: 36px; border-radius: 8px; border: 1px solid #d5e0cd; padding: 0 0.65rem; font-size: 0.83rem; font-weight: 600;">
                    @foreach ($todosUsuarios as $uItem)
                        <option value="{{ $uItem->id }}" {{ $uItem->id === $usuario->id ? 'selected' : '' }}>
                            {{ trim($uItem->name.' '.$uItem->apellidos) }} ({{ $uItem->tipo_usuario ?: 'ADMIN' }})
                        </option>
                    @endforeach
                </select>
            @endif
        </div>
    </div>

    <!-- Banner Superior de Configuración -->
    <div class="permisos-banner">
        <div class="permisos-banner-left">
            <div class="permisos-banner-icon">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <h2 class="permisos-banner-title">Configurar Permisos de Acceso</h2>
                <p class="permisos-banner-sub">Selecciona las acciones permitidas para cada módulo. Los botones y menús no autorizados se ocultarán automáticamente.</p>
            </div>
        </div>

        <div class="permisos-banner-actions">
            <button type="button" class="permisos-Preset-btn" onclick="aplicarPlantillaRapida('lectura')" title="Marcar únicamente los permisos de visualización (.view)">
                <i class="fa-solid fa-eye"></i> Solo Lectura
            </button>
            <button type="button" class="permisos-Preset-btn" onclick="aplicarPlantillaRapida('operador')" title="Permisos operativos (Dashboard, Vehículos, Personal, Programación)">
                <i class="fa-solid fa-briefcase"></i> Perfil Operativo
            </button>

            <span class="permisos-counter-badge" id="globalPermCounter">
                0 / {{ count($allKeys) }} activos
            </span>

            <label class="permisos-select-all-box" for="chkSelectAllGlobal">
                <input type="checkbox" id="chkSelectAllGlobal">
                <span>Seleccionar Todos</span>
            </label>
        </div>
    </div>

    <!-- Formulario de Permisos -->
    <form id="formPermisosUsuario">
        @csrf
        <div class="permisos-modules-grid">
            @foreach (['left', 'right'] as $colSide)
                <div class="permisos-col">
                    @foreach ($modules as $mod)
                        @if (($mod['column'] ?? 'left') === $colSide)
                            <div class="perm-module-card" data-module-key="{{ $mod['key'] }}">
                                <div class="perm-module-header">
                                    <div class="perm-module-title-wrap">
                                        <i class="{{ $mod['icon'] }}"></i>
                                        <h3 class="perm-module-title">{{ $mod['title'] }}</h3>
                                        <span class="perm-module-count" id="count_{{ $mod['key'] }}">0/0</span>
                                    </div>
                                    <label class="perm-module-todo-label">
                                        <input type="checkbox" class="chk-module-all" data-module="{{ $mod['key'] }}">
                                        <span>Todo</span>
                                    </label>
                                </div>

                                <div class="perm-module-body">
                                    @foreach ($mod['groups'] as $group)
                                        <div class="perm-group-section" data-group-key="{{ $group['key'] }}">
                                            @php
                                                $menuKey = $group['key'].'.menu';
                                                $isMenuChecked = in_array($menuKey, $userPermissions, true);
                                            @endphp
                                            <div class="perm-group-header">
                                                <span class="perm-group-title">
                                                    <i class="{{ $group['icon'] }}"></i>
                                                    <span>{{ $group['title'] }}</span>
                                                </span>
                                                <label class="perm-group-todo-label" title="Mostrar u ocultar este submódulo en el menú lateral">
                                                    <input
                                                        type="checkbox"
                                                        name="permisos[]"
                                                        value="{{ $menuKey }}"
                                                        class="perm-item-checkbox chk-group-menu"
                                                        data-module="{{ $mod['key'] }}"
                                                        data-group="{{ $group['key'] }}"
                                                        data-type="menu"
                                                        {{ $isMenuChecked ? 'checked' : '' }}
                                                    >
                                                    <span>Mostrar en Menú</span>
                                                </label>
                                            </div>

                                            <div class="perm-items-grid">
                                                @foreach ($group['permissions'] as $perm)
                                                    @php
                                                        $isChecked = in_array($perm['key'], $userPermissions, true);
                                                        $badgeClass = match ($perm['type']) {
                                                            'view' => 'perm-badge-view',
                                                            'create' => 'perm-badge-create',
                                                            'edit' => 'perm-badge-edit',
                                                            'delete' => 'perm-badge-delete',
                                                            default => 'perm-badge-special',
                                                        };
                                                        $iconClass = $perm['icon'] ?? match ($perm['type']) {
                                                            'view' => 'fa-solid fa-eye',
                                                            'create' => 'fa-solid fa-plus',
                                                            'edit' => 'fa-solid fa-pen-to-square',
                                                            'delete' => 'fa-solid fa-trash-can',
                                                            default => 'fa-solid fa-gear',
                                                        };
                                                    @endphp
                                                    <label class="perm-item-card {{ $isChecked ? 'is-checked' : '' }} {{ !empty($perm['full_width']) ? 'full-width' : '' }}" data-perm-card="{{ $perm['key'] }}">
                                                        <div class="perm-item-left">
                                                            <span class="perm-badge-icon {{ $badgeClass }}">
                                                                <i class="{{ $iconClass }}"></i>
                                                            </span>
                                                            <div class="perm-item-texts">
                                                                <span class="perm-item-label">{{ $perm['label'] }}</span>
                                                                <span class="perm-item-code">{{ $perm['key'] }}</span>
                                                            </div>
                                                        </div>
                                                        <input
                                                            type="checkbox"
                                                            name="permisos[]"
                                                            value="{{ $perm['key'] }}"
                                                            class="perm-item-checkbox"
                                                            data-module="{{ $mod['key'] }}"
                                                            data-group="{{ $group['key'] }}"
                                                            data-type="{{ $perm['type'] }}"
                                                            {{ $isChecked ? 'checked' : '' }}
                                                        >
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </div>

        <!-- Barra Inferior Flotante de Guardado -->
        <div class="permisos-floating-bar">
            <div style="display: flex; align-items: center; gap: 0.65rem;">
                <i class="fa-solid fa-circle-check" style="color: #F6D998;"></i>
                <span id="lblFloatingBarInfo" style="font-size: 0.88rem;">
                    @if ($esModoTipo)
                        Configurando accesos para todos los usuarios de tipo <strong>{{ $tipoInicial->nombre ?? '' }}</strong>
                    @else
                        Configurando accesos para <strong>{{ $usuario->nombre_completo }}</strong>
                    @endif
                </span>
            </div>
            <div style="display: flex; gap: 0.65rem;">
                <a href="{{ route('usuarios.index') }}" class="btn-modal-cancel" style="background: rgba(255,255,255,0.14); color: #ffffff; border: 1px solid rgba(255,255,255,0.25); text-decoration: none; display: inline-flex; align-items: center;">
                    Cancelar
                </a>
                <button type="submit" class="btn-modal-submit" id="btnGuardarPermisosBottom" style="background: #6B8F47;">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span id="lblBtnGuardarBottom">{{ $esModoTipo ? 'Guardar y Aplicar al Tipo' : 'Guardar Cambios' }}</span>
                </button>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const allCheckboxes = Array.from(document.querySelectorAll('.perm-item-checkbox'));
            const moduleToggles = Array.from(document.querySelectorAll('.chk-module-all'));
            const globalToggle = document.getElementById('chkSelectAllGlobal');
            const globalCounter = document.getElementById('globalPermCounter');
            const totalPerms = allCheckboxes.length;

            // Estado en memoria para cambiar entre Usuario Individual y Tipo de Usuario sin recargar la página
            const usuariosMap = @json($usuariosJsMap ?? []);
            const tiposMap = @json($tiposJsMap ?? []);
            let currentModo = @json($esModoTipo ? 'tipo' : 'usuario');
            let currentUsuarioId = {{ (int) $usuario->id }};
            let currentTipoId = {{ (int) ($tipoInicial->id ?? 0) }};
            let currentUpdateUrl = currentModo === 'tipo'
                ? (tiposMap[currentTipoId]?.update_url || '')
                : (usuariosMap[currentUsuarioId]?.update_url || '');

            function syncUIState() {
                let totalChecked = 0;

                allCheckboxes.forEach(chk => {
                    const card = chk.closest('.perm-item-card');
                    if (chk.checked) {
                        totalChecked++;
                        if (card) card.classList.add('is-checked');
                    } else {
                        if (card) card.classList.remove('is-checked');
                    }
                });

                globalCounter.textContent = `${totalChecked} / ${totalPerms} activos`;
                globalToggle.checked = totalPerms > 0 && totalChecked === totalPerms;
                globalToggle.indeterminate = false;

                moduleToggles.forEach(modChk => {
                    const modKey = modChk.getAttribute('data-module');
                    const modItems = allCheckboxes.filter(c => c.getAttribute('data-module') === modKey);
                    const modChecked = modItems.filter(c => c.checked).length;

                    const badge = document.getElementById(`count_${modKey}`);
                    if (badge) {
                        badge.textContent = `${modChecked}/${modItems.length}`;
                    }

                    modChk.checked = modItems.length > 0 && modChecked === modItems.length;
                    modChk.indeterminate = false;
                });
            }

            function cargarPermisosEnChecks(permisosArray) {
                const permSet = new Set(Array.isArray(permisosArray) ? permisosArray : []);
                allCheckboxes.forEach(chk => {
                    chk.checked = permSet.has(chk.value);
                });
                syncUIState();
            }

            function cambiarContextoPermisos(nuevoModo, nuevoId) {
                currentModo = nuevoModo;

                const btnTabUsuario = document.getElementById('btnTabModoUsuario');
                const btnTabTipo = document.getElementById('btnTabModoTipo');
                const pillTipo = document.getElementById('pillInfoModoTipo');
                const pillUsuario = document.getElementById('pillInfoModoUsuario');
                const grupoTipo = document.getElementById('selectorGrupoTipo');
                const grupoUsuario = document.getElementById('selectorGrupoUsuario');
                const pageTitle = document.getElementById('permPageTitle');
                const lblTop = document.getElementById('lblBtnGuardarTop');
                const lblBottom = document.getElementById('lblBtnGuardarBottom');
                const lblFloating = document.getElementById('lblFloatingBarInfo');

                if (nuevoModo === 'tipo') {
                    if (nuevoId && tiposMap[nuevoId]) {
                        currentTipoId = Number(nuevoId);
                    }
                    const tipoData = tiposMap[currentTipoId];
                    if (!tipoData) return;

                    currentUpdateUrl = tipoData.update_url;

                    if (btnTabTipo) {
                        btnTabTipo.classList.add('active');
                        btnTabTipo.style.background = '#2E3B23';
                    }
                    if (btnTabUsuario) {
                        btnTabUsuario.classList.remove('active');
                        btnTabUsuario.style.background = 'transparent';
                    }

                    if (pillTipo) pillTipo.style.display = '';
                    if (pillUsuario) pillUsuario.style.display = 'none';
                    if (grupoTipo) grupoTipo.style.display = '';
                    if (grupoUsuario) grupoUsuario.style.display = 'none';

                    if (pageTitle) pageTitle.textContent = 'Permisos por Tipo de Usuario';
                    if (lblTop) lblTop.textContent = 'Guardar Permisos del Tipo';
                    if (lblBottom) lblBottom.textContent = 'Guardar y Aplicar al Tipo';

                    const badge = document.getElementById('lblTipoSeleccionadoBadge');
                    const selTipo = document.getElementById('selectCambiarTipoPermisos');
                    if (badge) badge.textContent = tipoData.nombre;
                    if (selTipo) selTipo.value = String(currentTipoId);
                    if (lblFloating) {
                        lblFloating.innerHTML = `Configurando accesos para todos los usuarios de tipo <strong>${tipoData.nombre}</strong>`;
                    }

                    cargarPermisosEnChecks(tipoData.permisos);

                    if (tipoData.view_url && window.history && window.history.replaceState) {
                        window.history.replaceState({}, '', tipoData.view_url);
                    }
                } else {
                    if (nuevoId && usuariosMap[nuevoId]) {
                        currentUsuarioId = Number(nuevoId);
                    }
                    const userData = usuariosMap[currentUsuarioId];
                    if (!userData) return;

                    currentUpdateUrl = userData.update_url;

                    if (btnTabUsuario) {
                        btnTabUsuario.classList.add('active');
                        btnTabUsuario.style.background = '#2E3B23';
                    }
                    if (btnTabTipo) {
                        btnTabTipo.classList.remove('active');
                        btnTabTipo.style.background = 'transparent';
                    }

                    if (pillTipo) pillTipo.style.display = 'none';
                    if (pillUsuario) pillUsuario.style.display = '';
                    if (grupoTipo) grupoTipo.style.display = 'none';
                    if (grupoUsuario) grupoUsuario.style.display = '';

                    if (pageTitle) pageTitle.textContent = 'Permisos de Usuario';
                    if (lblTop) lblTop.textContent = 'Guardar Permisos';
                    if (lblBottom) lblBottom.textContent = 'Guardar Cambios';

                    const img = document.getElementById('imgUsuarioSeleccionado');
                    const nameEl = document.getElementById('lblUsuarioNombre');
                    const emailEl = document.getElementById('lblUsuarioEmail');
                    const rolEl = document.getElementById('lblUsuarioRolBadge');
                    const selUser = document.getElementById('selectCambiarUsuarioPermisos');

                    if (img) {
                        img.src = userData.foto_url;
                        img.alt = userData.nombre_completo;
                    }
                    if (nameEl) nameEl.textContent = userData.nombre_completo;
                    if (emailEl) emailEl.textContent = userData.email;
                    if (rolEl) rolEl.textContent = userData.tipo_usuario;
                    if (selUser) selUser.value = String(currentUsuarioId);
                    if (lblFloating) {
                        lblFloating.innerHTML = `Configurando accesos para <strong>${userData.nombre_completo}</strong>`;
                    }

                    cargarPermisosEnChecks(userData.permisos);

                    if (userData.view_url && window.history && window.history.replaceState) {
                        window.history.replaceState({}, '', userData.view_url);
                    }
                }
            }

            // Eventos para cambiar de pestaña y de usuario/tipo sin recargar la página
            const btnTabUsuarioEl = document.getElementById('btnTabModoUsuario');
            if (btnTabUsuarioEl) {
                btnTabUsuarioEl.addEventListener('click', function () {
                    cambiarContextoPermisos('usuario', currentUsuarioId);
                });
            }

            const btnTabTipoEl = document.getElementById('btnTabModoTipo');
            if (btnTabTipoEl) {
                btnTabTipoEl.addEventListener('click', function () {
                    cambiarContextoPermisos('tipo', currentTipoId);
                });
            }

            const selectTipoEl = document.getElementById('selectCambiarTipoPermisos');
            if (selectTipoEl) {
                selectTipoEl.addEventListener('change', function () {
                    const tid = Number(this.value);
                    if (tid) {
                        cambiarContextoPermisos('tipo', tid);
                    }
                });
            }

            const selectUsuarioEl = document.getElementById('selectCambiarUsuarioPermisos');
            if (selectUsuarioEl) {
                selectUsuarioEl.addEventListener('change', function () {
                    const uid = Number(this.value);
                    if (uid) {
                        cambiarContextoPermisos('usuario', uid);
                    }
                });
            }

            // Lógica independiente entre "Mostrar en Menú" (data-type="menu") y los botones de acción (Ver, Crear, Editar, Eliminar)
            allCheckboxes.forEach(chk => {
                chk.addEventListener('change', function () {
                    const groupKey = this.getAttribute('data-group');
                    const type = this.getAttribute('data-type');

                    if (type === 'menu') {
                        const actionBoxes = allCheckboxes.filter(
                            c => c.getAttribute('data-group') === groupKey && c.getAttribute('data-type') !== 'menu'
                        );
                        if (!this.checked) {
                            actionBoxes.forEach(c => { c.checked = false; });
                        } else if (actionBoxes.every(c => !c.checked)) {
                            actionBoxes.forEach(c => { c.checked = true; });
                        }
                    } else {
                        if (this.checked) {
                            const menuChk = allCheckboxes.find(
                                c => c.getAttribute('data-group') === groupKey && c.getAttribute('data-type') === 'menu'
                            );
                            if (menuChk && !menuChk.checked) {
                                menuChk.checked = true;
                            }
                        }
                    }

                    syncUIState();
                });
            });

            // Checkbox "Todo" por módulo
            moduleToggles.forEach(modChk => {
                modChk.addEventListener('change', function () {
                    const modKey = this.getAttribute('data-module');
                    const checked = this.checked;
                    allCheckboxes
                        .filter(c => c.getAttribute('data-module') === modKey)
                        .forEach(c => { c.checked = checked; });
                    syncUIState();
                });
            });

            // Checkbox "Seleccionar Todos" general
            globalToggle.addEventListener('change', function () {
                const checked = this.checked;
                allCheckboxes.forEach(c => { c.checked = checked; });
                syncUIState();
            });

            // Botón superior dispara el submit del formulario
            document.getElementById('btnGuardarPermisosTop').addEventListener('click', function () {
                document.getElementById('formPermisosUsuario').requestSubmit();
            });

            // Envío asíncrono AJAX
            document.getElementById('formPermisosUsuario').addEventListener('submit', function (e) {
                e.preventDefault();

                const selected = allCheckboxes.filter(c => c.checked).map(c => c.value);
                const btnTop = document.getElementById('btnGuardarPermisosTop');
                const btnBottom = document.getElementById('btnGuardarPermisosBottom');
                btnTop.disabled = true;
                btnBottom.disabled = true;

                $.ajax({
                    url: currentUpdateUrl,
                    method: 'PUT',
                    data: {
                        _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        permisos: selected
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        btnTop.disabled = false;
                        btnBottom.disabled = false;

                        // Actualizar el estado en memoria para que al cambiar de pestaña sin recargar se mantenga actualizado
                        if (currentModo === 'tipo' && tiposMap[currentTipoId]) {
                            tiposMap[currentTipoId].permisos = selected;
                            const nombreTipoUpper = String(tiposMap[currentTipoId].nombre || '').trim().toUpperCase();
                            Object.values(usuariosMap).forEach(u => {
                                if (Number(u.tipo_usuario_id) === currentTipoId || String(u.tipo_usuario || '').trim().toUpperCase() === nombreTipoUpper) {
                                    u.permisos = selected;
                                }
                            });
                        } else if (currentModo === 'usuario' && usuariosMap[currentUsuarioId]) {
                            usuariosMap[currentUsuarioId].permisos = selected;
                        }

                        if (typeof BroadcastChannel !== 'undefined') {
                            try {
                                const bc = new BroadcastChannel('ecorutas_perms_channel');
                                if (res.snapshot) {
                                    bc.postMessage({ snapshot: res.snapshot });
                                }
                                if (Array.isArray(res.snapshots)) {
                                    res.snapshots.forEach(snap => bc.postMessage({ snapshot: snap }));
                                }
                                bc.close();
                            } catch (e) {}
                        }
                        AppAlert.success(res.message || 'Permisos guardados correctamente.');
                    },
                    error: function (xhr) {
                        btnTop.disabled = false;
                        btnBottom.disabled = false;
                        AppAlert.error(xhr.responseJSON?.message || 'No se pudieron guardar los permisos.');
                    }
                });
            });

            syncUIState();

            window.aplicarPlantillaRapida = function (tipo) {
                if (tipo === 'lectura') {
                    allCheckboxes.forEach(c => {
                        const t = c.getAttribute('data-type');
                        c.checked = t === 'menu' || t === 'view' || c.value === 'zones.map-view';
                    });
                } else if (tipo === 'operador') {
                    allCheckboxes.forEach(c => {
                        const mod = c.getAttribute('data-module');
                        const t = c.getAttribute('data-type');
                        if (mod === 'mod_usuarios') {
                            c.checked = false;
                        } else if (t === 'delete') {
                            c.checked = false;
                        } else {
                            c.checked = true;
                        }
                    });
                }
                syncUIState();
            };
        });
    </script>
@endpush
