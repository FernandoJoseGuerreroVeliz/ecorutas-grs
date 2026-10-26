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
        .swal2-cancel {
            border-radius: 8px !important;
            font-weight: 600 !important;
        }
    </style>

    <!-- Estilos adicionales por página -->
    @stack('styles')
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
    </script>

    <!-- Livewire Scripts -->
    @livewireScripts

    <!-- Scripts adicionales por página -->
    @stack('scripts')
</body>
</html>
