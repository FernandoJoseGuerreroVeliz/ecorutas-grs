@extends('layouts.app')

@section('title', 'Lista de Motivos - EcoRutas')

@push('styles')
    <style>
        .motivos-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .motivos-page-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--text-primary, #0f172a);
            margin: 0;
        }

        .btn-nuevo-motivo {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 0.55rem 1.1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .btn-nuevo-motivo:hover {
            background-color: #0369a1;
            transform: translateY(-1px);
        }

        .btn-action-edit {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: #f59e0b;
            color: #ffffff;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
            font-size: 0.85rem;
        }

        .btn-action-edit:hover {
            background-color: #d97706;
            transform: scale(1.05);
        }

        .btn-action-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 6px;
            background-color: #ef4444;
            color: #ffffff;
            border: none;
            cursor: pointer;
            transition: all 0.15s ease;
            font-size: 0.85rem;
        }

        .btn-action-delete:hover {
            background-color: #dc2626;
            transform: scale(1.05);
        }

        .modal-custom-header {
            background-color: #0284c7;
            color: #ffffff;
            padding: 1rem 1.25rem;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .modal-custom-title {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-weight: 700;
            font-size: 1.1rem;
            margin: 0;
            color: #ffffff;
        }

        .btn-close-custom {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 1.2rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.25rem;
            line-height: 1;
            opacity: 0.9;
        }

        .btn-close-custom:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        .btn-modal-cancel-red {
            background-color: #dc2626;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1.2rem;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: background 0.15s ease;
        }

        .btn-modal-cancel-red:hover {
            background-color: #b91c1c;
        }

        .btn-modal-save-blue {
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1.25rem;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: background 0.15s ease;
        }

        .btn-modal-save-blue:hover {
            background-color: #0369a1;
        }

        .motivo-nombre-badge {
            font-weight: 700;
            color: #1e293b;
            letter-spacing: 0.02em;
        }
        [data-theme="dark"] .motivo-nombre-badge {
            color: #f1f5f9;
        }
    </style>
@endpush

@section('content')
    <div class="motivos-page-header">
        <h1 class="motivos-page-title">Lista de Motivos</h1>
        <button type="button" class="btn-nuevo-motivo" id="btnOpenCreateMotivo">
            <i class="fa-solid fa-plus"></i>
            <span>Nuevo Motivo</span>
        </button>
    </div>

    <div class="app-card" style="padding: 1.25rem;">
        <div class="table-responsive">
            <table id="motivosTable" class="display responsive nowrap" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="min-width: 180px;">NOMBRE</th>
                        <th style="min-width: 250px;">DESCRIPCIÓN</th>
                        <th style="width: 140px; text-align: center;">FECHA CREACIÓN</th>
                        <th style="width: 140px; text-align: center;">FECHA ACTUALIZACIÓN</th>
                        <th style="width: 100px; text-align: center;">ACCIONES</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nuevo / Editar Motivo -->
    <div class="modal-overlay" id="modalMotivo" role="dialog" aria-modal="true" aria-labelledby="modalMotivoTitle">
        <div class="modal-dialog-large" style="max-width: 520px; border-radius: 12px; overflow: hidden;">
            <div class="modal-custom-header">
                <h2 class="modal-custom-title" id="modalMotivoTitle">
                    <i class="fa-solid fa-list-check"></i>
                    <span id="modalMotivoTitleText">Nuevo Motivo</span>
                </h2>
                <button type="button" class="btn-close-custom" onclick="closeModalMotivo()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formMotivo" novalidate style="display: flex; flex-direction: column; background: #ffffff;">
                @csrf
                <input type="hidden" id="motivo_id" name="motivo_id">

                <div style="padding: 1.5rem; display: flex; flex-direction: column; gap: 1.2rem;">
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

                <div style="padding: 1rem 1.5rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <button type="button" class="btn-modal-cancel-red" onclick="closeModalMotivo()">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-modal-save-blue" id="btnSaveMotivo">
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
                ajax: "{{ route('motivos.data') }}",
                order: [[2, 'desc']],
                columns: [
                    { data: 'nombre_formateado', name: 'nombre' },
                    { data: 'descripcion_formateada', name: 'descripcion' },
                    { data: 'fecha_creacion_formatted', name: 'created_at', className: 'text-center' },
                    { data: 'fecha_actualizacion_formatted', name: 'updated_at', className: 'text-center' },
                    { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
                ],
                language: {
                    url: "https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json"
                }
            });

            $('#btnOpenCreateMotivo').on('click', function() {
                openCreateMotivoModal();
            });

            $('#formMotivo').on('submit', function(e) {
                e.preventDefault();
                saveMotivo();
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
