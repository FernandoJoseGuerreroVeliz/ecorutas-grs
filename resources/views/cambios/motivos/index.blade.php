@extends('layouts.app')

@section('title', 'Lista de Motivos - EcoRutas')

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Lista de Motivos</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="motivosInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="motivosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="motivosInfoPopover">
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Motivos de Cambio:</strong> administra el catálogo de causas disponibles para justificar reprogramaciones de turnos, vehículos y personal.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-primary" id="btnOpenCreateMotivo" title="Permite registrar un nuevo motivo.">
                <i class="fa-solid fa-plus"></i><span>Nuevo Motivo</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchMotivosInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre o descripción del motivo..."
                    autocomplete="off"
                >
            </div>
        </div>
    </div>

    <!-- Tabla de Motivos (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="motivosTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th style="text-align: center;">Fecha Creación</th>
                        <th style="text-align: center;">Fecha Actualización</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo / Editar Motivo -->
    <div class="modal-overlay" id="modalMotivo" role="dialog" aria-modal="true" aria-labelledby="modalMotivoTitle">
        <div class="modal-dialog-large" style="max-width: 520px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-list-check"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalMotivoTitleText">Nuevo Motivo</h2>
                        <p class="modal-subtitle-text">Catálogo para cambios y reprogramaciones</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalMotivo()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formMotivo" novalidate style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="motivo_id" name="motivo_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1.1rem; padding: 1.4rem 1.75rem;">
                    <div class="form-group-custom">
                        <label for="nombre" class="form-label-custom">Nombre <span class="req">*</span></label>
                        <input
                            type="text"
                            id="nombre"
                            name="nombre"
                            class="form-control-custom"
                            placeholder="Nombre del motivo"
                            maxlength="150"
                            required
                            autocomplete="off"
                        >
                        <span class="form-error-text" id="err_nombre"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="descripcion" class="form-label-custom">Descripción</label>
                        <textarea
                            id="descripcion"
                            name="descripcion"
                            class="form-control-custom"
                            placeholder="Agregue una descripción"
                            rows="4"
                            maxlength="500"
                            style="resize: vertical;"
                        ></textarea>
                        <span class="form-error-text" id="err_descripcion"></span>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalMotivo()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveMotivo">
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
        let motivosTable = null;

        $(document).ready(function() {
            motivosTable = $('#motivosTable').DataTable({
                processing: true,
                serverSide: true,
                dom: 'lrtip',
                order: [[0, 'asc']],
                ajax: "{{ route('motivos.data') }}",
                columns: [
                    { data: 'nombre_formateado', name: 'nombre' },
                    { data: 'descripcion_formateada', name: 'descripcion' },
                    { data: 'fecha_creacion_formatted', name: 'created_at', className: 'text-center' },
                    { data: 'fecha_actualizacion_formatted', name: 'updated_at', className: 'text-center' },
                    { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
                ],
                language: {
                    processing: "Procesando...",
                    lengthMenu: "Mostrar _MENU_ registros",
                    info: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    infoEmpty: "Mostrando 0 a 0 de 0 registros",
                    infoFiltered: "(filtrado de _MAX_ registros totales)",
                    loadingRecords: "Cargando...",
                    zeroRecords: "No se encontraron motivos",
                    emptyTable: "Aún no hay motivos registrados",
                    paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
                }
            });

            let timerBusqueda = null;
            const searchInput = document.getElementById('searchMotivosInput');
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(timerBusqueda);
                    timerBusqueda = setTimeout(() => {
                        motivosTable.search(this.value).draw();
                    }, 300);
                });
            }

            $('#btnOpenCreateMotivo').on('click', function() {
                openCreateMotivoModal();
            });

            $('#formMotivo').on('submit', function(e) {
                e.preventDefault();
                saveMotivo();
            });

            // Popover info
            const infoBtn = document.getElementById('motivosInfoBtn');
            const popover = document.getElementById('motivosInfoPopover');
            if (infoBtn && popover) {
                infoBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    popover.classList.toggle('active');
                });
                document.addEventListener('click', function(e) {
                    if (!popover.contains(e.target) && e.target !== infoBtn) {
                        popover.classList.remove('active');
                    }
                });
            }

            // Cerrar con clic fuera del modal o Escape
            $('#modalMotivo').on('click', function (e) {
                if (e.target === this) closeModalMotivo();
            });
            $(document).on('keydown', function (e) {
                if (e.key === 'Escape' && $('#modalMotivo').hasClass('active')) {
                    closeModalMotivo();
                }
            });
        });

        function clearFormErrors() {
            $('#err_nombre').text('').hide();
            $('#err_descripcion').text('').hide();
            $('#nombre').removeClass('is-invalid');
            $('#descripcion').removeClass('is-invalid');
        }

        function openCreateMotivoModal() {
            clearFormErrors();
            $('#formMotivo')[0].reset();
            $('#motivo_id').val('');
            $('#modalMotivoTitleText').text('Nuevo Motivo');
            $('#modalMotivo').addClass('active');
            setTimeout(() => $('#nombre').focus(), 100);
        }

        function closeModalMotivo() {
            $('#modalMotivo').removeClass('active');
            clearFormErrors();
        }

        function editMotivo(id) {
            clearFormErrors();
            AppAlert.loading('Cargando motivo...', 'Obteniendo los datos del registro');

            $.ajax({
                url: `/motivos/${id}`,
                method: 'GET',
                dataType: 'json',
                success: function(response) {
                    AppAlert.closeLoading();
                    if (response.success && response.data) {
                        const m = response.data;
                        $('#motivo_id').val(m.id);
                        $('#nombre').val(m.nombre);
                        $('#descripcion').val(m.descripcion || '');
                        $('#modalMotivoTitleText').text('Editar Motivo');
                        $('#modalMotivo').addClass('active');
                        setTimeout(() => $('#nombre').focus(), 100);
                    }
                },
                error: function(xhr) {
                    AppAlert.closeLoading();
                    AppAlert.error('No se pudo cargar la información del motivo.');
                }
            });
        }

        function saveMotivo() {
            clearFormErrors();
            const id = $('#motivo_id').val();
            const isEdit = Boolean(id);
            const url = isEdit ? `/motivos/${id}` : "{{ route('motivos.store') }}";
            const method = isEdit ? 'PUT' : 'POST';

            const payload = {
                _token: $('meta[name="csrf-token"]').attr('content'),
                nombre: $('#nombre').val(),
                descripcion: $('#descripcion').val()
            };

            const btnSave = $('#btnSaveMotivo');
            btnSave.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Guardando...');

            $.ajax({
                url: url,
                method: method,
                data: payload,
                dataType: 'json',
                success: function(res) {
                    btnSave.prop('disabled', false).html('<i class="fa-regular fa-floppy-disk"></i> Guardar');
                    if (res.success) {
                        closeModalMotivo();
                        AppAlert.success(res.message);
                        motivosTable.ajax.reload(null, false);
                    } else {
                        AppAlert.error(res.message || 'Error al procesar la solicitud.');
                    }
                },
                error: function(xhr) {
                    btnSave.prop('disabled', false).html('<i class="fa-regular fa-floppy-disk"></i> Guardar');
                    if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                        const errors = xhr.responseJSON.errors;
                        if (errors.nombre) {
                            $('#nombre').addClass('is-invalid');
                            $('#err_nombre').text(errors.nombre[0]).show();
                        }
                        if (errors.descripcion) {
                            $('#descripcion').addClass('is-invalid');
                            $('#err_descripcion').text(errors.descripcion[0]).show();
                        }
                    } else {
                        const msg = xhr.responseJSON?.message || 'Ocurrió un error inesperado al guardar el motivo.';
                        AppAlert.error(msg);
                    }
                }
            });
        }

        function deleteMotivo(id, name) {
            AppAlert.confirm(`¿Está seguro de eliminar el motivo "${name}"? Esta acción no se puede deshacer.`, 'Eliminar Motivo', 'Sí, eliminar', 'warning')
                .then((result) => {
                    if (result.isConfirmed) {
                        AppAlert.loading('Eliminando motivo...', 'Por favor espere');
                        $.ajax({
                            url: `/motivos/${id}`,
                            method: 'DELETE',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content')
                            },
                            dataType: 'json',
                            success: function(res) {
                                AppAlert.closeLoading();
                                if (res.success) {
                                    AppAlert.success(res.message);
                                    motivosTable.ajax.reload(null, false);
                                } else {
                                    AppAlert.error(res.message || 'No se pudo eliminar el motivo.');
                                }
                            },
                            error: function(xhr) {
                                AppAlert.closeLoading();
                                const msg = xhr.responseJSON?.message || 'Error al intentar eliminar el motivo.';
                                AppAlert.error(msg);
                            }
                        });
                    }
                });
        }
    </script>
@endpush
