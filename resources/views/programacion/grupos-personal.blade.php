@extends('layouts.app')

@section('title', 'Grupos de Personal - EcoRutas')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        .grupo-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .grupo-form-row { grid-template-columns: 1fr; }
        }

        /* ---------- Selector de días ---------- */
        .dias-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }
        .dia-chip {
            position: relative;
        }
        .dia-chip input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }
        .dia-chip label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            padding: 0.4rem 0.7rem;
            border-radius: 9px;
            border: 1px solid #d5e0cd;
            background: #fafaf8;
            color: #2E3B23;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .dia-chip input:checked + label {
            background: #6B8F47;
            border-color: #55733a;
            color: #ffffff;
        }
        .dia-chip input:focus-visible + label {
            box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.3);
        }
        .dias-selector.is-invalid .dia-chip label {
            border-color: #ef4444;
        }

        /* ---------- Select2 con el mismo aspecto que los demás campos ---------- */
        .select2-container {
            width: 100% !important;
        }
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #d5e0cd !important;
            border-radius: 10px !important;
            background-color: #fafaf8 !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease !important;
        }
        .select2-container--default .select2-selection--single {
            height: 42px !important;
            display: flex !important;
            align-items: center !important;
        }
        .select2-container--default .select2-selection--multiple {
            min-height: 42px !important;
            padding: 4px 8px !important;
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #2E3B23 !important;
            font-size: 0.86rem !important;
            line-height: 40px !important;
            padding-left: 0.85rem !important;
            padding-right: 2.2rem !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #94a3b8 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
            right: 0.5rem !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__rendered {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #eef6ea !important;
            border: 1px solid #c2deb0 !important;
            color: #2E3B23 !important;
            border-radius: 20px !important;
            font-size: 0.82rem !important;
            font-weight: 600 !important;
            padding: 4px 10px 4px 12px !important;
            margin: 2px 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            position: relative !important;
            transition: all 0.15s ease !important;
            cursor: pointer !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03) !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice:hover {
            background-color: #e3f2dc !important;
            border-color: #6B8F47 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
            padding: 0 !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 5px !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            position: static !important;
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #64748b !important;
            border-radius: 50% !important;
            width: 20px !important;
            height: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 0.95rem !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            cursor: pointer !important;
            padding: 0 !important;
            margin-left: 4px !important;
            transition: all 0.15s ease !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            background: #ef4444 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
            transform: scale(1.15) !important;
        }
        .select2-container--default .select2-selection--multiple .select2-search--inline {
            flex: 1 1 120px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
            width: 100% !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            font-size: 0.85rem !important;
            color: #2E3B23 !important;
            margin: 0 !important;
            padding: 4px 6px !important;
            height: 30px !important;
            line-height: 30px !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: #6B8F47 !important;
            box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.2) !important;
            background-color: #ffffff !important;
        }
        select.is-invalid + .select2-container .select2-selection--single,
        select.is-invalid + .select2-container .select2-selection--multiple {
            border-color: #ef4444 !important;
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
            <h1 class="page-title">Grupos de Personal</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="gruposInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="gruposInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="gruposInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;">Los grupos de personal son plantillas que permiten crear programaciones de una forma más rápida, ya que traerán datos precargados como el turno, los días de la semana, el conductor y los ayudantes. El usuario solo deberá indicar el rango de fechas de la programación.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Lista de Grupos de Personal:</strong> desde aquí puede registrar nuevos grupos, editarlos o eliminarlos.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-primary" id="btnOpenCreateGrupo" title="Permite crear un nuevo grupo de personal.">
                <i class="fa-solid fa-plus"></i><span>Nuevo Grupo de Personal</span>
            </button>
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
                    id="searchGruposInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre del grupo..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterTurnoGrupo">Turno:</label>
                    <select id="filterTurnoGrupo" class="toolbar-select" style="min-width: 130px;">
                        <option value="Todos">Todos</option>
                        @foreach ($turnos as $turno => $horario)
                            <option value="{{ $turno }}">{{ $turno }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterZonaGrupo">Zona:</label>
                    <select id="filterZonaGrupo" class="toolbar-select" style="min-width: 170px;">
                        <option value="Todas">Todas</option>
                        @foreach ($zonas as $zona)
                            <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de grupos (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="gruposTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Turno</th>
                        <th>Zona</th>
                        <th>Vehículo</th>
                        <th style="text-align: center;">Días</th>
                        <th>Conductor</th>
                        <th>Ayudantes</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo / Editar Grupo de Personal -->
    <div class="modal-overlay" id="modalGrupo" role="dialog" aria-modal="true" aria-labelledby="modalGrupoTitle">
        <div class="modal-dialog-large" style="max-width: 720px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-people-group"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalGrupoTitle">Nuevo Grupo de Personal</h2>
                        <p class="modal-subtitle-text">Plantilla con turno, zona, vehículo, días, conductor y ayudantes</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalGrupo()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formGrupo" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <input type="hidden" id="grupo_id" name="grupo_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="grupo-form-row">
                        <div class="form-group-custom">
                            <label for="nombre" class="form-label-custom">Nombre del grupo <span class="req">*</span></label>
                            <input type="text" id="nombre" name="nombre" class="form-control-custom" maxlength="120" placeholder="Ej. Cuadrilla Centro - Mañana" autocomplete="off" required>
                            <span class="form-error-text" id="err_nombre"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="turno" class="form-label-custom">Turno <span class="req">*</span></label>
                            <select id="turno" name="turno" class="form-control-custom" required>
                                <option value="">Seleccione un turno</option>
                                @foreach ($turnos as $turno => $horario)
                                    <option value="{{ $turno }}">{{ $turno }} ({{ $horario }})</option>
                                @endforeach
                            </select>
                            <span class="form-error-text" id="err_turno"></span>
                        </div>
                    </div>

                    <div class="grupo-form-row">
                        <div class="form-group-custom">
                            <label for="zona_id" class="form-label-custom">Zona <span class="req">*</span></label>
                            <select id="zona_id" name="zona_id" class="form-control-custom" required>
                                <option value="">Buscar zona</option>
                                @foreach ($zonas as $zona)
                                    <option value="{{ $zona->id }}">{{ $zona->codigo ? $zona->codigo . ' - ' : '' }}{{ $zona->nombre }}</option>
                                @endforeach
                            </select>
                            <span class="form-error-text" id="err_zona_id"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="vehiculo_id" class="form-label-custom">Vehículo <span class="req">*</span></label>
                            <select id="vehiculo_id" name="vehiculo_id" class="form-control-custom" required>
                                <option value="">Buscar vehículo</option>
                                @foreach ($vehiculos as $vehiculo)
                                    <option value="{{ $vehiculo->id }}">{{ $vehiculo->placa }}{{ $vehiculo->modelo ? ' - ' . $vehiculo->modelo : '' }}</option>
                                @endforeach
                            </select>
                            <span class="form-error-text" id="err_vehiculo_id"></span>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label class="form-label-custom">Días <span class="req">*</span></label>
                        <div class="dias-selector" id="diasSelector">
                            @foreach ($dias as $numero => $nombreDia)
                                <div class="dia-chip">
                                    <input type="checkbox" id="dia_{{ $numero }}" name="dias[]" value="{{ $numero }}">
                                    <label for="dia_{{ $numero }}" title="{{ $nombreDia }}">{{ mb_substr($nombreDia, 0, 3) }}</label>
                                </div>
                            @endforeach
                        </div>
                        <span class="form-error-text" id="err_dias"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="conductor_id" class="form-label-custom">Conductor <span class="req">*</span></label>
                        <select id="conductor_id" name="conductor_id" class="form-control-custom" required>
                            <option value="">Buscar conductor por nombre o DNI</option>
                            @foreach ($conductores as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_conductor_id"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="ayudantes" class="form-label-custom">Ayudantes <span class="req">*</span></label>
                        <select id="ayudantes" name="ayudantes[]" class="form-control-custom" multiple required>
                            @foreach ($ayudantes as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_ayudantes"></span>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalGrupo()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveGrupo">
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
    let gruposTable = null;
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    window.catalogoAyudantes = @json($ayudantes);

    function escapeHtml(str) {
        return $('<div>').text(str || '').html();
    }

    function formatAyudanteChip(data) {
        if (!data.id) return data.text;
        return $(`
            <span class="ayudante-chip-inner" data-id="${data.id}" title="Haga clic para reemplazar este ayudante">
                <i class="fa-solid fa-user" style="font-size: 0.72rem; color: #55733a; margin-right: 4px;"></i>
                <span class="ayudante-chip-text">${escapeHtml(data.text)}</span>
                <span class="ayudante-chip-swap" style="margin-left: 6px; color: #6B8F47; font-size: 0.75rem;" title="Haga clic para reemplazar este ayudante"><i class="fa-solid fa-arrows-rotate"></i></span>
            </span>
        `);
    }

    function reemplazarAyudante(selectId, currentId, currentLabel) {
        const $select = $(`#${selectId}`);
        const actualVals = ($select.val() || []).map(String);
        const catalogo = window.catalogoAyudantes || [];

        const disponibles = catalogo.filter((a) => String(a.id) === String(currentId) || !actualVals.includes(String(a.id)));

        if (!disponibles.length) {
            Swal.fire('Información', 'No hay otros ayudantes activos disponibles para realizar el reemplazo.', 'info');
            return;
        }

        let optionsHtml = '<option value="">-- Seleccione el ayudante de reemplazo --</option>';
        disponibles.forEach((a) => {
            const selected = String(a.id) === String(currentId) ? 'selected' : '';
            const nombre = a.nombre_completo ? `${a.nombre_completo} - ${a.dni}` : `${a.nombres} ${a.apellidos} - ${a.dni}`;
            optionsHtml += `<option value="${a.id}" ${selected}>${escapeHtml(nombre)}</option>`;
        });

        Swal.fire({
            title: 'Reemplazar ayudante',
            html: `
                <div style="text-align: left; font-size: 0.88rem; color: #475569; margin-bottom: 0.75rem;">
                    Seleccione el nuevo ayudante para reemplazar a: <br>
                    <strong style="color: #2E3B23; font-size: 0.95rem;">${escapeHtml(currentLabel)}</strong>
                </div>
                <select id="swalSelectReemplazo" class="form-control-custom" style="width: 100%;">
                    ${optionsHtml}
                </select>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-arrows-rotate" style="margin-right: 5px;"></i>Reemplazar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#6B8F47',
            cancelButtonColor: '#64748b',
            focusConfirm: false,
            preConfirm: () => {
                const val = document.getElementById('swalSelectReemplazo').value;
                if (!val) {
                    Swal.showValidationMessage('Debe seleccionar un ayudante de reemplazo.');
                    return false;
                }
                return val;
            }
        }).then((res) => {
            if (!res.isConfirmed) return;
            const nuevoId = String(res.value);
            if (nuevoId === String(currentId)) return;

            const nuevoAyd = catalogo.find((a) => String(a.id) === nuevoId);
            if (nuevoAyd) {
                const label = nuevoAyd.nombre_completo ? `${nuevoAyd.nombre_completo} - ${nuevoAyd.dni}` : `${nuevoAyd.nombres} ${nuevoAyd.apellidos} - ${nuevoAyd.dni}`;
                asegurarOpcion(`#${selectId}`, nuevoId, label);
            }

            let vals = ($select.val() || []).map(String);
            const idx = vals.indexOf(String(currentId));
            if (idx !== -1) {
                vals[idx] = nuevoId;
            } else {
                vals.push(nuevoId);
            }
            $select.val(vals).trigger('change');

            Swal.fire({
                icon: 'success',
                title: 'Ayudante reemplazado',
                text: 'Se actualizó el ayudante en el grupo.',
                timer: 1400,
                showConfirmButton: false
            });
        });
    }

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('gruposInfoBtn');
        const pop = document.getElementById('gruposInfoPopover');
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

    function limpiarErrores() {
        $('.form-error-text').text('');
        $('#formGrupo .form-control-custom').removeClass('is-invalid');
        $('#diasSelector').removeClass('is-invalid');
    }

    function openModalGrupo() {
        document.getElementById('modalGrupo').classList.add('active');
    }

    function closeModalGrupo() {
        document.getElementById('modalGrupo').classList.remove('active');
    }

    // Al editar, conserva la opción original aunque ya no figure entre las disponibles (p. ej. vehículo en recorrido).
    function asegurarOpcion(selector, id, label) {
        if (!id || $(`${selector} option[value="${id}"]`).length) return;
        $(selector).append($('<option>', { value: id, text: label, 'data-temporal': '1' }));
    }

    function quitarOpcionesTemporales() {
        $('#formGrupo option[data-temporal="1"]').remove();
    }

    function resetFormulario() {
        $('#formGrupo')[0].reset();
        $('#grupo_id').val('');
        quitarOpcionesTemporales();
        $('#turno, #zona_id, #vehiculo_id, #conductor_id').val('').trigger('change');
        $('#ayudantes').val([]).trigger('change');
        $('#diasSelector input').prop('checked', false);
        limpiarErrores();
    }

    function editarGrupo(grupo) {
        resetFormulario();

        asegurarOpcion('#zona_id', grupo.zona_id, grupo.zona_label);
        asegurarOpcion('#vehiculo_id', grupo.vehiculo_id, grupo.vehiculo_label);
        asegurarOpcion('#conductor_id', grupo.conductor_id, grupo.conductor_label);
        (grupo.ayudantes || []).forEach((a) => asegurarOpcion('#ayudantes', a.id, a.label));

        $('#grupo_id').val(grupo.id);
        $('#nombre').val(grupo.nombre);
        $('#turno').val(grupo.turno).trigger('change');
        $('#zona_id').val(grupo.zona_id).trigger('change');
        $('#vehiculo_id').val(grupo.vehiculo_id).trigger('change');
        $('#conductor_id').val(grupo.conductor_id).trigger('change');
        $('#ayudantes').val((grupo.ayudantes || []).map((a) => String(a.id))).trigger('change');
        (grupo.dias || []).forEach((d) => $(`#dia_${d}`).prop('checked', true));

        $('#modalGrupoTitle').text('Editar Grupo de Personal');
        openModalGrupo();
    }

    function eliminarGrupo(id, nombre) {
        Swal.fire({
            title: '¿Eliminar grupo?',
            text: `¿Está seguro de eliminar el grupo "${nombre}"? Esta acción no se puede deshacer.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/programacion/grupos-personal') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                    gruposTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo eliminar el grupo.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        if ($.fn.select2) {
            const base = { dropdownParent: $('#modalGrupo'), width: '100%', language: 'es' };
            $('#turno').select2({ ...base, minimumResultsForSearch: Infinity, placeholder: 'Seleccione un turno' });
            $('#zona_id').select2({ ...base, placeholder: 'Buscar zona', allowClear: true });
            $('#vehiculo_id').select2({ ...base, placeholder: 'Buscar vehículo', allowClear: true });
            $('#conductor_id').select2({ ...base, placeholder: 'Buscar conductor por nombre o DNI', allowClear: true });
            $('#ayudantes').select2({
                ...base,
                placeholder: 'Buscar y seleccionar ayudantes',
                templateSelection: formatAyudanteChip,
                escapeMarkup: function (m) { return m; }
            });

            $(document).on('click', '.select2-selection__choice', function (e) {
                if ($(e.target).closest('.select2-selection__choice__remove').length) {
                    return;
                }
                e.stopPropagation();
                e.preventDefault();

                const $choice = $(this);
                const $container = $choice.closest('.select2-container');
                const selectId = $container.prev('select').attr('id');
                const $select = $(`#${selectId}`);

                const $inner = $choice.find('.ayudante-chip-inner');
                let aId = $inner.attr('data-id');
                let aLabel = $inner.find('.ayudante-chip-text').text() || $choice.attr('title') || $choice.text();

                if (!aId) {
                    const clean = $.trim(aLabel.replace('×', ''));
                    $select.find('option:selected').each(function () {
                        if ($(this).text().trim() === clean) aId = $(this).val();
                    });
                }

                if (aId) {
                    reemplazarAyudante(selectId, aId, aLabel);
                }
            });
        }

        gruposTable = $('#gruposTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[0, 'asc']],
            ajax: {
                url: "{{ route('programacion.grupos.data') }}",
                data: function (d) {
                    d.turno = $('#filterTurnoGrupo').val();
                    d.zona_id = $('#filterZonaGrupo').val();
                }
            },
            columns: [
                { data: 'nombre', name: 'nombre' },
                { data: 'turno', name: 'turno', searchable: false },
                { data: 'zona_nombre', name: 'zona_nombre', orderable: false, searchable: false },
                { data: 'vehiculo_placa', name: 'vehiculo_placa', orderable: false, searchable: false },
                { data: 'dias_chips', name: 'dias_chips', orderable: false, searchable: false, className: 'text-center' },
                { data: 'conductor_nombre', name: 'conductor_nombre', orderable: false, searchable: false },
                { data: 'ayudantes_nombres', name: 'ayudantes_nombres', orderable: false, searchable: false },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                processing: "Procesando...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron grupos de personal",
                emptyTable: "Aún no hay grupos de personal creados",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });

        $('#filterTurnoGrupo, #filterZonaGrupo').on('change', function () {
            gruposTable.ajax.reload();
        });

        let timerBusqueda = null;
        document.getElementById('searchGruposInput').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => {
                gruposTable.search(this.value).draw();
            }, 300);
        });

        $(document).on('click', '.btn-editar-grupo', function () {
            let data = $(this).data('grupo');
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch (e) {}
            }
            editarGrupo(data);
        });

        $(document).on('click', '.btn-eliminar-grupo', function () {
            eliminarGrupo($(this).data('id'), $(this).data('nombre'));
        });

        $('#btnOpenCreateGrupo').on('click', function () {
            resetFormulario();
            $('#modalGrupoTitle').text('Nuevo Grupo de Personal');
            openModalGrupo();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalGrupo').on('click', function (e) {
            if (e.target === this) closeModalGrupo();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalGrupo();
        });

        $('#formGrupo').on('submit', function (e) {
            e.preventDefault();
            limpiarErrores();

            const $btn = $('#btnSaveGrupo');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#grupo_id').val();
            const url = id ? `{{ url('/programacion/grupos-personal') }}/${id}` : "{{ route('programacion.grupos.store') }}";

            $.ajax({
                url: url,
                type: id ? 'PUT' : 'POST',
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    closeModalGrupo();
                    gruposTable.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1600, showConfirmButton: false });
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errs = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                        for (let key in errs) {
                            // "dias.0" y "ayudantes.1" se muestran en el campo principal
                            const field = key.split('.')[0];
                            if (!$(`#err_${field}`).text()) {
                                $(`#err_${field}`).text(errs[key][0]);
                            }
                            $(`#${field}`).addClass('is-invalid');
                            if (field === 'dias') $('#diasSelector').addClass('is-invalid');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al guardar el grupo de personal.', 'error');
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
