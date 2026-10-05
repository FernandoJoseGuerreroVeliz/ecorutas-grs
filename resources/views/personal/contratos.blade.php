@extends('layouts.app')

@section('title', 'Lista de Contratos - EcoRutas')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        /* ---------- Formulario del modal ---------- */
        .contrato-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
            align-items: start;
        }
        @media (max-width: 560px) {
            .contrato-form-row { grid-template-columns: 1fr; }
        }
        .form-control-custom:disabled {
            background-color: #f1f5f9 !important;
            cursor: not-allowed;
            opacity: 0.75;
        }
        .input-prefix-wrap {
            position: relative;
        }
        .input-prefix-wrap .input-prefix {
            position: absolute;
            left: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 0.86rem;
            font-weight: 700;
            color: #7A7A5C;
            pointer-events: none;
            z-index: 1;
        }
        .input-prefix-wrap .form-control-custom {
            padding-left: 2.2rem !important;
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
            <h1 class="page-title">Lista de Contratos</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="contratosInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="contratosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="contratosInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;">Registro de modalidad laboral del personal (Permanente, Nombrado, Temporal). Determinante para asignaciones operativas.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Regla de negocio:</strong> los contratos temporales solo pueden registrarse cada 2 meses, es decir, deben pasar al menos 2 meses desde el fin del contrato temporal anterior. Un colaborador no puede tener dos contratos activos ni contratos con fechas que se crucen.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('personal.index') }}" class="btn-page-secondary">
                <i class="fa-solid fa-arrow-left"></i><span>Volver a Personal</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreateContrato">
                <i class="fa-solid fa-plus"></i><span>Contrato</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda y filtros (actualizan la tabla sin recargar la página) -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchContratosInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por DNI o nombre del colaborador..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterTipoContrato">Tipo de contrato:</label>
                    <select id="filterTipoContrato" class="toolbar-select">
                        <option value="Todos">Todos los tipos</option>
                        <option value="Permanente">Permanente</option>
                        <option value="Nombrado">Nombrado</option>
                        <option value="Temporal">Temporal</option>
                    </select>
                </div>

                <div class="toolbar-filter">
                    <label for="filterActivoContrato">Estado:</label>
                    <select id="filterActivoContrato" class="toolbar-select" style="min-width: 140px;">
                        <option value="Todos">Todos</option>
                        <option value="Activo">Activos</option>
                        <option value="Inactivo">Inactivos</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de contratos (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="contratosTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Tipo de contrato</th>
                        <th>Inicio</th>
                        <th>Fin</th>
                        <th>Salario</th>
                        <th>Posición</th>
                        <th>Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal crear / editar -->
    <div class="modal-overlay" id="modalContrato" role="dialog" aria-modal="true" aria-labelledby="modalContratoTitle">
        <div class="modal-dialog-large" style="max-width: 620px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-file-contract"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalContratoTitle">Nuevo Contrato</h2>
                        <p class="modal-subtitle-text">Modalidad laboral, vigencia y salario del colaborador</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalContrato()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formContrato" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="contrato_id" name="contrato_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div class="form-group-custom">
                        <label for="personal_id" class="form-label-custom">Personal <span class="req">*</span></label>
                        <select id="personal_id" name="personal_id" class="form-control-custom" required>
                            <option value="">Seleccione al colaborador</option>
                            @foreach ($personales as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }} ({{ $p->tipoPersonal ? $p->tipoPersonal->nombre : 'N/A' }})</option>
                            @endforeach
                        </select>
                        <span class="form-helper-text">Escriba para buscar al colaborador por DNI o nombres</span>
                        <span class="form-error-text" id="err_personal_id"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="tipo_contrato" class="form-label-custom">Tipo de Contrato <span class="req">*</span></label>
                        <select id="tipo_contrato" name="tipo_contrato" class="form-control-custom" required>
                            <option value="Permanente">Permanente</option>
                            <option value="Nombrado">Nombrado</option>
                            <option value="Temporal">Temporal</option>
                        </select>
                        <span class="form-error-text" id="err_tipo_contrato"></span>
                    </div>

                    <div class="contrato-form-row">
                        <div class="form-group-custom">
                            <label for="fecha_inicio" class="form-label-custom">Fecha de Inicio <span class="req">*</span></label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha_inicio"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="fecha_fin" class="form-label-custom">Fecha de Finalización</label>
                            <input type="date" id="fecha_fin" name="fecha_fin" class="form-control-custom" disabled>
                            <span class="form-helper-text" id="fechaFinHelp"></span>
                            <span class="form-error-text" id="err_fecha_fin"></span>
                        </div>
                    </div>

                    <div class="contrato-form-row">
                        <div class="form-group-custom">
                            <label for="salario" class="form-label-custom">Salario <span class="req">*</span></label>
                            <div class="input-prefix-wrap">
                                <span class="input-prefix">S/</span>
                                <input type="number" step="0.01" min="0" id="salario" name="salario" class="form-control-custom" placeholder="0.00" required>
                            </div>
                            <span class="form-error-text" id="err_salario"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="activo" class="form-label-custom">¿Contrato Activo? <span class="req">*</span></label>
                            <select id="activo" name="activo" class="form-control-custom" required>
                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalContrato()">Cancelar</button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveContrato">
                        <i class="fa-solid fa-check"></i>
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
    let contratosTable = null;

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('contratosInfoBtn');
        const pop = document.getElementById('contratosInfoPopover');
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

    // ---------- Modal ----------
    function openModalContrato() {
        document.getElementById('modalContrato').classList.add('active');
    }

    function closeModalContrato() {
        document.getElementById('modalContrato').classList.remove('active');
    }

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('#formContrato .form-control-custom').removeClass('is-invalid');
    }

    // Habilita la fecha de fin solo para contratos temporales
    function actualizarFechaFin() {
        const esTemporal = $('#tipo_contrato').val() === 'Temporal';
        if (esTemporal) {
            $('#fecha_fin').prop('disabled', false).prop('required', true);
            $('#fechaFinHelp').text('Obligatoria para contratos temporales');
        } else {
            $('#fecha_fin').prop('disabled', true).prop('required', false).val('');
            $('#fechaFinHelp').text('Solo aplica a contratos temporales');
        }
    }

    // Si el colaborador del contrato ya no está activo no aparece en la lista: se agrega solo para esta edición
    function asegurarOpcionPersonal(contrato) {
        if ($('#personal_id option[value="' + contrato.personal_id + '"]').length) return;
        const p = contrato.personal || {};
        const etiqueta = `${p.nombres || ''} ${p.apellidos || ''} - ${p.dni || ''} (Inactivo)`.trim();
        $('#personal_id').append($('<option>', { value: contrato.personal_id, text: etiqueta, 'data-temporal': '1' }));
    }

    function quitarOpcionesTemporales() {
        $('#personal_id option[data-temporal="1"]').remove();
    }

    function editarContrato(contrato) {
        limpiarErrores();
        quitarOpcionesTemporales();
        asegurarOpcionPersonal(contrato);

        $('#contrato_id').val(contrato.id);
        $('#personal_id').val(contrato.personal_id).trigger('change');
        $('#tipo_contrato').val(contrato.tipo_contrato);
        actualizarFechaFin();

        if (contrato.fecha_inicio) {
            $('#fecha_inicio').val(String(contrato.fecha_inicio).split('T')[0]);
        }
        if (contrato.fecha_fin && contrato.tipo_contrato === 'Temporal') {
            $('#fecha_fin').val(String(contrato.fecha_fin).split('T')[0]);
        }

        $('#salario').val(contrato.salario);
        $('#activo').val(contrato.activo ? '1' : '0');
        $('#modalContratoTitle').text('Editar Contrato');
        openModalContrato();
    }

    function eliminarContrato(id) {
        Swal.fire({
            title: '¿Eliminar contrato?',
            text: '¿Está seguro de eliminar este registro de contrato?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/contratos') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                        contratosTable.ajax.reload(null, false);
                    }
                },
                error: function () {
                    Swal.fire('Error', 'No se pudo eliminar el contrato.', 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        // Selector de colaborador con buscador
        if ($.fn.select2) {
            $('#personal_id').select2({
                dropdownParent: $('#modalContrato'),
                placeholder: 'Seleccione o busque al colaborador',
                allowClear: true,
                width: '100%',
                language: 'es'
            });
        }

        // ---------- Tabla ----------
        contratosTable = $('#contratosTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            ajax: {
                url: "{{ route('personal.contratos.data') }}",
                data: function (d) {
                    d.tipo_contrato = $('#filterTipoContrato').val();
                    d.activo = $('#filterActivoContrato').val();
                }
            },
            columns: [
                { data: 'dni_personal', name: 'dni_personal' },
                { data: 'empleado_nombre', name: 'empleado_nombre' },
                { data: 'tipo_contrato', name: 'tipo_contrato' },
                { data: 'fecha_inicio', name: 'fecha_inicio', searchable: false },
                { data: 'fecha_fin', name: 'fecha_fin', searchable: false },
                { data: 'salario', name: 'salario', searchable: false },
                { data: 'posicion', name: 'posicion', orderable: false, searchable: false },
                { data: 'activo_badge', name: 'activo', searchable: false },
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

        $('#filterTipoContrato, #filterActivoContrato').on('change', function () {
            contratosTable.ajax.reload();
        });

        let timerBusqueda = null;
        document.getElementById('searchContratosInput').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => {
                contratosTable.search(this.value).draw();
            }, 300);
        });

        // ---------- Modal ----------
        $('#tipo_contrato').on('change', actualizarFechaFin);

        $('#btnOpenCreateContrato').on('click', function () {
            $('#formContrato')[0].reset();
            $('#contrato_id').val('');
            quitarOpcionesTemporales();
            $('#personal_id').val('').trigger('change');
            actualizarFechaFin();
            limpiarErrores();
            $('#modalContratoTitle').text('Nuevo Contrato');
            openModalContrato();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalContrato').on('click', function (e) {
            if (e.target === this) closeModalContrato();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalContrato();
        });

        $('#formContrato').on('submit', function (e) {
            e.preventDefault();
            limpiarErrores();

            const $btn = $('#btnSaveContrato');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#contrato_id').val();
            const url = id ? `{{ url('/personal/contratos') }}/${id}` : "{{ route('personal.contratos.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        closeModalContrato();
                        contratosTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errs = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                            $(`#${field}`).addClass('is-invalid');
                        }
                        // Reglas de negocio (sin errores por campo): se muestran en un aviso
                        if (!Object.keys(errs).length && xhr.responseJSON && xhr.responseJSON.message) {
                            Swal.fire('Validación de Contrato', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar el contrato.', 'error');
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