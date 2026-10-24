@extends('layouts.app')

@section('title', 'Lista de Vacaciones - EcoRutas')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        /* ---------- Formulario del modal ---------- */
        .vacacion-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .vacacion-form-row { grid-template-columns: 1fr; }
        }
        .form-control-custom:disabled,
        .form-control-custom[readonly] {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            cursor: not-allowed;
        }

        /* ---------- Cuadro de aviso Importante (estilo EcoRutas + Imagen 2) ---------- */
        .vacacion-alert-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-left: 4px solid #d97706;
            border-radius: 10px;
            padding: 0.9rem 1.1rem;
            color: #78350f;
            font-size: 0.82rem;
            line-height: 1.5;
        }
        .vacacion-alert-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 800;
            font-size: 0.86rem;
            color: #92400e;
            margin-bottom: 0.4rem;
        }
        .vacacion-alert-list {
            margin: 0;
            padding-left: 1.25rem;
        }
        .vacacion-alert-list li {
            margin-bottom: 0.2rem;
        }
        .vacacion-alert-list li:last-child {
            margin-bottom: 0;
        }

        /* ---------- Botones de acción en tabla (Aprobar / Rechazar) ---------- */
        .btn-vac-approve,
        .btn-vac-reject {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 34px;
            height: 34px;
            padding: 0 0.65rem;
            border-radius: 8px;
            font-family: inherit;
            font-size: 0.8rem;
            font-weight: 700;
            line-height: 1;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-vac-approve {
            background-color: #16a34a;
            color: #ffffff;
            border: 1px solid #15803d;
        }
        .btn-vac-approve:hover {
            background-color: #15803d;
            transform: translateY(-1px);
        }
        .btn-vac-reject {
            background-color: #dc2626;
            color: #ffffff;
            border: 1px solid #b91c1c;
        }
        .btn-vac-reject:hover {
            background-color: #b91c1c;
            transform: translateY(-1px);
        }

        /* ---------- Select2 con el mismo aspecto que los demás campos ---------- */
        .select2-container {
            width: 100% !important;
        }
        .select2-container--default .select2-selection--single {
            height: 42px;
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            background-color: #fafaf8;
            display: flex;
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #2E3B23;
            font-size: 0.86rem;
            line-height: 40px;
            padding-left: 0.85rem;
            padding-right: 2.2rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
            right: 0.5rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__clear {
            margin-right: 0.4rem;
            color: #7A7A5C;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #6B8F47;
            box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.2);
        }
        select.is-invalid + .select2-container .select2-selection--single {
            border-color: #ef4444;
        }
        .select2-dropdown {
            border: 1px solid #d5e0cd;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
        }
        .select2-container--default .select2-search--dropdown {
            padding: 0.5rem;
        }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #d5e0cd;
            border-radius: 8px;
            padding: 0.45rem 0.65rem;
            font-size: 0.86rem;
            outline: none;
        }
        .select2-container--default .select2-results__option {
            font-size: 0.84rem;
            padding: 0.5rem 0.75rem;
        }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable,
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #6B8F47;
            color: #ffffff;
        }
        .select2-container--default .select2-results__option--selected,
        .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: #edf5e8;
            color: #2E3B23;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Lista de Vacaciones</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="vacacionesInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="vacacionesInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="vacacionesInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;">Gestión de solicitudes de vacaciones del personal (máximo 30 días anuales). Las vacaciones determinan qué personal estará disponible para asignaciones en las programaciones de rutas.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Regla de negocio:</strong> Solo el personal nombrado o con contrato permanente puede solicitar vacaciones. Al aprobar una solicitud, los días solicitados se descuentan de sus días disponibles en el año actual.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('personal.index') }}" class="btn-page-secondary">
                <i class="fa-solid fa-arrow-left"></i><span>Volver a Personal</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreateVacacion">
                <i class="fa-solid fa-plus"></i><span>Nueva Solicitud</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda y filtro de estado -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchVacacionesInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por DNI o nombre del empleado..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterEstadoVacacion">Estado:</label>
                    <select id="filterEstadoVacacion" class="toolbar-select" style="min-width: 150px;">
                        <option value="Todos">Todos</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aprobado">Aprobado</option>
                        <option value="Rechazado">Rechazado</option>
                        <option value="Cancelado">Cancelado</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de vacaciones (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="vacacionesTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha solicitud</th>
                        <th>Fecha de inicio</th>
                        <th>Fecha de término</th>
                        <th style="text-align: center;" title="Días Solicitados">Días S.</th>
                        <th style="text-align: center;">Estado</th>
                        <th style="text-align: center;" title="Días Restantes disponibles en el año">Días R.</th>
                        <th>Notas</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nueva / Editar Solicitud de Vacaciones -->
    <div class="modal-overlay" id="modalVacacion" role="dialog" aria-modal="true" aria-labelledby="modalVacacionTitle">
        <div class="modal-dialog-large" style="max-width: 680px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-plane"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalVacacionTitle">Nueva Solicitud de Vacaciones</h2>
                        <p class="modal-subtitle-text">Registro de periodo vacacional para personal nombrado o permanente</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalVacacion()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formVacacion" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="vacacion_id" name="vacacion_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <!-- Fila 1: Personal y Días Solicitados -->
                    <div class="vacacion-form-row">
                        <div class="form-group-custom">
                            <label for="personal_id" class="form-label-custom">Personal <span class="req">*</span></label>
                            <select id="personal_id" name="personal_id" class="form-control-custom" required>
                                <option value="">Buscar empleado por nombre o DNI</option>
                                @foreach ($personales as $p)
                                    @php
                                        $tipoContrato = $p->contratoActivo->tipo_contrato ?? null;
                                        $esElegible = in_array($tipoContrato, ['Nombrado', 'Permanente'], true);
                                    @endphp
                                    <option value="{{ $p->id }}" data-disponibles="{{ $p->dias_disponibles }}" data-elegible="{{ $esElegible ? '1' : '0' }}">
                                        {{ $p->nombre_completo }} - {{ $p->dni }} ({{ $tipoContrato ?? 'Sin contrato' }}{{ $esElegible ? ' • ' . $p->dias_disponibles . ' días disp.' : '' }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="form-error-text" id="err_personal_id"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="dias_solicitados" class="form-label-custom">Días Solicitados <span class="req">*</span></label>
                            <input
                                type="number"
                                id="dias_solicitados"
                                name="dias_solicitados"
                                min="1"
                                max="30"
                                class="form-control-custom"
                                placeholder="Número de días"
                                required
                                autocomplete="off"
                            >
                            <span class="form-error-text" id="err_dias_solicitados"></span>
                        </div>
                    </div>

                    <!-- Fila 2: Fecha de Inicio y Fecha de Fin -->
                    <div class="vacacion-form-row">
                        <div class="form-group-custom">
                            <label for="fecha_inicio" class="form-label-custom">Fecha de Inicio <span class="req">*</span></label>
                            <input
                                type="date"
                                id="fecha_inicio"
                                name="fecha_inicio"
                                class="form-control-custom"
                                required
                            >
                            <span class="form-error-text" id="err_fecha_inicio"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="fecha_fin" class="form-label-custom">Fecha de Fin <span class="req">*</span></label>
                            <input
                                type="date"
                                id="fecha_fin"
                                name="fecha_fin"
                                class="form-control-custom"
                                readonly
                                disabled
                                placeholder="dd/mm/aaaa"
                            >
                            <span class="form-error-text" id="err_fecha_fin"></span>
                        </div>
                    </div>

                    <!-- Fila 3: Notas -->
                    <div class="form-group-custom">
                        <label for="notas" class="form-label-custom">Notas</label>
                        <textarea
                            id="notas"
                            name="notas"
                            rows="3"
                            class="form-control-custom"
                            placeholder="Observaciones o comentarios sobre la solicitud..."
                        ></textarea>
                        <span class="form-error-text" id="err_notas"></span>
                    </div>

                    <!-- Cuadro Importante -->
                    <div class="vacacion-alert-box">
                        <div class="vacacion-alert-title">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Importante:</span>
                        </div>
                        <ul class="vacacion-alert-list">
                            <li>Solo personal <strong>nombrado</strong> y <strong>contrato permanente</strong> puede solicitar vacaciones</li>
                            <li>No se pueden solicitar vacaciones en fechas que coincidan con otras solicitudes aprobadas o pendientes</li>
                            <li>Las solicitudes pendientes pueden ser editadas o eliminadas</li>
                        </ul>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalVacacion()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveVacacion">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/es.js"></script>
<script>
    let vacacionesTable = null;

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('vacacionesInfoBtn');
        const pop = document.getElementById('vacacionesInfoPopover');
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

    // ---------- Cálculo automático de Fecha de Fin ----------
    function calcularFechaFin() {
        const fechaInicioVal = $('#fecha_inicio').val();
        const diasVal = parseInt($('#dias_solicitados').val(), 10);

        if (!fechaInicioVal || isNaN(diasVal) || diasVal < 1) {
            $('#fecha_fin').val('');
            return;
        }

        const partes = fechaInicioVal.split('-');
        if (partes.length !== 3) return;

        const fecha = new Date(parseInt(partes[0], 10), parseInt(partes[1], 10) - 1, parseInt(partes[2], 10));
        fecha.setDate(fecha.getDate() + (diasVal - 1));

        const yyyy = fecha.getFullYear();
        const mm = String(fecha.getMonth() + 1).padStart(2, '0');
        const dd = String(fecha.getDate()).padStart(2, '0');

        $('#fecha_fin').val(`${yyyy}-${mm}-${dd}`);
    }

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('#formVacacion .form-control-custom').removeClass('is-invalid');
    }

    function openModalVacacion() {
        document.getElementById('modalVacacion').classList.add('active');
    }

    function closeModalVacacion() {
        document.getElementById('modalVacacion').classList.remove('active');
    }

    function asegurarOpcionPersonal(vacacion) {
        if ($('#personal_id option[value="' + vacacion.personal_id + '"]').length) return;
        const p = vacacion.personal || {};
        const etiqueta = `${p.nombres || ''} ${p.apellidos || ''} - ${p.dni || ''}`.trim();
        $('#personal_id').append($('<option>', { value: vacacion.personal_id, text: etiqueta, 'data-temporal': '1' }));
    }

    function quitarOpcionesTemporales() {
        $('#personal_id option[data-temporal="1"]').remove();
    }

    function editarVacacion(vacacion) {
        limpiarErrores();
        quitarOpcionesTemporales();
        asegurarOpcionPersonal(vacacion);

        $('#vacacion_id').val(vacacion.id);
        $('#personal_id').val(vacacion.personal_id).trigger('change');
        $('#dias_solicitados').val(vacacion.dias_solicitados);
        $('#fecha_inicio').val(vacacion.fecha_inicio);
        $('#fecha_fin').val(vacacion.fecha_fin);
        $('#notas').val(vacacion.notas || '');

        calcularFechaFin();

        $('#modalVacacionTitle').text('Editar Solicitud de Vacaciones');
        openModalVacacion();
    }

    function aprobarVacacion(id, nombre, dias) {
        Swal.fire({
            title: '¿Aprobar solicitud?',
            text: `Se aprobarán ${dias} día(s) de vacaciones para "${nombre}" y se descontarán de sus días disponibles en el año actual.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, aprobar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/vacaciones') }}/${id}/aprobar`,
                type: 'PATCH',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Aprobada', text: res.message, timer: 1800, showConfirmButton: false });
                        vacacionesTable.ajax.reload(null, false);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo aprobar la solicitud.';
                    Swal.fire('Atención', msg, 'warning');
                }
            });
        });
    }

    function rechazarVacacion(id, nombre) {
        Swal.fire({
            title: '¿Rechazar solicitud?',
            text: `¿Está seguro de rechazar la solicitud de vacaciones de "${nombre}"? Los días solicitados no se descontarán de su saldo disponible.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, rechazar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/vacaciones') }}/${id}/rechazar`,
                type: 'PATCH',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Rechazada', text: res.message, timer: 1800, showConfirmButton: false });
                        vacacionesTable.ajax.reload(null, false);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo rechazar la solicitud.';
                    Swal.fire('Atención', msg, 'warning');
                }
            });
        });
    }

    function eliminarVacacion(id, nombre) {
        Swal.fire({
            title: '¿Eliminar solicitud?',
            text: `¿Está seguro de eliminar la solicitud de vacaciones de "${nombre}"? Esta desaparecerá del listado.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/vacaciones') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Eliminada', text: res.message, timer: 1500, showConfirmButton: false });
                        vacacionesTable.ajax.reload(null, false);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo eliminar la solicitud.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        if ($.fn.select2) {
            $('#personal_id').select2({
                dropdownParent: $('#modalVacacion'),
                placeholder: 'Buscar empleado por nombre o DNI',
                allowClear: true,
                width: '100%',
                language: 'es'
            });
        }

        vacacionesTable = $('#vacacionesTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[2, 'desc']],
            ajax: {
                url: "{{ route('personal.vacaciones.data') }}",
                data: function (d) {
                    d.estado = $('#filterEstadoVacacion').val();
                }
            },
            columns: [
                { data: 'dni_personal', name: 'dni_personal' },
                { data: 'empleado_nombre', name: 'empleado_nombre' },
                { data: 'fecha_solicitud', name: 'fecha_solicitud', searchable: false },
                { data: 'fecha_inicio', name: 'fecha_inicio', searchable: false },
                { data: 'fecha_fin', name: 'fecha_fin', searchable: false },
                { data: 'dias_solicitados', name: 'dias_solicitados', searchable: false, className: 'text-center' },
                { data: 'estado_badge', name: 'estado', searchable: false, className: 'text-center' },
                { data: 'dias_restantes', name: 'dias_restantes', searchable: false, className: 'text-center' },
                { data: 'notas', name: 'notas', orderable: false, searchable: false },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                processing: "Procesando...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron solicitudes de vacaciones",
                emptyTable: "No hay solicitudes de vacaciones registradas",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });

        $('#filterEstadoVacacion').on('change', function () {
            vacacionesTable.ajax.reload();
        });

        let timerBusqueda = null;
        document.getElementById('searchVacacionesInput').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => {
                vacacionesTable.search(this.value).draw();
            }, 300);
        });

        // Recalcular Fecha de Fin automáticamente al cambiar Días Solicitados o Fecha de Inicio
        $('#dias_solicitados, #fecha_inicio').on('input change', calcularFechaFin);

        // Eventos delegados para los botones de la tabla
        $(document).on('click', '.btn-aprobar-vacacion', function () {
            aprobarVacacion($(this).data('id'), $(this).data('nombre'), $(this).data('dias'));
        });

        $(document).on('click', '.btn-rechazar-vacacion', function () {
            rechazarVacacion($(this).data('id'), $(this).data('nombre'));
        });

        $(document).on('click', '.btn-editar-vacacion', function () {
            let data = $(this).data('vacacion');
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch (e) {}
            }
            editarVacacion(data);
        });

        $(document).on('click', '.btn-eliminar-vacacion', function () {
            eliminarVacacion($(this).data('id'), $(this).data('nombre'));
        });

        $('#btnOpenCreateVacacion').on('click', function () {
            $('#formVacacion')[0].reset();
            $('#vacacion_id').val('');
            quitarOpcionesTemporales();
            $('#personal_id').val('').trigger('change');
            $('#fecha_fin').val('');
            limpiarErrores();
            $('#modalVacacionTitle').text('Nueva Solicitud de Vacaciones');
            openModalVacacion();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalVacacion').on('click', function (e) {
            if (e.target === this) closeModalVacacion();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalVacacion();
        });

        $('#formVacacion').on('submit', function (e) {
            e.preventDefault();
            limpiarErrores();

            const $btn = $('#btnSaveVacacion');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#vacacion_id').val();
            const url = id ? `{{ url('/personal/vacaciones') }}/${id}` : "{{ route('personal.vacaciones.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        closeModalVacacion();
                        vacacionesTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1600, showConfirmButton: false });
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errs = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                            $(`#${field}`).addClass('is-invalid');
                        }
                        if (!Object.keys(errs).length && xhr.responseJSON && xhr.responseJSON.message) {
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar la solicitud de vacaciones.', 'error');
                    }
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });
</script>
@endpush

