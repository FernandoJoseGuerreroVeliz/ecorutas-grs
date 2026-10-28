@extends('layouts.app')

@section('title', 'Registro de Vehículos - EcoRutas')

@push('styles')
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/css/vehiculos/vehiculos.css')
    @else
        <link rel="stylesheet" href="{{ asset('css/vehiculos/vehiculos.css') }}">
    @endif
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Registro de Vehículos</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="vehiculosInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="vehiculosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="vehiculosInfoPopover">
                    Validación de Placa (XXXXXX, XX-XXXX, XXX-XXX) y Galería con Imagen de Perfil
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('vehiculos.catalogos') }}" class="btn-page-secondary">
                <i class="fa-solid fa-gear"></i><span>Catálogos Base</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreateVehiculo">
                <i class="fa-solid fa-plus"></i><span>Registrar Vehículo</span>
            </button>
        </div>
    </div>

    @push('scripts')
    <script>
        // Popover de información de la página
        (function () {
            const btn = document.getElementById('vehiculosInfoBtn');
            const pop = document.getElementById('vehiculosInfoPopover');
            if (!btn || !pop) return;
            const setOpen = (open) => {
                pop.classList.toggle('is-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(!pop.classList.contains('is-open'));
            });
            document.addEventListener('click', (e) => { if (!pop.contains(e.target)) setOpen(false); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        })();
    </script>
    @endpush

    <!-- Mensajes de Sesión -->
    @if (session('success'))
        <div style="background-color: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-weight: 600; font-size: 0.9rem;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div style="background-color: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; font-size: 0.85rem;">
            <strong>Por favor revise los errores en el formulario:</strong>
            <ul style="margin-top: 0.5rem; padding-left: 1.25rem;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $estadoActual = in_array(request('estado'), $estadosDisponibles, true) ? request('estado') : 'Todos';
        $hayFiltros = filled(request('buscar')) || $estadoActual !== 'Todos';
    @endphp

    <!-- Barra de búsqueda, filtros de estado y selector de vista.
         Los filtros recargan la página con los parámetros en la URL para que la paginación funcione con todos los registros. -->
    <div class="vehiculos-toolbar-card">
        <form id="filtrosVehiculosForm" method="GET" action="{{ route('vehiculos.index') }}" class="vehiculos-toolbar-flex">
            <input type="hidden" name="estado" id="estadoInput" value="{{ $estadoActual }}">

            <!-- Barra de búsqueda -->
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchVehiculosInput"
                    name="buscar"
                    value="{{ request('buscar') }}"
                    class="vehiculos-search-input"
                    placeholder="Buscar por código, placa, marca, modelo o color..."
                    autocomplete="off"
                >
            </div>

            <!-- Filtro de estados -->
            <div class="vehiculos-filter-pills">
                @foreach ($estadosDisponibles as $estadoOpt)
                    <button type="button" class="filter-pill-btn {{ $estadoActual === $estadoOpt ? 'active' : '' }}" data-estado="{{ $estadoOpt }}">{{ $estadoOpt }}</button>
                @endforeach
            </div>

            <!-- Selector de vista: cuadrícula / lista (tabla Yajra) -->
            <div class="vehiculos-view-toggle" role="group" aria-label="Cambiar vista">
                <button type="button" class="view-toggle-btn active" id="btnViewCards" onclick="switchVehiculosView('cards')" title="Vista en cuadrícula" aria-label="Vista en cuadrícula">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" class="view-toggle-btn" id="btnViewTable" onclick="switchVehiculosView('table')" title="Vista en lista" aria-label="Vista en lista">
                    <i class="fa-solid fa-list-ul"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Contador de Unidades -->
    <div class="vehiculos-meta-info" id="vehiculosCounterText">
        {{ $vehiculos->count() }} de {{ $totalRegistrados }} vehículos
    </div>

    <!-- Grilla de Tarjetas (3 por fila, paginada) -->
    <div class="vehiculos-grid" id="vehiculosCardsGrid">
        @forelse ($vehiculos as $vehiculo)
            @php
                // Título "Marca Modelo" sin repetir la marca si el modelo ya la incluye (ej. "Volvo VM 270 6x2")
                $marcaNombre = trim((string) ($vehiculo->marca_nombre ?? ''));
                $modeloNombre = (string) $vehiculo->modelo_nombre;
                $tituloVehiculo = ($marcaNombre !== '' && ! str_contains(mb_strtolower($modeloNombre), mb_strtolower($marcaNombre)))
                    ? $marcaNombre.' '.$modeloNombre
                    : $modeloNombre;
            @endphp
            <div
                class="vehiculo-card"
                data-id="{{ $vehiculo->id }}"
                data-status="{{ $vehiculo->estado }}"
            >
                <!-- Cabecera de la Tarjeta con Foto y Badges -->
                <div class="vehiculo-card-cover">
                    <span class="vehiculo-badge-codigo">{{ $vehiculo->codigo ?? ('V-' . str_pad($vehiculo->id, 3, '0', STR_PAD_LEFT)) }}</span>
                    <span class="vehiculo-badge-placa">Placa: {{ $vehiculo->placa }}</span>
                    <img
                        id="cardImg_{{ $vehiculo->id }}"
                        src="{{ $vehiculo->imagen_url }}"
                        alt="{{ $tituloVehiculo }}"
                        class="vehiculo-card-img"
                        onerror="this.onerror=null;this.src='{{ asset('storage/images/default-vehicle.jpg') }}';"
                    >
                </div>

                <!-- Cuerpo de la Tarjeta -->
                <div class="vehiculo-card-body">
                    <!-- Título (marca + modelo) y Estado -->
                    <div class="vehiculo-card-title-row">
                        <h2 class="vehiculo-card-title">{{ $tituloVehiculo }}</h2>
                        <span class="vehiculo-status-badge @if($vehiculo->estado === 'Disponible') status-disponible @elseif($vehiculo->estado === 'En recorrido') status-recorrido @else status-mantenimiento @endif">
                            <span class="vehiculo-status-dot"></span>
                            <span>{{ $vehiculo->estado }}</span>
                        </span>
                    </div>

                    <!-- Subtítulo -->
                    <div class="vehiculo-card-subtitle">
                        {{ $vehiculo->tipo_nombre }} • Año {{ $vehiculo->anio ?? date('Y') }}
                    </div>

                    <!-- Color y datos técnicos -->
                    <div class="vehiculo-card-details">
                        <div class="vehiculo-color-tag">
                            <span class="vehiculo-color-circle" style="background-color: {{ $vehiculo->color_hex }};"></span>
                            <span>{{ $vehiculo->color_nombre }}</span>
                        </div>

                        <div class="vehiculo-icons-row">
                            <span class="vehiculo-icon-item" title="Capacidad de personas (ocupantes)">
                                <i class="fa-solid fa-users"></i>
                                <span>Ocupantes: {{ $vehiculo->capacidad_personas ?? 3 }}</span>
                            </span>
                            <span class="vehiculo-icon-item" title="Capacidad de carga">
                                <i class="fa-solid fa-box"></i>
                                <span>Carga: {{ $vehiculo->capacidad }}@if($vehiculo->capacidad_carga_tn) ({{ (float)$vehiculo->capacidad_carga_tn }} Tn)@endif</span>
                            </span>
                            <span class="vehiculo-icon-item" title="Capacidad de combustible">
                                <i class="fa-solid fa-gas-pump"></i>
                                <span>Combustible: {{ $vehiculo->capacidad_combustible_formateada ?? ($vehiculo->capacidad_combustible ? ((float)$vehiculo->capacidad_combustible).' L' : '60 L') }}</span>
                            </span>
                            <span class="vehiculo-icon-item" title="Capacidad de compactación">
                                <i class="fa-solid fa-compress"></i>
                                <span>Compactación: {{ $vehiculo->capacidad_compactacion_formateada ?? ($vehiculo->capacidad_compactacion ? ((float)$vehiculo->capacidad_compactacion).' Tn' : '180 Tn') }}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Cambiar Estado Operativo Rápido -->
                    <div class="vehiculo-quick-status-wrap">
                        <div class="vehiculo-section-label">CAMBIAR ESTADO OPERATIVO</div>
                        <div class="vehiculo-status-buttons">
                            <button
                                type="button"
                                class="btn-status-switch @if($vehiculo->estado === 'Disponible') active-disponible @endif"
                                data-status-target="Disponible"
                            >
                                Disponible
                            </button>
                            <button
                                type="button"
                                class="btn-status-switch @if($vehiculo->estado === 'En recorrido') active-recorrido @endif"
                                data-status-target="En recorrido"
                            >
                                En recorrido
                            </button>
                            <button
                                type="button"
                                class="btn-status-switch @if($vehiculo->estado === 'Mantenimiento') active-mantenimiento @endif"
                                data-status-target="Mantenimiento"
                            >
                                Mantenimiento
                            </button>
                        </div>
                    </div>

                    <!-- Galería y Foto de Perfil (1 a muchas imágenes) -->
                    <div class="vehiculo-gallery-wrap">
                        <div class="vehiculo-section-label">GALERÍA Y FOTO DE PERFIL ({{ $vehiculo->imagenes->count() }})</div>
                        <div class="vehiculo-gallery-thumbs" id="cardGallery_{{ $vehiculo->id }}">
                            @forelse ($vehiculo->imagenes as $img)
                                <div
                                    class="vehiculo-thumb-preview"
                                    style="@if($img->es_principal) border-color: #16a34a; box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.4); @else border-color: #d5e0cd; @endif"
                                    title="@if($img->es_principal) Foto de Portada @else Clic para ver foto @endif"
                                    onclick="switchCardCoverImage('{{ $vehiculo->id }}', '{{ $img->url }}')"
                                >
                                    <img
                                        src="{{ $img->url }}"
                                        alt="Foto vehículo"
                                        onerror="this.onerror=null;this.src='{{ asset('storage/images/default-vehicle.jpg') }}';"
                                    >
                                    @if($img->es_principal)
                                        <span class="card-thumb-principal-star" title="Foto de Portada">★</span>
                                    @endif
                                </div>
                            @empty
                                <div class="vehiculo-thumb-preview" title="Foto oficial por defecto" onclick="switchCardCoverImage('{{ $vehiculo->id }}', '{{ asset('storage/images/default-vehicle.jpg') }}')">
                                    <img src="{{ asset('storage/images/default-vehicle.jpg') }}" alt="Foto defecto" onerror="this.onerror=null;this.src='{{ asset('storage/images/default-vehicle.jpg') }}';">
                                </div>
                            @endforelse
                            <button type="button" class="vehiculo-thumb-add-btn btn-edit-vehiculo" data-id="{{ $vehiculo->id }}" title="Gestionar galería de fotos">
                                +
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Pie de la tarjeta: franja verde clara con Ver, Editar y Eliminar a la derecha -->
                <div class="vehiculo-card-footer">
                    <button
                        type="button"
                        class="btn-action-view btn-view-vehiculo"
                        data-id="{{ $vehiculo->id }}"
                        title="Ver detalles técnicos del vehículo"
                    >
                        <i class="fa-solid fa-eye"></i>
                        <span>Ver</span>
                    </button>
                    <button
                        type="button"
                        class="btn-action-edit btn-edit-vehiculo"
                        data-id="{{ $vehiculo->id }}"
                    >
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Editar</span>
                    </button>
                    <button
                        type="button"
                        class="btn-action-delete btn-delete-vehiculo"
                        data-id="{{ $vehiculo->id }}"
                        data-placa="{{ $vehiculo->placa }}"
                        data-modelo="{{ $tituloVehiculo }}"
                    >
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Eliminar</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="vehiculos-empty-state" id="vehiculosEmptyState">
                <div class="vehiculos-empty-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                    </svg>
                </div>
                @if ($hayFiltros)
                    <h3 class="vehiculos-empty-title">No se encontraron vehículos</h3>
                    <p class="vehiculos-empty-desc">Intente con otro término de búsqueda o cambie el filtro de estado seleccionado.</p>
                @else
                    <h3 class="vehiculos-empty-title">No hay vehículos registrados en este momento.</h3>
                    <p class="vehiculos-empty-desc">Comience registrando el primer vehículo de la flota municipal.</p>
                    <button type="button" class="btn-iniciar-recorrido" onclick="document.getElementById('btnOpenCreateVehiculo').click();">
                        <span>Registrar Vehículo Ahora</span>
                    </button>
                @endif
            </div>
        @endforelse
    </div>

    <!-- Paginación real del listado (reduce la carga de la consulta y el HTML renderizado) -->
    @if ($vehiculos->hasPages())
        <div class="vehiculos-pagination-wrap" id="vehiculosPaginationWrap" style="margin-top: 1.25rem;">
            {{ $vehiculos->onEachSide(1)->links() }}
        </div>
    @endif

    <!-- Vista Yajra DataTables de Vehículos -->
    <div id="vehiculosTableView" class="app-card" style="display: none; padding: 1.25rem; margin-top: 1rem;">
        <div class="catalogos-table-wrap">
            <table class="catalogos-table" id="tablaVehiculos" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 60px;">Foto</th>
                        <th>Código</th>
                        <th>Placa</th>
                        <th>Modelo / Fabricante</th>
                        <th>Tipo</th>
                        <th>Color</th>
                        <th>Estado</th>
                        <th style="text-align: right; width: 150px;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

    <!-- =======================================================================
         MODAL CREAR / EDITAR VEHÍCULO:
         Campos técnicos a la izquierda, Galería e Imagen grande a la derecha
         ======================================================================= -->
    <div class="modal-overlay" id="modalVehiculo" role="dialog" aria-modal="true" aria-labelledby="modalVehiculoTitle">
        <div class="modal-dialog-large">
            <!-- Cabecera del Modal -->
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17a2 2 0 100-4 2 2 0 000 4zm10 0a2 2 0 100-4 2 2 0 000 4zM3 9h12v7H3V9zm12 3h4l2 3v1h-6v-4z" />
                        </svg>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalVehiculoTitle">Registrar Nuevo Vehículo</h2>
                        <p class="modal-subtitle-text" id="modalVehiculoSubtitle">Complete la información técnica y visual de la unidad</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" id="btnCloseModalVehiculo" aria-label="Cerrar modal">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Formulario con Grilla de 2 Columnas -->
            <form id="modalVehiculoForm" method="POST" action="{{ route('vehiculos.store') }}" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <div id="modalMethodContainer"></div>
                <input type="hidden" name="vehiculo_id" id="field_id">
                <input type="hidden" name="set_principal_imagen_id" id="field_set_principal_imagen_id" value="">
                <input type="hidden" name="principal_imagen_index" id="field_principal_imagen_index" value="0">
                <input type="hidden" name="principal_imagen_name" id="field_principal_imagen_name" value="">
                <input type="hidden" name="principal_imagen_identifier" id="field_principal_imagen_identifier" value="">

                <div class="modal-body-scroll">
                    <div class="modal-form-grid">
                        <!-- COLUMNA IZQUIERDA: Campos Técnicos -->
                        <div class="form-left-col">
                            <!-- Fila 1: Código Interno | Placa * -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <label for="field_codigo" class="form-label-custom">Código Interno</label>
                                    <input
                                        type="text"
                                        id="field_codigo"
                                        name="codigo"
                                        class="form-control-custom"
                                        placeholder="Ej: V-001 (Automático si está vacío)"
                                        autocomplete="off"
                                        style="text-transform: uppercase;"
                                    >
                                </div>
                                <div class="form-group-custom">
                                    <label for="field_placa" class="form-label-custom">Placa <span class="req">*</span></label>
                                    <input
                                        type="text"
                                        id="field_placa"
                                        name="placa"
                                        class="form-control-custom"
                                        placeholder="Ej: EAB-123 (XXXXXX, XX-XXXX, XXX-XXX)"
                                        required
                                        autocomplete="off"
                                        style="text-transform: uppercase;"
                                        pattern="^([A-Za-z0-9]{6}|[A-Za-z0-9]{2}-[A-Za-z0-9]{4}|[A-Za-z0-9]{3}-[A-Za-z0-9]{3})$"
                                        title="Formatos válidos: XXXXXX, XX-XXXX o XXX-XXX"
                                    >
                                </div>
                            </div>

                            <!-- Fila 2: Modelo de la Flota * | Color de Identificación * -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <div class="form-label-header-flex">
                                        <label for="field_modelo_id" class="form-label-custom">Modelo de la Flota <span class="req">*</span></label>
                                        <a href="{{ route('vehiculos.catalogos') }}?tab=modelos" target="_blank" class="link-manage-catalog">+ Gestionar</a>
                                    </div>
                                    <select id="field_modelo_id" name="modelo_id" class="form-control-custom" required>
                                        <option value="">-- Seleccionar modelo --</option>
                                        @foreach ($modelos as $m)
                                            <option value="{{ $m->id }}" data-nombre="{{ $m->nombre }}">
                                                {{ $m->nombre }}@if(!str_contains(strtolower($m->nombre), strtolower($m->marca ?? '')) && !empty($m->marca)) ({{ $m->marca }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="form-group-custom">
                                    <div class="form-label-header-flex">
                                        <label class="form-label-custom">Color de Identificación <span class="req">*</span></label>
                                        <a href="{{ route('vehiculos.catalogos') }}?tab=colores" target="_blank" class="link-manage-catalog">+ Gestionar</a>
                                    </div>
                                    <div class="custom-color-select" id="customColorSelect">
                                        <input type="hidden" name="color_id" id="field_color_id" value="">
                                        <button type="button" class="custom-color-trigger" id="customColorTrigger" aria-haspopup="listbox" aria-expanded="false">
                                            <span class="custom-color-selected-preview">
                                                <span class="color-swatch-circle" id="selectedColorSwatch" style="background-color: #cbd5e1;"></span>
                                                <span class="color-swatch-name" id="selectedColorName">-- Seleccionar color --</span>
                                            </span>
                                            <svg class="custom-color-chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                        <div class="custom-color-menu" id="customColorMenu" role="listbox" tabindex="-1">
                                            @foreach ($colores as $c)
                                                <div class="custom-color-option" role="option" data-id="{{ $c->id }}" data-nombre="{{ $c->nombre }}" data-hex="{{ $c->hex }}">
                                                    <span class="color-swatch-circle" style="background-color: {{ $c->hex }};"></span>
                                                    <div class="color-option-info">
                                                        <span class="color-option-name">{{ $c->nombre }}</span>
                                                        <span class="color-option-hex">{{ $c->hex }}</span>
                                                    </div>
                                                    <span class="color-option-check">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 20 20" fill="currentColor">
                                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                                        </svg>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Fila 3: Tipo de Vehículo | Año de Fabricación -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <div class="form-label-header-flex">
                                        <label for="field_tipo_id" class="form-label-custom">Tipo de Vehículo</label>
                                        <a href="{{ route('vehiculos.catalogos') }}?tab=tipos" target="_blank" class="link-manage-catalog">+ Gestionar</a>
                                    </div>
                                    <select id="field_tipo_id" name="tipo_id" class="form-control-custom">
                                        <option value="">-- Seleccionar tipo --</option>
                                        @foreach ($tipos as $t)
                                            <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group-custom">
                                    <label for="field_anio" class="form-label-custom">Año de Fabricación</label>
                                    <input
                                        type="number"
                                        id="field_anio"
                                        name="anio"
                                        class="form-control-custom"
                                        placeholder="Ej: {{ date('Y') }}"
                                        min="1950"
                                        max="{{ date('Y') }}"
                                        value="{{ date('Y') }}"
                                    >
                                </div>
                            </div>

                            <!-- Fila 4: Capacidad de Carga (m³) * | Capacidad de Carga (Tn) -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <label for="field_capacidad" class="form-label-custom">Capacidad de Carga (m³) <span class="req">*</span></label>
                                    <input
                                        type="number"
                                        step="0.1"
                                        min="0"
                                        max="100"
                                        id="field_capacidad"
                                        name="capacidad"
                                        class="form-control-custom"
                                        placeholder="Ej: 15"
                                        required
                                        autocomplete="off"
                                    >
                                </div>
                                <div class="form-group-custom">
                                    <label for="field_capacidad_carga_tn" class="form-label-custom">Capacidad de Carga (Tn)</label>
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="99999"
                                        id="field_capacidad_carga_tn"
                                        name="capacidad_carga_tn"
                                        class="form-control-custom"
                                        placeholder="Ej: 9528 o 9.5"
                                        autocomplete="off"
                                    >
                                </div>
                            </div>

                            <!-- Fila 5: Capacidad de Combustible (L) * | Capacidad de Compactación (Tn) * -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <label for="field_capacidad_combustible" class="form-label-custom">Capacidad de Combustible (L) <span class="req">*</span></label>
                                    <input
                                        type="number"
                                        step="0.1"
                                        min="0"
                                        max="9999"
                                        id="field_capacidad_combustible"
                                        name="capacidad_combustible"
                                        class="form-control-custom"
                                        placeholder="Ej: 60"
                                        required
                                        autocomplete="off"
                                    >
                                </div>
                                <div class="form-group-custom">
                                    <label for="field_capacidad_compactacion" class="form-label-custom">Capacidad de Compactación (Tn) <span class="req">*</span></label>
                                    <input
                                        type="number"
                                        step="0.1"
                                        min="0"
                                        max="9999"
                                        id="field_capacidad_compactacion"
                                        name="capacidad_compactacion"
                                        class="form-control-custom"
                                        placeholder="Ej: 180"
                                        required
                                        autocomplete="off"
                                    >
                                </div>
                            </div>

                            <!-- Fila 6: Capacidad de Personas * | Estado Operativo * -->
                            <div class="form-row-two">
                                <div class="form-group-custom">
                                    <label for="field_capacidad_personas" class="form-label-custom">Capacidad de Personas <span class="req">*</span></label>
                                    <input
                                        type="number"
                                        step="1"
                                        min="1"
                                        max="20"
                                        id="field_capacidad_personas"
                                        name="capacidad_personas"
                                        class="form-control-custom"
                                        placeholder="Ej: 3"
                                        required
                                        autocomplete="off"
                                    >
                                </div>
                                <div class="form-group-custom">
                                    <label for="field_estado" class="form-label-custom">Estado Operativo <span class="req">*</span></label>
                                    <select id="field_estado" name="estado" class="form-control-custom" required>
                                        <option value="Disponible">● Disponible</option>
                                        <option value="En recorrido">● En recorrido</option>
                                        <option value="Mantenimiento">● Mantenimiento</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Fila 7: Descripción -->
                            <div class="form-group-custom">
                                <label for="field_descripcion" class="form-label-custom">Descripción</label>
                                <textarea
                                    id="field_descripcion"
                                    name="descripcion"
                                    class="form-control-custom"
                                    rows="2"
                                    placeholder="Ingrese la descripción u observaciones técnicas del vehículo..."
                                    style="resize: vertical; height: auto; min-height: 56px; line-height: 1.4; padding: 0.5rem 0.75rem;"
                                ></textarea>
                            </div>
                        </div>

                        <!-- COLUMNA DERECHA: Imagen Grande y Galería 1:N -->
                        <div class="form-right-col">
                            <div class="image-preview-panel">
                                <div class="image-preview-title">
                                    <span>Fotografía Principal</span>
                                    <span class="image-preview-badge" id="previewImageBadge">Portada Oficial</span>
                                </div>

                                <!-- Contenedor Grande de Imagen -->
                                <div class="image-preview-box" id="modalImagePreviewBox">
                                    <img
                                        id="modalImagePreview"
                                        class="image-preview-element"
                                        src="{{ asset('storage/images/default-vehicle.jpg') }}"
                                        alt="Vista previa del vehículo"
                                        onerror="this.onerror=null;this.src='{{ asset('storage/images/default-vehicle.jpg') }}';"
                                    >
                                    <div class="preview-actions-overlay" id="previewActionsOverlay">
                                        <button type="button" class="btn-make-cover" id="btnMakeCover" style="display: none;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                            <span>Establecer como Portada</span>
                                        </button>
                                        <div class="badge-current-cover" id="badgeCurrentCover" style="display: none;">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                            </svg>
                                            <span>Foto de Portada Actual</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Galería de Fotos del Vehículo (Múltiples) -->
                                <div>
                                    <div class="modal-gallery-header">
                                        <span class="vehiculo-section-label" style="margin-bottom: 0;">FOTOS DEL VEHÍCULO</span>
                                        <span id="modalGalleryCount" class="modal-gallery-count-badge">1 foto</span>
                                    </div>
                                    <div class="modal-gallery-tray" id="modalGalleryTray">
                                        <!-- Miniaturas renderizadas por JS -->
                                    </div>
                                </div>

                                <!-- Zona de Carga / Drag & Drop para una o varias imágenes -->
                                <div class="upload-dropzone" id="modalDropzone">
                                    <div class="upload-dropzone-icon">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div class="upload-dropzone-title">Haga clic o arrastre una o varias imágenes</div>
                                    <div class="upload-dropzone-sub">PNG, JPG o WEBP (máx. 5MB c/u). Permite selección múltiple.</div>
                                </div>

                                <input type="file" id="field_imagenes" name="imagenes[]" multiple accept="image/jpeg,image/png,image/webp" style="display: none;">

                                <!-- Opciones rápidas de fotografía -->
                                <div class="upload-actions-bar">
                                    <button type="button" class="btn-reset-default-img" id="btnResetDefaultImg">
                                        Restablecer imagen por defecto
                                    </button>
                                    <span class="form-helper-text" style="font-size: 0.7rem;">Si no se adjuntan fotos, se asigna la oficial.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer del Modal -->
                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" id="btnCancelModalVehiculo">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSubmitModalVehiculo">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Guardar Vehículo</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =======================================================================
         MODAL DE CONFIRMACIÓN DE ELIMINACIÓN
         ======================================================================= -->
    <div class="modal-overlay" id="modalDeleteConfirm" role="dialog" aria-modal="true" aria-labelledby="modalDeleteTitle">
        <div class="modal-dialog-confirm">
            <div class="confirm-icon-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="confirm-title" id="modalDeleteTitle">¿Eliminar este vehículo?</h3>
            <p class="confirm-desc">
                Está a punto de eliminar el vehículo con placa <strong id="deleteModalPlaca">---</strong> (<span id="deleteModalModelo">---</span>). Esta acción no se puede deshacer.
            </p>
            <form id="formDeleteVehiculo" method="POST" action="">
                @csrf
                @method('DELETE')
                <div class="confirm-actions-row">
                    <button type="button" class="btn-modal-cancel" id="btnCancelModalDelete">
                        Cancelar
                    </button>
                    <button type="submit" class="btn-confirm-delete">
                        Sí, eliminar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =======================================================================
         MODAL DE CONFIRMACIÓN PARA FOTOS (Eliminar o Restablecer)
         ======================================================================= -->
    <div class="modal-overlay modal-overlay-top" id="modalConfirmFoto" role="dialog" aria-modal="true" aria-labelledby="confirmFotoTitle" style="z-index: 1100;">
        <div class="modal-dialog-confirm">
            <div class="confirm-icon-wrap" id="confirmFotoIconWrap">
                <svg xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
            </div>
            <h3 class="confirm-title" id="confirmFotoTitle">¿Eliminar fotografía?</h3>
            <p class="confirm-desc" id="confirmFotoDesc">
                ¿Está seguro de que desea retirar esta fotografía del vehículo? Esta acción no se puede deshacer.
            </p>
            <div class="confirm-actions-row">
                <button type="button" class="btn-modal-cancel" id="btnCancelConfirmFoto">
                    Cancelar
                </button>
                <button type="button" class="btn-confirm-delete" id="btnAcceptConfirmFoto">
                    Sí, eliminar
                </button>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         MODAL DE CONFIRMACIÓN DE CAMBIO DE ESTADO OPERATIVO
         ======================================================================= -->
    <div class="modal-overlay" id="modalConfirmEstado" role="dialog" aria-modal="true" aria-labelledby="confirmEstadoTitle" style="z-index: 1050;">
        <div class="modal-dialog-confirm">
            <div class="confirm-icon-wrap" id="confirmEstadoIconWrap" style="background-color: #f1f7ed; color: #2E3B23;">
                <svg id="confirmEstadoIcon" xmlns="http://www.w3.org/2000/svg" width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <h3 class="confirm-title" id="confirmEstadoTitle">¿Cambiar estado operativo?</h3>
            <p class="confirm-desc" id="confirmEstadoDesc">
                ¿Está seguro de que desea cambiar el estado operativo del vehículo?
            </p>
            <div class="confirm-actions-row">
                <button type="button" class="btn-modal-cancel" id="btnCancelConfirmEstado">
                    Cancelar
                </button>
                <button type="button" class="btn-modal-submit" id="btnAcceptConfirmEstado">
                    Confirmar Cambio
                </button>
            </div>
        </div>
    </div>

    <!-- Contenedor flotante para Toast Notificaciones -->
    <div class="vehiculos-toast-container" id="vehiculosToastContainer"></div>
@endsection

@push('scripts')
    <script>
        function switchCardCoverImage(vehiculoId, imgUrl) {
            const img = document.getElementById(`cardImg_${vehiculoId}`);
            if (img) {
                img.style.opacity = '0.5';
                img.src = imgUrl;
                setTimeout(() => img.style.opacity = '1', 150);
            }
        }

        let dtVehiculos = null;
        const estadoFiltro = @json(request('estado', 'Todos'));
        const filtrosForm = document.getElementById('filtrosVehiculosForm');
        const searchInput = document.getElementById('searchVehiculosInput');

        // ---------- Filtros y búsqueda: recargan la página con los parámetros en la URL ----------
        document.querySelectorAll('.filter-pill-btn[data-estado]').forEach(pill => {
            pill.addEventListener('click', function () {
                document.getElementById('estadoInput').value = this.getAttribute('data-estado') || 'Todos';
                filtrosForm.submit();
            });
        });

        let timerBusqueda = null;
        searchInput.addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => {
                try { sessionStorage.setItem('vehiculosFocusBusqueda', '1'); } catch (e) {}
                filtrosForm.submit();
            }, 500);
        });
        filtrosForm.addEventListener('submit', () => clearTimeout(timerBusqueda));

        // Devuelve el cursor al buscador después de la recarga
        try {
            if (sessionStorage.getItem('vehiculosFocusBusqueda') === '1') {
                sessionStorage.removeItem('vehiculosFocusBusqueda');
                searchInput.focus();
                searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
            }
        } catch (e) {}

        // ---------- Vista en lista (DataTables) ----------
        function initVehiculosDataTable() {
            if (dtVehiculos) return;
            dtVehiculos = $('#tablaVehiculos').DataTable({
                processing: true,
                serverSide: true,
                dom: 'lrtip',
                search: { search: searchInput.value },
                ajax: {
                    url: "{{ route('vehiculos.data') }}",
                    data: function(d) {
                        d.estado = estadoFiltro;
                    }
                },
                columns: [
                    { data: 'foto_html', name: 'foto', orderable: false, searchable: false },
                    { data: 'codigo', name: 'codigo' },
                    { data: 'placa', name: 'placa' },
                    { data: 'modelo_nombre', name: 'modelo' },
                    { data: 'tipo', name: 'tipo' },
                    { data: 'color_badge', name: 'color' },
                    { data: 'estado_badge', name: 'estado' },
                    { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-right' }
                ],
                language: {
                    processing: "Cargando vehículos con Yajra DataTables...",
                    lengthMenu: "Mostrar _MENU_ vehículos",
                    info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_",
                    infoEmpty: "Mostrando 0 a 0 de 0 registros",
                    infoFiltered: "(filtrado de un total de _MAX_ registros)",
                    loadingRecords: "Cargando datos...",
                    zeroRecords: "No se encontraron vehículos coincidentes",
                    emptyTable: "No hay vehículos registrados en la flota",
                    paginate: {
                        first: "Primero",
                        previous: "Anterior",
                        next: "Siguiente",
                        last: "Último"
                    }
                },
                responsive: true,
                order: [[2, 'asc']]
            });
        }

        function switchVehiculosView(view) {
            const btnCards = document.getElementById('btnViewCards');
            const btnTable = document.getElementById('btnViewTable');
            const gridCards = document.getElementById('vehiculosCardsGrid');
            const tableView = document.getElementById('vehiculosTableView');
            const counterText = document.getElementById('vehiculosCounterText');
            const paginationWrap = document.getElementById('vehiculosPaginationWrap');

            if (view === 'cards') {
                btnCards?.classList.add('active');
                btnTable?.classList.remove('active');
                if (gridCards) gridCards.style.display = 'grid';
                if (tableView) tableView.style.display = 'none';
                if (counterText) counterText.style.display = 'block';
                if (paginationWrap) paginationWrap.style.display = 'block';
            } else {
                btnTable?.classList.add('active');
                btnCards?.classList.remove('active');
                if (gridCards) gridCards.style.display = 'none';
                if (tableView) tableView.style.display = 'block';
                if (counterText) counterText.style.display = 'none';
                if (paginationWrap) paginationWrap.style.display = 'none';

                initVehiculosDataTable();
                setTimeout(() => {
                    if (dtVehiculos) dtVehiculos.columns.adjust().responsive.recalc();
                }, 50);
            }

            try { sessionStorage.setItem('vehiculosView', view); } catch (e) {}
        }

        // Recordar la vista elegida después de recargar la página
        try {
            if (sessionStorage.getItem('vehiculosView') === 'table') switchVehiculosView('table');
        } catch (e) {}

        // ---------- Popover de información ----------
        (function () {
            const btn = document.getElementById('vehiculosInfoBtn');
            const pop = document.getElementById('vehiculosInfoPopover');
            if (!btn || !pop) return;
            const setOpen = (open) => {
                pop.classList.toggle('is-open', open);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            };
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                setOpen(!pop.classList.contains('is-open'));
            });
            document.addEventListener('click', (e) => { if (!pop.contains(e.target)) setOpen(false); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
        })();

        // Eliminación con SweetAlert2
        function eliminarVehiculoSweetAlert(id, placa) {
            AppAlert.confirm(`¿Está seguro de eliminar el vehículo con placa "${placa}"? Esta acción retirará todos sus registros y fotografías asociadas.`, '¿Eliminar Vehículo?', 'Sí, eliminar')
                .then(result => {
                    if (result.isConfirmed) {
                        AppAlert.loading('Eliminando vehículo...', 'Por favor espere mientras se completa el proceso');
                        const form = document.createElement('form');
                        form.method = 'POST';
                        form.action = `/vehiculos/${id}`;
                        form.innerHTML = `
                            <input type="hidden" name="_token" value="${document.querySelector('meta[name="csrf-token"]').content}">
                            <input type="hidden" name="_method" value="DELETE">
                        `;
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
        }
        window.eliminarVehiculoSweetAlert = eliminarVehiculoSweetAlert;
    </script>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite('resources/js/vehiculos/vehiculos.js')
    @else
        <script src="{{ asset('js/vehiculos/vehiculos.js') }}" defer></script>
    @endif
@endpush