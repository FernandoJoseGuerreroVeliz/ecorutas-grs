@extends('layouts.app')

@section('title', 'Tipos de Personal - EcoRutas')

@section('content')
    <style>
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .dataTables_length select,
        .dt-length select,
        select[name$="_length"] {
            padding: 0.35rem 2.25rem 0.35rem 0.85rem !important;
            min-width: 80px !important;
            height: 38px !important;
            border-radius: 8px !important;
            border: 1px solid #cbd5e1 !important;
            background-color: #ffffff !important;
            font-size: 0.88rem !important;
            font-weight: 600 !important;
            color: #1e293b !important;
        }
    </style>

    <div class="page-header-clean" style="margin-bottom: 1.25rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.35rem;">
            <span style="width: 7px; height: 7px; border-radius: 50%; background-color: #6B8F47; display: inline-block;"></span>
            <span style="font-weight: 700; color: #6B8F47; text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.5px;">MÓDULO PERSONAL / TIPOS</span>
        </div>
        <h1 style="font-size: 1.85rem; font-weight: 800; color: #2E3B23; margin: 0 0 0.25rem 0; line-height: 1.2;">Lista de Tipos de Personal</h1>
        <p style="color: #64748b; font-size: 0.92rem; margin: 0;">Gestión de cargos y roles del personal. Conductor y Ayudante son tipos predefinidos del sistema.</p>
    </div>

    <div class="vehiculos-toolbar-card" style="background: #ffffff; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; display: flex; justify-content: flex-end; align-items: center; flex-wrap: wrap; gap: 0.65rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <a href="{{ route('personal.index') }}" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #cbd5e1; padding: 0.55rem 1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; transition: all 0.15s ease;">
            <span>Volver a Personal</span>
        </a>
        <button type="button" id="btnOpenCreateTipo" style="background-color: #2E3B23; color: #ffffff; border: none; padding: 0.55rem 1.1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; box-shadow: 0 2px 4px rgba(46,59,35,0.15); transition: all 0.15s ease;">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
            <span>Nuevo Tipo</span>
        </button>
    </div>

    <div class="vehiculos-table-card" style="background: var(--card-bg, #ffffff); border-radius: 16px; padding: 1.25rem; border: 1px solid var(--border-color, #e2e8f0); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="table-responsive">
            <table id="tiposPersonalTable" class="display responsive nowrap w-100" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th>Creación</th>
                        <th>Actualización</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div id="modalTipoPersonal" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center;">
        <div class="custom-modal-content" style="background: #ffffff; width: 100%; max-width: 500px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden;">
            <div class="custom-modal-header" style="background: #2d3b23; color: #ffffff; padding: 1.25rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <h3 id="modalTitle" style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #ffffff;">Nuevo Tipo de Personal</h3>
                </div>
                <button type="button" onclick="closeModalTipo()" style="background: transparent; border: none; color: #ffffff; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <form id="formTipoPersonal" style="padding: 1.5rem;">
                @csrf
                <input type="hidden" id="tipo_id" name="tipo_id">
                
                <div style="margin-bottom: 1.25rem;">
                    <label for="nombre" style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" class="form-control" placeholder="Nombre del tipo de empleado (ej. Conductor)" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                    <span class="text-danger" id="err_nombre" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label for="descripcion" style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="3" class="form-control" placeholder="Agregue una descripción (opcional)" style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; resize: vertical;"></textarea>
                    <span class="text-danger" id="err_descripcion" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                    <button type="button" onclick="closeModalTipo()" style="background: #ef4444; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnSaveTipo" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let tiposTable;

    $(document).ready(function() {
        tiposTable = $('#tiposPersonalTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('personal.tipos.data') }}",
            columns: [
                { data: 'nombre', name: 'nombre' },
                { data: 'descripcion', name: 'descripcion' },
                { data: 'created_at', name: 'created_at' },
                { data: 'updated_at', name: 'updated_at' },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            language: {
                processing:     "Procesando...",
                search:         "Buscar:",
                lengthMenu:     "Mostrar _MENU_ registros",
                info:           "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
                infoEmpty:      "Mostrando 0 a 0 de 0 registros",
                infoFiltered:   "(filtrado de _MAX_ registros totales)",
                infoPostFix:    "",
                loadingRecords: "Cargando...",
                zeroRecords:    "No se encontraron resultados",
                emptyTable:     "No hay datos disponibles en la tabla",
                paginate: {
                    first:      "Primero",
                    previous:   "Anterior",
                    next:       "Siguiente",
                    last:       "Último"
                }
            }
        });

        $('#btnOpenCreateTipo').on('click', function() {
            $('#formTipoPersonal')[0].reset();
            $('#tipo_id').val('');
            $('#modalTitle').text('Nuevo Tipo de Personal');
            $('#nombre').prop('readonly', false);
            $('.text-danger').text('');
            $('#modalTipoPersonal').css('display', 'flex');
        });

        $('#formTipoPersonal').on('submit', function(e) {
            e.preventDefault();
            $('.text-danger').text('');

            const $btn = $('#btnSaveTipo');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).css('opacity', '0.7').html(`
                <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Guardando...</span>
            `);

            const id = $('#tipo_id').val();
            const url = id ? `{{ url('/personal/tipos') }}/${id}` : "{{ route('personal.tipos.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (res.success) {
                        closeModalTipo();
                        tiposTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errs = xhr.responseJSON.errors || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                        }
                        if (xhr.responseJSON.message && !Object.keys(errs).length) {
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar la solicitud.', 'error');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).css('opacity', '1').html(originalHtml);
                }
            });
        });
    });

    function closeModalTipo() {
        $('#modalTipoPersonal').css('display', 'none');
    }

    function editarTipo(tipo) {
        $('.text-danger').text('');
        $('#tipo_id').val(tipo.id);
        $('#nombre').val(tipo.nombre);
        $('#descripcion').val(tipo.descripcion || '');
        $('#modalTitle').text('Editar Tipo de Personal');

        if (tipo.es_protegido) {
            $('#nombre').prop('readonly', true);
        } else {
            $('#nombre').prop('readonly', false);
        }

        $('#modalTipoPersonal').css('display', 'flex');
    }

    function eliminarTipo(id, nombre) {
        Swal.fire({
            title: '¿Eliminar tipo de personal?',
            text: `¿Está seguro de eliminar "${nombre}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/personal/tipos') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                            tiposTable.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'No se pudo eliminar el elemento.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }
</script>
@endpush

