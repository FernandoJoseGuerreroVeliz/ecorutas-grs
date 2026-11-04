@extends('layouts.app')

@section('title', 'Control de Asistencias - EcoRutas')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        /* ---------- Formulario del modal ---------- */
        .asistencia-form-row-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1.2fr;
            gap: 0.85rem;
            align-items: start;
        }
        .asistencia-form-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
            align-items: start;
        }
        @media (max-width: 640px) {
            .asistencia-form-row-3,
            .asistencia-form-row-2 { grid-template-columns: 1fr; }
        }

        /* ---------- Tarjeta del colaborador ---------- */
        .colaborador-card {
            background-color: #f9fbf7;
            border: 1px solid #d5e0cd;
            border-radius: 12px;
            padding: 1rem;
        }
        .colaborador-card-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.55rem 1rem;
            font-size: 0.82rem;
            margin-bottom: 0.85rem;
        }
        @media (max-width: 640px) {
            .colaborador-card-grid { grid-template-columns: 1fr; }
        }
        .colaborador-card-item {
            display: flex;
            align-items: baseline;
            gap: 0.4rem;
            min-width: 0;
            color: #2E3B23;
        }
        .colaborador-card-item i {
            width: 14px;
            text-align: center;
            color: #6B8F47;
            flex-shrink: 0;
        }
        .colaborador-card-item strong {
            color: #6B8F47;
            white-space: nowrap;
        }
        .colaborador-card-item span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-weight: 600;
        }
        .colaborador-card-registros {
            background-color: #ffffff;
            border: 1px solid #edebe1;
            border-radius: 10px;
            padding: 0.75rem;
        }
        .colaborador-card-registros-title {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            margin-bottom: 0.35rem;
        }
        .colaborador-card-registros p {
            font-size: 0.82rem;
            color: #64748b;
            margin: 0 0 0.45rem 0;
        }
        .colaborador-alert {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.45rem 0.75rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .colaborador-alert-entrada {
            background-color: #fef3c7;
            color: #92400e;
        }
        .colaborador-alert-salida {
            background-color: #e0f2fe;
            color: #0369a1;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Control de Asistencias</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="asistenciasInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="asistenciasInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="asistenciasInfoPopover">
                    Marcación en tiempo real de cuadrillas, turnos de recojo y registro diario de ingreso/salida.
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('personal.asistencias.marcacion.vista') }}" target="_blank" rel="noopener" class="btn-page-accent" id="btnMarcacionDniClaveLink" style="text-decoration: none;">
                <i class="fa-regular fa-clock"></i><span>Marcación (DNI + Clave)</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreateAsistencia">
                <i class="fa-solid fa-plus"></i><span>Asistencia</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda y rango de fechas (actualizan la tabla sin recargar la página) -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="filterBuscarEmpleado"
                    class="vehiculos-search-input"
                    placeholder="Buscar por DNI o nombre del colaborador..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterFechaInicio">Desde:</label>
                    <input type="date" id="filterFechaInicio" class="toolbar-select" style="min-width: 150px;" value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
                </div>
                <div class="toolbar-filter">
                    <label for="filterFechaFin">Hasta:</label>
                    <input type="date" id="filterFechaFin" class="toolbar-select" style="min-width: 150px;" value="{{ now()->format('Y-m-d') }}">
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de asistencias (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="asistenciasTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha y Hora</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Turno</th>
                        <th>Notas</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal registro manual de asistencia -->
    <div class="modal-overlay" id="modalAsistencia" role="dialog" aria-modal="true" aria-labelledby="modalAsistenciaTitle">
        <div class="modal-dialog-large" style="max-width: 760px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-regular fa-calendar-check"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalAsistenciaTitle">Nueva Asistencia</h2>
                        <p class="modal-subtitle-text">Registro manual de ingreso o salida del colaborador</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalAsistencia()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formAsistencia" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="asistencia_id" name="asistencia_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div class="form-group-custom">
                        <label for="personal_id" class="form-label-custom">Empleado <span class="req">*</span></label>
                        <select id="personal_id" name="personal_id" class="form-control-custom" required>
                            <option value="">Seleccione al colaborador</option>
                            @foreach ($personales as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - DNI: {{ $p->dni }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_personal_id"></span>
                    </div>

                    <!-- Tarjeta del colaborador seleccionado -->
                    <div id="colaboradorInfoCard" class="colaborador-card" style="display: none;">
                        <div class="colaborador-card-grid">
                            <div class="colaborador-card-item"><i class="fa-solid fa-user"></i><strong>Nombre completo:</strong><span id="cardNombreCompleto">-</span></div>
                            <div class="colaborador-card-item"><i class="fa-regular fa-id-card"></i><strong>DNI:</strong><span id="cardDni">-</span></div>
                            <div class="colaborador-card-item"><i class="fa-regular fa-envelope"></i><strong>Email:</strong><span id="cardEmail">-</span></div>
                            <div class="colaborador-card-item"><i class="fa-solid fa-phone"></i><strong>Teléfono:</strong><span id="cardTelefono">-</span></div>
                        </div>
                        <div class="colaborador-card-registros">
                            <div class="colaborador-card-registros-title">
                                <i class="fa-regular fa-clock"></i><span>Registros del día:</span>
                            </div>
                            <p id="cardRegistrosText">No hay registros para este día.</p>
                            <div id="cardBadgeAlert" class="colaborador-alert colaborador-alert-entrada">
                                <i class="fa-solid fa-circle-info"></i><span id="cardBadgeAlertText"></span>
                            </div>
                        </div>
                    </div>

                    <div class="asistencia-form-row-3">
                        <div class="form-group-custom">
                            <label for="fecha" class="form-label-custom">Fecha <span class="req">*</span></label>
                            <input type="date" id="fecha" name="fecha" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="hora" class="form-label-custom">Hora <span class="req">*</span></label>
                            <input type="time" id="hora" name="hora" class="form-control-custom" required>
                            <span class="form-error-text" id="err_hora"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="turno" class="form-label-custom">Turno <span class="req">*</span></label>
                            <select id="turno" name="turno" class="form-control-custom" required>
                                <option value="Mañana (06:00 - 14:00)">Mañana (06:00 - 14:00)</option>
                                <option value="Tarde (14:00 - 22:00)">Tarde (14:00 - 22:00)</option>
                                <option value="Noche (22:00 - 06:00)">Noche (22:00 - 06:00)</option>
                            </select>
                        </div>
                    </div>

                    <div class="asistencia-form-row-2">
                        <div class="form-group-custom">
                            <label for="tipo" class="form-label-custom">Tipo <span class="req">*</span></label>
                            <select id="tipo" name="tipo" class="form-control-custom" required>
                                <option value="Entrada">Entrada</option>
                                <option value="Salida">Salida</option>
                            </select>
                            <span class="form-helper-text" id="tipoHelpText"></span>
                            <span class="form-error-text" id="err_tipo"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="estado" class="form-label-custom">Estado <span class="req">*</span></label>
                            <select id="estado" name="estado" class="form-control-custom" required>
                                <option value="Presente">Presente</option>
                                <option value="Ausente">Ausente</option>
                            </select>
                            <span class="form-error-text" id="err_estado"></span>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label for="notas" class="form-label-custom">Notas</label>
                        <textarea id="notas" name="notas" rows="2" class="form-control-custom" placeholder="Agregue notas adicionales sobre la asistencia..."></textarea>
                        <span class="form-error-text" id="err_notas"></span>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalAsistencia()">Cancelar</button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveAsistencia">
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
    let asistenciasTable = null;

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('asistenciasInfoBtn');
        const pop = document.getElementById('asistenciasInfoPopover');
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

    // ---------- Utilidades del formulario ----------
    function turnoPorHora(horaStr) {
        const h = parseInt(String(horaStr || '0').split(':')[0], 10);
        if (h >= 6 && h < 14) return 'Mañana (06:00 - 14:00)';
        if (h >= 14 && h < 22) return 'Tarde (14:00 - 22:00)';
        return 'Noche (22:00 - 06:00)';
    }

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('#formAsistencia .form-control-custom').removeClass('is-invalid');
    }

    function esEdicion() {
        return !!$('#asistencia_id').val();
    }

    // Si el colaborador de la asistencia ya no está activo, se agrega a la lista solo para esta edición
    function asegurarOpcionPersonal(asistencia) {
        if ($('#personal_id option[value="' + asistencia.personal_id + '"]').length) return;
        const p = asistencia.personal || {};
        const etiqueta = `${p.nombres || ''} ${p.apellidos || ''} - DNI: ${p.dni || ''} (Inactivo)`.trim();
        $('#personal_id').append($('<option>', { value: asistencia.personal_id, text: etiqueta, 'data-temporal': '1' }));
    }

    function quitarOpcionesTemporales() {
        $('#personal_id option[data-temporal="1"]').remove();
    }

    // Muestra los datos del colaborador y, al crear, sugiere Entrada o Salida según los registros de esa fecha
    function cargarInfoColaborador(personalId, fecha, autocompletar) {
        if (!personalId) {
            $('#colaboradorInfoCard').slideUp(150);
            $('#tipoHelpText').empty();
            return;
        }

        $.ajax({
            url: `{{ url('/personal/asistencias/registros-dia') }}/${personalId}`,
            type: 'GET',
            data: { fecha: fecha },
            success: function (res) {
                if (!res.success) return;

                $('#cardNombreCompleto').text(res.personal.nombre_completo);
                $('#cardDni').text(res.personal.dni);
                $('#cardEmail').text(res.personal.email || 'No registrado');
                $('#cardTelefono').text(res.personal.telefono || 'No registrado');

                const siguiente = res.siguiente_tipo;
                let textoAlerta;

                if (res.registros_count === 0 && !res.esta_dentro) {
                    $('#cardRegistrosText').text(`No hay registros previos para el turno ${res.turno_default || ''}.`);
                    textoAlerta = 'Inicio de turno: se sugiere ENTRADA';
                } else if (res.esta_dentro && res.registros_count === 0) {
                    $('#cardRegistrosText').text(res.estado_mensaje || 'Entrada pendiente de cerrar de un turno anterior.');
                    textoAlerta = 'Salida pendiente arrastrada: se sugiere SALIDA';
                } else if (res.esta_dentro) {
                    $('#cardRegistrosText').text(`En servicio activo (${res.registros_count} marcación/es en el turno).`);
                    textoAlerta = 'Entrada activa detectada: se sugiere SALIDA';
                } else {
                    $('#cardRegistrosText').text(`En pausa / fuera de servicio (${res.registros_count} marcación/es en el turno).`);
                    textoAlerta = 'Última salida registrada: se sugiere REINGRESO / ENTRADA';
                }

                $('#cardBadgeAlert')
                    .toggleClass('colaborador-alert-salida', siguiente === 'Salida')
                    .toggleClass('colaborador-alert-entrada', siguiente === 'Entrada')
                    .toggle(autocompletar);
                $('#cardBadgeAlertText').text(textoAlerta);

                if (autocompletar) {
                    $('#btnSaveAsistencia').prop('disabled', false);
                    $('#tipo').val(siguiente);
                    $('#tipoHelpText').html('<i class="fa-solid fa-circle-check"></i> Tipo seleccionado automáticamente: <strong>' + siguiente.toUpperCase() + '</strong>.');
                } else {
                    $('#btnSaveAsistencia').prop('disabled', false);
                    $('#tipoHelpText').empty();
                }

                $('#colaboradorInfoCard').slideDown(200);
            }
        });
    }

    // ---------- Modal ----------
    function openModalAsistencia() {
        document.getElementById('modalAsistencia').classList.add('active');
    }

    function closeModalAsistencia() {
        document.getElementById('modalAsistencia').classList.remove('active');
    }

    function editarAsistencia(asistencia) {
        limpiarErrores();
        quitarOpcionesTemporales();
        asegurarOpcionPersonal(asistencia);

        $('#asistencia_id').val(asistencia.id);
        $('#personal_id').val(asistencia.personal_id).prop('disabled', true).trigger('change.select2');

        const fecha = asistencia.fecha ? String(asistencia.fecha).split('T')[0] : '';
        $('#fecha').val(fecha);
        if (asistencia.hora) {
            $('#hora').val(String(asistencia.hora).substring(0, 5));
        }

        // Al editar se respetan los valores guardados: no se autocompletan tipo ni turno
        $('#turno').val(asistencia.turno);
        $('#tipo').val(asistencia.tipo);
        $('#estado').val(asistencia.estado);
        $('#notas').val(asistencia.notas || '');

        cargarInfoColaborador(asistencia.personal_id, fecha, false);

        $('#modalAsistenciaTitle').text('Editar Asistencia');
        openModalAsistencia();
    }

    function eliminarAsistencia(id) {
        Swal.fire({
            title: '¿Eliminar asistencia?',
            text: '¿Está seguro de eliminar este registro de asistencia?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/asistencias') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                        asistenciasTable.ajax.reload(null, false);
                    }
                },
                error: function () {
                    Swal.fire('Error', 'No se pudo eliminar la asistencia.', 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        // Selector de colaborador con buscador
        if ($.fn.select2) {
            $('#personal_id').select2({
                dropdownParent: $('#modalAsistencia'),
                placeholder: 'Busque por nombre, apellido o DNI del empleado',
                allowClear: true,
                width: '100%',
                language: 'es'
            });
        }

        // ---------- Tabla ----------
        asistenciasTable = $('#asistenciasTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[2, 'desc']],
            ajax: {
                url: "{{ route('personal.asistencias.data') }}",
                data: function (d) {
                    d.fecha_inicio = $('#filterFechaInicio').val();
                    d.fecha_fin = $('#filterFechaFin').val();
                    d.buscar_empleado = $('#filterBuscarEmpleado').val();
                }
            },
            columns: [
                { data: 'dni_personal', name: 'dni_personal' },
                { data: 'empleado_nombre', name: 'empleado_nombre' },
                { data: 'fecha_hora_formatted', name: 'fecha_hora_formatted' },
                { data: 'tipo', name: 'tipo' },
                { data: 'estado', name: 'estado' },
                { data: 'turno', name: 'turno' },
                { data: 'notas', name: 'notas' },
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

        // Se actualiza la tabla cuando se registra una marcación desde el modal global (DNI + Clave)
        document.addEventListener('marcacion:registrada', function () {
            asistenciasTable.ajax.reload(null, false);
        });

        // ---------- Filtros ----------
        $('#filterFechaInicio').on('change', function () {
            $('#filterFechaFin').attr('min', this.value);
            asistenciasTable.ajax.reload();
        });
        $('#filterFechaFin').on('change', function () {
            $('#filterFechaInicio').attr('max', this.value);
            asistenciasTable.ajax.reload();
        });

        let timerBusqueda = null;
        document.getElementById('filterBuscarEmpleado').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => asistenciasTable.ajax.reload(), 300);
        });

        // ---------- Modal de registro manual ----------
        $('#personal_id').on('change', function () {
            if (esEdicion()) return;
            cargarInfoColaborador($(this).val(), $('#fecha').val(), true);
        });

        $('#fecha').on('change', function () {
            if (esEdicion()) return;
            const personalId = $('#personal_id').val();
            if (personalId) cargarInfoColaborador(personalId, this.value, true);
        });

        $('#hora').on('change', function () {
            if (esEdicion()) return;
            $('#turno').val(turnoPorHora(this.value));
        });

        $('#btnOpenCreateAsistencia').on('click', function () {
            $('#formAsistencia')[0].reset();
            $('#asistencia_id').val('');
            quitarOpcionesTemporales();
            $('#personal_id').prop('disabled', false).val('').trigger('change');
            $('#colaboradorInfoCard').css('display', 'none');
            $('#tipoHelpText').empty();
            limpiarErrores();
            $('#modalAsistenciaTitle').text('Nueva Asistencia');

            // Fecha y hora actuales
            const now = new Date();
            const fecha = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
            const hora = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
            $('#fecha').val(fecha);
            $('#hora').val(hora);
            $('#turno').val(turnoPorHora(hora));

            openModalAsistencia();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalAsistencia').on('click', function (e) {
            if (e.target === this) closeModalAsistencia();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalAsistencia();
        });

        $('#formAsistencia').on('submit', function (e) {
            e.preventDefault();
            limpiarErrores();

            const $btn = $('#btnSaveAsistencia');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#asistencia_id').val();
            const url = id ? `{{ url('/personal/asistencias') }}/${id}` : "{{ route('personal.asistencias.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (res.success) {
                        closeModalAsistencia();
                        asistenciasTable.ajax.reload(null, false);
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
                        if (!Object.keys(errs).length && xhr.responseJSON && xhr.responseJSON.message) {
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar el registro.', 'error');
                    }
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });

        if (typeof BroadcastChannel !== 'undefined') {
            const bcAsistencia = new BroadcastChannel('ecorutas_asistencias_channel');
            bcAsistencia.onmessage = function (ev) {
                if (ev.data && ev.data.type === 'marcacion:registrada') {
                    asistenciasTable.ajax.reload(null, false);
                }
            };
        }
    });
</script>
@endpush