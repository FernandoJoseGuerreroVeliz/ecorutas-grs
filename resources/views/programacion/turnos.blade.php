@extends('layouts.app')

@section('title', 'Turnos Operativos - EcoRutas')

@push('styles')
    <style>
        .turno-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .turno-form-row { grid-template-columns: 1fr; }
        }

        .turno-alert-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-left: 4px solid #d97706;
            border-radius: 10px;
            padding: 0.9rem 1.1rem;
            color: #78350f;
            font-size: 0.82rem;
            line-height: 1.5;
        }
        .turno-alert-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 800;
            font-size: 0.86rem;
            color: #92400e;
            margin-bottom: 0.4rem;
        }
        .turno-alert-list {
            margin: 0;
            padding-left: 1.25rem;
        }
        .turno-alert-list li {
            margin-bottom: 0.2rem;
        }
        .turno-alert-list li:last-child {
            margin-bottom: 0;
        }

        .color-swatches-wrap {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.35rem;
        }
        .color-swatch-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
            outline: none;
        }
        .color-swatch-btn:hover {
            transform: scale(1.1);
        }
        .color-swatch-btn.is-selected {
            box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px var(--swatch-color, #2E3B23);
        }
        .color-swatch-btn.is-selected::after {
            content: "✓";
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 900;
            text-shadow: 0 1px 2px rgba(0,0,0,0.4);
        }

        .live-preview-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 8px;
            padding: 0.65rem 0.9rem;
            font-size: 0.82rem;
            color: #334155;
        }
        [data-theme="dark"] .live-preview-box {
            background: #1e293b;
            border-color: #334155;
            color: #cbd5e1;
        }
        .live-preview-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.76rem;
            font-weight: 700;
        }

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
            color: #ffffff;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-vac-approve {
            background-color: #16a34a;
            border: 1px solid #15803d;
        }
        .btn-vac-approve:hover {
            background-color: #15803d;
            transform: translateY(-1px);
        }
        .btn-vac-reject {
            background-color: #dc2626;
            border: 1px solid #b91c1c;
        }
        .btn-vac-reject:hover {
            background-color: #b91c1c;
            transform: translateY(-1px);
        }

        .stats-grid {
            margin-bottom: 1.25rem;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Turnos Operativos</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="turnosInfoBtn" aria-label="Información de turnos" aria-expanded="false" aria-controls="turnosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="turnosInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;"><strong style="color: #2E3B23;">Turnos Base:</strong> Mañana, Tarde y Noche están protegidos para asegurar la integridad de la flota y del personal.</p>
                    <p style="margin: 0 0 0.5rem 0;"><strong style="color: #2E3B23;">Cruces de medianoche:</strong> Los turnos nocturnos calculan automáticamente el cambio de jornada hacia el día siguiente.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Nuevo Turno:</strong> Permite definir turnos estacionales, guardias especiales o refuerzos de emergencia.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-primary" id="btnOpenCreateTurno" title="Permite registrar un nuevo turno operativo.">
                <i class="fa-solid fa-plus"></i><span>Nuevo Turno</span>
            </button>
        </div>
    </div>

    <!-- Tarjetas de resumen -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-clock"></i></div>
                <span class="stat-pill-badge">Registrados</span>
            </div>
            <div class="stat-value" id="cardTotal">{{ $total ?? 0 }}</div>
            <div class="stat-label">Total de Turnos</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-circle-check"></i></div>
                <span class="stat-pill-badge">Activos</span>
            </div>
            <div class="stat-value" id="cardActivos">{{ $activos ?? 0 }}</div>
            <div class="stat-label">Disponibles para asignación</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-ban"></i></div>
                <span class="stat-pill-badge">Inactivos</span>
            </div>
            <div class="stat-value" id="cardInactivos">{{ $inactivos ?? 0 }}</div>
            <div class="stat-label">Desactivados temporalmente</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-moon"></i></div>
                <span class="stat-pill-badge">Nocturnos</span>
            </div>
            <div class="stat-value" id="cardNocturnos">{{ $nocturnos ?? 0 }}</div>
            <div class="stat-label">Cruzan la medianoche (+1 día)</div>
        </div>
    </div>

    <!-- Barra de búsqueda y filtros -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchTurnosInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre o descripción..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterEstadoTurno">Estado:</label>
                    <select id="filterEstadoTurno" class="toolbar-select" style="min-width: 120px;">
                        <option value="Todos">Todos</option>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterTipoTurno">Franja:</label>
                    <select id="filterTipoTurno" class="toolbar-select" style="min-width: 130px;">
                        <option value="Todos">Todos</option>
                        <option value="Diurno">Diurno</option>
                        <option value="Nocturno">Nocturno</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de turnos operativos -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="turnosTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Turno</th>
                        <th>Horario</th>
                        <th>Franja</th>
                        <th style="text-align: center;">Grupos</th>
                        <th>Descripción</th>
                        <th style="text-align: center;">Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo / Editar Turno -->
    <div class="modal-overlay" id="modalTurno" role="dialog" aria-modal="true" aria-labelledby="modalTurnoTitle">
        <div class="modal-dialog-large" style="max-width: 580px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalTurnoTitle">Nuevo Turno Operativo</h2>
                        <p class="modal-subtitle-text" id="modalTurnoSubtitle">Configuración de franja horaria y jornada de trabajo</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalTurno()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formTurno" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <input type="hidden" id="turno_id" name="turno_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="form-group-custom">
                        <label for="nombre" class="form-label-custom">Nombre del Turno <span class="req">*</span></label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            class="form-control-custom"
                            maxlength="50"
                            placeholder="Ej. Madrugada, Guardia Especial..."
                            required
                            autocomplete="off"
                        >
                        <span class="form-error-text" id="err_nombre"></span>
                    </div>

                    <div class="turno-form-row">
                        <div class="form-group-custom">
                            <label for="hora_inicio" class="form-label-custom">Hora de Inicio <span class="req">*</span></label>
                            <input type="time" id="hora_inicio" name="hora_inicio" class="form-control-custom" value="06:00" required>
                            <span class="form-error-text" id="err_hora_inicio"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="hora_fin" class="form-label-custom">Hora de Fin <span class="req">*</span></label>
                            <input type="time" id="hora_fin" name="hora_fin" class="form-control-custom" value="14:00" required>
                            <span class="form-error-text" id="err_hora_fin"></span>
                        </div>
                    </div>

                    <!-- Previsualización en tiempo real de duración y tipo -->
                    <div class="live-preview-box" id="livePreviewBox">
                        <div>
                            <span style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 700; color: #64748b;">Cálculo de Jornada:</span>
                            <div style="font-weight: 800; font-size: 0.95rem; margin-top: 2px;" id="previewHoras">8.0 horas de servicio</div>
                        </div>
                        <span class="live-preview-badge" id="previewTipoBadge" style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a;">
                            <i class="fa-solid fa-sun"></i> Diurno
                        </span>
                    </div>

                    <div class="turno-form-row">
                        <div class="form-group-custom">
                            <label class="form-label-custom">Color Distintivo</label>
                            <div class="color-swatches-wrap" id="colorSwatches">
                                <button type="button" class="color-swatch-btn is-selected" data-color="#16a34a" style="background-color: #16a34a; --swatch-color: #16a34a;" title="Verde"></button>
                                <button type="button" class="color-swatch-btn" data-color="#d97706" style="background-color: #d97706; --swatch-color: #d97706;" title="Ámbar"></button>
                                <button type="button" class="color-swatch-btn" data-color="#2563eb" style="background-color: #2563eb; --swatch-color: #2563eb;" title="Azul"></button>
                                <button type="button" class="color-swatch-btn" data-color="#4338ca" style="background-color: #4338ca; --swatch-color: #4338ca;" title="Índigo"></button>
                                <button type="button" class="color-swatch-btn" data-color="#7c3aed" style="background-color: #7c3aed; --swatch-color: #7c3aed;" title="Morado"></button>
                                <button type="button" class="color-swatch-btn" data-color="#dc2626" style="background-color: #dc2626; --swatch-color: #dc2626;" title="Rojo"></button>
                                <button type="button" class="color-swatch-btn" data-color="#0d9488" style="background-color: #0d9488; --swatch-color: #0d9488;" title="Turquesa"></button>
                                <button type="button" class="color-swatch-btn" data-color="#475569" style="background-color: #475569; --swatch-color: #475569;" title="Gris"></button>
                                <input type="color" id="customColorInput" value="#16a34a" style="width: 32px; height: 32px; border: none; padding: 0; background: none; cursor: pointer; border-radius: 50%;" title="Personalizado">
                            </div>
                            <input type="hidden" id="color" name="color" value="#16a34a">
                            <span class="form-error-text" id="err_color"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="estado" class="form-label-custom">Estado <span class="req">*</span></label>
                            <select id="estado" name="estado" class="form-control-custom" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                            <span class="form-error-text" id="err_estado"></span>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label for="descripcion" class="form-label-custom">Descripción / Observaciones</label>
                        <textarea
                            id="descripcion"
                            name="descripcion"
                            class="form-control-custom"
                            rows="2"
                            maxlength="500"
                            placeholder="Detalle del alcance del turno, sectores o guardias..."
                            style="resize: vertical;"
                        ></textarea>
                        <span class="form-error-text" id="err_descripcion"></span>
                    </div>

                    <div class="turno-alert-box">
                        <div class="turno-alert-title">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Consideraciones Operativas:</span>
                        </div>
                        <ul class="turno-alert-list">
                            <li>Los turnos activos están disponibles para crear cuadrillas y programaciones.</li>
                            <li>Los turnos nocturnos computan la transición hacia la madrugada del día calendario siguiente.</li>
                            <li>Si un turno está asignado a cuadrillas o programaciones, no podrá ser eliminado para preservar la trazabilidad.</li>
                        </ul>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalTurno()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveTurno">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>Guardar Turno</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let turnosTable = null;
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    // Popover informativo
    (function () {
        const btn = document.getElementById('turnosInfoBtn');
        const pop = document.getElementById('turnosInfoPopover');
        if (!btn || !pop) return;
        const setOpen = (open) => {
            pop.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            setOpen(!pop.classList.contains('is-open'));
        });
        document.addEventListener('click', (e) => {
            if (!pop.contains(e.target) && e.target !== btn) setOpen(false);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') setOpen(false);
        });
    })();

    // Cálculo dinámico de horas en formulario
    function actualizarPreviewHoras() {
        const inicioVal = $('#hora_inicio').val();
        const finVal = $('#hora_fin').val();
        if (!inicioVal || !finVal) return;

        const [hI, mI] = inicioVal.split(':').map(Number);
        const [hF, mF] = finVal.split(':').map(Number);

        const minInicio = (hI * 60) + mI;
        const minFin = (hF * 60) + mF;

        let totalMinutos = 0;
        let cruzaMedianoche = false;

        if (minFin <= minInicio) {
            cruzaMedianoche = true;
            totalMinutos = (1440 - minInicio) + minFin;
        } else {
            totalMinutos = minFin - minInicio;
        }

        const horas = (totalMinutos / 60).toFixed(1);
        $('#previewHoras').text(`${horas} horas de servicio`);

        if (cruzaMedianoche) {
            $('#previewTipoBadge')
                .attr('style', 'background: #ede9fe; color: #5b21b6; border: 1px solid #ddd6fe;')
                .html('<i class="fa-solid fa-moon"></i> Nocturno (+1 día)');
        } else {
            $('#previewTipoBadge')
                .attr('style', 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;')
                .html('<i class="fa-solid fa-sun"></i> Diurno');
        }
    }

    $('#hora_inicio, #hora_fin').on('input change', actualizarPreviewHoras);

    // Selección de paleta de colores
    function selectColor(hex) {
        $('#color').val(hex);
        $('#customColorInput').val(hex);
        $('.color-swatch-btn').removeClass('is-selected');
        const match = $(`.color-swatch-btn[data-color="${hex}"]`);
        if (match.length) {
            match.addClass('is-selected');
        }
    }

    $(document).on('click', '.color-swatch-btn', function () {
        const color = $(this).data('color');
        selectColor(color);
    });

    $('#customColorInput').on('input change', function () {
        selectColor($(this).val());
    });

    // Modal abrir y cerrar
    function openModalTurno() {
        $('#modalTurno').addClass('active');
        $('body').css('overflow', 'hidden');
        limpiarErrores();
    }

    function closeModalTurno() {
        $('#modalTurno').removeClass('active');
        $('body').css('overflow', '');
        limpiarErrores();
        $('#formTurno')[0].reset();
        $('#turno_id').val('');
    }

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('.form-control-custom').removeClass('is-invalid');
    }

    $('#btnOpenCreateTurno').on('click', function () {
        $('#modalTurnoTitle').text('Nuevo Turno Operativo');
        $('#modalTurnoSubtitle').text('Configuración de franja horaria y jornada de trabajo');
        $('#formTurno')[0].reset();
        $('#turno_id').val('');
        $('#hora_inicio').val('06:00');
        $('#hora_fin').val('14:00');
        $('#estado').val('Activo');
        selectColor('#16a34a');
        actualizarPreviewHoras();
        openModalTurno();
    });

    // Edición de turno
    $(document).on('click', '.btn-editar-turno', function () {
        const turno = $(this).data('turno');
        if (!turno) return;

        $('#modalTurnoTitle').text('Editar Turno: ' + turno.nombre);
        $('#modalTurnoSubtitle').text('Actualiza la franja horaria o el estado del turno');
        $('#turno_id').val(turno.id);
        $('#nombre').val(turno.nombre);
        $('#hora_inicio').val(turno.hora_inicio);
        $('#hora_fin').val(turno.hora_fin);
        $('#estado').val(turno.estado);
        $('#descripcion').val(turno.descripcion || '');
        selectColor(turno.color || '#16a34a');
        actualizarPreviewHoras();
        openModalTurno();
    });

    // Envío del formulario (Crear / Actualizar)
    $('#formTurno').on('submit', function (e) {
        e.preventDefault();
        limpiarErrores();

        const id = $('#turno_id').val();
        const url = id
            ? '{{ route("programacion.turnos") }}/' + id
            : '{{ route("programacion.turnos.store") }}';
        const method = id ? 'PUT' : 'POST';

        const data = {
            _token: csrfToken,
            nombre: $('#nombre').val(),
            hora_inicio: $('#hora_inicio').val(),
            hora_fin: $('#hora_fin').val(),
            color: $('#color').val(),
            estado: $('#estado').val(),
            descripcion: $('#descripcion').val()
        };

        const btnSave = $('#btnSaveTurno');
        btnSave.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Guardando...');

        $.ajax({
            url: url,
            method: method,
            data: data,
            dataType: 'json'
        })
        .done(function (res) {
            if (res.success) {
                closeModalTurno();
                turnosTable.ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: '¡Operación exitosa!',
                    text: res.message,
                    timer: 2200,
                    showConfirmButton: false
                });
            }
        })
        .fail(function (xhr) {
            if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                const errors = xhr.responseJSON.errors;
                Object.keys(errors).forEach(key => {
                    $(`#err_${key}`).text(errors[key][0]);
                    $(`#${key}`).addClass('is-invalid');
                });
            } else {
                const msg = xhr.responseJSON?.message || 'Ocurrió un error inesperado al procesar la solicitud.';
                Swal.fire({
                    icon: 'error',
                    title: 'Error al guardar',
                    text: msg
                });
            }
        })
        .always(function () {
            btnSave.prop('disabled', false).html('<i class="fa-regular fa-floppy-disk"></i> Guardar Turno');
        });
    });

    // Toggle Activar / Desactivar
    $(document).on('click', '.btn-toggle-turno', function () {
        const id = $(this).data('id');
        const nombre = $(this).data('nombre');
        const activo = $(this).data('activo') == '1';

        const accion = activo ? 'desactivar' : 'activar';
        const confirmBtn = activo ? 'Sí, desactivar' : 'Sí, activar';

        Swal.fire({
            title: `¿Desea ${accion} el turno "${nombre}"?`,
            text: activo
                ? 'El turno quedará inactivo y no podrá ser seleccionado en nuevas plantillas.'
                : 'El turno estará disponible para su uso en grupos de personal y programaciones.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: activo ? '#dc2626' : '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: confirmBtn,
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("programacion.turnos") }}/' + id + '/toggle',
                    method: 'PATCH',
                    data: { _token: csrfToken },
                    dataType: 'json'
                })
                .done(function (res) {
                    if (res.success) {
                        turnosTable.ajax.reload(null, false);
                        Swal.fire({
                            icon: 'success',
                            title: 'Estado actualizado',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.message || 'No se pudo cambiar el estado del turno.';
                    Swal.fire({ icon: 'error', title: 'Error', text: msg });
                });
            }
        });
    });

    // Eliminar turno
    $(document).on('click', '.btn-eliminar-turno', function () {
        const id = $(this).data('id');
        const nombre = $(this).data('nombre');

        Swal.fire({
            title: `¿Eliminar turno "${nombre}"?`,
            text: 'Esta acción no se puede deshacer. Se verificará que no tenga cuadrillas o programaciones asociadas.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '{{ route("programacion.turnos") }}/' + id,
                    method: 'DELETE',
                    data: { _token: csrfToken },
                    dataType: 'json'
                })
                .done(function (res) {
                    if (res.success) {
                        turnosTable.ajax.reload(null, false);
                        Swal.fire({
                            icon: 'success',
                            title: 'Eliminado',
                            text: res.message,
                            timer: 2000,
                            showConfirmButton: false
                        });
                    }
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.message || 'No se pudo eliminar el turno operativo.';
                    Swal.fire({
                        icon: 'error',
                        title: 'No se puede eliminar',
                        text: msg
                    });
                });
            }
        });
    });

    // Cerrar modal al pulsar tecla ESC
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#modalTurno').hasClass('active')) {
            closeModalTurno();
        }
    });

    // Inicializar DataTable
    $(document).ready(function () {
        turnosTable = $('#turnosTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("programacion.turnos.data") }}',
                data: function (d) {
                    d.estado = $('#filterEstadoTurno').val();
                    d.tipo = $('#filterTipoTurno').val();
                }
            },
            columns: [
                { data: 'nombre', name: 'nombre' },
                { data: 'horario', name: 'hora_inicio' },
                { data: 'tipo', name: 'cruza_medianoche', className: 'text-center' },
                { data: 'grupos_count', name: 'grupos_personal_count', searchable: false, className: 'text-center' },
                { data: 'descripcion', name: 'descripcion' },
                { data: 'estado_badge', name: 'estado', className: 'text-center' },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            order: [[0, 'asc']],
            pageLength: 10,
            language: {
                search: "",
                searchPlaceholder: "Buscar...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ turnos",
                infoEmpty: "Mostrando 0 a 0 de 0 turnos",
                infoFiltered: "(filtrado de _MAX_ turnos en total)",
                zeroRecords: "No se encontraron turnos operativos registrados",
                paginate: {
                    first: '<i class="fa-solid fa-angles-left"></i>',
                    previous: '<i class="fa-solid fa-angle-left"></i>',
                    next: '<i class="fa-solid fa-angle-right"></i>',
                    last: '<i class="fa-solid fa-angles-right"></i>'
                }
            },
            drawCallback: function (settings) {
                const res = settings.json;
                if (res && res.resumen) {
                    $('#cardTotal').text(res.resumen.total ?? 0);
                    $('#cardActivos').text(res.resumen.activos ?? 0);
                    $('#cardInactivos').text(res.resumen.inactivos ?? 0);
                    $('#cardNocturnos').text(res.resumen.nocturnos ?? 0);
                }
            }
        });

        // Búsqueda y filtros personalizados
        $('#searchTurnosInput').on('keyup', function () {
            turnosTable.search(this.value).draw();
        });

        $('#filterEstadoTurno, #filterTipoTurno').on('change', function () {
            turnosTable.draw();
        });
    });
</script>
@endpush
