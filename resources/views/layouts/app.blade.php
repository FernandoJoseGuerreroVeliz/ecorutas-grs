<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', isset($header) ? $header : 'Inicio') - {{ config('app.name', 'EcoRutas') }}</title>

    <!-- Google / Bunny Fonts: Instrument Sans, Poppins, Inter, Outfit, Figtree -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700|poppins:400,500,600,700,800|inter:400,500,600,700|figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Script de inicialización de tema -->
    <script>
        (function() {
            const theme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            }
            const font = localStorage.getItem('font') || 'poppins';
            document.documentElement.setAttribute('data-font', font);
        })();
    </script>

    <!-- CSS del Layout Principal y Jetstream/Livewire -->
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/css/layout/layout.css', 'resources/js/layout/layout.js'])
    @else
        <link rel="stylesheet" href="{{ asset('build/assets/app.css') }}">
        <link rel="stylesheet" href="{{ asset('css/layout/layout.css') }}">
        <script src="{{ asset('js/layout/layout.js') }}" defer></script>
    @endif

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Livewire Styles -->
    @livewireStyles

    <!-- SweetAlert2 & DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />

    <style>
        /* Estilos EcoRutas para Yajra DataTables */
        .swal2-container {
            z-index: 30000 !important;
        }
        .dataTables_wrapper {
            font-family: inherit;
            color: var(--text-primary, #1f2937);
            padding: 0.5rem 0;
        }
        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_processing,
        .dataTables_wrapper .dataTables_paginate {
            color: var(--text-subtitles, #475569) !important;
            font-size: 0.88rem;
            margin-bottom: 0.85rem;
        }
        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            background-color: var(--input-bg, #ffffff) !important;
            border: 1px solid var(--border-color, #d5e0cd) !important;
            border-radius: 8px !important;
            padding: 0.4rem 0.75rem !important;
            color: var(--text-primary, #1f2937) !important;
            outline: none;
        }
        .dataTables_wrapper .dataTables_filter input:focus {
            border-color: #6B8F47 !important;
            box-shadow: 0 0 0 2px rgba(107, 143, 71, 0.2) !important;
        }
        table.dataTable {
            width: 100% !important;
            border-collapse: separate !important;
            border-spacing: 0 !important;
            border-bottom: 1px solid var(--border-color, #e2e8f0) !important;
            margin-top: 0.5rem !important;
            margin-bottom: 1rem !important;
        }
        table.dataTable thead th {
            background-color: #f8fafc !important;
            color: #475569 !important;
            font-weight: 700 !important;
            font-size: 0.82rem !important;
            text-transform: uppercase !important;
            letter-spacing: 0.04em !important;
            border-bottom: 2px solid #e2e8f0 !important;
            padding: 0.75rem 1rem !important;
        }
        [data-theme="dark"] table.dataTable thead th {
            background-color: #1e293b !important;
            color: #cbd5e1 !important;
            border-bottom-color: #334155 !important;
        }
        table.dataTable tbody td {
            padding: 0.85rem 1rem !important;
            border-bottom: 1px solid var(--border-color, #f1f5f9) !important;
            vertical-align: middle !important;
            font-size: 0.9rem !important;
        }
        table.dataTable.no-footer {
            border-bottom: 1px solid var(--border-color, #e2e8f0) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            border: 1px solid transparent !important;
            padding: 0.35rem 0.75rem !important;
            font-size: 0.85rem !important;
            font-weight: 600 !important;
            color: var(--text-primary, #1f2937) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current,
        .dataTables_wrapper .dataTables_paginate .paginate_button.current:hover {
            background: #6B8F47 !important;
            color: #ffffff !important;
            border-color: #6B8F47 !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: #f1f5f9 !important;
            color: #1f2937 !important;
            border-color: #e2e8f0 !important;
        }
        /* SweetAlert2 EcoRutas styling */
        .swal2-popup {
            border-radius: 16px !important;
            font-family: inherit !important;
        }
        .swal2-confirm {
            background-color: #16a34a !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            box-shadow: 0 2px 4px rgba(22, 163, 74, 0.2) !important;
        }
        
        /* Select2 EcoRutas Custom Styling */
        .select2-container--default .select2-selection--single {
            height: 42px !important;
            padding: 0.45rem 0.75rem !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1e293b !important;
            padding-left: 0 !important;
            font-size: 0.9rem !important;
            line-height: normal !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px !important;
            right: 8px !important;
        }
        .select2-dropdown {
            border: 1px solid #cbd5e1 !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1) !important;
            z-index: 10000 !important;
        }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            padding: 0.4rem 0.6rem !important;
            outline: none !important;
            width: 100% !important;
        }
        .select2-container--default .select2-search--dropdown .select2-search__field:focus {
            border-color: #6B8F47 !important;
        }
        .select2-container--default .select2-search--inline .select2-search__field {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            outline: none !important;
            width: auto !important;
            min-width: 120px !important;
            padding: 0 4px !important;
            margin: 4px 0 !important;
            height: 28px !important;
            line-height: 28px !important;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #2d3b23 !important;
            color: #ffffff !important;
        }
        /* Ajuste de ancho de Sidebar para que los textos largos no choquen con el scrollbar */
        :root,
        [data-theme="light"],
        [data-theme="dark"],
        .dark {
            --sidebar-width: 274px !important;
        }
        .app-sidebar {
            padding-right: 0.85rem !important;
        }
        .app-sidebar::-webkit-scrollbar {
            width: 5px;
        }
        .app-sidebar::-webkit-scrollbar-thumb {
            background: rgba(122, 122, 92, 0.35);
            border-radius: 6px;
        }
        .swal2-cancel {
            border-radius: 8px !important;
            font-weight: 600 !important;
        }
    </style>

    <!-- Estilos adicionales por página -->
    @stack('styles')

    @php
        $currentRouteName = Route::currentRouteName();
        $authUserObj = auth()->user();
        $routePrefixes = \App\Support\PermissionCatalog::prefixesForRoute($currentRouteName);
        $uiPerms = $authUserObj ? $authUserObj->uiFlagsForRoute($currentRouteName) : [
            'view' => true, 'create' => true, 'edit' => true, 'delete' => true, 'detail' => true,
            'manage' => true, 'manage_images' => true, 'map_view' => true, 'daily_clock' => true, 'catalogs' => [],
        ];
        $syncUid = $authUserObj ? (int) $authUserObj->id : 0;
        $syncSig = $syncUid > 0 ? hash_hmac('sha256', (string) $syncUid, (string) config('app.key')) : '';
        $initialSnapshot = $authUserObj
            ? (\App\Models\User::readPermissionSnapshot($syncUid) ?? $authUserObj->syncPermissionSnapshot())
            : null;
    @endphp
    <script>
        window.ECORUTAS_PERMS = @json($uiPerms);
        window.ECORUTAS_ROUTE_NAME = @json($currentRouteName);
        window.ECORUTAS_ROUTE_PREFIXES = @json($routePrefixes);
        window.ECORUTAS_SYNC_UID = @json($syncUid);
        window.ECORUTAS_SYNC_SIG = @json($syncSig);
        window.ECORUTAS_LAST_SYNC_MS = @json($initialSnapshot['updated_at_ms'] ?? 0);
    </script>
    <style id="ecorutasDynamicPermsStyle">
        @if (!$uiPerms['create'] && $currentRouteName !== 'vehiculos.catalogos' && $currentRouteName !== 'usuarios.permisos' && $currentRouteName !== 'usuarios.tipos.permisos')
            .page-header-actions .btn-page-primary,
            .page-header-actions .btn-page-secondary:not([href]),
            [id^="btnOpenCreate"],
            [id^="btnNuevo"],
            [id^="btnNueva"],
            [id^="btnCreate"],
            #btnOpenMasiva,
            #btnAddTramoExtra,
            #btnCargarFeriadosPeru,
            #btnAbrirMiniTipoUsuario,
            a[href*="&nueva=1"] {
                display: none !important;
            }
        @endif
        @if (!$uiPerms['edit'] && $currentRouteName !== 'vehiculos.catalogos' && $currentRouteName !== 'usuarios.permisos' && $currentRouteName !== 'usuarios.tipos.permisos')
            .btn-action-edit,
            .btn-action-approve,
            .btn-action-reject,
            .btn-vac-approve,
            .btn-vac-reject,
            .btn-edit-personal,
            .btn-edit-tipo,
            .btn-editar-turno,
            .btn-toggle-turno,
            .btn-editar-feriado,
            .btn-toggle-feriado,
            .btn-editar-grupo,
            .btn-editar-vacacion,
            .btn-aprobar-vacacion,
            .btn-rechazar-vacacion,
            .btn-editar-programacion,
            .btn-modificar-dia,
            .btn-finalizar-dia-btn,
            #btnGuardarEdicionProg,
            #btnReprogramacionMasivaDias,
            .btn-cambiar-personal,
            [data-accion="editar"],
            [data-accion="asignar"],
            button[onclick^="editar"],
            button[onclick^="aprobar"],
            button[onclick^="rechazar"],
            button[onclick^="toggle"] {
                display: none !important;
            }
        @endif
        @if (!$uiPerms['delete'] && $currentRouteName !== 'vehiculos.catalogos' && $currentRouteName !== 'usuarios.permisos' && $currentRouteName !== 'usuarios.tipos.permisos')
            .btn-action-delete,
            .btn-delete-personal,
            .btn-delete-tipo,
            .btn-eliminar-turno,
            .btn-eliminar-feriado,
            .btn-eliminar-grupo,
            .btn-eliminar-vacacion,
            .btn-eliminar-programacion,
            .btn-cancelar-dia-btn,
            [data-accion="eliminar"],
            button[onclick^="eliminar"] {
                display: none !important;
            }
        @endif
        @if (!($uiPerms['detail'] ?? true) && $currentRouteName !== 'vehiculos.catalogos' && $currentRouteName !== 'usuarios.permisos' && $currentRouteName !== 'usuarios.tipos.permisos')
            .btn-action-view,
            .btn-view-vehiculo,
            .btn-ver-detalle,
            .btn-ver-detalle-lote,
            .btn-ver-dias-lote,
            .btn-historial-programacion,
            .btn-ver-detalle-dia,
            .content-container > .app-card,
            #tiposCardsGrid,
            .zonas-list-panel,
            .dashboard-main-grid {
                display: none !important;
            }
        @endif
        @if (!($uiPerms['manage_images'] ?? true))
            .btn-action-images,
            .btn-images-vehiculo {
                display: none !important;
            }
        @endif
        @if (!$uiPerms['manage'])
            .btn-action-permisos,
            a[href*="/permisos"] {
                display: none !important;
            }
        @endif
        @if (!($uiPerms['map_view'] ?? true))
            .zonas-map-card,
            #mapaZonas,
            #mapaRutas {
                display: none !important;
            }
        @endif
        @if (!($uiPerms['daily_clock'] ?? true))
            #btnMarcacionDiariaLink,
            #btnMarcacionDniClaveLink,
            .btn-marcacion,
            a[href*="asistencias/marcacion"] {
                display: none !important;
            }
        @endif
        @if ($currentRouteName === 'vehiculos.catalogos' && !empty($uiPerms['catalogs']))
            @php $catPerms = $uiPerms['catalogs']; @endphp
            @if (!($catPerms['marcas']['view'] ?? true))
                #tabBtnMarcas, #tabContentMarcas { display: none !important; }
            @endif
            @if (!($catPerms['marcas']['create'] ?? true))
                #btnOpenCreateMarca { display: none !important; }
            @endif
            @if (!($catPerms['marcas']['edit'] ?? true))
                #tablaMarcas .btn-action-edit, #tablaMarcas button[onclick^="editar"] { display: none !important; }
            @endif
            @if (!($catPerms['marcas']['delete'] ?? true))
                #tablaMarcas .btn-action-delete, #tablaMarcas button[onclick^="eliminar"] { display: none !important; }
            @endif
            @if (!($catPerms['modelos']['view'] ?? true))
                #tabBtnModelos, #tabContentModelos { display: none !important; }
            @endif
            @if (!($catPerms['modelos']['create'] ?? true))
                #btnOpenCreateModelo { display: none !important; }
            @endif
            @if (!($catPerms['modelos']['edit'] ?? true))
                #tablaModelos .btn-action-edit, #tablaModelos button[onclick^="editar"] { display: none !important; }
            @endif
            @if (!($catPerms['modelos']['delete'] ?? true))
                #tablaModelos .btn-action-delete, #tablaModelos button[onclick^="eliminar"] { display: none !important; }
            @endif
            @if (!($catPerms['tipos']['view'] ?? true))
                #tabBtnTipos, #tabContentTipos { display: none !important; }
            @endif
            @if (!($catPerms['tipos']['create'] ?? true))
                #btnOpenCreateTipo { display: none !important; }
            @endif
            @if (!($catPerms['tipos']['edit'] ?? true))
                #tablaTipos .btn-action-edit, #tablaTipos button[onclick^="editar"] { display: none !important; }
            @endif
            @if (!($catPerms['tipos']['delete'] ?? true))
                #tablaTipos .btn-action-delete, #tablaTipos button[onclick^="eliminar"] { display: none !important; }
            @endif
            @if (!($catPerms['colores']['view'] ?? true))
                #tabBtnColores, #tabContentColores { display: none !important; }
            @endif
            @if (!($catPerms['colores']['create'] ?? true))
                #btnOpenCreateColor { display: none !important; }
            @endif
            @if (!($catPerms['colores']['edit'] ?? true))
                #tablaColores .btn-action-edit, #tablaColores button[onclick^="editar"] { display: none !important; }
            @endif
            @if (!($catPerms['colores']['delete'] ?? true))
                #tablaColores .btn-action-delete, #tablaColores button[onclick^="eliminar"] { display: none !important; }
            @endif
        @endif
    </style>
</head>
<body class="layout-body font-sans antialiased">
    <x-banner />

    <!-- Header superior de ancho completo (#2E3B23) -->
    @include('layouts.header')

    <div class="app-layout">
        <!-- Overlay para dispositivos móviles -->
        <div class="sidebar-overlay" id="sidebarOverlay"></div>

        <!-- Barra lateral izquierda (Sidebar contraíble) -->
        @include('layouts.sidebar')

        <!-- Contenedor Principal (Contenido Adaptable) -->
        <div class="app-wrapper">
            <main class="app-body">
                <div class="content-container">
                    @if (isset($header))
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endif

                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <!-- Botón flotante de ayuda (?) -->
    <button type="button" class="floating-help-btn" id="floatingHelpBtn" aria-label="Centro de ayuda" title="Ayuda y soporte">
        ?
    </button>

    <!-- Modal Global del Sistema (Reemplazo de alert() y confirm() del navegador) -->
    <div class="modal-overlay" id="globalAppModal" role="dialog" aria-modal="true" style="z-index: 2500;">
        <div class="modal-dialog-confirm" style="max-width: 440px;">
            <div class="confirm-icon-wrap" id="globalAppModalIconWrap">
                <svg id="globalAppModalIcon" xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h3 class="confirm-title" id="globalAppModalTitle">Información</h3>
            <p class="confirm-desc" id="globalAppModalMessage">Mensaje del sistema</p>
            <div class="confirm-actions-row" id="globalAppModalActions">
                <button type="button" class="btn-modal-cancel" id="btnGlobalAppModalCancel" style="display: none;">Cancelar</button>
                <button type="button" class="btn-modal-submit" id="btnGlobalAppModalAccept">Entendido</button>
            </div>
        </div>
    </div>

    <!-- Modal global de Marcación Diaria (DNI + Clave): lo abren el botón del encabezado y la página de asistencias -->
    <div class="modal-overlay" id="modalMarcacion" role="dialog" aria-modal="true" aria-labelledby="modalMarcacionTitle">
        <div class="modal-dialog-large" style="max-width: 440px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-regular fa-clock"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalMarcacionTitle">Marcación Diaria</h2>
                        <p class="modal-subtitle-text">Registre su ingreso o salida con DNI y clave</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" id="btnCerrarMarcacion" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formMarcacion" action="{{ route('personal.asistencias.marcacion') }}" method="POST" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;">
                @csrf
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.9rem;">
                    <div class="marcacion-reloj-box">
                        <div class="marcacion-reloj" id="marcacionReloj">--:--:--</div>
                        <div class="marcacion-fecha" id="marcacionFecha"></div>
                    </div>

                    <div class="form-group-custom">
                        <label for="marcacion_dni" class="form-label-custom">DNI <span class="req">*</span></label>
                        <input type="text" id="marcacion_dni" name="dni" maxlength="8" inputmode="numeric" class="form-control-custom marcacion-dni-input" placeholder="8 dígitos del DNI" required autocomplete="off">
                        <span class="form-error-text" id="err_marcacion_dni"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="marcacion_password" class="form-label-custom">Contraseña <span class="req">*</span></label>
                        <input type="password" id="marcacion_password" name="password" class="form-control-custom" placeholder="Contraseña personal" required autocomplete="off">
                        <span class="form-error-text" id="err_marcacion_password"></span>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" id="btnCancelarMarcacion">Cancelar</button>
                    <button type="submit" class="btn-modal-submit" id="btnSubmitMarcacion">
                        <i class="fa-solid fa-check"></i>
                        <span>Registrar Marcación</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Livewire Modals Stack -->
    @stack('modals')

    <!-- jQuery, DataTables & SweetAlert2 JS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <!-- SweetAlert2 Helper Global y Mensajes de Sesión -->
    <script>
        const AppAlert = {
            loading: function(title = 'Guardando datos...', message = 'Por favor espere mientras se completa la operación') {
                return Swal.fire({
                    title: title,
                    text: message,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            },
            closeLoading: function() {
                Swal.close();
            },
            success: function(message, title = '¡Operación Exitosa!') {
                return Swal.fire({
                    icon: 'success',
                    title: title,
                    text: message,
                    timer: 2400,
                    showConfirmButton: false,
                    timerProgressBar: true
                });
            },
            error: function(message, title = 'Ocurrió un error') {
                return Swal.fire({
                    icon: 'error',
                    title: title,
                    html: message,
                    confirmButtonColor: '#16a34a',
                    confirmButtonText: 'Entendido'
                });
            },
            confirm: function(message, title = '¿Está seguro?', confirmText = 'Sí, confirmar', icon = 'warning') {
                return Swal.fire({
                    title: title,
                    text: message,
                    icon: icon,
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                });
            }
        };

        // Alertas automáticas para mensajes Flash de Laravel
        @if (session('success') || session('success_marca') || session('success_modelo') || session('success_color') || session('success_tipo'))
            AppAlert.success(@json(session('success') ?? session('success_marca') ?? session('success_modelo') ?? session('success_color') ?? session('success_tipo')));
        @endif

        @if (session('error'))
            AppAlert.error(@json(session('error')));
        @endif

        window.abrirMarcacion = function () {
            window.open('{{ route("personal.asistencias.marcacion.vista") }}', '_blank');
        };

        // Sincronización en tiempo real de permisos y accesos sin necesidad de recargar la página
        (function() {
            const uid = window.ECORUTAS_SYNC_UID || 0;
            const sig = window.ECORUTAS_SYNC_SIG || '';
            if (!uid || !sig) return;

            const syncUrl = `{{ route('usuarios.sync-check') }}?uid=${encodeURIComponent(uid)}&sig=${encodeURIComponent(sig)}`;

            function hasSnapshotPerm(snapshot, permKey) {
                if (!snapshot) return true;
                if (snapshot.is_full_admin) return true;
                const list = Array.isArray(snapshot.permisos) ? snapshot.permisos : [];
                if (list.includes('*') || list.includes(permKey)) return true;

                if (permKey.endsWith('.menu')) {
                    const hasAnyMenuKey = list.some(k => typeof k === 'string' && k.endsWith('.menu'));
                    if (!hasAnyMenuKey) {
                        const prefix = permKey.slice(0, -5);
                        return list.includes(`${prefix}.view`);
                    }
                }
                return false;
            }

            function hasAnySnapshotPerm(snapshot, permKeys) {
                return permKeys.some(k => hasSnapshotPerm(snapshot, k.trim()));
            }

            function applyRealtimeSnapshot(snapshot) {
                if (!snapshot || Number(snapshot.user_id) !== Number(uid)) return;

                if (snapshot.estado && snapshot.estado !== 'Activo') {
                    window.location.href = '{{ url("/login") }}';
                    return;
                }

                // 1. Actualizar ítems individuales del menú lateral (Sidebar)
                document.querySelectorAll('#appSidebar [data-perm-any]').forEach(el => {
                    const rawKeys = (el.getAttribute('data-perm-any') || '').split(',').filter(Boolean);
                    const allowed = hasAnySnapshotPerm(snapshot, rawKeys);
                    if (allowed) {
                        el.style.removeProperty('display');
                        if (el.querySelector('svg') && el.classList.contains('nav-submenu-item')) {
                            el.style.display = 'flex';
                        }
                    } else {
                        el.style.setProperty('display', 'none', 'important');
                    }
                });

                // 2. Ocultar o mostrar grupos desplegables del Sidebar según si tienen al menos un sub-ítem visible
                document.querySelectorAll('#appSidebar [data-perm-group]').forEach(group => {
                    const subItems = Array.from(group.querySelectorAll('.nav-submenu [data-perm-any]'));
                    const anyVisible = subItems.some(item => item.style.display !== 'none');
                    if (anyVisible) {
                        group.style.removeProperty('display');
                    } else {
                        group.style.setProperty('display', 'none', 'important');
                    }
                });

                // 3. Evaluar permisos sobre la vista actual
                const prefixes = Array.isArray(window.ECORUTAS_ROUTE_PREFIXES) ? window.ECORUTAS_ROUTE_PREFIXES : [];
                const routeName = window.ECORUTAS_ROUTE_NAME || '';

                let canView = prefixes.length === 0;
                let canCreate = prefixes.length === 0;
                let canEdit = prefixes.length === 0;
                let canDelete = prefixes.length === 0;
                let canDetail = prefixes.length === 0;

                prefixes.forEach(prefix => {
                    if (prefix === 'dashboard') {
                        canView = canView || hasAnySnapshotPerm(snapshot, ['dashboard.menu', 'dashboard.view']);
                        canDetail = canDetail || hasSnapshotPerm(snapshot, 'dashboard.view');
                        canCreate = canCreate || hasAnySnapshotPerm(snapshot, ['scheduling-changes.create', 'scheduling.edit']);
                        canEdit = canEdit || hasAnySnapshotPerm(snapshot, ['scheduling-changes.create', 'scheduling.edit']);
                    } else {
                        const hasMenu = hasSnapshotPerm(snapshot, `${prefix}.menu`);
                        canView = canView || hasMenu;
                        canDetail = canDetail || (hasMenu && hasSnapshotPerm(snapshot, `${prefix}.view`));
                        canCreate = canCreate || (hasMenu && hasSnapshotPerm(snapshot, `${prefix}.create`));
                        canEdit = canEdit || (hasMenu && hasSnapshotPerm(snapshot, `${prefix}.edit`));
                        canDelete = canDelete || (hasMenu && hasSnapshotPerm(snapshot, `${prefix}.delete`));
                    }
                });

                const canManage = hasSnapshotPerm(snapshot, 'users.manage');
                const canManageImages = hasSnapshotPerm(snapshot, 'vehicles.manage-images');
                const canMapView = hasSnapshotPerm(snapshot, 'zones.map-view');
                const canDailyClock = hasSnapshotPerm(snapshot, 'attendances.daily-clock');

                // Si perdió el permiso de ver el módulo en el que está parado actualmente, redirigir automáticamente
                if ((prefixes.length > 0 && !canView) || (routeName === 'personal.asistencias.marcacion.vista' && !canDailyClock)) {
                    const fallback = snapshot.first_accessible_url || '{{ route("profile.show") }}';
                    if (window.location.href !== fallback) {
                        window.location.href = fallback;
                        return;
                    }
                }

                const isPermisosView = routeName === 'usuarios.permisos' || routeName === 'usuarios.tipos.permisos';

                // 4. Actualizar dinámicamente los botones de acción (Crear, Editar, Eliminar, Ver, Permisos) en la pantalla actual
                let dynamicCss = '';
                if (!canCreate && routeName !== 'vehiculos.catalogos' && !isPermisosView) {
                    dynamicCss += `
                        .page-header-actions .btn-page-primary,
                        .page-header-actions .btn-page-secondary:not([href]),
                        [id^="btnOpenCreate"],
                        [id^="btnNuevo"],
                        [id^="btnNueva"],
                        [id^="btnCreate"],
                        #btnOpenMasiva,
                        #btnAddTramoExtra,
                        #btnCargarFeriadosPeru,
                        #btnAbrirMiniTipoUsuario,
                        a[href*="&nueva=1"] { display: none !important; }
                    `;
                }
                if (!canEdit && routeName !== 'vehiculos.catalogos' && !isPermisosView) {
                    dynamicCss += `
                        .btn-action-edit,
                        .btn-action-approve,
                        .btn-action-reject,
                        .btn-vac-approve,
                        .btn-vac-reject,
                        .btn-edit-personal,
                        .btn-edit-tipo,
                        .btn-editar-turno,
                        .btn-toggle-turno,
                        .btn-editar-feriado,
                        .btn-toggle-feriado,
                        .btn-editar-grupo,
                        .btn-editar-vacacion,
                        .btn-aprobar-vacacion,
                        .btn-rechazar-vacacion,
                        .btn-editar-programacion,
                        .btn-modificar-dia,
                        .btn-finalizar-dia-btn,
                        #btnGuardarEdicionProg,
                        #btnReprogramacionMasivaDias,
                        .btn-cambiar-personal,
                        [data-accion="editar"],
                        [data-accion="asignar"],
                        button[onclick^="editar"],
                        button[onclick^="aprobar"],
                        button[onclick^="rechazar"],
                        button[onclick^="toggle"] { display: none !important; }
                    `;
                }
                if (!canDelete && routeName !== 'vehiculos.catalogos' && !isPermisosView) {
                    dynamicCss += `
                        .btn-action-delete,
                        .btn-delete-personal,
                        .btn-delete-tipo,
                        .btn-eliminar-turno,
                        .btn-eliminar-feriado,
                        .btn-eliminar-grupo,
                        .btn-eliminar-vacacion,
                        .btn-eliminar-programacion,
                        .btn-cancelar-dia-btn,
                        [data-accion="eliminar"],
                        button[onclick^="eliminar"] { display: none !important; }
                    `;
                }
                if (!canDetail && routeName !== 'vehiculos.catalogos' && !isPermisosView) {
                    dynamicCss += `
                        .btn-action-view,
                        .btn-view-vehiculo,
                        .btn-ver-detalle,
                        .btn-ver-detalle-lote,
                        .btn-ver-dias-lote,
                        .btn-historial-programacion,
                        .btn-ver-detalle-dia,
                        .content-container > .app-card,
                        #tiposCardsGrid,
                        .zonas-list-panel,
                        .dashboard-main-grid { display: none !important; }
                    `;
                }
                if (!canManageImages) {
                    dynamicCss += `
                        .btn-action-images,
                        .btn-images-vehiculo { display: none !important; }
                    `;
                }
                if (!canManage) {
                    dynamicCss += `.btn-action-permisos, a[href*="/permisos"] { display: none !important; }`;
                }
                if (!canMapView) {
                    dynamicCss += `.zonas-map-card, #mapaZonas, #mapaRutas { display: none !important; }`;
                }
                if (!canDailyClock) {
                    dynamicCss += `#btnMarcacionDiariaLink, #btnMarcacionDniClaveLink, .btn-marcacion, a[href*="asistencias/marcacion"] { display: none !important; }`;
                }

                if (routeName === 'vehiculos.catalogos') {
                    const catMap = [
                        { key: 'marcas', prefix: 'brands', tab: '#tabBtnMarcas', cont: '#tabContentMarcas', createBtn: '#btnOpenCreateMarca', table: '#tablaMarcas' },
                        { key: 'modelos', prefix: 'brandmodels', tab: '#tabBtnModelos', cont: '#tabContentModelos', createBtn: '#btnOpenCreateModelo', table: '#tablaModelos' },
                        { key: 'tipos', prefix: 'vehicletypes', tab: '#tabBtnTipos', cont: '#tabContentTipos', createBtn: '#btnOpenCreateTipo', table: '#tablaTipos' },
                        { key: 'colores', prefix: 'colors', tab: '#tabBtnColores', cont: '#tabContentColores', createBtn: '#btnOpenCreateColor', table: '#tablaColores' },
                    ];
                    if (!window.ECORUTAS_PERMS) window.ECORUTAS_PERMS = {};
                    if (!window.ECORUTAS_PERMS.catalogs) window.ECORUTAS_PERMS.catalogs = {};

                    catMap.forEach(cat => {
                        const hasMenu = hasSnapshotPerm(snapshot, `${cat.prefix}.menu`);
                        const hasCatView = hasMenu && hasSnapshotPerm(snapshot, `${cat.prefix}.view`);
                        const hasCatCreate = hasMenu && hasSnapshotPerm(snapshot, `${cat.prefix}.create`);
                        const hasCatEdit = hasMenu && hasSnapshotPerm(snapshot, `${cat.prefix}.edit`);
                        const hasCatDelete = hasMenu && hasSnapshotPerm(snapshot, `${cat.prefix}.delete`);

                        window.ECORUTAS_PERMS.catalogs[cat.key] = {
                            view: hasCatView,
                            create: hasCatCreate,
                            edit: hasCatEdit,
                            delete: hasCatDelete,
                        };

                        if (!hasCatView) {
                            dynamicCss += `${cat.tab}, ${cat.cont} { display: none !important; }\n`;
                        }
                        if (!hasCatCreate) {
                            dynamicCss += `${cat.createBtn} { display: none !important; }\n`;
                        }
                        if (!hasCatView || !hasCatEdit) {
                            dynamicCss += `${cat.table} .btn-action-edit, ${cat.table} button[onclick^="editar"] { display: none !important; }\n`;
                        }
                        if (!hasCatView || !hasCatDelete) {
                            dynamicCss += `${cat.table} .btn-action-delete, ${cat.table} button[onclick^="eliminar"] { display: none !important; }\n`;
                        }
                    });
                }

                const styleEl = document.getElementById('ecorutasDynamicPermsStyle');
                if (styleEl) {
                    styleEl.textContent = dynamicCss;
                }

                if (routeName === 'vehiculos.catalogos') {
                    ensureVisibleCatalogTab();
                }
            }

            function ensureVisibleCatalogTab() {
                const activeBtn = document.querySelector('.catalogos-tab-card.active');
                if (activeBtn && window.getComputedStyle(activeBtn).display === 'none') {
                    const firstVisible = Array.from(document.querySelectorAll('.catalogos-tab-card'))
                        .find(btn => window.getComputedStyle(btn).display !== 'none');
                    if (firstVisible) {
                        firstVisible.click();
                    }
                }
            }

            if (window.jQuery && $.fn && $.fn.dataTable) {
                $.fn.dataTable.ext.errMode = 'none';
            }
            document.addEventListener('DOMContentLoaded', function () {
                if ((window.ECORUTAS_ROUTE_NAME || '') === 'vehiculos.catalogos') {
                    setTimeout(ensureVisibleCatalogTab, 50);
                }
            });

            let isPolling = false;
            function pollPermissions() {
                if (isPolling || document.hidden) return;
                isPolling = true;

                fetch(`${syncUrl}&_=${Date.now()}`, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                    cache: 'no-store'
                })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    isPolling = false;
                    if (data && data.ok && data.snapshot) {
                        const newMs = Number(data.snapshot.updated_at_ms || 0);
                        if (newMs > 0 && newMs !== Number(window.ECORUTAS_LAST_SYNC_MS || 0)) {
                            window.ECORUTAS_LAST_SYNC_MS = newMs;
                            applyRealtimeSnapshot(data.snapshot);
                        }
                    }
                })
                .catch(() => {
                    isPolling = false;
                });
            }

            setInterval(pollPermissions, 2000);
            document.addEventListener('visibilitychange', function() {
                if (!document.hidden) pollPermissions();
            });

            if (typeof BroadcastChannel !== 'undefined') {
                const bc = new BroadcastChannel('ecorutas_perms_channel');
                bc.onmessage = function(ev) {
                    if (ev.data && ev.data.snapshot && Number(ev.data.snapshot.user_id) === Number(uid)) {
                        window.ECORUTAS_LAST_SYNC_MS = Number(ev.data.snapshot.updated_at_ms || Date.now());
                        applyRealtimeSnapshot(ev.data.snapshot);
                    }
                };
            }
        })();
    </script>

    <!-- Livewire Scripts -->
    @livewireScripts

    <!-- Scripts adicionales por página -->
    @stack('scripts')
</body>
</html>
