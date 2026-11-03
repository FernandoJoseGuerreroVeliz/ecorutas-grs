@extends('layouts.app')

@section('title', 'Lista de Usuarios')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/vehiculos/vehiculos.css') }}">
    <link rel="stylesheet" href="{{ asset('css/vehiculos/catalogos.css') }}">
    <style>
        .usuarios-form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.95rem 1.15rem;
        }
        @media (max-width: 640px) {
            .usuarios-form-grid {
                grid-template-columns: 1fr;
            }
        }
        .usuarios-full-col {
            grid-column: 1 / -1;
        }
        .tipo-usuario-select-row {
            display: flex;
            align-items: stretch;
            gap: 0.45rem;
        }
        .tipo-usuario-select-row select {
            flex: 1;
        }
        .btn-mini-crud-tipo {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            min-width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #6B8F47;
            color: #ffffff;
            border: none;
            cursor: pointer;
            transition: all 0.18s ease;
            box-shadow: 0 2px 5px rgba(107, 143, 71, 0.25);
        }
        .btn-mini-crud-tipo:hover {
            background: #587838;
            transform: translateY(-1px);
        }
        .foto-upload-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            padding: 1.1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            min-height: 110px;
        }
        .foto-upload-dropzone:hover {
            border-color: #6B8F47;
            background: #f2f7ed;
        }
        .foto-upload-preview {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #6B8F47;
            display: none;
        }
        .mini-tipos-list {
            max-height: 230px;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            divide-y: 1px solid #f1f5f9;
        }
        .mini-tipo-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 0.85rem;
            border-bottom: 1px solid #f1f5f9;
            background: #ffffff;
            gap: 0.5rem;
        }
        .mini-tipo-item:last-child {
            border-bottom: none;
        }
        .btn-action-permisos:hover {
            background: #1d4ed8 !important;
            transform: translateY(-1px);
        }
        .swal2-container {
            z-index: 30000 !important;
        }
        #usuariosTable {
            table-layout: fixed !important;
            width: 100% !important;
        }
        #usuariosTable th,
        #usuariosTable td {
            padding: 0.65rem 0.5rem !important;
            white-space: nowrap;
            vertical-align: middle;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .usr-cell-truncate {
            display: block;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .usr-cell-email {
            display: block;
            max-width: 145px;
            margin: 0 auto;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #2563eb;
            font-weight: 500;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Lista de Usuarios</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="usuariosInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="usuariosInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="usuariosInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;">Administración de cuentas de acceso al sistema EcoRutas, asignación de tipos de usuario y configuración granular de permisos por módulo.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Permisos:</strong> Usa el botón azul de llave (<i class="fa-solid fa-key"></i>) en cada fila para personalizar qué módulos y acciones puede ver o ejecutar cada usuario.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            @php
                $primerTipo = $tiposUsuario->firstWhere('nombre', 'AYUDANTE') ?? $tiposUsuario->first();
            @endphp
            @if ($primerTipo)
                <a href="{{ route('usuarios.tipos.permisos', $primerTipo->id) }}" class="btn-page-accent btn-action-permisos" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.45rem;">
                    <i class="fa-solid fa-user-shield"></i><span>Permisos por Tipo</span>
                </a>
            @endif
            <button type="button" class="btn-page-primary" id="btnOpenCreateUsuario">
                <i class="fa-solid fa-plus"></i><span>Nuevo Usuario</span>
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
                    id="searchUsuariosInput"
                    class="vehiculos-search-input"
                    placeholder="Buscar por nombre, apellidos, DNI o correo..."
                    autocomplete="off"
                >
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterTipoUsuario">Tipo:</label>
                    <select id="filterTipoUsuario" class="toolbar-select" style="min-width: 155px;">
                        <option value="Todos">Todos</option>
                        @foreach ($tiposUsuario as $t)
                            <option value="{{ $t->nombre }}">{{ $t->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterEstadoUsuario">Estado:</label>
                    <select id="filterEstadoUsuario" class="toolbar-select" style="min-width: 135px;">
                        <option value="Todos">Todos</option>
                        <option value="Activo">Activo</option>
                        <option value="Inactivo">Inactivo</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de Usuarios -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="usuariosTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="text-align: center; width: 6%;">Foto</th>
                        <th style="text-align: center; width: 11%;">Nombre</th>
                        <th style="text-align: center; width: 11%;">Apellidos</th>
                        <th style="text-align: center; width: 9%;">DNI</th>
                        <th style="text-align: center; width: 13%;">Email</th>
                        <th style="text-align: center; width: 9%;">Teléfono</th>
                        <th style="text-align: center; width: 12%;">Tipo usuario</th>
                        <th style="text-align: center; width: 8%;">Estado</th>
                        <th style="text-align: center; width: 10%;">Actualización</th>
                        <th style="text-align: center; width: 11%;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal: Nuevo / Editar Usuario -->
    <div class="modal-overlay" id="modalUsuario" role="dialog" aria-modal="true" aria-labelledby="modalUsuarioTitle">
        <div class="modal-dialog-large" style="max-width: 680px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-user-plus" id="modalUsuarioIcon"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalUsuarioTitle">Nuevo Usuario</h2>
                        <p class="modal-subtitle-text" id="modalUsuarioSubtitle">Completa los datos para registrar una cuenta de usuario</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalUsuario()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formUsuario" enctype="multipart/form-data" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <input type="hidden" id="usuario_id" name="usuario_id">

                <div class="modal-body-scroll">
                    <div class="usuarios-form-grid">
                        <!-- Nombre y Apellidos -->
                        <div class="form-group-custom">
                            <label for="usr_name" class="form-label-custom">Nombre <span class="req">*</span></label>
                            <input type="text" id="usr_name" name="name" class="form-control-custom" placeholder="Nombres del usuario" required>
                            <span class="form-error-text" id="err_name"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="usr_apellidos" class="form-label-custom">Apellidos <span class="req">*</span></label>
                            <input type="text" id="usr_apellidos" name="apellidos" class="form-control-custom" placeholder="Apellidos del usuario" required>
                            <span class="form-error-text" id="err_apellidos"></span>
                        </div>

                        <!-- DNI y Fecha de Nacimiento -->
                        <div class="form-group-custom">
                            <label for="usr_dni" class="form-label-custom">DNI <span class="req">*</span></label>
                            <input type="text" id="usr_dni" name="dni" maxlength="8" inputmode="numeric" class="form-control-custom" placeholder="8 dígitos numéricos" required>
                            <span class="form-error-text" id="err_dni"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="usr_fecha_nacimiento" class="form-label-custom">Fecha de Nacimiento <span class="req">*</span></label>
                            <input type="date" id="usr_fecha_nacimiento" name="fecha_nacimiento" max="{{ now()->subYears(18)->format('Y-m-d') }}" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha_nacimiento"></span>
                        </div>

                        <!-- Email y Teléfono -->
                        <div class="form-group-custom">
                            <label for="usr_email" class="form-label-custom">Email <span class="req">*</span></label>
                            <input type="email" id="usr_email" name="email" class="form-control-custom" placeholder="correo@ejemplo.com" required autocomplete="off">
                            <span class="form-error-text" id="err_email"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="usr_telefono" class="form-label-custom">Teléfono</label>
                            <input type="text" id="usr_telefono" name="telefono" maxlength="20" class="form-control-custom" placeholder="Ej. 987654321">
                            <span class="form-error-text" id="err_telefono"></span>
                        </div>

                        <!-- Licencia y Tipo de Usuario (+ Mini CRUD) -->
                        <div class="form-group-custom">
                            <label for="usr_licencia" class="form-label-custom">Licencia</label>
                            <input type="text" id="usr_licencia" name="licencia" maxlength="20" class="form-control-custom" placeholder="Opcional (Ej. Q12345678)">
                            <span class="form-error-text" id="err_licencia"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="usr_tipo_usuario_id" class="form-label-custom">Tipo de Usuario <span class="req">*</span></label>
                            <div class="tipo-usuario-select-row">
                                <select id="usr_tipo_usuario_id" name="tipo_usuario_id" class="form-control-custom" required>
                                    <option value="">Seleccionar tipo</option>
                                    @foreach ($tiposUsuario as $t)
                                        <option value="{{ $t->id }}" data-nombre="{{ $t->nombre }}">{{ $t->nombre }}</option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn-mini-crud-tipo" id="btnOpenMiniCrudTipo" title="Agregar o gestionar Tipos de Usuario">
                                    <i class="fa-solid fa-plus"></i>
                                </button>
                            </div>
                            <span class="form-error-text" id="err_tipo_usuario_id"></span>
                        </div>

                        <!-- Dirección -->
                        <div class="form-group-custom usuarios-full-col">
                            <label for="usr_direccion" class="form-label-custom">Dirección <span class="req">*</span></label>
                            <textarea id="usr_direccion" name="direccion" rows="2" class="form-control-custom" placeholder="Dirección domiciliaria completa..." style="height: auto; min-height: 62px; resize: vertical;" required></textarea>
                            <span class="form-error-text" id="err_direccion"></span>
                        </div>

                        <!-- Contraseña y Estado -->
                        <div class="form-group-custom">
                            <label for="usr_password" class="form-label-custom">Contraseña <span class="req" id="reqPasswordMark">*</span></label>
                            <input type="password" id="usr_password" name="password" class="form-control-custom" placeholder="Mínimo 6 caracteres" autocomplete="new-password">
                            <small id="hintPasswordEdit" style="display: none; font-size: 0.74rem; color: #64748b; margin-top: 2px;">Dejar en blanco para mantener la contraseña actual.</small>
                            <span class="form-error-text" id="err_password"></span>
                        </div>

                        <div class="form-group-custom">
                            <label for="usr_estado" class="form-label-custom">Estado <span class="req">*</span></label>
                            <select id="usr_estado" name="estado" class="form-control-custom" required>
                                <option value="Activo">Activo</option>
                                <option value="Inactivo">Inactivo</option>
                            </select>
                            <span class="form-error-text" id="err_estado"></span>
                        </div>

                        <!-- Foto de Perfil -->
                        <div class="form-group-custom usuarios-full-col">
                            <label class="form-label-custom">Foto de Perfil</label>
                            <label for="usr_foto" class="foto-upload-dropzone" id="fotoDropzone">
                                <img id="usrFotoPreview" class="foto-upload-preview" alt="Vista previa">
                                <div id="usrFotoPlaceholder" style="display: flex; flex-direction: column; align-items: center; gap: 0.3rem;">
                                    <i class="fa-solid fa-cloud-arrow-up" style="font-size: 1.75rem; color: #64748b;"></i>
                                    <span style="font-size: 0.83rem; font-weight: 600; color: #475569;">Haz clic para seleccionar una imagen</span>
                                    <span style="font-size: 0.74rem; color: #94a3b8;">PNG, JPG o WEBP (Máx. 2MB)</span>
                                </div>
                                <span id="usrFotoFilename" style="font-size: 0.78rem; color: #166534; font-weight: 600; display: none;"></span>
                            </label>
                            <input type="file" id="usr_foto" name="foto" accept="image/png,image/jpeg,image/jpg,image/webp" style="display: none;">
                            <span class="form-error-text" id="err_foto"></span>
                        </div>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalUsuario()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.35rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSubmitUsuario">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span id="btnSubmitUsuarioText">Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Mini-Modal CRUD: Tipos de Usuario -->
    <div class="modal-overlay" id="modalMiniTipoUsuario" role="dialog" aria-modal="true" style="z-index: 2200;">
        <div class="modal-dialog-large" style="max-width: 480px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-user-tag"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="miniTipoModalTitle">Tipos de Usuario</h2>
                        <p class="modal-subtitle-text">Agrega o edita roles y tipos de usuario</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalMiniTipo()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                <form id="formMiniTipoUsuario" style="display: flex; flex-direction: column; gap: 0.75rem; background: #f8fafc; padding: 0.9rem; border-radius: 10px; border: 1px solid #e2e8f0;">
                    <input type="hidden" id="mini_tipo_id">
                    <div class="form-group-custom">
                        <label for="mini_tipo_nombre" class="form-label-custom" id="lblMiniTipoAccion">Nuevo Tipo de Usuario <span class="req">*</span></label>
                        <div style="display: flex; gap: 0.45rem;">
                            <input type="text" id="mini_tipo_nombre" class="form-control-custom" placeholder="Ej. COORDINADOR, AUDITOR..." required style="flex: 1; text-transform: uppercase;">
                            <button type="submit" class="btn-modal-submit" id="btnSaveMiniTipo" style="padding: 0 1rem; white-space: nowrap;">
                                <i class="fa-solid fa-check"></i> <span id="btnSaveMiniTipoText">Agregar</span>
                            </button>
                            <button type="button" class="btn-modal-cancel" id="btnCancelEditMiniTipo" style="display: none; padding: 0 0.75rem;" onclick="resetMiniTipoForm()">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>
                    </div>
                </form>

                <div>
                    <div style="font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 0.45rem; text-transform: uppercase;">Tipos Registrados</div>
                    <div class="mini-tipos-list" id="miniTiposListContainer">
                        @foreach ($tiposUsuario as $t)
                            @php
                                $esAdminPrincipal = mb_strtoupper(trim($t->nombre)) === 'ADMINISTRADOR';
                            @endphp
                            <div class="mini-tipo-item" id="miniTipoRow_{{ $t->id }}" data-id="{{ $t->id }}" data-nombre="{{ $t->nombre }}">
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 700; font-size: 0.85rem; color: #1e293b;" class="mini-tipo-name">{{ $t->nombre }}</span>
                                    @if ($esAdminPrincipal)
                                        <span style="font-size: 0.68rem; background: #dcfce7; color: #166534; padding: 1px 6px; border-radius: 999px; font-weight: 600;">Sistema</span>
                                    @endif
                                </div>
                                <div style="display: flex; gap: 0.3rem;">
                                    <a href="{{ route('usuarios.tipos.permisos', $t->id) }}" class="btn-action-permisos" title="Configurar permisos para todos los {{ $t->nombre }}" style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; background: #2563eb; color: #ffffff; text-decoration: none;">
                                        <i class="fa-solid fa-key" style="font-size: 0.72rem;"></i>
                                    </a>
                                    @if (!$esAdminPrincipal)
                                        <button type="button" class="btn-action-edit" title="Editar" onclick="prepararEdicionMiniTipo({{ $t->id }}, '{{ addslashes($t->nombre) }}')" style="width: 28px; height: 28px;">
                                            <i class="fa-solid fa-pen" style="font-size: 0.75rem;"></i>
                                        </button>
                                        <button type="button" class="btn-action-delete" title="Eliminar" onclick="eliminarMiniTipo({{ $t->id }}, '{{ addslashes($t->nombre) }}')" style="width: 28px; height: 28px;">
                                            <i class="fa-solid fa-trash" style="font-size: 0.75rem;"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" onclick="closeModalMiniTipo()">Cerrar</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let tablaUsuarios = null;

        document.addEventListener('DOMContentLoaded', function () {
            const infoBtn = document.getElementById('usuariosInfoBtn');
            const infoPopover = document.getElementById('usuariosInfoPopover');
            if (infoBtn && infoPopover) {
                infoBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    const isOpen = infoPopover.classList.toggle('active');
                    infoBtn.setAttribute('aria-expanded', isOpen);
                });
                document.addEventListener('click', function (e) {
                    if (!infoPopover.contains(e.target) && !infoBtn.contains(e.target)) {
                        infoPopover.classList.remove('active');
                        infoBtn.setAttribute('aria-expanded', 'false');
                    }
                });
            }

            tablaUsuarios = $('#usuariosTable').DataTable({
                processing: true,
                serverSide: true,
                responsive: false,
                autoWidth: false,
                dom: 'lrtip',
                ajax: {
                    url: '{{ route("usuarios.data") }}',
                    data: function (d) {
                        d.tipo_usuario = document.getElementById('filterTipoUsuario').value;
                        d.estado = document.getElementById('filterEstadoUsuario').value;
                    }
                },
                order: [[8, 'desc']],
                columns: [
                    { data: 'foto_html', name: 'foto_html', orderable: false, searchable: false, className: 'dt-center', width: '6%' },
                    { data: 'name', name: 'name', className: 'dt-center', width: '11%' },
                    { data: 'apellidos', name: 'apellidos', className: 'dt-center', width: '11%' },
                    { data: 'dni', name: 'dni', className: 'dt-center', width: '9%' },
                    { data: 'email', name: 'email', className: 'dt-center', width: '13%' },
                    { data: 'telefono', name: 'telefono', className: 'dt-center', width: '9%' },
                    { data: 'tipo_badge', name: 'tipo_usuario', className: 'dt-center', width: '12%' },
                    { data: 'estado_badge', name: 'estado', className: 'dt-center', width: '8%' },
                    { data: 'updated_at_fmt', name: 'updated_at', className: 'dt-center', width: '10%' },
                    { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'dt-center', width: '11%' }
                ],
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json'
                }
            });

            let searchTimeout = null;
            document.getElementById('searchUsuariosInput').addEventListener('input', function () {
                clearTimeout(searchTimeout);
                const val = this.value;
                searchTimeout = setTimeout(() => {
                    tablaUsuarios.search(val).draw();
                }, 260);
            });

            document.getElementById('filterTipoUsuario').addEventListener('change', function () {
                tablaUsuarios.ajax.reload(null, false);
            });

            document.getElementById('filterEstadoUsuario').addEventListener('change', function () {
                tablaUsuarios.ajax.reload(null, false);
            });

            // Restringir DNI a solo números
            document.getElementById('usr_dni').addEventListener('input', function () {
                this.value = this.value.replace(/\D/g, '').slice(0, 8);
            });

            // Previsualización de foto de perfil
            document.getElementById('usr_foto').addEventListener('change', function () {
                const file = this.files && this.files[0];
                const preview = document.getElementById('usrFotoPreview');
                const placeholder = document.getElementById('usrFotoPlaceholder');
                const filename = document.getElementById('usrFotoFilename');

                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                        placeholder.style.display = 'none';
                        filename.textContent = file.name;
                        filename.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });

            // Botón + Nuevo Usuario
            document.getElementById('btnOpenCreateUsuario').addEventListener('click', function () {
                limpiarErroresUsuario();
                document.getElementById('formUsuario').reset();
                document.getElementById('usuario_id').value = '';
                document.getElementById('modalUsuarioTitle').textContent = 'Nuevo Usuario';
                document.getElementById('modalUsuarioSubtitle').textContent = 'Completa los datos para registrar una cuenta de usuario';
                document.getElementById('btnSubmitUsuarioText').textContent = 'Guardar';
                document.getElementById('usr_password').required = true;
                document.getElementById('reqPasswordMark').style.display = 'inline';
                document.getElementById('hintPasswordEdit').style.display = 'none';

                document.getElementById('usrFotoPreview').style.display = 'none';
                document.getElementById('usrFotoPlaceholder').style.display = 'flex';
                document.getElementById('usrFotoFilename').style.display = 'none';

                document.getElementById('modalUsuario').classList.add('active');
            });

            // Envío asíncrono de Nuevo / Editar Usuario
            document.getElementById('formUsuario').addEventListener('submit', function (e) {
                e.preventDefault();
                limpiarErroresUsuario();

                const id = document.getElementById('usuario_id').value;
                const isEdit = Boolean(id);
                const url = isEdit
                    ? `{{ url('usuarios') }}/${id}`
                    : `{{ route('usuarios.store') }}`;

                const formData = new FormData(this);
                if (isEdit) {
                    formData.append('_method', 'PUT');
                }

                const btnSubmit = document.getElementById('btnSubmitUsuario');
                btnSubmit.disabled = true;

                $.ajax({
                    url: url,
                    method: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    success: function (res) {
                        btnSubmit.disabled = false;
                        closeModalUsuario();
                        tablaUsuarios.ajax.reload(null, false);
                        AppAlert.success(res.message || 'Datos guardados correctamente.');
                    },
                    error: function (xhr) {
                        btnSubmit.disabled = false;
                        if (xhr.status === 422 && xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                const errors = xhr.responseJSON.errors;
                                Object.keys(errors).forEach(key => {
                                    const errSpan = document.getElementById('err_' + key);
                                    if (errSpan) {
                                        errSpan.textContent = errors[key][0];
                                    }
                                });
                            }
                            const firstError = xhr.responseJSON.message || 'Verifique los campos ingresados.';
                            AppAlert.error(firstError, 'Validación');
                        } else {
                            AppAlert.error(xhr.responseJSON?.message || 'No se pudo procesar la solicitud.');
                        }
                    }
                });
            });

            // Abrir Mini-CRUD de Tipo de Usuario
            document.getElementById('btnOpenMiniCrudTipo').addEventListener('click', function () {
                resetMiniTipoForm();
                document.getElementById('modalMiniTipoUsuario').classList.add('active');
            });

            // Guardar en Mini-CRUD de Tipo de Usuario
            document.getElementById('formMiniTipoUsuario').addEventListener('submit', function (e) {
                e.preventDefault();
                const id = document.getElementById('mini_tipo_id').value;
                const nombre = document.getElementById('mini_tipo_nombre').value.trim();
                if (!nombre) return;

                const isEdit = Boolean(id);
                const url = isEdit
                    ? `{{ url('usuarios/tipos') }}/${id}`
                    : `{{ route('usuarios.tipos.store') }}`;

                const btn = document.getElementById('btnSaveMiniTipo');
                btn.disabled = true;

                $.ajax({
                    url: url,
                    method: isEdit ? 'PUT' : 'POST',
                    data: {
                        _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        nombre: nombre
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        btn.disabled = false;
                        const tipo = res.data;
                        const selectForm = document.getElementById('usr_tipo_usuario_id');
                        const selectFilter = document.getElementById('filterTipoUsuario');

                        if (isEdit) {
                            const opt = selectForm.querySelector(`option[value="${tipo.id}"]`);
                            if (opt) {
                                opt.textContent = tipo.nombre;
                                opt.setAttribute('data-nombre', tipo.nombre);
                            }
                            const row = document.getElementById(`miniTipoRow_${tipo.id}`);
                            if (row) {
                                row.querySelector('.mini-tipo-name').textContent = tipo.nombre;
                            }
                            tablaUsuarios.ajax.reload(null, false);
                        } else {
                            // Agregar al select del modal y seleccionarlo automáticamente
                            const newOpt = new Option(tipo.nombre, tipo.id, true, true);
                            newOpt.setAttribute('data-nombre', tipo.nombre);
                            selectForm.add(newOpt);

                            // Agregar al filtro superior
                            const filterOpt = new Option(tipo.nombre, tipo.nombre);
                            selectFilter.add(filterOpt);

                            // Agregar a la lista del mini-modal
                            const container = document.getElementById('miniTiposListContainer');
                            const div = document.createElement('div');
                            div.className = 'mini-tipo-item';
                            div.id = `miniTipoRow_${tipo.id}`;
                            div.innerHTML = `
                                <div style="display: flex; align-items: center; gap: 0.5rem;">
                                    <span style="font-weight: 700; font-size: 0.85rem; color: #1e293b;" class="mini-tipo-name">${tipo.nombre}</span>
                                </div>
                                <div style="display: flex; gap: 0.3rem;">
                                    <a href="{{ url('usuarios/tipos') }}/${tipo.id}/permisos" class="btn-action-permisos" title="Configurar permisos para todos los ${tipo.nombre}" style="display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; background: #2563eb; color: #ffffff; text-decoration: none;">
                                        <i class="fa-solid fa-key" style="font-size: 0.72rem;"></i>
                                    </a>
                                    <button type="button" class="btn-action-edit" title="Editar" onclick="prepararEdicionMiniTipo(${tipo.id}, '${tipo.nombre.replace(/'/g, "\\'")}')" style="width: 28px; height: 28px;">
                                        <i class="fa-solid fa-pen" style="font-size: 0.75rem;"></i>
                                    </button>
                                    <button type="button" class="btn-action-delete" title="Eliminar" onclick="eliminarMiniTipo(${tipo.id}, '${tipo.nombre.replace(/'/g, "\\'")}')" style="width: 28px; height: 28px;">
                                        <i class="fa-solid fa-trash" style="font-size: 0.75rem;"></i>
                                    </button>
                                </div>
                            `;
                            container.appendChild(div);
                        }

                        resetMiniTipoForm();
                        AppAlert.success(res.message);
                    },
                    error: function (xhr) {
                        btn.disabled = false;
                        AppAlert.error(xhr.responseJSON?.message || 'No se pudo guardar el tipo de usuario.');
                    }
                });
            });
        });

        function limpiarErroresUsuario() {
            document.querySelectorAll('#formUsuario .form-error-text').forEach(el => {
                el.textContent = '';
            });
        }

        function closeModalUsuario() {
            document.getElementById('modalUsuario').classList.remove('active');
        }

        function editarUsuario(u) {
            limpiarErroresUsuario();
            document.getElementById('formUsuario').reset();

            document.getElementById('usuario_id').value = u.id;
            document.getElementById('usr_name').value = u.name || '';
            document.getElementById('usr_apellidos').value = u.apellidos || '';
            document.getElementById('usr_dni').value = u.dni || '';
            document.getElementById('usr_fecha_nacimiento').value = u.fecha_nacimiento || '';
            document.getElementById('usr_email').value = u.email || '';
            document.getElementById('usr_telefono').value = u.telefono || '';
            document.getElementById('usr_licencia').value = u.licencia || '';
            document.getElementById('usr_direccion').value = u.direccion || '';
            document.getElementById('usr_estado').value = u.estado || 'Activo';

            const selectTipo = document.getElementById('usr_tipo_usuario_id');
            if (u.tipo_usuario_id) {
                selectTipo.value = u.tipo_usuario_id;
            } else if (u.tipo_usuario) {
                const matchOpt = Array.from(selectTipo.options).find(
                    opt => (opt.getAttribute('data-nombre') || '').toUpperCase() === String(u.tipo_usuario).toUpperCase()
                );
                selectTipo.value = matchOpt ? matchOpt.value : '';
            }

            document.getElementById('usr_password').value = '';
            document.getElementById('usr_password').required = false;
            document.getElementById('reqPasswordMark').style.display = 'none';
            document.getElementById('hintPasswordEdit').style.display = 'block';

            const preview = document.getElementById('usrFotoPreview');
            const placeholder = document.getElementById('usrFotoPlaceholder');
            const filename = document.getElementById('usrFotoFilename');
            if (u.foto_url) {
                preview.src = u.foto_url;
                preview.style.display = 'block';
                placeholder.style.display = 'none';
                filename.textContent = 'Haz clic para cambiar la foto actual';
                filename.style.display = 'block';
            } else {
                preview.style.display = 'none';
                placeholder.style.display = 'flex';
                filename.style.display = 'none';
            }

            document.getElementById('modalUsuarioTitle').textContent = 'Editar Usuario';
            document.getElementById('modalUsuarioSubtitle').textContent = 'Modifica la información de la cuenta seleccionada';
            document.getElementById('btnSubmitUsuarioText').textContent = 'Actualizar';

            document.getElementById('modalUsuario').classList.add('active');
        }

        function eliminarUsuario(id, nombre) {
            AppAlert.confirm(
                `¿Deseas eliminar la cuenta del usuario "${nombre}"? Esta acción no se puede deshacer.`,
                '¿Eliminar Usuario?',
                'Sí, eliminar',
                'warning'
            ).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: `{{ url('usuarios') }}/${id}`,
                    method: 'DELETE',
                    data: {
                        _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        tablaUsuarios.ajax.reload(null, false);
                        AppAlert.success(res.message || 'Usuario eliminado correctamente.');
                    },
                    error: function (xhr) {
                        AppAlert.error(xhr.responseJSON?.message || 'No se pudo eliminar el usuario.');
                    }
                });
            });
        }

        function closeModalMiniTipo() {
            document.getElementById('modalMiniTipoUsuario').classList.remove('active');
        }

        function resetMiniTipoForm() {
            document.getElementById('mini_tipo_id').value = '';
            document.getElementById('mini_tipo_nombre').value = '';
            document.getElementById('lblMiniTipoAccion').innerHTML = 'Nuevo Tipo de Usuario <span class="req">*</span>';
            document.getElementById('btnSaveMiniTipoText').textContent = 'Agregar';
            document.getElementById('btnCancelEditMiniTipo').style.display = 'none';
        }

        function prepararEdicionMiniTipo(id, nombre) {
            document.getElementById('mini_tipo_id').value = id;
            document.getElementById('mini_tipo_nombre').value = nombre;
            document.getElementById('lblMiniTipoAccion').innerHTML = 'Editar Tipo de Usuario <span class="req">*</span>';
            document.getElementById('btnSaveMiniTipoText').textContent = 'Guardar';
            document.getElementById('btnCancelEditMiniTipo').style.display = 'inline-flex';
            document.getElementById('mini_tipo_nombre').focus();
        }

        function eliminarMiniTipo(id, nombre) {
            AppAlert.confirm(
                `¿Deseas eliminar el tipo de usuario "${nombre}"?`,
                '¿Eliminar Tipo?',
                'Sí, eliminar',
                'warning'
            ).then((result) => {
                if (!result.isConfirmed) return;

                $.ajax({
                    url: `{{ url('usuarios/tipos') }}/${id}`,
                    method: 'DELETE',
                    data: {
                        _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        const row = document.getElementById(`miniTipoRow_${id}`);
                        if (row) row.remove();

                        const selectForm = document.getElementById('usr_tipo_usuario_id');
                        const opt = selectForm.querySelector(`option[value="${id}"]`);
                        if (opt) opt.remove();

                        const selectFilter = document.getElementById('filterTipoUsuario');
                        const filterOpt = Array.from(selectFilter.options).find(o => o.value === nombre);
                        if (filterOpt) filterOpt.remove();

                        resetMiniTipoForm();
                        AppAlert.success(res.message);
                    },
                    error: function (xhr) {
                        AppAlert.error(xhr.responseJSON?.message || 'No se pudo eliminar el tipo de usuario.');
                    }
                });
            });
        }
    </script>
@endpush

