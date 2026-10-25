@extends('layouts.app')

@section('title', 'Tipos de Personal - EcoRutas')

@push('styles')
    <style>
        /* ---------- Tarjetas de tipos de personal ---------- */
        .tipos-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.25rem;
        }
        @media (max-width: 1100px) {
            .tipos-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 680px) {
            .tipos-grid { grid-template-columns: 1fr; }
        }
        .tipo-card {
            background-color: #ffffff;
            border: 1px solid rgba(201, 199, 176, 0.55);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(46, 59, 35, 0.05);
            display: flex;
            flex-direction: column;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .tipo-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(46, 59, 35, 0.09);
            border-color: #c9c7b0;
        }
        .tipo-card-body {
            padding: 1.15rem 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
            flex: 1;
        }
        .tipo-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .tipo-card-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background-color: #F6D998;
            color: #6B8F47;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        .tipo-badge-predefinido {
            font-size: 0.7rem;
            font-weight: 700;
            background-color: #e0e7ff;
            color: #3730a3;
            padding: 0.2rem 0.6rem;
            border-radius: 9999px;
        }
        .tipo-card-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: #2E3B23;
            margin: 0;
        }
        .tipo-card-desc {
            font-size: 0.82rem;
            color: #7A7A5C;
            line-height: 1.45;
            margin: 0;
        }
        .tipo-card-meta {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            margin-top: auto;
            padding-top: 0.35rem;
            font-size: 0.78rem;
            font-weight: 600;
            color: #64748b;
        }
        .tipo-card-footer {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            padding: 0.7rem 1rem;
            border-top: 1px solid #d1fae5;
            background-color: rgba(236, 253, 245, 0.55);
        }
        .tipo-card-footer .btn-action-edit,
        .tipo-card-footer .btn-action-delete {
            flex: 0 0 auto;
            width: auto;
            box-sizing: border-box;
            padding: 0.4rem 0.8rem;
            font-size: 0.78rem;
            line-height: 1.2;
        }
        .tipo-card-footer i {
            font-size: 0.75rem;
        }
        .tipo-card-footer .btn-action-delete:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        .text-danger {
            color: #ef4444;
            font-size: 0.8rem;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Lista de Tipos de Personal</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="tiposInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="tiposInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="tiposInfoPopover">
                    Gestión de cargos y roles del personal. Conductor y Ayudante son tipos predefinidos del sistema.
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <a href="{{ route('personal.index') }}" class="btn-page-secondary">
                <i class="fa-solid fa-arrow-left"></i><span>Volver a Personal</span>
            </a>
            <button type="button" class="btn-page-primary" id="btnOpenCreateTipo">
                <i class="fa-solid fa-plus"></i><span>Tipo</span>
            </button>
        </div>
    </div>

    <!-- Barra de búsqueda y selector de vista -->
    <div class="vehiculos-toolbar-card">
        <div class="vehiculos-toolbar-flex">
            <div class="vehiculos-search-wrap">
                <span class="vehiculos-search-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="text"
                    id="searchTiposInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre o descripción..."
                    autocomplete="off"
                >
            </div>

            <div class="vehiculos-view-toggle" role="group" aria-label="Cambiar vista">
                <button type="button" class="view-toggle-btn active" id="btnViewCards" onclick="switchTiposView('cards')" title="Vista en cuadrícula" aria-label="Vista en cuadrícula">
                    <i class="fa-solid fa-grip"></i>
                </button>
                <button type="button" class="view-toggle-btn" id="btnViewTable" onclick="switchTiposView('table')" title="Vista en lista" aria-label="Vista en lista">
                    <i class="fa-solid fa-list-ul"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- Contador -->
    <div class="vehiculos-meta-info" id="tiposCounterText">
        {{ count($tipos) }} de {{ count($tipos) }} tipos
    </div>

    <!-- Vista en tarjetas -->
    <div class="tipos-grid" id="tiposCardsGrid">
        @forelse ($tipos as $tipo)
            @php
                $tipoJs = $tipo->only(['id', 'nombre', 'descripcion', 'es_protegido']);
            @endphp
            <div class="tipo-card" data-search="{{ mb_strtolower($tipo->nombre.' '.($tipo->descripcion ?? '')) }}">
                <div class="tipo-card-body">
                    <div class="tipo-card-top">
                        <div class="tipo-card-icon"><i class="fa-solid fa-id-badge"></i></div>
                        @if ($tipo->es_protegido)
                            <span class="tipo-badge-predefinido">Predefinido</span>
                        @endif
                    </div>
                    <h3 class="tipo-card-title">{{ $tipo->nombre }}</h3>
                    <p class="tipo-card-desc">{{ $tipo->descripcion ?? 'Sin descripción' }}</p>
                    <div class="tipo-card-meta">
                        <i class="fa-solid fa-users"></i>
                        <span>{{ $tipo->personals_count }} {{ $tipo->personals_count === 1 ? 'colaborador' : 'colaboradores' }}</span>
                    </div>
                </div>

                <div class="tipo-card-footer">
                    <button
                        type="button"
                        class="btn-action-edit btn-edit-tipo"
                        data-tipo='@json($tipoJs)'
                    >
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>Editar</span>
                    </button>
                    @if ($tipo->es_protegido)
                        <button type="button" class="btn-action-delete" disabled title="Tipo predefinido protegido contra eliminación">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Eliminar</span>
                        </button>
                    @else
                        <button
                            type="button"
                            class="btn-action-delete btn-delete-tipo"
                            data-id="{{ $tipo->id }}"
                            data-nombre="{{ $tipo->nombre }}"
                        >
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Eliminar</span>
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="vehiculos-empty-state">
                <h3 class="vehiculos-empty-title">No hay tipos de personal registrados.</h3>
                <p class="vehiculos-empty-desc">Use el botón "+ Tipo" para registrar el primero.</p>
            </div>
        @endforelse
    </div>

    <!-- Mensaje cuando la búsqueda no devuelve resultados -->
    <div class="vehiculos-empty-state" id="tiposSearchEmptyState" style="display: none; margin-top: 1rem;">
        <h3 class="vehiculos-empty-title">No se encontraron tipos de personal</h3>
        <p class="vehiculos-empty-desc">Intente con otro término de búsqueda.</p>
    </div>

    <!-- Vista en lista (Yajra DataTables) -->
    <div id="tiposTableView" class="app-card" style="display: none; padding: 1.25rem; margin-top: 1rem;">
        <div class="catalogos-table-wrap">
            <table class="catalogos-table" id="tiposPersonalTable" style="width: 100%;">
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

    <!-- Modal crear / editar -->
    <div class="modal-overlay" id="modalTipoPersonal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-dialog-large" style="max-width: 500px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-id-badge"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalTitle">Nuevo Tipo de Personal</h2>
                        <p class="modal-subtitle-text">Definición de cargo o rol del personal</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalTipo()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formTipoPersonal" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="tipo_id" name="tipo_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="form-group-custom">
                        <label for="nombre" class="form-label-custom">Nombre <span class="req">*</span></label>
                        <input type="text" id="nombre" name="nombre" class="form-control-custom" placeholder="Ej: Conductor" required autocomplete="off">
                        <span class="text-danger" id="err_nombre"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="descripcion" class="form-label-custom">Descripción</label>
                        <textarea id="descripcion" name="descripcion" rows="3" class="form-control-custom" placeholder="Agregue una descripción (opcional)"></textarea>
                        <span class="text-danger" id="err_descripcion"></span>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalTipo()">Cancelar</button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveTipo">
                        <i class="fa-solid fa-check"></i>
                        <span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    let tiposTable = null;
    let vistaActual = 'cards';

    const searchInput = document.getElementById('searchTiposInput');
    let tipoCards = Array.from(document.querySelectorAll('.tipo-card'));
    const counterText = document.getElementById('tiposCounterText');
    const searchEmptyState = document.getElementById('tiposSearchEmptyState');

    // ---------- Búsqueda (tarjetas y tabla) ----------
    function aplicarBusqueda() {
        const q = (searchInput ? searchInput.value : '').toLowerCase().trim();
        let visibles = 0;

        tipoCards.forEach(card => {
            const coincide = !q || (card.dataset.search || '').includes(q);
            card.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        if (counterText) counterText.textContent = `${visibles} de ${tipoCards.length} tipos`;
        if (searchEmptyState) {
            searchEmptyState.style.display = (vistaActual === 'cards' && visibles === 0 && tipoCards.length > 0) ? 'block' : 'none';
        }
        if (tiposTable) tiposTable.search(searchInput.value).draw();
    }

    if (searchInput) searchInput.addEventListener('input', aplicarBusqueda);

    // ---------- Vista en lista (DataTables) ----------
    function initTiposDataTable() {
        if (tiposTable) return;
        tiposTable = $('#tiposPersonalTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: "{{ route('personal.tipos.data') }}",
            dom: 'lrtip',
            columns: [
                { data: 'nombre', name: 'nombre' },
                { data: 'descripcion', name: 'descripcion' },
                { data: 'created_at', name: 'created_at' },
                { data: 'updated_at', name: 'updated_at' },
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
        if (searchInput && searchInput.value) {
            tiposTable.search(searchInput.value).draw();
        }
    }

    function switchTiposView(view) {
        vistaActual = view;
        const grid = document.getElementById('tiposCardsGrid');
        const tableView = document.getElementById('tiposTableView');

        document.getElementById('btnViewCards').classList.toggle('active', view === 'cards');
        document.getElementById('btnViewTable').classList.toggle('active', view === 'table');

        if (view === 'cards') {
            grid.style.display = 'grid';
            tableView.style.display = 'none';
            counterText.style.display = 'block';
        } else {
            grid.style.display = 'none';
            tableView.style.display = 'block';
            counterText.style.display = 'none';
            initTiposDataTable();
            setTimeout(() => tiposTable.columns.adjust(), 50);
        }

        aplicarBusqueda();
        try { sessionStorage.setItem('tiposView', view); } catch (e) {}
    }

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('tiposInfoBtn');
        const pop = document.getElementById('tiposInfoPopover');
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

    // ---------- Modal crear / editar ----------
    function openModalTipo() {
        document.getElementById('modalTipoPersonal').classList.add('active');
    }

    function closeModalTipo() {
        document.getElementById('modalTipoPersonal').classList.remove('active');
    }

    function editarTipo(tipo) {
        $('.text-danger').text('');
        $('#tipo_id').val(tipo.id);
        $('#nombre').val(tipo.nombre);
        $('#descripcion').val(tipo.descripcion || '');
        $('#modalTitle').text('Editar Tipo de Personal');
        // Los tipos predefinidos no permiten cambiar el nombre
        $('#nombre').prop('readonly', Boolean(tipo.es_protegido));
        openModalTipo();
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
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
            if (!result.isConfirmed) return;

            $.ajax({
                url: `{{ url('/personal/tipos') }}/${id}`,
                type: 'POST',
                data: { _method: 'DELETE' },
                dataType: 'json',
                headers: { 
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                        
                        // Eliminar asíncronamente de la cuadrícula de tarjetas
                        const $card = $(`.btn-delete-tipo[data-id="${id}"]`).closest('.tipo-card');
                        $card.fadeOut(300, function() {
                            $(this).remove();
                            tipoCards = Array.from(document.querySelectorAll('.tipo-card'));
                            aplicarBusqueda();
                        });

                        // Recargar tabla de DataTables si está activa
                        if (tiposTable) {
                            tiposTable.ajax.reload(null, false);
                        }
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'No se pudo eliminar el elemento.';
                    Swal.fire('Error', msg, 'error');
                }
            });
        });
    }

    $(document).ready(function () {
        $(document).on('click', '.btn-edit-tipo', function () {
            const tipoData = $(this).data('tipo');
            editarTipo(tipoData);
        });

        $(document).on('click', '.btn-delete-tipo', function () {
            const id = $(this).data('id');
            const nombre = $(this).data('nombre');
            eliminarTipo(id, nombre);
        });

        $('#btnOpenCreateTipo').on('click', function () {
            $('#formTipoPersonal')[0].reset();
            $('#tipo_id').val('');
            $('#modalTitle').text('Nuevo Tipo de Personal');
            $('#nombre').prop('readonly', false);
            $('.text-danger').text('');
            openModalTipo();
        });

        // Cerrar con clic en el fondo o con Escape
        $('#modalTipoPersonal').on('click', function (e) {
            if (e.target === this) closeModalTipo();
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') closeModalTipo();
        });

        $('#formTipoPersonal').on('submit', function (e) {
            e.preventDefault();
            $('.text-danger').text('');

            const $btn = $('#btnSaveTipo');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            const id = $('#tipo_id').val();
            const url = id ? `{{ url('/personal/tipos') }}/${id}` : "{{ route('personal.tipos.store') }}";
            let data = $(this).serialize();
            if (id) {
                data += '&_method=PUT';
            }

            $.ajax({
                url: url,
                type: 'POST',
                data: data,
                dataType: 'json',
                headers: { 
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'Accept': 'application/json'
                },
                success: function (res) {
                    if (res.success) {
                        closeModalTipo();
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });

                        const tipo = res.data;
                        const tipoJs = {
                            id: tipo.id,
                            nombre: tipo.nombre,
                            descripcion: tipo.descripcion || '',
                            es_protegido: Boolean(tipo.es_protegido)
                        };
                        const searchData = (tipo.nombre + ' ' + (tipo.descripcion || '')).toLowerCase();

                        if (id) {
                            // MODO EDICIÓN ASÍNCRONA: actualizar la tarjeta existente en el DOM
                            const $card = $(`.btn-edit-tipo`).filter(function() {
                                const data = $(this).data('tipo');
                                return data && (data.id == tipo.id);
                            }).closest('.tipo-card');

                            if ($card.length) {
                                $card.attr('data-search', searchData);
                                $card.find('.tipo-card-title').text(tipo.nombre);
                                $card.find('.tipo-card-desc').text(tipo.descripcion || 'Sin descripción');
                                $card.find('.btn-edit-tipo').data('tipo', tipoJs);
                                $card.find('.btn-delete-tipo').attr('data-nombre', tipo.nombre);
                            }
                        } else {
                            // MODO CREACIÓN ASÍNCRONA: insertar la nueva tarjeta en el DOM sin recargar
                            const newCardHtml = `
                                <div class="tipo-card" data-search="${searchData}">
                                    <div class="tipo-card-body">
                                        <div class="tipo-card-top">
                                            <div class="tipo-card-icon"><i class="fa-solid fa-id-badge"></i></div>
                                        </div>
                                        <h3 class="tipo-card-title">${escapeHtml(tipo.nombre)}</h3>
                                        <p class="tipo-card-desc">${escapeHtml(tipo.descripcion || 'Sin descripción')}</p>
                                        <div class="tipo-card-meta">
                                            <i class="fa-solid fa-users"></i>
                                            <span>0 colaboradores</span>
                                        </div>
                                    </div>
                                    <div class="tipo-card-footer">
                                        <button type="button" class="btn-action-edit btn-edit-tipo" data-tipo='${JSON.stringify(tipoJs)}'>
                                            <i class="fa-solid fa-pen-to-square"></i>
                                            <span>Editar</span>
                                        </button>
                                        <button type="button" class="btn-action-delete btn-delete-tipo" data-id="${tipo.id}" data-nombre="${escapeHtml(tipo.nombre)}">
                                            <i class="fa-solid fa-trash-can"></i>
                                            <span>Eliminar</span>
                                        </button>
                                    </div>
                                </div>
                            `;
                            $('#tiposCardsGrid .vehiculos-empty-state').remove();
                            $('#tiposCardsGrid').prepend(newCardHtml);
                        }

                        // Actualizar la lista de tarjetas para la búsqueda
                        tipoCards = Array.from(document.querySelectorAll('.tipo-card'));
                        aplicarBusqueda();

                        // Recargar tabla de DataTables si está activa
                        if (tiposTable) {
                            tiposTable.ajax.reload(null, false);
                        }
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        const response = xhr.responseJSON || {};
                        const errs = response.errors || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                        }
                        if (response.message && !Object.keys(errs).length) {
                            Swal.fire('Atención', response.message, 'warning');
                        }
                    } else if (xhr.status === 419) {
                        Swal.fire('Sesión expirada', 'La sesión ha expirado. Por favor, recargue la página.', 'warning');
                    } else {
                        const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Ocurrió un error al procesar la solicitud.';
                        Swal.fire('Error', msg, 'error');
                    }
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });

        // Recordar la vista elegida después de recargar la página
        let vistaGuardada = null;
        try { vistaGuardada = sessionStorage.getItem('tiposView'); } catch (e) {}
        if (vistaGuardada === 'table') switchTiposView('table');
    });
</script>
@endpush