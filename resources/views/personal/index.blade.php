@extends('layouts.app')

@section('title', 'Directorio de Personal - EcoRutas')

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
            <span style="font-weight: 700; color: #6B8F47; text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.5px;">MÓDULO PERSONAL / DIRECTORIO</span>
        </div>
        <h1 style="font-size: 1.85rem; font-weight: 800; color: #2E3B23; margin: 0 0 0.25rem 0; line-height: 1.2;">Lista de Personal</h1>
        <p style="color: #64748b; font-size: 0.92rem; margin: 0;">Registro y administración de conductores, ayudantes de recojo y supervisores operacionales.</p>
    </div>

    <div class="vehiculos-toolbar-card" style="background: #ffffff; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Estado:</label>
                <select id="filterEstado" class="form-control" style="padding: 0.45rem 2.25rem 0.45rem 0.85rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem; min-width: 175px; background-color: #ffffff; color: #1e293b;">
                    <option value="Todos">Todos los estados</option>
                    <option value="Activo">Activo</option>
                    <option value="Inactivo">Inactivo</option>
                </select>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Tipo:</label>
                <select id="filterTipo" class="form-control" style="padding: 0.45rem 2.25rem 0.45rem 0.85rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem; min-width: 175px; background-color: #ffffff; color: #1e293b;">
                    <option value="">Todos los tipos</option>
                    @foreach($tipos as $t)
                        <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap; margin-left: auto;">
            <a href="{{ route('personal.tipos.index') }}" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #cbd5e1; padding: 0.55rem 1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; text-decoration: none; display: inline-flex; align-items: center; gap: 0.4rem; transition: all 0.15s ease;">
                <span>Catálogos de Tipo</span>
            </a>
            <button type="button" id="btnOpenCreatePersonal" style="background-color: #2E3B23; color: #ffffff; border: none; padding: 0.55rem 1.1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; box-shadow: 0 2px 4px rgba(46,59,35,0.15); transition: all 0.15s ease;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Nuevo Personal</span>
            </button>
        </div>
    </div>

    <div class="vehiculos-table-card" style="background: var(--card-bg, #ffffff); border-radius: 16px; padding: 1.25rem; border: 1px solid var(--border-color, #e2e8f0); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="table-responsive">
            <table id="personalTable" class="display responsive nowrap w-100" style="width: 100%;">
                <thead>
                    <tr>
                        <th style="width: 45px;">Foto</th>
                        <th>DNI</th>
                        <th>Nombres</th>
                        <th>Apellidos</th>
                        <th>email</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Creación</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div id="modalPersonal" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto;">
        <div class="custom-modal-content" style="background: #ffffff; width: 100%; max-width: 850px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; margin: auto;">
            <div class="custom-modal-header" style="background: #2d3b23; color: #ffffff; padding: 1.1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                    </svg>
                    <h3 id="modalPersonalTitle" style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #ffffff;">Nuevo Personal</h3>
                </div>
                <button type="button" onclick="closeModalPersonal()" style="background: transparent; border: none; color: #ffffff; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            
            <form id="formPersonal" enctype="multipart/form-data" style="padding: 1.5rem;">
                @csrf
                <input type="hidden" id="personal_id" name="personal_id">

                <div style="display: grid; grid-template-columns: 1fr 280px; gap: 1.5rem;">
                    <div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">DNI *</label>
                                <input type="text" id="dni" name="dni" maxlength="8" class="form-control" placeholder="12345678" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_dni" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Tipo de Personal *</label>
                                <select id="tipo_personal_id" name="tipo_personal_id" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                    <option value="">Seleccione un tipo</option>
                                    @foreach($tipos as $t)
                                        <option value="{{ $t->id }}">{{ $t->nombre }}</option>
                                    @endforeach
                                </select>
                                <span class="text-danger" id="err_tipo_personal_id" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Nombres *</label>
                                <input type="text" id="nombres" name="nombres" class="form-control" placeholder="Ingrese los nombres" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_nombres" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Apellidos *</label>
                                <input type="text" id="apellidos" name="apellidos" class="form-control" placeholder="Ingrese los apellidos" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_apellidos" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Fecha de Nacimiento *</label>
                                <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_fecha_nacimiento" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Teléfono</label>
                                <input type="text" id="telefono" name="telefono" maxlength="9" class="form-control" placeholder="987654321" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 9);" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_telefono" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Email *</label>
                                <input type="email" id="email" name="email" class="form-control" placeholder="personal@ejemplo.com" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span class="text-danger" id="err_email" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Estado *</label>
                                <select id="estado" name="estado" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                    <option value="Activo">Activo</option>
                                    <option value="Inactivo">Inactivo</option>
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                            <div>
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Contraseña *</label>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                                <span style="font-size: 0.72rem; color: #64748b; display: block; margin-top: 0.2rem;" id="passHelpText"></span>
                                <span class="text-danger" id="err_password" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                            <div id="licenciaContainer" style="display: none;">
                                <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Licencia (Conductor)</label>
                                <input type="text" id="licencia" name="licencia" maxlength="9" class="form-control" placeholder="Ej. Q12345678" style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; text-transform: uppercase;">
                                <span class="text-danger" id="err_licencia" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                            </div>
                        </div>

                        <div style="margin-bottom: 0.5rem;">
                            <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.3rem; color: #334155;">Dirección *</label>
                            <input type="text" id="direccion" name="direccion" class="form-control" placeholder="Av. Principal 123, Distrito, Ciudad" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                            <span class="text-danger" id="err_direccion" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; align-items: center; justify-content: flex-start;">
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.5rem; color: #334155; align-self: flex-start;">Foto de Perfil</label>
                        <div id="photoContainer" onclick="$('#fotoInput').click()" style="width: 100%; height: 260px; border: 2px dashed #cbd5e1; border-radius: 12px; background: #f8fafc; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; overflow: hidden; position: relative;">
                            <img id="photoPreview" src="{{ asset('storage/images/default-avatar.png') }}" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                            <div id="photoPlaceholder" style="text-align: center; padding: 1rem; color: #94a3b8;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="margin: 0 auto 0.5rem auto;">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span style="font-size: 0.8rem; font-weight: 500; display: block;">Haga click para seleccionar una imagen</span>
                            </div>
                        </div>
                        <input type="file" id="fotoInput" name="foto" accept="image/*" style="display: none;" onchange="previewImage(this)">
                        <span class="text-danger" id="err_foto" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.4rem;"></span>
                    </div>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem; margin-top: 1rem;">
                    <button type="button" onclick="closeModalPersonal()" style="background: #ef4444; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnSavePersonal" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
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
    let personalTable;

    function checkTipoPersonalLicencia() {
        const selectedText = $('#tipo_personal_id option:selected').text().toLowerCase();
        const isConductor = selectedText.includes('conductor') || selectedText.includes('chofer');
        if (isConductor) {
            $('#licenciaContainer').slideDown(150);
        } else {
            $('#licenciaContainer').slideUp(150);
            $('#licencia').val('');
            $('#err_licencia').text('');
            $('#licencia').css('border-color', '#cbd5e1');
        }
    }

    function validateField(fieldId) {
        const $input = $('#' + fieldId);
        if (!$input.length) return true;
        const val = $.trim($input.val());
        let errorMsg = '';
        const isEdit = !!$('#personal_id').val();

        switch(fieldId) {
            case 'dni':
                if (!val) {
                    errorMsg = 'El DNI es obligatorio.';
                } else if (!/^\d{8}$/.test(val)) {
                    errorMsg = 'El DNI debe tener exactamente 8 dígitos.';
                }
                break;
            case 'tipo_personal_id':
                if (!val) {
                    errorMsg = 'Debe seleccionar un tipo de personal.';
                }
                break;
            case 'nombres':
                if (!val) {
                    errorMsg = 'El nombre es obligatorio.';
                }
                break;
            case 'apellidos':
                if (!val) {
                    errorMsg = 'Los apellidos son obligatorios.';
                }
                break;
            case 'fecha_nacimiento':
                if (!val) {
                    errorMsg = 'La fecha de nacimiento es obligatoria.';
                } else {
                    const parts = val.split('-');
                    if (parts.length === 3) {
                        const birthDate = new Date(parts[0], parts[1] - 1, parts[2]);
                        const today = new Date();
                        let age = today.getFullYear() - birthDate.getFullYear();
                        const m = today.getMonth() - birthDate.getMonth();
                        if (m < 0 || (m === 0 && today.getDate() < birthDate.getDate())) {
                            age--;
                        }
                        if (age < 18) {
                            errorMsg = 'El colaborador debe ser mayor de edad (al menos 18 años).';
                        }
                    }
                }
                break;
            case 'telefono':
                if (val && (!/^9\d{8}$/.test(val))) {
                    errorMsg = 'El teléfono debe tener 9 dígitos y empezar con 9 (ej. 987654321).';
                }
                break;
            case 'email':
                if (!val) {
                    errorMsg = 'El correo electrónico es obligatorio.';
                } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                    errorMsg = 'Ingrese una dirección de correo electrónico válida.';
                }
                break;
            case 'password':
                if (!isEdit && !val) {
                    errorMsg = 'La contraseña es obligatoria.';
                } else if (val && val.length < 6) {
                    errorMsg = 'La contraseña debe tener al menos 6 caracteres.';
                }
                break;
            case 'direccion':
                if (!val) {
                    errorMsg = 'La dirección es obligatoria.';
                } else if (val.length < 10) {
                    errorMsg = 'La dirección debe tener al menos 10 caracteres.';
                }
                break;
            case 'licencia':
                if ($('#licenciaContainer').is(':visible') && val) {
                    if (!/^[A-Za-z][0-9]{8}$/.test(val)) {
                        errorMsg = 'El formato de licencia debe ser 1 letra y 8 números (Ej. Q12345678).';
                    }
                }
                break;
        }

        if (errorMsg) {
            $(`#err_${fieldId}`).text(errorMsg);
            $input.css('border-color', '#ef4444');
            return false;
        } else {
            $(`#err_${fieldId}`).text('');
            $input.css('border-color', '#cbd5e1');
            return true;
        }
    }

    $(document).ready(function() {
        $('#dni').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
        });

        $('#tipo_personal_id').on('change', function() {
            checkTipoPersonalLicencia();
            validateField('tipo_personal_id');
        });

        $('#dni, #nombres, #apellidos, #fecha_nacimiento, #telefono, #email, #password, #direccion, #licencia').on('input blur change', function() {
            validateField(this.id);
        });

        personalTable = $('#personalTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('personal.data') }}",
                data: function(d) {
                    d.estado = $('#filterEstado').val();
                    d.tipo_id = $('#filterTipo').val();
                }
            },
            columns: [
                { data: 'foto_html', name: 'foto_html', orderable: false, searchable: false },
                { data: 'dni', name: 'dni' },
                { data: 'nombre_completo', name: 'nombres' },
                { data: 'apellidos', name: 'apellidos' },
                { data: 'email', name: 'email' },
                { data: 'tipo_nombre', name: 'tipoPersonal.nombre' },
                { data: 'estado_badge', name: 'estado' },
                { data: 'created_at', name: 'created_at' },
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

        $('#filterEstado, #filterTipo').on('change', function() {
            personalTable.ajax.reload();
        });

        $('#btnOpenCreatePersonal').on('click', function() {
            $('#formPersonal')[0].reset();
            $('#personal_id').val('');
            $('#modalPersonalTitle').text('Nuevo Personal');
            $('#password').prop('required', true);
            $('#passHelpText').text('');
            $('#photoPreview').hide();
            $('#photoPlaceholder').show();
            $('.text-danger').text('');
            $('.form-control').css('border-color', '#cbd5e1');
            checkTipoPersonalLicencia();
            $('#modalPersonal').css('display', 'flex');
        });

        $('#formPersonal').on('submit', function(e) {
            e.preventDefault();
            
            let isValid = true;
            const fieldsToValidate = ['dni', 'tipo_personal_id', 'nombres', 'apellidos', 'fecha_nacimiento', 'telefono', 'email', 'password', 'direccion'];
            if ($('#licenciaContainer').is(':visible')) {
                fieldsToValidate.push('licencia');
            }

            fieldsToValidate.forEach(function(field) {
                if (!validateField(field)) {
                    isValid = false;
                }
            });

            if (!isValid) {
                return false;
            }

            const $btn = $('#btnSavePersonal');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).css('opacity', '0.7').html(`
                <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Guardando...</span>
            `);

            const id = $('#personal_id').val();
            const url = id ? `{{ url('/personal') }}/${id}` : "{{ route('personal.store') }}";
            
            const formData = new FormData(this);
            if (id) {
                formData.append('_method', 'PUT');
            }

            $.ajax({
                url: url,
                type: 'POST',
                data: formData,
                contentType: false,
                processData: false,
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (res.success) {
                        closeModalPersonal();
                        personalTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 1500, showConfirmButton: false });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errs = xhr.responseJSON.errors || {};
                        for (let field in errs) {
                            $(`#err_${field}`).text(errs[field][0]);
                            $(`#${field}`).css('border-color', '#ef4444');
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

    function closeModalPersonal() {
        $('#modalPersonal').css('display', 'none');
    }

    function previewImage(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#photoPreview').attr('src', e.target.result).show();
                $('#photoPlaceholder').hide();
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function editarPersonal(personal) {
        $('.text-danger').text('');
        $('.form-control').css('border-color', '#cbd5e1');
        $('#personal_id').val(personal.id);
        $('#dni').val(personal.dni);
        $('#tipo_personal_id').val(personal.tipo_personal_id);
        $('#nombres').val(personal.nombres);
        $('#apellidos').val(personal.apellidos);
        
        if (personal.fecha_nacimiento) {
            const dateStr = personal.fecha_nacimiento.split('T')[0];
            $('#fecha_nacimiento').val(dateStr);
        }

        $('#telefono').val(personal.telefono || '');
        $('#email').val(personal.email);
        $('#estado').val(personal.estado);
        $('#direccion').val(personal.direccion);
        $('#licencia').val(personal.licencia || '');
        $('#password').val('').prop('required', false);
        $('#passHelpText').text('Dejar en blanco para mantener la contraseña actual');

        checkTipoPersonalLicencia();

        if (personal.foto) {
            let src = personal.foto;
            if (!src.startsWith('http')) {
                src = `{{ asset('storage') }}/${personal.foto}`;
            }
            $('#photoPreview').attr('src', src).show();
            $('#photoPlaceholder').hide();
        } else {
            $('#photoPreview').hide();
            $('#photoPlaceholder').show();
        }

        $('#modalPersonalTitle').text('Editar Personal');
        $('#modalPersonal').css('display', 'flex');
    }

    function eliminarPersonal(id, nombre) {
        Swal.fire({
            title: '¿Eliminar colaborador?',
            text: `¿Está seguro de eliminar a "${nombre}"?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/personal') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                            personalTable.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON ? xhr.responseJSON.message : 'No se pudo eliminar el registro.';
                        Swal.fire('Error', msg, 'error');
                    }
                });
            }
        });
    }
</script>
@endpush