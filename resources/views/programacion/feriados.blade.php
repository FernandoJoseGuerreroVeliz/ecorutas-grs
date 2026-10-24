@extends('layouts.app')

@section('title', 'Feriados - EcoRutas')

@push('styles')
    <style>
        .feriado-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .feriado-form-row { grid-template-columns: 1fr; }
        }

        /* ---------- Cuadro de aviso Importante ---------- */
        .feriado-alert-box {
            background-color: #fef3c7;
            border: 1px solid #fcd34d;
            border-left: 4px solid #d97706;
            border-radius: 10px;
            padding: 0.9rem 1.1rem;
            color: #78350f;
            font-size: 0.82rem;
            line-height: 1.5;
        }
        .feriado-alert-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 800;
            font-size: 0.86rem;
            color: #92400e;
            margin-bottom: 0.4rem;
        }
        .feriado-alert-list {
            margin: 0;
            padding-left: 1.25rem;
        }
        .feriado-alert-list li {
            margin-bottom: 0.2rem;
        }
        .feriado-alert-list li:last-child {
            margin-bottom: 0;
        }

        /* ---------- Botones de acción (Activar / Desactivar) ---------- */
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

        /* ---------- Tarjetas resumen ---------- */
        .feriado-stat-value-text {
            font-size: 1.15rem;
            line-height: 1.25;
            margin-top: 1rem;
            min-height: 2.35rem;
            display: flex;
            align-items: center;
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
            <h1 class="page-title">Feriados</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="feriadosInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="feriadosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="feriadosInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;"><strong style="color: #2E3B23;">Cargar Feriados:</strong> permite agregar automáticamente todos los feriados declarados en el año actual.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Nuevo Feriado:</strong> permite registrar un nuevo día feriado indicando fecha, descripción y estado.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-secondary" id="btnCargarFeriados" title="Permite agregar automáticamente todos los feriados declarados en el año actual.">
                <i class="fa-solid fa-cloud-arrow-down"></i><span>Cargar Feriados</span>
            </button>
            <button type="button" class="btn-page-primary" id="btnOpenCreateFeriado" title="Permite registrar un nuevo día feriado.">
                <i class="fa-solid fa-plus"></i><span>Nuevo Feriado</span>
            </button>
        </div>
    </div>

    <!-- Tarjetas resumen -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-calendar-days"></i></div>
                <span class="stat-pill-badge">Registrados</span>
            </div>
            <div class="stat-value" id="cardTotal">0</div>
            <div class="stat-label">Total de Feriados</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-circle-check"></i></div>
                <span class="stat-pill-badge">Activos</span>
            </div>
            <div class="stat-value" id="cardActivos">0</div>
            <div class="stat-label">Se consideran en la programación</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-ban"></i></div>
                <span class="stat-pill-badge">Inactivos</span>
            </div>
            <div class="stat-value" id="cardInactivos">0</div>
            <div class="stat-label">Omitidos en las validaciones</div>
        </div>

        <div class="stat-card">
            <div class="stat-card-top">
                <div class="stat-icon-amber"><i class="fa-solid fa-calendar-check"></i></div>
                <span class="stat-pill-badge" id="cardProximoFecha">—</span>
            </div>
            <div class="stat-value feriado-stat-value-text" id="cardProximo">—</div>
            <div class="stat-label">Próximo feriado</div>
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
                    id="searchFeriadosInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por descripción..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterAnioFeriado">Año:</label>
                    <select id="filterAnioFeriado" class="toolbar-select" style="min-width: 110px;">
                        <option value="Todos">Todos</option>
                        @foreach ($anios as $anio)
                            <option value="{{ $anio }}" @selected($anio === (int) now()->format('Y'))>{{ $anio }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterMesFeriado">Mes:</label>
                    <select id="filterMesFeriado" class="toolbar-select" style="min-width: 130px;">
                        <option value="Todos">Todos</option>
                        @foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $mes)
                            <option value="{{ $i + 1 }}">{{ $mes }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterEstadoFeriado">Estado:</label>
                    <select id="filterEstadoFeriado" class="toolbar-select" style="min-width: 130px;">
                        <option value="Todos">Todos</option>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de feriados (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="feriadosTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Día</th>
                        <th>Descripción</th>
                        <th style="text-align: center;">Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo / Editar Feriado -->
    <div class="modal-overlay" id="modalFeriado" role="dialog" aria-modal="true" aria-labelledby="modalFeriadoTitle">
        <div class="modal-dialog-large" style="max-width: 560px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-calendar-day"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalFeriadoTitle">Nuevo Feriado</h2>
                        <p class="modal-subtitle-text">Registro de un día feriado</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalFeriado()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formFeriado" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <input type="hidden" id="feriado_id" name="feriado_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="feriado-form-row">
                        <div class="form-group-custom">
                            <label for="fecha" class="form-label-custom">Fecha <span class="req">*</span></label>
                            <input type="date" id="fecha" name="fecha" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha"></span>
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
                        <label for="descripcion" class="form-label-custom">Descripción <span class="req">*</span></label>
                        <input
                            type="text"
                            id="descripcion"
                            name="descripcion"
                            class="form-control-custom"
                            maxlength="150"
                            placeholder="Ej. Día del Campesino"
                            required
                            autocomplete="off"
                        >
                        <span class="form-error-text" id="err_descripcion"></span>
                    </div>

                    <div class="feriado-alert-box">
                        <div class="feriado-alert-title">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                            <span>Importante:</span>
                        </div>
                        <ul class="feriado-alert-list">
                            <li>Los días feriados afectan la programación de rutas</li>
                            <li>Los feriados inactivos no se consideran en las validaciones</li>
                        </ul>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalFeriado()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveFeriado">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let feriadosTable = null;
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('feriadosInfoBtn');
        const pop = document.getElementById('feriadosInfoPopover');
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
        $('#formFeriado .form-control-custom').removeClass('is-invalid');
    }

    function openModalFeriado() {
        document.getElementById('modalFeriado').classList.add('active');
    }

    function closeModalFeriado() {
        document.getElementById('modalFeriado').classList.remove('active');
    }

    function actualizarTarjetas(resumen) {
        if (!resumen) return;
        $('#cardTotal').text(resumen.total);
        $('#cardActivos').text(resumen.activos);
        $('#cardInactivos').text(resumen.inactivos);
        $('#cardProximo').text(resumen.proximo);
        $('#cardProximoFecha').text(resumen.proximo_fecha || '—');
    }

    function mensajeError(xhr, porDefecto) {
        return (xhr.responseJSON && xhr.responseJSON.message) || porDefecto;
    }

    function cargarFeriados() {
        const anio = new Date().getFullYear();

        Swal.fire({
            title: '¿Cargar feriados?',
            text: `Se agregarán automáticamente todos los feriados declarados en el año ${anio}. Los que ya estén registrados no se modificarán.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#6B8F47',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, cargar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            Swal.fire({ title: 'Cargando feriados...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            $.ajax({
                url: "{{ route('programacion.feriados.cargar') }}",
                type: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Listo', text: res.message });
                    feriadosTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Error', mensajeError(xhr, 'No se pudieron cargar los feriados.'), 'error');
                }
            });
        });
    }

    function toggleFeriado(id, nombre, activo) {
        const accion = activo ? 'desactivar' : 'activar';

        Swal.fire({
            title: `¿${accion.charAt(0).toUpperCase() + accion.slice(1)} feriado?`,
            text: activo
                ? `El feriado "${nombre}" dejará de considerarse en las validaciones.`
                : `El feriado "${nombre}" volverá a considerarse en la programación de rutas.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: activo ? '#dc2626' : '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: `Sí, ${accion}`,
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/programacion/feriados') }}/${id}/toggle`,
                type: 'PATCH',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Actualizado', text: res.message, timer: 1800, showConfirmButton: false });
                    feriadosTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Error', mensajeError(xhr, 'No se pudo cambiar el estado del feriado.'), 'error');
                }
            });
        });
    }

    function eliminarFeriado(id, nombre) {
        Swal.fire({
            title: '¿Eliminar feriado?',
            text: `¿Está seguro de eliminar el feriado "${nombre}"? Esta acción no se puede deshacer.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/programacion/feriados') }}/${id}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                    feriadosTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Error', mensajeError(xhr, 'No se pudo eliminar el feriado.'), 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        feriadosTable = $('#feriadosTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[0, 'asc']],
            ajax: {
                url: "{{ route('programacion.feriados.data') }}",
                data: function (d) {
                    d.estado = $('#filterEstadoFeriado').val();
                    d.anio = $('#filterAnioFeriado').val();
                    d.mes = $('#filterMesFeriado').val();
                }
            },
            columns: [
                { data: 'fecha', name: 'fecha', searchable: false },
                { data: 'dia', name: 'dia', orderable: false, searchable: false },
                { data: 'descripcion', name: 'descripcion' },
                { data: 'estado_badge', name: 'estado', searchable: false, className: 'text-center' },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                processing: "Procesando...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                infoEmpty: "Mostrando 0 a 0 de 0 registros",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron feriados con los filtros aplicados",
                emptyTable: "Aún no hay feriados registrados. Use \"Cargar Feriados\" para agregar los del año actual.",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });

        feriadosTable.on('xhr.dt', function (e, settings, json) {
            if (json) actualizarTarjetas(json.resumen);
        });

        $('#filterEstadoFeriado, #filterAnioFeriado, #filterMesFeriado').on('change', function () {
            feriadosTable.ajax.reload();
        });

        let timerBusqueda = null;
        document.getElementById('searchFeriadosInput').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => {
                feriadosTable.search(this.value).draw();
            }, 300);
        });

        $('#btnCargarFeriados').on('click', cargarFeriados);

        $(document).on('click', '.btn-toggle-feriado', function () {
            toggleFeriado($(this).data('id'), $(this).data('nombre'), String($(this).data('activo')) === '1');
        });

        $(document).on('click', '.btn-editar-feriado', function () {
            let data = $(this).data('feriado');
            if (typeof data === 'string') {
                try { data = JSON.parse(data); } catch (e) {}
            }

            limpiarErrores();
            $('#feriado_id').val(data.id);
            $('#fecha').val(data.fecha);
            $('#descripcion').val(data.descripcion);
            $('#estado').val(data.estado);
            $('#modalFeriadoTitle').text('Editar Feriado');
            openModalFeriado();
        });

        $(document).on('click', '.btn-eliminar-feriado', function () {
            eliminarFeriado($(this).data('id'), $(this).data('nombre'));
        });

        $('#btnOpenCreateFeriado').on('click', function () {
            $('#formFeriado')[0].reset();
            $('#feriado_id').val('');
            $('#estado').val('Activo');
            limpiarErrores();
            $('#modalFeriadoTitle').text('Nuevo Feriado');
            openModalFeriado();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalFeriado').on('click', function (e) {
            if (e.target === this) closeModalFeriado();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalFeriado();
        });

        $('#formFeriado').on('submit', function (e) {
            e.preventDefault();
            limpiarErrores();

            const $btn = $('#btnSaveFeriado');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#feriado_id').val();
            const url = id ? `{{ url('/programacion/feriados') }}/${id}` : "{{ route('programacion.feriados.store') }}";

            $.ajax({
                url: url,
                type: id ? 'PUT' : 'POST',
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    closeModalFeriado();
                    feriadosTable.ajax.reload(null, false);
                    Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1600, showConfirmButton: false });
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const errs = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                            $(`#${field}`).addClass('is-invalid');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al guardar el feriado.', 'error');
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
