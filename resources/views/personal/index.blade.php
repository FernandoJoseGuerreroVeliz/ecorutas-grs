@extends('layouts.app')

@section('title', 'Directorio de Personal - EcoRutas')

@push('styles')
    <style>
        /* ---------- Tarjeta de colaborador ---------- */
        .personal-card-main {
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            padding: 1.15rem 1.25rem;
            flex: 1;
        }
        .personal-avatar {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            flex-shrink: 0;
            overflow: hidden;
            background-color: #6B8F47;
            color: #ffffff;
            border: 2px solid #d5e0cd;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.15rem;
            font-weight: 700;
        }
        .personal-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .personal-card-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .personal-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .personal-card-name {
            font-size: 1rem;
            font-weight: 800;
            color: #2E3B23;
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .personal-card-email {
            font-size: 0.78rem;
            font-weight: 600;
            color: #15803d;
            margin: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .personal-card-meta {
            font-size: 0.75rem;
            color: #64748b;
            font-family: monospace;
            margin: 0;
        }
        .badge-estado {
            display: inline-block;
            flex-shrink: 0;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
        }
        .badge-estado-activo {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .badge-estado-inactivo {
            background-color: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .badge-tipo-personal {
            align-self: flex-start;
            background-color: #e0f2fe;
            color: #0369a1;
            padding: 2px 10px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        /* ---------- Formulario del modal ---------- */
        .personal-form-grid {
            display: grid;
            grid-template-columns: 1fr 280px;
            gap: 1.5rem;
        }
        .personal-form-fields {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
        }
        .personal-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
            align-items: start;
        }
        @media (max-width: 860px) {
            .personal-form-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 560px) {
            .personal-form-row { grid-template-columns: 1fr; }
        }
        .personal-photo-box {
            width: 100%;
            height: 260px;
            border: 2px dashed #6B8F47;
            border-radius: 12px;
            background-color: rgba(107, 143, 71, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            overflow: hidden;
            transition: background-color 0.15s ease;
        }
        .personal-photo-box:hover {
            background-color: rgba(107, 143, 71, 0.12);
        }
        .personal-photo-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .personal-photo-placeholder {
            text-align: center;
            padding: 1rem;
            color: #7A7A5C;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .personal-photo-placeholder i {
            display: block;
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            color: #6B8F47;
        }
        .form-hint {
            font-size: 0.72rem;
            color: #7A7A5C;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Lista de Personal</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="personalInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="personalInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="personalInfoPopover">
                    Registro y administración de conductores, ayudantes de recojo y supervisores operacionales.
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('personal.tipos.index') }}" class="btn-page-secondary">
                <i class="fa-solid fa-id-badge"></i><span>Catálogos de Tipo</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreatePersonal">
                <i class="fa-solid fa-plus"></i><span>Personal</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda, filtros y selector de vista.
         Los filtros recargan la página con los parámetros en la URL para que la paginación funcione con todos los registros. -->
    <div class="vehiculos-toolbar-card">
        <form id="filtrosPersonalForm" method="GET" action="{{ route('personal.index') }}" class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchPersonalInput"
                    name="buscar"
                    value="{{ request('buscar') }}"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre, DNI o email..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterEstado">Estado:</label>
                    <select id="filterEstado" name="estado" class="toolbar-select">
                        <option value="Todos">Todos los estados</option>
                        <option value="Activo" @selected(request('estado') === 'Activo')>Activo</option>
                        <option value="Inactivo" @selected(request('estado') === 'Inactivo')>Inactivo</option>
                    </select>
                </div>

                <div class="toolbar-filter">
                    <label for="filterTipo">Tipo:</label>
                    <select id="filterTipo" name="tipo_id" class="toolbar-select">
                        <option value="">Todos los tipos</option>
                        @foreach ($tipos as $t)
                            <option value="{{ $t->id }}" @selected((string) request('tipo_id') === (string) $t->id)>{{ $t->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="vehiculos-view-toggle" role="group" aria-label="Cambiar vista">
                <button type="button" class="view-toggle-btn active" id="btnViewCards" onclick="switchPersonalView('cards')" title="Vista en cuadrícula" aria-label="Vista en cuadrícula">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" class="view-toggle-btn" id="btnViewTable" onclick="switchPersonalView('table')" title="Vista en lista" aria-label="Vista en lista">
                    <i class="fa-solid fa-list-ul"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Contador -->
    <div class="vehiculos-meta-info" id="personalCounterText">
        {{ $personales->count() }} de {{ $personales->total() }} colaboradores
    </div>

    <!-- Vista en tarjetas (3 por fila, paginada) -->
    <div class="cards-grid" id="personalCardsGrid">
        @forelse ($personales as $personal)
            @php
                $nombreCompleto = trim($personal->nombres.' '.$personal->apellidos);
                $iniciales = mb_strtoupper(mb_substr($personal->nombres, 0, 1).mb_substr($personal->apellidos, 0, 1));
                $personalJs = $personal->only([
                    'id', 'dni', 'tipo_personal_id', 'nombres', 'apellidos', 'fecha_nacimiento',
                    'telefono', 'email', 'estado', 'direccion', 'licencia', 'foto',
                ]);
                $personalJs['foto_url'] = $personal->foto_url;
            @endphp
            <div class="item-card" id="personal-card-{{ $personal->id }}" data-id="{{ $personal->id }}">
                <div class="personal-card-main">
                    <div class="personal-avatar">
                        @if ($personal->foto)
                            <img src="{{ $personal->foto_url }}" alt="{{ $nombreCompleto }}">
                        @else
                            {{ $iniciales }}
                        @endif
                    </div>

                    <div class="personal-card-info">
                        <div class="personal-card-top">
                            <h3 class="personal-card-name" title="{{ $nombreCompleto }}">{{ $nombreCompleto }}</h3>
                            <span class="badge-estado {{ $personal->estado === 'Activo' ? 'badge-estado-activo' : 'badge-estado-inactivo' }}">{{ $personal->estado }}</span>
                        </div>
                        <p class="personal-card-email"><i class="fa-regular fa-envelope"></i> {{ $personal->email }}</p>
                        <p class="personal-card-meta">DNI: {{ $personal->dni }} • Licencia: {{ $personal->licencia ?: 'No aplica' }}</p>
                        <span class="badge-tipo-personal">{{ $personal->tipoPersonal->nombre ?? 'N/A' }}</span>
                    </div>
                </div>

                <div class="item-card-footer">
                    <button type="button" class="btn-action-edit btn-edit-personal" data-personal="{{ json_encode($personalJs) }}">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Editar</span>
                    </button>
                    <button type="button" class="btn-action-delete btn-delete-personal" data-id="{{ $personal->id }}" data-nombre="{{ $nombreCompleto }}">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Eliminar</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="vehiculos-empty-state">
                <h3 class="vehiculos-empty-title">No se encontraron colaboradores</h3>
                <p class="vehiculos-empty-desc">Pruebe con otro término de búsqueda o cambie los filtros.</p>
            </div>
        @endforelse
    </div>

    <!-- Paginación de las tarjetas -->
    @if ($personales->hasPages())
        <div id="personalPaginationWrap" style="margin-top: 1.25rem;">
            {{ $personales->onEachSide(1)->links() }}
        </div>
    @endif

    <!-- Vista en lista (Yajra DataTables) -->
    <div id="personalTableView" class="app-card" style="display: none; padding: 1.25rem; margin-top: 1rem;">
        <div class="catalogos-table-wrap">
            <table id="personalTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 45px;">Foto</th>
                        <th>DNI</th>
                        <th>Nombres</th>
                        <th>Apellidos</th>
                        <th>Email</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Creación</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal crear / editar -->
    <div class="modal-overlay" id="modalPersonal" role="dialog" aria-modal="true" aria-labelledby="modalPersonalTitle">
        <div class="modal-dialog-large" style="max-width: 880px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-user-plus"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalPersonalTitle">Nuevo Personal</h2>
                        <p class="modal-subtitle-text">Registro de datos personales y laborales del colaborador</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalPersonal()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formPersonal" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="personal_id" name="personal_id">

                <div class="modal-body-scroll">
                    <div class="personal-form-grid">
                        <!-- Columna izquierda: datos -->
                        <div class="personal-form-fields">
                            <div class="personal-form-row">
                                <div class="form-group-custom">
                                    <label for="dni" class="form-label-custom">DNI <span class="req">*</span></label>
                                    <input type="text" id="dni" name="dni" maxlength="8" class="form-control-custom" placeholder="12345678" required autocomplete="off">
                                    <span class="form-error-text" id="err_dni"></span>
                                </div>
                                <div class="form-group-custom">
                                    <label for="tipo_personal_id" class="form-label-custom">Tipo de Personal <span class="req">*</span></label>
                                    <select id="tipo_personal_id" name="tipo_personal_id" class="form-control-custom" required>
                                        <option value="">Seleccione un tipo</option>
                                        @foreach ($tipos as $t)
                                            <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                                        @endforeach
                                    </select>
                                    <span class="form-error-text" id="err_tipo_personal_id"></span>
                                </div>
                            </div>

                            <div class="personal-form-row">
                                <div class="form-group-custom">
                                    <label for="nombres" class="form-label-custom">Nombres <span class="req">*</span></label>
                                    <input type="text" id="nombres" name="nombres" class="form-control-custom" placeholder="Ingrese los nombres" required autocomplete="off">
                                    <span class="form-error-text" id="err_nombres"></span>
                                </div>
                                <div class="form-group-custom">
                                    <label for="apellidos" class="form-label-custom">Apellidos <span class="req">*</span></label>
                                    <input type="text" id="apellidos" name="apellidos" class="form-control-custom" placeholder="Ingrese los apellidos" required autocomplete="off">
                                    <span class="form-error-text" id="err_apellidos"></span>
                                </div>
                            </div>

                            <div class="personal-form-row">
                                <div class="form-group-custom">
                                    <label for="fecha_nacimiento" class="form-label-custom">Fecha de Nacimiento <span class="req">*</span></label>
                                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control-custom" required>
                                    <span class="form-error-text" id="err_fecha_nacimiento"></span>
                                </div>
                                <div class="form-group-custom">
                                    <label for="telefono" class="form-label-custom">Teléfono</label>
                                    <input type="text" id="telefono" name="telefono" maxlength="9" class="form-control-custom" placeholder="987654321" autocomplete="off" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 9);">
                                    <span class="form-error-text" id="err_telefono"></span>
                                </div>
                            </div>

                            <div class="personal-form-row">
                                <div class="form-group-custom">
                                    <label for="email" class="form-label-custom">Email <span class="req">*</span></label>
                                    <input type="email" id="email" name="email" class="form-control-custom" placeholder="personal@ejemplo.com" required autocomplete="off">
                                    <span class="form-error-text" id="err_email"></span>
                                </div>
                                <div class="form-group-custom">
                                    <label for="estado" class="form-label-custom">Estado <span class="req">*</span></label>
                                    <select id="estado" name="estado" class="form-control-custom" required>
                                        <option value="Activo">Activo</option>
                                        <option value="Inactivo">Inactivo</option>
                                    </select>
                                </div>
                            </div>

                            <div class="personal-form-row">
                                <div class="form-group-custom">
                                    <label for="password" class="form-label-custom">Contraseña <span class="req">*</span></label>
                                    <input type="password" id="password" name="password" class="form-control-custom" placeholder="Mínimo 6 caracteres" autocomplete="new-password">
                                    <span class="form-hint" id="passHelpText"></span>
                                    <span class="form-error-text" id="err_password"></span>
                                </div>
                                <div id="licenciaContainer" style="display: none;">
                                    <div class="form-group-custom">
                                        <label for="licencia" class="form-label-custom">Licencia (Conductor)</label>
                                        <input type="text" id="licencia" name="licencia" maxlength="9" class="form-control-custom" placeholder="Ej. Q12345678" autocomplete="off" style="text-transform: uppercase;">
                                        <span class="form-error-text" id="err_licencia"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group-custom">
                                <label for="direccion" class="form-label-custom">Dirección <span class="req">*</span></label>
                                <input type="text" id="direccion" name="direccion" class="form-control-custom" placeholder="Av. Principal 123, Distrito, Ciudad" required autocomplete="off">
                                <span class="form-error-text" id="err_direccion"></span>
                            </div>
                        </div>

                        <!-- Columna derecha: foto -->
                        <div>
                            <label class="form-label-custom" style="margin-bottom: 0.5rem; display: block;">Foto de Perfil</label>
                            <div class="personal-photo-box" id="photoContainer" onclick="document.getElementById('fotoInput').click()">
                                <img id="photoPreview" alt="Vista previa de la foto" style="display: none;">
                                <div class="personal-photo-placeholder" id="photoPlaceholder">
                                    <i class="fa-regular fa-image"></i>
                                    Haga clic para seleccionar una imagen
                                </div>
                            </div>
                            <input type="file" id="fotoInput" name="foto" accept="image/*" style="display: none;" onchange="previewImage(this)">
                            <span class="form-error-text" id="err_foto" style="display: block; margin-top: 0.4rem;"></span>
                        </div>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalPersonal()">Cancelar</button>
                    <button type="submit" class="btn-modal-submit" id="btnSavePersonal">
                        <i class="fa-solid fa-check"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let personalTable = null;
    let vistaActual = 'cards';

    const filtrosForm = document.getElementById('filtrosPersonalForm');
    const searchInput = document.getElementById('searchPersonalInput');
    const counterText = document.getElementById('personalCounterText');

    // ---------- Filtros y búsqueda: recargan la página con los parámetros en la URL ----------
    document.getElementById('filterEstado').addEventListener('change', () => filtrosForm.submit());
    document.getElementById('filterTipo').addEventListener('change', () => filtrosForm.submit());

    let timerBusqueda = null;
    searchInput.addEventListener('input', () => {
        clearTimeout(timerBusqueda);
        timerBusqueda = setTimeout(() => {
            try { sessionStorage.setItem('personalFocusBusqueda', '1'); } catch (e) {}
            filtrosForm.submit();
        }, 500);
    });
    filtrosForm.addEventListener('submit', () => clearTimeout(timerBusqueda));

    // Devuelve el cursor al buscador después de la recarga
    try {
        if (sessionStorage.getItem('personalFocusBusqueda') === '1') {
            sessionStorage.removeItem('personalFocusBusqueda');
            searchInput.focus();
            searchInput.setSelectionRange(searchInput.value.length, searchInput.value.length);
        }
    } catch (e) {}

    // ---------- Vista en lista (DataTables) ----------
    function initPersonalDataTable() {
        if (personalTable) return;
        personalTable = $('#personalTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            search: { search: searchInput.value },
            order: [[2, 'asc']],
            ajax: {
                url: "{{ route('personal.data') }}",
                data: function (d) {
                    d.estado = $('#filterEstado').val();
                    d.tipo_id = $('#filterTipo').val();
                }
            },
            columns: [
                { data: 'foto_html', name: 'foto_html', orderable: false, searchable: false },
                { data: 'dni', name: 'dni' },
                { data: 'nombre_completo', name: 'nombres' },
                { data: 'apellidos', name: 'apellidos' },
                { data: 'email', name: 'email' },
                { data: 'tipo_nombre', name: 'tipoPersonal.nombre' },
                { data: 'estado_badge', name: 'estado' },
                { data: 'created_at', name: 'created_at' },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                processing: "Procesando...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron resultados",
                emptyTable: "No hay datos disponibles en la tabla",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });
    }

    function switchPersonalView(view) {
        vistaActual = view;
        const grid = document.getElementById('personalCardsGrid');
        const tableView = document.getElementById('personalTableView');
        const pagination = document.getElementById('personalPaginationWrap');

        document.getElementById('btnViewCards').classList.toggle('active', view === 'cards');
        document.getElementById('btnViewTable').classList.toggle('active', view === 'table');

        if (view === 'cards') {
            grid.style.display = 'grid';
            tableView.style.display = 'none';
            counterText.style.display = 'block';
            if (pagination) pagination.style.display = 'block';
        } else {
            grid.style.display = 'none';
            tableView.style.display = 'block';
            counterText.style.display = 'none';
            if (pagination) pagination.style.display = 'none';
            initPersonalDataTable();
            setTimeout(() => personalTable.columns.adjust(), 50);
        }

        try { sessionStorage.setItem('personalView', view); } catch (e) {}
    }

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('personalInfoBtn');
        const pop = document.getElementById('personalInfoPopover');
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

    // ---------- Validaciones del formulario ----------
    function checkTipoPersonalLicencia() {
        const selectedText = $('#tipo_personal_id option:selected').text().toLowerCase();
        const isConductor = selectedText.includes('conductor') || selectedText.includes('chofer');
        if (isConductor) {
            $('#licenciaContainer').slideDown(150);
        } else {
            $('#licenciaContainer').slideUp(150);
            $('#licencia').val('').removeClass('is-invalid');
            $('#err_licencia').text('');
        }
    }

    function validateField(fieldId) {
        const $input = $('#' + fieldId);
        if (!$input.length) return true;
        const val = $.trim($input.val());
        let errorMsg = '';
        const isEdit = !!$('#personal_id').val();

        switch (fieldId) {
            case 'dni':
                if (!val) {
                    errorMsg = 'El DNI es obligatorio.';
                } else if (!/^\d{8}$/.test(val)) {
                    errorMsg = 'El DNI debe tener exactamente 8 dígitos.';
                }
                break;
            case 'tipo_personal_id':
                if (!val) errorMsg = 'Debe seleccionar un tipo de personal.';
                break;
            case 'nombres':
                if (!val) errorMsg = 'El nombre es obligatorio.';
                break;
            case 'apellidos':
                if (!val) errorMsg = 'Los apellidos son obligatorios.';
                break;
            case 'fecha_nacimiento':
                if (!val) {
                    errorMsg = 'La fecha de nacimiento es obligatoria.';
                } else {
                    const parts = val.split('-');
                    if (parts.length === 3) {
                        const birthDate = new Date(parts[0], parts[1] - 1, parts[2]);
                        const today = new Date();
                        let age = today.getFullYear() - birthDate.getFullYear();
                        const m = today.getMonth() - birthDate.getMonth();
                        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) age--;
                        if (age < 18) errorMsg = 'El colaborador debe ser mayor de edad (al menos 18 años).';
                    }
                }
                break;
            case 'telefono':
                if (val && !/^9\d{8}$/.test(val)) {
                    errorMsg = 'El teléfono debe tener 9 dígitos y empezar con 9 (ej. 987654321).';
                }
                break;
            case 'email':
                if (!val) {
                    errorMsg = 'El correo electrónico es obligatorio.';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    errorMsg = 'Ingrese una dirección de correo electrónico válida.';
                }
                break;
            case 'password':
                if (!isEdit && !val) {
                    errorMsg = 'La contraseña es obligatoria.';
                } else if (val && val.length < 6) {
                    errorMsg = 'La contraseña debe tener al menos 6 caracteres.';
                }
                break;
            case 'direccion':
                if (!val) {
                    errorMsg = 'La dirección es obligatoria.';
                } else if (val.length < 10) {
                    errorMsg = 'La dirección debe tener al menos 10 caracteres.';
                }
                break;
            case 'licencia':
                if ($('#licenciaContainer').is(':visible') && val && !/^[A-Za-z][0-9]{8}$/.test(val)) {
                    errorMsg = 'El formato de licencia debe ser 1 letra y 8 números (Ej. Q12345678).';
                }
                break;
        }

        $(`#err_${fieldId}`).text(errorMsg);
        $input.toggleClass('is-invalid', Boolean(errorMsg));
        return !errorMsg;
    }

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('#formPersonal .form-control-custom').removeClass('is-invalid');
    }

    // ---------- Modal crear / editar ----------
    function openModalPersonal() {
        document.getElementById('modalPersonal').classList.add('active');
    }

    function closeModalPersonal() {
        document.getElementById('modalPersonal').classList.remove('active');
    }

    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function (e) {
                $('#photoPreview').attr('src', e.target.result).show();
                $('#photoPlaceholder').hide();
            };
            reader.readAsDataURL(input.files[0]);
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getIniciales(nombres, apellidos) {
        const n = (nombres || '').trim();
        const a = (apellidos || '').trim();
        const i1 = n ? n.charAt(0).toUpperCase() : '';
        const i2 = a ? a.charAt(0).toUpperCase() : '';
        return (i1 + i2) || 'U';
    }

    function renderPersonalCardHtml(personal) {
        const nombreCompleto = ((personal.nombres || '') + ' ' + (personal.apellidos || '')).trim();
        const iniciales = getIniciales(personal.nombres, personal.apellidos);
        const badgeEstadoClass = personal.estado === 'Activo' ? 'badge-estado-activo' : 'badge-estado-inactivo';
        const licenciaText = personal.licencia ? personal.licencia : 'No aplica';
        const tipoNombre = (personal.tipo_personal && personal.tipo_personal.nombre)
            ? personal.tipo_personal.nombre
            : (personal.tipoPersonal ? personal.tipoPersonal.nombre : 'N/A');

        const avatarSrc = personal.foto_url || personal.foto;
        const avatarInner = (personal.foto || personal.foto_url)
            ? `<img src="${escapeHtml(avatarSrc)}" alt="${escapeHtml(nombreCompleto)}">`
            : escapeHtml(iniciales);

        const personalJs = {
            id: personal.id,
            dni: personal.dni,
            tipo_personal_id: personal.tipo_personal_id,
            nombres: personal.nombres,
            apellidos: personal.apellidos,
            fecha_nacimiento: personal.fecha_nacimiento,
            telefono: personal.telefono,
            email: personal.email,
            estado: personal.estado,
            direccion: personal.direccion,
            licencia: personal.licencia,
            foto: personal.foto,
            foto_url: personal.foto_url
        };

        return `
            <div class="item-card" id="personal-card-${personal.id}" data-id="${personal.id}">
                <div class="personal-card-main">
                    <div class="personal-avatar">
                        ${avatarInner}
                    </div>

                    <div class="personal-card-info">
                        <div class="personal-card-top">
                            <h3 class="personal-card-name" title="${escapeHtml(nombreCompleto)}">${escapeHtml(nombreCompleto)}</h3>
                            <span class="badge-estado ${badgeEstadoClass}">${escapeHtml(personal.estado)}</span>
                        </div>
                        <p class="personal-card-email"><i class="fa-regular fa-envelope"></i> ${escapeHtml(personal.email)}</p>
                        <p class="personal-card-meta">DNI: ${escapeHtml(personal.dni)} • Licencia: ${escapeHtml(licenciaText)}</p>
                        <span class="badge-tipo-personal">${escapeHtml(tipoNombre)}</span>
                    </div>
                </div>

                <div class="item-card-footer">
                    <button type="button" class="btn-action-edit btn-edit-personal" data-personal='${escapeHtml(JSON.stringify(personalJs))}'>
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Editar</span>
                    </button>
                    <button type="button" class="btn-action-delete btn-delete-personal" data-id="${personal.id}" data-nombre="${escapeHtml(nombreCompleto)}">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Eliminar</span>
                    </button>
                </div>
            </div>
        `;
    }

    function editarPersonal(personal) {
        limpiarErrores();
        $('#personal_id').val(personal.id);
        $('#dni').val(personal.dni);
        $('#tipo_personal_id').val(personal.tipo_personal_id);
        $('#nombres').val(personal.nombres);
        $('#apellidos').val(personal.apellidos);

        if (personal.fecha_nacimiento) {
            $('#fecha_nacimiento').val(String(personal.fecha_nacimiento).split('T')[0]);
        }

        $('#telefono').val(personal.telefono || '');
        $('#email').val(personal.email);
        $('#estado').val(personal.estado);
        $('#direccion').val(personal.direccion);
        $('#licencia').val(personal.licencia || '');
        $('#password').val('').prop('required', false);
        $('#passHelpText').text('Dejar en blanco para mantener la contraseña actual');

        checkTipoPersonalLicencia();

        const fotoUrl = personal.foto_url || personal.foto;
        if (fotoUrl) {
            let src = fotoUrl;
            if (!src.startsWith('http') && !src.startsWith('/') && !src.startsWith('data:')) {
                src = `{{ asset('storage') }}/${src}`;
            }
            $('#photoPreview').attr('src', src).show();
            $('#photoPlaceholder').hide();
        } else {
            $('#photoPreview').hide();
            $('#photoPlaceholder').show();
        }

        $('#modalPersonalTitle').text('Editar Personal');
        openModalPersonal();
    }

    function eliminarPersonal(id, nombre) {
        Swal.fire({
            title: '¿Eliminar colaborador?',
            text: `¿Está seguro de eliminar a "${nombre}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });

                        $(`#personal-card-${id}`).fadeOut(300, function() {
                            $(this).remove();
                            if ($('#personalCardsGrid .item-card').length === 0) {
                                $('#personalCardsGrid').html(`
                                    <div class="vehiculos-empty-state">
                                        <h3 class="vehiculos-empty-title">No se encontraron colaboradores</h3>
                                        <p class="vehiculos-empty-desc">Pruebe con otro término de búsqueda o cambie los filtros.</p>
                                    </div>
                                `);
                            }
                        });

                        if (personalTable) {
                            personalTable.ajax.reload(null, false);
                        }
                    }
                },
                error: function (xhr) {
                    const msg = xhr.responseJSON ? xhr.responseJSON.message : 'No se pudo eliminar el registro.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        $(document).on('click', '.btn-edit-personal', function () {
            let personalData = $(this).data('personal');
            if (typeof personalData === 'string') {
                try { personalData = JSON.parse(personalData); } catch (e) {}
            }
            editarPersonal(personalData);
        });

        $(document).on('click', '.btn-delete-personal', function () {
            const id = $(this).data('id');
            const nombre = $(this).data('nombre');
            eliminarPersonal(id, nombre);
        });

        $('#dni').on('input', function () {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
        });

        $('#tipo_personal_id').on('change', function () {
            checkTipoPersonalLicencia();
            validateField('tipo_personal_id');
        });

        $('#dni, #nombres, #apellidos, #fecha_nacimiento, #telefono, #email, #password, #direccion, #licencia').on('input blur change', function () {
            validateField(this.id);
        });

        $('#btnOpenCreatePersonal').on('click', function () {
            $('#formPersonal')[0].reset();
            $('#personal_id').val('');
            $('#modalPersonalTitle').text('Nuevo Personal');
            $('#password').prop('required', true);
            $('#passHelpText').text('');
            $('#photoPreview').hide();
            $('#photoPlaceholder').show();
            limpiarErrores();
            checkTipoPersonalLicencia();
            openModalPersonal();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalPersonal').on('click', function (e) {
            if (e.target === this) closeModalPersonal();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalPersonal();
        });

        $('#formPersonal').on('submit', function (e) {
            e.preventDefault();

            let isValid = true;
            const fieldsToValidate = ['dni', 'tipo_personal_id', 'nombres', 'apellidos', 'fecha_nacimiento', 'telefono', 'email', 'password', 'direccion'];
            if ($('#licenciaContainer').is(':visible')) fieldsToValidate.push('licencia');

            fieldsToValidate.forEach(function (field) {
                if (!validateField(field)) isValid = false;
            });
            if (!isValid) return false;

            const $btn = $('#btnSavePersonal');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#personal_id').val();
            const url = id ? `{{ url('/personal') }}/${id}` : "{{ route('personal.store') }}";

            const formData = new FormData(this);
            if (id) formData.append('_method', 'PUT');

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        closeModalPersonal();
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });

                        const pData = res.data;
                        if (pData) {
                            const existingCard = $(`#personal-card-${pData.id}`);
                            if (existingCard.length) {
                                existingCard.replaceWith(renderPersonalCardHtml(pData));
                            } else {
                                $('.vehiculos-empty-state').remove();
                                $('#personalCardsGrid').prepend(renderPersonalCardHtml(pData));
                            }
                        }

                        if (personalTable) {
                            personalTable.ajax.reload(null, false);
                        }
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errs = xhr.responseJSON.errors || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                            $(`#${field}`).addClass('is-invalid');
                        }
                        if (xhr.responseJSON.message && !Object.keys(errs).length) {
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar la solicitud.', 'error');
                    }
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });

        // Recordar la vista elegida después de recargar la página
        let vistaGuardada = null;
        try { vistaGuardada = sessionStorage.getItem('personalView'); } catch (e) {}
        if (vistaGuardada === 'table') switchPersonalView('table');
    });
</script>
@endpush