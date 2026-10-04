@extends('layouts.app')

@section('title', 'Lista de Contratos - EcoRutas')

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
            <span style="font-weight: 700; color: #6B8F47; text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.5px;">MÓDULO PERSONAL / CONTRATOS</span>
        </div>
        <h1 style="font-size: 1.85rem; font-weight: 800; color: #2E3B23; margin: 0 0 0.25rem 0; line-height: 1.2;">Lista de Contratos</h1>
        <p style="color: #64748b; font-size: 0.92rem; margin: 0;">Registro de modalidad laboral del personal (Permanente, Nombrado, Temporal). Determinante para asignaciones operativas.</p>
    </div>

    <div class="vehiculos-toolbar-card" style="background: #ffffff; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Tipo Contrato:</label>
                <select id="filterTipoContrato" class="form-control" style="padding: 0.45rem 2.25rem 0.45rem 0.85rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem; min-width: 175px; background-color: #ffffff; color: #1e293b;">
                    <option value="Todos">Todos los tipos</option>
                    <option value="Permanente">Permanente</option>
                    <option value="Nombrado">Nombrado</option>
                    <option value="Temporal">Temporal</option>
                </select>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Estado:</label>
                <select id="filterActivoContrato" class="form-control" style="padding: 0.45rem 2.25rem 0.45rem 0.85rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem; min-width: 140px; background-color: #ffffff; color: #1e293b;">
                    <option value="Todos">Todos</option>
                    <option value="Activo">Activos</option>
                    <option value="Inactivo">Inactivos</option>
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap; margin-left: auto;">
            <a href="{{ route('personal.index') }}" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #cbd5e1; padding: 0.55rem 1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; transition: all 0.15s ease;">
                <span>Volver a Personal</span>
            </a>
            <button type="button" id="btnOpenCreateContrato" style="background-color: #2E3B23; color: #ffffff; border: none; padding: 0.55rem 1.1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; box-shadow: 0 2px 4px rgba(46,59,35,0.15); transition: all 0.15s ease;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Contrato</span>
            </button>
        </div>
    </div>

    <div class="vehiculos-table-card" style="background: var(--card-bg, #ffffff); border-radius: 16px; padding: 1.25rem; border: 1px solid var(--border-color, #e2e8f0); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="table-responsive">
            <table id="contratosTable" class="display responsive nowrap w-100" style="width: 100%;">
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

    <div id="modalContrato" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
        <div class="custom-modal-content" style="background: #ffffff; width: 100%; max-width: 620px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; margin: auto;">
            <div class="custom-modal-header" style="background: #2d3b23; color: #ffffff; padding: 1.1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <h3 id="modalContratoTitle" style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #ffffff;">Nuevo Contrato</h3>
                </div>
                <button type="button" onclick="closeModalContrato()" style="background: transparent; border: none; color: #ffffff; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="formContrato" style="padding: 1.5rem;">
                @csrf
                <input type="hidden" id="contrato_id" name="contrato_id">

                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Personal *</label>
                    <select id="personal_id" name="personal_id" class="form-control select2" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                        <option value="">Seleccione al colaborador</option>
                        @foreach($personales as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }} ({{ $p->tipoPersonal ? $p->tipoPersonal->nombre : 'N/A' }})</option>
                        @endforeach
                    </select>
                    <span style="font-size: 0.72rem; color: #64748b;">Escriba o busque al colaborador por DNI o nombres</span>
                    <span class="text-danger" id="err_personal_id" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Tipo de Contrato *</label>
                    <select id="tipo_contrato" name="tipo_contrato" class="form-control" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                        <option value="Permanente">Permanente</option>
                        <option value="Nombrado">Nombrado</option>
                        <option value="Temporal">Temporal (Eventual)</option>
                    </select>
                    <span class="text-danger" id="err_tipo_contrato" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.2rem;">
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Fecha de Inicio *</label>
                        <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                        <span class="text-danger" id="err_fecha_inicio" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Fecha de Finalización</label>
                        <input type="date" id="fecha_fin" name="fecha_fin" class="form-control" disabled style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem; background: #f1f5f9;">
                        <span class="text-danger" id="err_fecha_fin" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Salario *</label>
                        <div style="position: relative;">
                            <span style="position: absolute; left: 10px; top: 10px; font-weight: 600; color: #64748b; font-size: 0.9rem;">S/</span>
                            <input type="number" step="0.01" min="0" id="salario" name="salario" class="form-control" placeholder="0.00" required style="width: 100%; padding: 0.65rem 0.85rem 0.65rem 2.2rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                        </div>
                        <span class="text-danger" id="err_salario" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">¿Contrato Activo? *</label>
                        <select id="activo" name="activo" class="form-control" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                    <button type="button" onclick="closeModalContrato()" style="background: #ef4444; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnSaveContrato" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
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
    let contratosTable;

    function initSelect2Contrato() {
        if ($.fn.select2) {
            $('#personal_id').select2({
                dropdownParent: $('#modalContrato'),
                placeholder: 'Seleccione o busque al colaborador por DNI o nombres',
                allowClear: true,
                width: '100%'
            });
        }
    }

    function closeModalContrato() {
        $('#modalContrato').css('display', 'none');
    }

    function editarContrato(contrato) {
        $('.text-danger').text('');
        $('#contrato_id').val(contrato.id);
        $('#personal_id').val(contrato.personal_id).trigger('change');
        $('#tipo_contrato').val(contrato.tipo_contrato).trigger('change');
        
        if (contrato.fecha_inicio) {
            $('#fecha_inicio').val(contrato.fecha_inicio.split('T')[0]);
        }
        if (contrato.fecha_fin && contrato.tipo_contrato === 'Temporal') {
            $('#fecha_fin').val(contrato.fecha_fin.split('T')[0]);
        }

        $('#salario').val(contrato.salario);
        $('#activo').val(contrato.activo ? "1" : "0");
        $('#modalContratoTitle').text('Editar Contrato');
        $('#modalContrato').css('display', 'flex');
        initSelect2Contrato();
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
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/personal/contratos') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                            contratosTable.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'No se pudo eliminar el contrato.', 'error');
                    }
                });
            }
        });
    }

    $(document).ready(function() {
        contratosTable = $('#contratosTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('personal.contratos.data') }}",
                data: function(d) {
                    d.tipo_contrato = $('#filterTipoContrato').val();
                    d.activo = $('#filterActivoContrato').val();
                }
            },
            columns: [
                { data: 'personal.dni', name: 'personal.dni' },
                { data: 'empleado_nombre', name: 'personal.nombres' },
                { data: 'tipo_contrato', name: 'tipo_contrato' },
                { data: 'fecha_inicio', name: 'fecha_inicio' },
                { data: 'fecha_fin', name: 'fecha_fin' },
                { data: 'salario', name: 'salario' },
                { data: 'posicion', name: 'posicion', orderable: false, searchable: false },
                { data: 'activo_badge', name: 'activo' },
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

        $('#filterTipoContrato, #filterActivoContrato').on('change', function() {
            contratosTable.ajax.reload();
        });

        $('#tipo_contrato').on('change', function() {
            const val = $(this).val();
            if (val === 'Temporal') {
                $('#fecha_fin').prop('disabled', false).prop('required', true).css('background', '#ffffff');
                $('#fechaFinHelp').text('Obligatorio para contratos temporales');
            } else {
                $('#fecha_fin').prop('disabled', true).prop('required', false).val('').css('background', '#f1f5f9');
                $('#fechaFinHelp').text('Dejar en blanco si es contrato Permanente o Nombrado');
            }
        });

        $('#btnOpenCreateContrato').on('click', function() {
            $('#formContrato')[0].reset();
            $('#contrato_id').val('');
            $('#personal_id').val('').trigger('change');
            $('#tipo_contrato').trigger('change');
            $('#modalContratoTitle').text('Nuevo Contrato');
            $('.text-danger').text('');
            $('#modalContrato').css('display', 'flex');
            initSelect2Contrato();
        });

        $('#formContrato').on('submit', function(e) {
            e.preventDefault();
            $('.text-danger').text('');

            const $btn = $('#btnSaveContrato');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).css('opacity', '0.7').html(`
                <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Guardando...</span>
            `);

            const id = $('#contrato_id').val();
            const url = id ? `{{ url('/personal/contratos') }}/${id}` : "{{ route('personal.contratos.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (res.success) {
                        closeModalContrato();
                        contratosTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errs = xhr.responseJSON.errors || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                        }
                        if (xhr.responseJSON.message) {
                            Swal.fire('Validación de Contrato', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar el contrato.', 'error');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).css('opacity', '1').html(originalHtml);
                }
            });
        });
    });
</script>
@endpush