@extends('layouts.app')

@section('title', 'Catálogos Base de Vehículos - EcoRutas')

@push('styles')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/css/vehiculos/vehiculos.css')
    @else
        <link rel="stylesheet" href="{{ asset('css/vehiculos/vehiculos.css') }}">
    @endif
    <style>
        .catalogos-nav-tabs {
            display: flex;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid #edebe1;
            padding-bottom: 0.25rem;
            flex-wrap: wrap;
        }
        .catalogos-tab-btn {
            background: none;
            border: none;
            font-size: 0.92rem;
            font-weight: 700;
            color: #7A7A5C;
            padding: 0.65rem 1.15rem;
            cursor: pointer;
            border-radius: 8px 8px 0 0;
            position: relative;
            transition: all 0.15s ease;
            font-family: inherit;
        }
        .catalogos-tab-btn:hover {
            color: #2E3B23;
        }
        .catalogos-tab-btn.active {
            color: #2E3B23;
            background-color: rgba(107, 143, 71, 0.1);
        }
        .catalogos-tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -0.35rem;
            left: 0;
            right: 0;
            height: 3px;
            background-color: #6B8F47;
            border-radius: 3px 3px 0 0;
        }
        .catalogos-table-wrap {
            overflow-x: auto;
            border: 1px solid #edebe1;
            border-radius: 12px;
            background-color: #ffffff;
        }
        .catalogos-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 0.88rem;
        }
        .catalogos-table th {
            background-color: #fafaf8;
            padding: 0.85rem 1.15rem;
            color: #7A7A5C;
            font-weight: 700;
            border-bottom: 1px solid #edebe1;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .catalogos-table td {
            padding: 0.85rem 1.15rem;
            border-bottom: 1px solid #f0eee6;
            color: #2E3B23;
            vertical-align: middle;
        }
        .catalogos-table tr:last-child td {
            border-bottom: none;
        }
        .catalogos-table tr:hover td {
            background-color: #fbfbf9;
        }
        .color-preview-box {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
        }
        .color-swatch-circle {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 1px rgba(0,0,0,0.15);
            flex-shrink: 0;
        }
        .badge-count-pill {
            background-color: #f1f7ed;
            color: #2E3B23;
            border: 1px solid #6B8F47;
            padding: 0.2rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
        }
    </style>
@endpush

@section('content')
    <!-- Banner Superior -->
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO VEHÍCULOS / CATÁLOGOS BASE</span>
            </div>
            <h1 class="banner-title">Catálogos de Marcas, Modelos y Colores</h1>
            <p class="banner-subtitle">Parámetros maestros y clasificaciones técnicas para el parque vehicular municipal</p>
        </div>
        <div class="banner-action" style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
            <button type="button" class="btn-iniciar-recorrido" id="btnOpenCreateMarca">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nueva Marca</span>
            </button>
            <button type="button" class="btn-iniciar-recorrido" id="btnOpenCreateModelo" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #d5e0cd;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Modelo</span>
            </button>
            <button type="button" class="btn-iniciar-recorrido" id="btnOpenCreateColor" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #d5e0cd;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Color</span>
            </button>
        </div>
    </div>

    <!-- Mensajes de Sesión -->
    @if (session('success_marca') || session('success_modelo') || session('success_color'))
        <div style="background-color: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-weight: 600; font-size: 0.9rem;">
            {{ session('success_marca') ?? session('success_modelo') ?? session('success_color') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-size: 0.85rem;">
            <strong>Ocurrió un problema:</strong>
            <ul style="margin-top: 0.35rem; padding-left: 1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Navegación de Pestañas -->
    <div class="catalogos-nav-tabs">
        <button type="button" class="catalogos-tab-btn active" id="tabBtnMarcas" onclick="switchCatalogTab('marcas')">
            Marcas de Fabricantes ({{ count($marcas) }})
        </button>
        <button type="button" class="catalogos-tab-btn" id="tabBtnModelos" onclick="switchCatalogTab('modelos')">
            Modelos de Flota ({{ count($modelos) }})
        </button>
        <button type="button" class="catalogos-tab-btn" id="tabBtnColores" onclick="switchCatalogTab('colores')">
            Colores de Identificación ({{ count($colores) }})
        </button>
    </div>

    <!-- SECCIÓN 1: MARCAS -->
    <div id="tabContentMarcas" class="app-card" style="padding: 1.25rem;">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Marcas de Fabricantes</h2>
                    <p class="card-subtitle-text">Registro oficial de marcas y procedencia técnica de vehículos</p>
                </div>
            </div>
            <button type="button" class="btn-action-edit" onclick="document.getElementById('btnOpenCreateMarca').click();">
                + Agregar Marca
            </button>
        </div>

        <div class="catalogos-table-wrap">
            <table class="catalogos-table">
                <thead>
                    <tr>
                        <th>Marca</th>
                        <th>País de Origen</th>
                        <th>Descripción</th>
                        <th>Modelos</th>
                        <th>Vehículos</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($marcas as $ma)
                        <tr>
                            <td>
                                <strong>{{ $ma->nombre }}</strong>
                            </td>
                            <td>{{ $ma->pais ?? 'Internacional' }}</td>
                            <td style="color: #7A7A5C;">{{ $ma->descripcion ?? 'Sin descripción adicional' }}</td>
                            <td>
                                <span class="badge-count-pill">{{ $ma->modelos_count }} modelos</span>
                            </td>
                            <td>
                                <span class="badge-count-pill">{{ $ma->vehiculos_count }} vehículos</span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.4rem;">
                                    <button
                                        type="button"
                                        class="btn-action-edit"
                                        onclick="editarMarca({{ $ma->id }}, '{{ addslashes($ma->nombre) }}', '{{ addslashes($ma->pais ?? '') }}', '{{ addslashes($ma->descripcion ?? '') }}')"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-action-delete"
                                        onclick="eliminarMarca({{ $ma->id }}, '{{ addslashes($ma->nombre) }}')"
                                    >
                                        Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align: center; color: #7A7A5C; padding: 2rem;">
                                No hay marcas registradas. Inicie agregando una nueva marca.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN 2: MODELOS -->
    <div id="tabContentModelos" class="app-card" style="padding: 1.25rem; display: none;">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Modelos de Flota Registrados</h2>
                    <p class="card-subtitle-text">Tipos de chasis, configuraciones y marcas asociadas</p>
                </div>
            </div>
            <button type="button" class="btn-action-edit" onclick="document.getElementById('btnOpenCreateModelo').click();">
                + Agregar Modelo
            </button>
        </div>

        <div class="catalogos-table-wrap">
            <table class="catalogos-table">
                <thead>
                    <tr>
                        <th>Modelo</th>
                        <th>Marca</th>
                        <th>Descripción</th>
                        <th>Vehículos Asignados</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($modelos as $m)
                        <tr>
                            <td>
                                <strong>{{ $m->nombre }}</strong>
                            </td>
                            <td>
                                <span style="background-color: #f1f5f9; padding: 2px 8px; border-radius: 6px; font-size: 0.8rem; font-weight: 600;">
                                    {{ $m->marca_nombre }}
                                </span>
                            </td>
                            <td style="color: #7A7A5C;">{{ $m->descripcion ?? 'Sin descripción adicional' }}</td>
                            <td>
                                <span class="badge-count-pill">{{ $m->vehiculos_count }} vehículos</span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.4rem;">
                                    <button
                                        type="button"
                                        class="btn-action-edit"
                                        onclick="editarModelo({{ $m->id }}, '{{ addslashes($m->nombre) }}', '{{ $m->marca_id ?? '' }}', '{{ addslashes($m->marca ?? '') }}', '{{ addslashes($m->descripcion ?? '') }}')"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-action-delete"
                                        onclick="eliminarModelo({{ $m->id }}, '{{ addslashes($m->nombre) }}')"
                                    >
                                        Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="text-align: center; color: #7A7A5C; padding: 2rem;">
                                No hay modelos registrados. Inicie agregando uno nuevo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN 3: COLORES -->
    <div id="tabContentColores" class="app-card" style="padding: 1.25rem; display: none;">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Colores de Identificación</h2>
                    <p class="card-subtitle-text">Colores institucionales y categorías cromáticas de los vehículos</p>
                </div>
            </div>
            <button type="button" class="btn-action-edit" onclick="document.getElementById('btnOpenCreateColor').click();">
                + Agregar Color
            </button>
        </div>

        <div class="catalogos-table-wrap">
            <table class="catalogos-table">
                <thead>
                    <tr>
                        <th>Color</th>
                        <th>Código HEX</th>
                        <th>Vehículos Asignados</th>
                        <th style="text-align: right;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($colores as $c)
                        <tr>
                            <td>
                                <div class="color-preview-box">
                                    <span class="color-swatch-circle" style="background-color: {{ $c->hex }};"></span>
                                    <strong>{{ $c->nombre }}</strong>
                                </div>
                            </td>
                            <td>
                                <code style="background-color: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 0.8rem;">{{ $c->hex }}</code>
                            </td>
                            <td>
                                <span class="badge-count-pill">{{ $c->vehiculos_count }} vehículos</span>
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 0.4rem;">
                                    <button
                                        type="button"
                                        class="btn-action-edit"
                                        onclick="editarColor({{ $c->id }}, '{{ addslashes($c->nombre) }}', '{{ $c->hex }}')"
                                    >
                                        Editar
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-action-delete"
                                        onclick="eliminarColor({{ $c->id }}, '{{ addslashes($c->nombre) }}')"
                                    >
                                        Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="text-align: center; color: #7A7A5C; padding: 2rem;">
                                No hay colores registrados. Inicie agregando uno nuevo.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR MARCA -->
    <div class="modal-overlay" id="modalMarca" role="dialog" aria-modal="true">
        <div class="modal-dialog-large" style="max-width: 500px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalMarcaTitle">Nueva Marca</h2>
                        <p class="modal-subtitle-text">Registro de fabricante de vehículos</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDirect('modalMarca')">×</button>
            </div>
            <form id="formMarca" method="POST" action="{{ route('vehiculos.marcas.store') }}">
                @csrf
                <div id="methodMarca"></div>
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="form-group-custom">
                        <label for="marca_nombre" class="form-label-custom">Nombre de la Marca <span class="req">*</span></label>
                        <input type="text" id="marca_nombre" name="nombre" class="form-control-custom" placeholder="Ej: Volvo, Scania, Mercedes-Benz" required>
                    </div>
                    <div class="form-group-custom">
                        <label for="marca_pais" class="form-label-custom">País de Origen</label>
                        <input type="text" id="marca_pais" name="pais" class="form-control-custom" placeholder="Ej: Suecia, Alemania, Japón">
                    </div>
                    <div class="form-group-custom">
                        <label for="marca_descripcion" class="form-label-custom">Descripción / Especialidad</label>
                        <textarea id="marca_descripcion" name="descripcion" class="form-control-custom" rows="2" placeholder="Detalles de la marca fabricante"></textarea>
                    </div>
                </div>
                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalDirect('modalMarca')">Cancelar</button>
                    <button type="submit" class="btn-modal-submit">Guardar Marca</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR MODELO -->
    <div class="modal-overlay" id="modalModelo" role="dialog" aria-modal="true">
        <div class="modal-dialog-large" style="max-width: 500px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalModeloTitle">Nuevo Modelo</h2>
                        <p class="modal-subtitle-text">Definición de modelo para la flota</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDirect('modalModelo')">×</button>
            </div>
            <form id="formModelo" method="POST" action="{{ route('vehiculos.modelos.store') }}">
                @csrf
                <div id="methodModelo"></div>
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="form-group-custom">
                        <label for="modelo_marca_id" class="form-label-custom">Marca Fabricante</label>
                        <select id="modelo_marca_id" name="marca_id" class="form-control-custom">
                            <option value="">-- Seleccionar marca del catálogo --</option>
                            @foreach ($marcas as $ma)
                                <option value="{{ $ma->id }}">{{ $ma->nombre }} ({{ $ma->pais ?? 'Intl' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group-custom">
                        <label for="modelo_nombre" class="form-label-custom">Nombre del Modelo <span class="req">*</span></label>
                        <input type="text" id="modelo_nombre" name="nombre" class="form-control-custom" placeholder="Ej: Volvo VM 270 6x2" required>
                    </div>
                    <div class="form-group-custom">
                        <label for="modelo_descripcion" class="form-label-custom">Descripción / Especificación</label>
                        <textarea id="modelo_descripcion" name="descripcion" class="form-control-custom" rows="2" placeholder="Detalles de la carrocería o chasis"></textarea>
                    </div>
                </div>
                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalDirect('modalModelo')">Cancelar</button>
                    <button type="submit" class="btn-modal-submit">Guardar Modelo</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR COLOR -->
    <div class="modal-overlay" id="modalColor" role="dialog" aria-modal="true">
        <div class="modal-dialog-large" style="max-width: 480px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalColorTitle">Nuevo Color</h2>
                        <p class="modal-subtitle-text">Registro de color institucional</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDirect('modalColor')">×</button>
            </div>
            <form id="formColor" method="POST" action="{{ route('vehiculos.colores.store') }}">
                @csrf
                <div id="methodColor"></div>
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="form-group-custom">
                        <label for="color_nombre" class="form-label-custom">Nombre del Color <span class="req">*</span></label>
                        <input type="text" id="color_nombre" name="nombre" class="form-control-custom" placeholder="Ej: Verde Ecológico" required>
                    </div>
                    <div class="form-group-custom">
                        <label for="color_hex" class="form-label-custom">Código Color (HEX) <span class="req">*</span></label>
                        <div style="display: flex; gap: 0.65rem; align-items: center;">
                            <input type="color" id="color_picker" value="#16a34a" style="width: 44px; height: 38px; padding: 2px; border-radius: 8px; border: 1px solid #d5e0cd; cursor: pointer;">
                            <input type="text" id="color_hex" name="hex" class="form-control-custom" value="#16a34a" style="flex: 1;" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalDirect('modalColor')">Cancelar</button>
                    <button type="submit" class="btn-modal-submit">Guardar Color</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DE CONFIRMACIÓN DE ELIMINACIÓN -->
    <div class="modal-overlay" id="modalConfirmDelete" role="dialog" aria-modal="true">
        <div class="modal-dialog-confirm">
            <div class="confirm-icon-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="confirm-title" id="confirmDeleteTitle">¿Eliminar registro?</h3>
            <p class="confirm-desc" id="confirmDeleteDesc">Esta acción eliminará el elemento del catálogo.</p>
            <form id="formConfirmDelete" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="confirm-actions-row">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalDirect('modalConfirmDelete')">Cancelar</button>
                    <button type="submit" class="btn-confirm-delete">Sí, eliminar</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    function switchCatalogTab(tab) {
        const btnMa = document.getElementById('tabBtnMarcas');
        const btnM = document.getElementById('tabBtnModelos');
        const btnC = document.getElementById('tabBtnColores');
        const contMa = document.getElementById('tabContentMarcas');
        const contM = document.getElementById('tabContentModelos');
        const contC = document.getElementById('tabContentColores');

        [btnMa, btnM, btnC].forEach(b => b?.classList.remove('active'));
        [contMa, contM, contC].forEach(c => { if(c) c.style.display = 'none'; });

        if (tab === 'marcas') {
            btnMa.classList.add('active');
            contMa.style.display = 'block';
        } else if (tab === 'modelos') {
            btnM.classList.add('active');
            contM.style.display = 'block';
        } else {
            btnC.classList.add('active');
            contC.style.display = 'block';
        }
    }

    function openModalDirect(id) {
        const el = document.getElementById(id);
        if (el) el.classList.add('active');
    }

    function closeModalDirect(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    }

    // Modal Marca
    document.getElementById('btnOpenCreateMarca')?.addEventListener('click', function () {
        const form = document.getElementById('formMarca');
        form.reset();
        form.action = "{{ route('vehiculos.marcas.store') }}";
        document.getElementById('methodMarca').innerHTML = '';
        document.getElementById('modalMarcaTitle').textContent = 'Nueva Marca';
        openModalDirect('modalMarca');
    });

    function editarMarca(id, nombre, pais, descripcion) {
        const form = document.getElementById('formMarca');
        form.action = `/vehiculos/catalogos/marcas/${id}`;
        document.getElementById('methodMarca').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalMarcaTitle').textContent = `Editar Marca: ${nombre}`;
        document.getElementById('marca_nombre').value = nombre;
        document.getElementById('marca_pais').value = pais;
        document.getElementById('marca_descripcion').value = descripcion;
        openModalDirect('modalMarca');
    }

    function eliminarMarca(id, nombre) {
        const form = document.getElementById('formConfirmDelete');
        form.action = `/vehiculos/catalogos/marcas/${id}`;
        document.getElementById('confirmDeleteTitle').textContent = '¿Eliminar Marca?';
        document.getElementById('confirmDeleteDesc').innerHTML = `Está a punto de eliminar la marca <strong>${nombre}</strong>. Solo es posible si no tiene modelos o vehículos asociados.`;
        openModalDirect('modalConfirmDelete');
    }

    // Modal Modelo
    document.getElementById('btnOpenCreateModelo')?.addEventListener('click', function () {
        const form = document.getElementById('formModelo');
        form.reset();
        form.action = "{{ route('vehiculos.modelos.store') }}";
        document.getElementById('methodModelo').innerHTML = '';
        document.getElementById('modalModeloTitle').textContent = 'Nuevo Modelo';
        openModalDirect('modalModelo');
    });

    function editarModelo(id, nombre, marcaId, marcaNombre, descripcion) {
        const form = document.getElementById('formModelo');
        form.action = `/vehiculos/catalogos/modelos/${id}`;
        document.getElementById('methodModelo').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalModeloTitle').textContent = `Editar Modelo: ${nombre}`;
        document.getElementById('modelo_nombre').value = nombre;
        document.getElementById('modelo_marca_id').value = marcaId || '';
        document.getElementById('modelo_descripcion').value = descripcion;
        openModalDirect('modalModelo');
    }

    function eliminarModelo(id, nombre) {
        const form = document.getElementById('formConfirmDelete');
        form.action = `/vehiculos/catalogos/modelos/${id}`;
        document.getElementById('confirmDeleteTitle').textContent = '¿Eliminar Modelo?';
        document.getElementById('confirmDeleteDesc').innerHTML = `Está a punto de eliminar el modelo <strong>${nombre}</strong>. Solo es posible si no tiene vehículos asociados.`;
        openModalDirect('modalConfirmDelete');
    }

    // Modal Color
    const colorPicker = document.getElementById('color_picker');
    const colorHex = document.getElementById('color_hex');

    if (colorPicker && colorHex) {
        colorPicker.addEventListener('input', function() {
            colorHex.value = this.value;
        });
        colorHex.addEventListener('input', function() {
            if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                colorPicker.value = this.value;
            }
        });
    }

    document.getElementById('btnOpenCreateColor')?.addEventListener('click', function () {
        const form = document.getElementById('formColor');
        form.reset();
        form.action = "{{ route('vehiculos.colores.store') }}";
        document.getElementById('methodColor').innerHTML = '';
        document.getElementById('modalColorTitle').textContent = 'Nuevo Color';
        if (colorPicker) colorPicker.value = '#16a34a';
        if (colorHex) colorHex.value = '#16a34a';
        openModalDirect('modalColor');
    });

    function editarColor(id, nombre, hex) {
        const form = document.getElementById('formColor');
        form.action = `/vehiculos/catalogos/colores/${id}`;
        document.getElementById('methodColor').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalColorTitle').textContent = `Editar Color: ${nombre}`;
        document.getElementById('color_nombre').value = nombre;
        document.getElementById('color_hex').value = hex;
        if (colorPicker) colorPicker.value = hex;
        openModalDirect('modalColor');
    }

    function eliminarColor(id, nombre) {
        const form = document.getElementById('formConfirmDelete');
        form.action = `/vehiculos/catalogos/colores/${id}`;
        document.getElementById('confirmDeleteTitle').textContent = '¿Eliminar Color?';
        document.getElementById('confirmDeleteDesc').innerHTML = `Está a punto de eliminar el color <strong>${nombre}</strong>. Solo es posible si no tiene vehículos asociados.`;
        openModalDirect('modalConfirmDelete');
    }

    // Cerrar al hacer clic en el backdrop
    document.querySelectorAll('.modal-overlay').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.remove('active');
            }
        });
    });
</script>
@endpush
