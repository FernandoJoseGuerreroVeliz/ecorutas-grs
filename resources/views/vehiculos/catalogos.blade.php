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
            <h1 class="banner-title">Catálogos de Marcas, Modelos, Colores y Tipos</h1>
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
            <button type="button" class="btn-iniciar-recorrido" id="btnOpenCreateTipo" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #d5e0cd;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Tipo</span>
            </button>
        </div>
    </div>

    <!-- Mensajes de Sesión -->
    @if (session('success_marca') || session('success_modelo') || session('success_color') || session('success_tipo'))
        <div style="background-color: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-weight: 600; font-size: 0.9rem;">
            {{ session('success_marca') ?? session('success_modelo') ?? session('success_color') ?? session('success_tipo') }}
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
        <button type="button" class="catalogos-tab-btn" id="tabBtnTipos" onclick="switchCatalogTab('tipos')">
            Tipos de Vehículo ({{ count($tipos) }})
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
            <table class="catalogos-table" id="tablaMarcas" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 70px;">Logo</th>
                        <th>Marca</th>
                        <th>País de Origen</th>
                        <th>Descripción</th>
                        <th>Modelos</th>
                        <th>Vehículos</th>
                        <th style="text-align: right; width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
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
            <table class="catalogos-table" id="tablaModelos" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Modelo</th>
                        <th>Marca</th>
                        <th>Descripción</th>
                        <th>Vehículos Asignados</th>
                        <th style="text-align: right; width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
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
            <table class="catalogos-table" id="tablaColores" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Color</th>
                        <th>Código HEX</th>
                        <th>Vehículos Asignados</th>
                        <th style="text-align: right; width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECCIÓN 4: TIPOS DE VEHÍCULO -->
    <div id="tabContentTipos" class="app-card" style="padding: 1.25rem; display: none;">
        <div class="card-header-styled space-between">
            <div class="header-info-group">
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Tipos de Vehículo Registrados</h2>
                    <p class="card-subtitle-text">Clasificación operativa y funcional de las unidades de la flota</p>
                </div>
            </div>
            <button type="button" class="btn-action-edit" onclick="document.getElementById('btnOpenCreateTipo').click();">
                + Agregar Tipo
            </button>
        </div>

        <div class="catalogos-table-wrap">
            <table class="catalogos-table" id="tablaTipos" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Tipo de Vehículo</th>
                        <th>Descripción</th>
                        <th>Vehículos Asignados</th>
                        <th style="text-align: right; width: 140px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL CREAR / EDITAR MARCA -->
    <div class="modal-overlay" id="modalMarca" role="dialog" aria-modal="true">
        <div class="modal-dialog-large" style="max-width: 820px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalMarcaTitle">Nueva Marca</h2>
                        <p class="modal-subtitle-text">Registro y gestión visual de fabricante de vehículos</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDirect('modalMarca')">×</button>
            </div>
            <form id="formMarca" method="POST" action="{{ route('vehiculos.marcas.store') }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <div id="methodMarca"></div>
                <div class="modal-body-scroll">
                    <div id="modalMarcaErrorBox" style="display: none; background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem;"></div>
                    <div class="modal-form-grid" style="grid-template-columns: 1fr 1fr;">
                        <!-- COLUMNA IZQUIERDA: Campos de Texto -->
                        <div class="form-left-col">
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
                                <textarea id="marca_descripcion" name="descripcion" class="form-control-custom" rows="4" placeholder="Detalles de la marca fabricante o líneas de vehículos"></textarea>
                            </div>
                        </div>

                        <!-- COLUMNA DERECHA: Imagen / Logotipo Grande -->
                        <div class="form-right-col">
                            <div class="image-preview-panel">
                                <div class="image-preview-title">
                                    <span>Logotipo de la Marca</span>
                                    <span class="image-preview-badge">Vista Previa</span>
                                </div>

                                <div class="image-preview-box" id="marca_logo_preview_wrap" style="height: 185px; display: flex; align-items: center; justify-content: center; background-color: #ffffff; border: 1px solid #d5e0cd; position: relative;">
                                    <img
                                        id="marca_logo_preview"
                                        src=""
                                        alt="Vista previa del logotipo"
                                        style="max-width: 85%; max-height: 85%; object-fit: contain; display: none; transition: opacity 0.2s ease;"
                                    >
                                    <div id="marca_logo_placeholder" style="text-align: center; color: #94a3b8; padding: 1rem;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="46" height="46" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin: 0 auto 0.4rem; opacity: 0.5;">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <div style="font-size: 0.8rem; font-weight: 600; color: #7A7A5C;">Sin logotipo asignado</div>
                                        <div style="font-size: 0.72rem; color: #94a3b8; margin-top: 2px;">Cargue un archivo para visualizarlo</div>
                                    </div>
                                </div>

                                <div class="form-group-custom">
                                    <label for="marca_logo" class="form-label-custom">Cargar Logotipo / Imagen</label>
                                    <input
                                        type="file"
                                        id="marca_logo"
                                        name="logo"
                                        class="form-control-custom"
                                        accept="image/png,image/jpeg,image/jpg,image/webp,image/svg+xml"
                                    >
                                    <small class="form-helper-text">Formatos: PNG, JPG, WEBP, SVG (máx. 2MB)</small>
                                </div>

                                <div id="marca_eliminar_logo_wrap" style="display: none; padding-top: 0.15rem;">
                                    <label style="display: inline-flex; align-items: center; gap: 0.45rem; font-size: 0.82rem; color: #dc2626; cursor: pointer; font-weight: 600;">
                                        <input type="checkbox" id="marca_eliminar_logo" name="eliminar_logo" value="1" style="accent-color: #dc2626; cursor: pointer;">
                                        <span>Eliminar logotipo actual</span>
                                    </label>
                                </div>
                            </div>
                        </div>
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
                    <div id="modalModeloErrorBox" style="display: none; background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 0.25rem; font-size: 0.85rem;"></div>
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
                    <div id="modalColorErrorBox" style="display: none; background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 0.25rem; font-size: 0.85rem;"></div>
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

    <!-- MODAL CREAR / EDITAR TIPO DE VEHÍCULO -->
    <div class="modal-overlay" id="modalTipo" role="dialog" aria-modal="true">
        <div class="modal-dialog-large" style="max-width: 500px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalTipoTitle">Nuevo Tipo de Vehículo</h2>
                        <p class="modal-subtitle-text">Definición de clasificación vehicular</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDirect('modalTipo')">×</button>
            </div>
            <form id="formTipo" method="POST" action="{{ route('vehiculos.tipos.store') }}">
                @csrf
                <div id="methodTipo"></div>
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div id="modalTipoErrorBox" style="display: none; background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.75rem 1rem; border-radius: 8px; margin-bottom: 0.25rem; font-size: 0.85rem;"></div>
                    <div class="form-group-custom">
                        <label for="tipo_nombre" class="form-label-custom">Nombre del Tipo <span class="req">*</span></label>
                        <input type="text" id="tipo_nombre" name="nombre" class="form-control-custom" placeholder="Ej: Compactador 15m³, Barredora Mecánica" required>
                    </div>
                    <div class="form-group-custom">
                        <label for="tipo_descripcion" class="form-label-custom">Descripción / Especificación</label>
                        <textarea id="tipo_descripcion" name="descripcion" class="form-control-custom" rows="2" placeholder="Detalles de la función operativa del tipo de vehículo"></textarea>
                    </div>
                </div>
                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalDirect('modalTipo')">Cancelar</button>
                    <button type="submit" class="btn-modal-submit">Guardar Tipo</button>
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
    // Configuración en español para Yajra DataTables
    const dataTableSpanish = {
        processing: "Procesando registros con Yajra DataTables...",
        search: "Buscar:",
        lengthMenu: "Mostrar _MENU_ registros",
        info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_",
        infoEmpty: "Mostrando 0 a 0 de 0 registros",
        infoFiltered: "(filtrado de un total de _MAX_ registros)",
        loadingRecords: "Cargando datos...",
        zeroRecords: "No se encontraron resultados coincidentes",
        emptyTable: "No hay registros disponibles en el catálogo",
        paginate: {
            first: "Primero",
            previous: "Anterior",
            next: "Siguiente",
            last: "Último"
        }
    };

    // 1. Inicialización de Yajra DataTables para Marcas
    const dtMarcas = $('#tablaMarcas').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('vehiculos.marcas.data') }}",
        columns: [
            { data: 'logo_html', name: 'logo', orderable: false, searchable: false },
            { data: 'nombre', name: 'nombre' },
            { data: 'pais', name: 'pais' },
            { data: 'descripcion', name: 'descripcion' },
            { data: 'modelos_count', name: 'modelos_count', searchable: false },
            { data: 'vehiculos_count', name: 'vehiculos_count', searchable: false },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-right' }
        ],
        language: dataTableSpanish,
        responsive: true,
        order: [[1, 'asc']]
    });

    // 2. Inicialización de Yajra DataTables para Modelos
    const dtModelos = $('#tablaModelos').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('vehiculos.modelos.data') }}",
        columns: [
            { data: 'nombre', name: 'nombre' },
            { data: 'marca_badge', name: 'marca' },
            { data: 'descripcion', name: 'descripcion' },
            { data: 'vehiculos_count', name: 'vehiculos_count', searchable: false },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-right' }
        ],
        language: dataTableSpanish,
        responsive: true,
        order: [[0, 'asc']]
    });

    // 3. Inicialización de Yajra DataTables para Colores
    const dtColores = $('#tablaColores').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('vehiculos.colores.data') }}",
        columns: [
            { data: 'color_preview', name: 'nombre' },
            { data: 'hex', name: 'hex' },
            { data: 'vehiculos_count', name: 'vehiculos_count', searchable: false },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-right' }
        ],
        language: dataTableSpanish,
        responsive: true,
        order: [[0, 'asc']]
    });

    // 4. Inicialización de Yajra DataTables para Tipos de Vehículo
    const dtTipos = $('#tablaTipos').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('vehiculos.tipos.data') }}",
        columns: [
            { data: 'nombre', name: 'nombre' },
            { data: 'descripcion', name: 'descripcion' },
            { data: 'vehiculos_count', name: 'vehiculos_count', searchable: false },
            { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-right' }
        ],
        language: dataTableSpanish,
        responsive: true,
        order: [[0, 'asc']]
    });

    function switchCatalogTab(tab) {
        const btnMa = document.getElementById('tabBtnMarcas');
        const btnM = document.getElementById('tabBtnModelos');
        const btnC = document.getElementById('tabBtnColores');
        const btnT = document.getElementById('tabBtnTipos');
        const contMa = document.getElementById('tabContentMarcas');
        const contM = document.getElementById('tabContentModelos');
        const contC = document.getElementById('tabContentColores');
        const contT = document.getElementById('tabContentTipos');

        [btnMa, btnM, btnC, btnT].forEach(b => b?.classList.remove('active'));
        [contMa, contM, contC, contT].forEach(c => { if(c) c.style.display = 'none'; });

        if (tab === 'marcas') {
            btnMa?.classList.add('active');
            if (contMa) contMa.style.display = 'block';
            setTimeout(() => dtMarcas.columns.adjust().responsive.recalc(), 50);
        } else if (tab === 'modelos') {
            btnM?.classList.add('active');
            if (contM) contM.style.display = 'block';
            setTimeout(() => dtModelos.columns.adjust().responsive.recalc(), 50);
        } else if (tab === 'colores') {
            btnC?.classList.add('active');
            if (contC) contC.style.display = 'block';
            setTimeout(() => dtColores.columns.adjust().responsive.recalc(), 50);
        } else if (tab === 'tipos') {
            btnT?.classList.add('active');
            if (contT) contT.style.display = 'block';
            setTimeout(() => dtTipos.columns.adjust().responsive.recalc(), 50);
        }
    }

    // Activar pestaña según parámetro de URL (?tab=...) o flash session
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    if (tabParam && ['marcas', 'modelos', 'colores', 'tipos'].includes(tabParam)) {
        switchCatalogTab(tabParam);
    } else {
        @if (session('success_marca'))
            switchCatalogTab('marcas');
        @elseif (session('success_modelo'))
            switchCatalogTab('modelos');
        @elseif (session('success_color'))
            switchCatalogTab('colores');
        @elseif (session('success_tipo'))
            switchCatalogTab('tipos');
        @endif
    }

    function openModalDirect(id) {
        const el = document.getElementById(id);
        if (el) {
            const errBox = el.querySelector('[id$="ErrorBox"]');
            if (errBox) {
                errBox.style.display = 'none';
                errBox.innerHTML = '';
            }
            el.classList.add('active');
        }
    }

    function closeModalDirect(id) {
        const el = document.getElementById(id);
        if (el) el.classList.remove('active');
    }

    // Modal Marca: Manejo de imagen y preview
    const inputMarcaLogo = document.getElementById('marca_logo');
    const previewMarcaLogo = document.getElementById('marca_logo_preview');
    const placeholderMarcaLogo = document.getElementById('marca_logo_placeholder');
    const wrapEliminarLogo = document.getElementById('marca_eliminar_logo_wrap');
    const checkEliminarLogo = document.getElementById('marca_eliminar_logo');

    if (inputMarcaLogo) {
        inputMarcaLogo.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (previewMarcaLogo) {
                        previewMarcaLogo.src = e.target.result;
                        previewMarcaLogo.style.display = 'block';
                        previewMarcaLogo.style.opacity = '1';
                    }
                    if (placeholderMarcaLogo) placeholderMarcaLogo.style.display = 'none';
                    if (checkEliminarLogo) checkEliminarLogo.checked = false;
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    if (checkEliminarLogo) {
        checkEliminarLogo.addEventListener('change', function() {
            if (previewMarcaLogo) {
                previewMarcaLogo.style.opacity = this.checked ? '0.25' : '1';
            }
        });
    }

    document.getElementById('btnOpenCreateMarca')?.addEventListener('click', function () {
        const form = document.getElementById('formMarca');
        form.reset();
        form.action = "{{ route('vehiculos.marcas.store') }}";
        document.getElementById('methodMarca').innerHTML = '';
        document.getElementById('modalMarcaTitle').textContent = 'Nueva Marca';
        if (previewMarcaLogo) {
            previewMarcaLogo.src = '';
            previewMarcaLogo.style.display = 'none';
            previewMarcaLogo.style.opacity = '1';
        }
        if (placeholderMarcaLogo) placeholderMarcaLogo.style.display = 'block';
        if (wrapEliminarLogo) wrapEliminarLogo.style.display = 'none';
        if (checkEliminarLogo) checkEliminarLogo.checked = false;
        openModalDirect('modalMarca');
    });

    function editarMarca(id, nombre, pais, descripcion, logoUrl) {
        const form = document.getElementById('formMarca');
        form.action = `/vehiculos/catalogos/marcas/${id}`;
        document.getElementById('methodMarca').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalMarcaTitle').textContent = `Editar Marca: ${nombre}`;
        document.getElementById('marca_nombre').value = nombre;
        document.getElementById('marca_pais').value = pais || '';
        document.getElementById('marca_descripcion').value = descripcion || '';

        if (inputMarcaLogo) inputMarcaLogo.value = '';
        if (checkEliminarLogo) checkEliminarLogo.checked = false;

        if (logoUrl) {
            if (previewMarcaLogo) {
                previewMarcaLogo.src = logoUrl;
                previewMarcaLogo.style.display = 'block';
                previewMarcaLogo.style.opacity = '1';
            }
            if (placeholderMarcaLogo) placeholderMarcaLogo.style.display = 'none';
            if (wrapEliminarLogo) wrapEliminarLogo.style.display = 'block';
        } else {
            if (previewMarcaLogo) {
                previewMarcaLogo.src = '';
                previewMarcaLogo.style.display = 'none';
                previewMarcaLogo.style.opacity = '1';
            }
            if (placeholderMarcaLogo) placeholderMarcaLogo.style.display = 'block';
            if (wrapEliminarLogo) wrapEliminarLogo.style.display = 'none';
        }

        openModalDirect('modalMarca');
    }

    function editarMarcaModal(btn) {
        const d = btn.dataset;
        editarMarca(d.id, d.nombre, d.pais, d.descripcion, d.logo);
    }

    function eliminarMarca(id, nombre) {
        AppAlert.confirm(`¿Está seguro de eliminar la marca "${nombre}"? Solo es posible si no tiene modelos o vehículos asociados.`, '¿Eliminar Marca?', 'Sí, eliminar')
            .then(result => {
                if (result.isConfirmed) {
                    AppAlert.loading('Eliminando marca...', 'Por favor espere...');
                    fetch(`/vehiculos/catalogos/marcas/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    })
                    .then(r => r.json().then(data => ({ status: r.status, data })))
                    .then(({ status, data }) => {
                        if (status === 200 && data.success) {
                            AppAlert.success(data.message || 'Marca eliminada correctamente');
                            dtMarcas.ajax.reload(null, false);
                        } else {
                            AppAlert.error(data.message || 'No se pudo eliminar la marca');
                        }
                    })
                    .catch(() => AppAlert.error('Error de comunicación con el servidor.'));
                }
            });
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
        document.getElementById('modelo_descripcion').value = descripcion || '';
        openModalDirect('modalModelo');
    }

    function editarModeloModal(btn) {
        const d = btn.dataset;
        editarModelo(d.id, d.nombre, d.marcaId, d.marcaNombre, d.descripcion);
    }

    function eliminarModelo(id, nombre) {
        AppAlert.confirm(`¿Está seguro de eliminar el modelo "${nombre}"? Solo es posible si no tiene vehículos asociados.`, '¿Eliminar Modelo?', 'Sí, eliminar')
            .then(result => {
                if (result.isConfirmed) {
                    AppAlert.loading('Eliminando modelo...', 'Por favor espere...');
                    fetch(`/vehiculos/catalogos/modelos/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    })
                    .then(r => r.json().then(data => ({ status: r.status, data })))
                    .then(({ status, data }) => {
                        if (status === 200 && data.success) {
                            AppAlert.success(data.message || 'Modelo eliminado correctamente');
                            dtModelos.ajax.reload(null, false);
                        } else {
                            AppAlert.error(data.message || 'No se pudo eliminar el modelo');
                        }
                    })
                    .catch(() => AppAlert.error('Error de comunicación con el servidor.'));
                }
            });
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

    function editarColorModal(btn) {
        const d = btn.dataset;
        editarColor(d.id, d.nombre, d.hex);
    }

    function eliminarColor(id, nombre) {
        AppAlert.confirm(`¿Está seguro de eliminar el color "${nombre}"? Solo es posible si no tiene vehículos asociados.`, '¿Eliminar Color?', 'Sí, eliminar')
            .then(result => {
                if (result.isConfirmed) {
                    AppAlert.loading('Eliminando color...', 'Por favor espere...');
                    fetch(`/vehiculos/catalogos/colores/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    })
                    .then(r => r.json().then(data => ({ status: r.status, data })))
                    .then(({ status, data }) => {
                        if (status === 200 && data.success) {
                            AppAlert.success(data.message || 'Color eliminado correctamente');
                            dtColores.ajax.reload(null, false);
                        } else {
                            AppAlert.error(data.message || 'No se pudo eliminar el color');
                        }
                    })
                    .catch(() => AppAlert.error('Error de comunicación con el servidor.'));
                }
            });
    }

    // Modal Tipo de Vehículo
    document.getElementById('btnOpenCreateTipo')?.addEventListener('click', function () {
        const form = document.getElementById('formTipo');
        form.reset();
        form.action = "{{ route('vehiculos.tipos.store') }}";
        document.getElementById('methodTipo').innerHTML = '';
        document.getElementById('modalTipoTitle').textContent = 'Nuevo Tipo de Vehículo';
        openModalDirect('modalTipo');
    });

    function editarTipo(id, nombre, descripcion) {
        const form = document.getElementById('formTipo');
        form.action = `/vehiculos/catalogos/tipos/${id}`;
        document.getElementById('methodTipo').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalTipoTitle').textContent = `Editar Tipo: ${nombre}`;
        document.getElementById('tipo_nombre').value = nombre;
        document.getElementById('tipo_descripcion').value = descripcion || '';
        openModalDirect('modalTipo');
    }

    function editarTipoModal(btn) {
        const d = btn.dataset;
        editarTipo(d.id, d.nombre, d.descripcion);
    }

    function eliminarTipo(id, nombre) {
        AppAlert.confirm(`¿Está seguro de eliminar el tipo de vehículo "${nombre}"? Solo es posible si no tiene vehículos asociados.`, '¿Eliminar Tipo?', 'Sí, eliminar')
            .then(result => {
                if (result.isConfirmed) {
                    AppAlert.loading('Eliminando tipo...', 'Por favor espere...');
                    fetch(`/vehiculos/catalogos/tipos/${id}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: new URLSearchParams({ '_method': 'DELETE' })
                    })
                    .then(r => r.json().then(data => ({ status: r.status, data })))
                    .then(({ status, data }) => {
                        if (status === 200 && data.success) {
                            AppAlert.success(data.message || 'Tipo de vehículo eliminado correctamente');
                            dtTipos.ajax.reload(null, false);
                        } else {
                            AppAlert.error(data.message || 'No se pudo eliminar el tipo');
                        }
                    })
                    .catch(() => AppAlert.error('Error de comunicación con el servidor.'));
                }
            });
    }

    // Manejo de envío AJAX con SweetAlert2 para feedback y recarga de Yajra DataTables
    function setupCatalogAjaxForm(formId, modalId, errorBoxId, tabName, dtTable) {
        const form = document.getElementById(formId);
        const errorBox = document.getElementById(errorBoxId);
        if (!form) return;

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            if (errorBox) {
                errorBox.style.display = 'none';
                errorBox.innerHTML = '';
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            const origBtnText = submitBtn ? submitBtn.innerHTML : '';
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = 'Guardando...';
            }

            // Notificación SweetAlert2 de carga
            AppAlert.loading('Guardando...', 'Procesando los datos en el sistema...');

            const formData = new FormData(form);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: formData
                });

                const data = await response.json().catch(() => ({}));

                if (response.ok && data.success) {
                    AppAlert.success(data.message || 'Registro guardado exitosamente.');
                    closeModalDirect(modalId);
                    form.reset();
                    if (formId === 'formMarca') {
                        if (previewMarcaLogo) {
                            previewMarcaLogo.src = '';
                            previewMarcaLogo.style.display = 'none';
                        }
                        if (placeholderMarcaLogo) placeholderMarcaLogo.style.display = 'block';
                        if (wrapEliminarLogo) wrapEliminarLogo.style.display = 'none';
                    }
                    if (dtTable) {
                        dtTable.ajax.reload(null, false);
                    }
                    return;
                }

                if (response.status === 422 && data.errors) {
                    let html = '<strong>Por favor corrija los siguientes errores:</strong><ul style="margin: 0.35rem 0 0; padding-left: 1.25rem;">';
                    let swalHtml = '<ul style="text-align: left; margin: 0.5rem 0 0 1rem;">';
                    for (const field in data.errors) {
                        data.errors[field].forEach(err => {
                            html += `<li>${err}</li>`;
                            swalHtml += `<li>${err}</li>`;
                        });
                    }
                    html += '</ul>';
                    swalHtml += '</ul>';

                    if (errorBox) {
                        errorBox.innerHTML = html;
                        errorBox.style.display = 'block';
                    }
                    AppAlert.error(swalHtml, 'Errores de validación');
                } else {
                    const message = data.message || 'Ocurrió un error inesperado al procesar la solicitud.';
                    if (errorBox) {
                        errorBox.innerHTML = `<strong>Error:</strong> ${message}`;
                        errorBox.style.display = 'block';
                    }
                    AppAlert.error(message, 'No se pudo guardar');
                }
            } catch (err) {
                console.error(err);
                if (errorBox) {
                    errorBox.innerHTML = '<strong>Error de conexión:</strong> No se pudo comunicar con el servidor.';
                    errorBox.style.display = 'block';
                }
                AppAlert.error('No se pudo establecer conexión con el servidor.', 'Error de red');
            } finally {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = origBtnText;
                }
            }
        });
    }

    setupCatalogAjaxForm('formMarca', 'modalMarca', 'modalMarcaErrorBox', 'marcas', dtMarcas);
    setupCatalogAjaxForm('formModelo', 'modalModelo', 'modalModeloErrorBox', 'modelos', dtModelos);
    setupCatalogAjaxForm('formColor', 'modalColor', 'modalColorErrorBox', 'colores', dtColores);
    setupCatalogAjaxForm('formTipo', 'modalTipo', 'modalTipoErrorBox', 'tipos', dtTipos);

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
