{{--
============================================================================
MÓDULO: PROGRAMACIÓN -> Lista de Programaciones
============================================================================
Archivo: resources/views/programacion/index.blade.php
Controlador: App\Http\Controllers\Programacion\ProgramacionController@index
Ruta: programacion.index (GET /programacion)

Variables disponibles desde el controlador:
- $grupos: plantillas de grupos de personal (para precargar el formulario).
- $zonas, $conductores, $ayudantes, $turnos, $dias: catálogos para filtros y formularios.

Flujo: para guardar (individual o masiva) primero se debe pulsar "Validar Disponibilidad";
si hay inconsistencias el sistema las lista y no permite guardar hasta corregirlas.
--}}
@extends('layouts.app')

@section('title', 'Programaciones - EcoRutas')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <style>
        .prog-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .prog-form-row { grid-template-columns: 1fr; }
        }

        /* ---------- Datos que trae el grupo ---------- */
        .prog-grupo-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.6rem;
            background: #f4f8f1;
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            padding: 0.7rem 0.9rem;
            font-size: 0.82rem;
            color: #2E3B23;
        }
        @media (max-width: 600px) {
            .prog-grupo-info { grid-template-columns: 1fr; }
        }
        .prog-grupo-info small {
            display: block;
            color: #7A7A5C;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.66rem;
            letter-spacing: 0.04em;
        }

        /* ---------- Selector de días ---------- */
        .dias-selector { display: flex; flex-wrap: wrap; gap: 0.45rem; }
        .dia-chip { position: relative; }
        .dia-chip input { position: absolute; opacity: 0; pointer-events: none; }
        .dia-chip label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            padding: 0.4rem 0.7rem;
            border-radius: 9px;
            border: 1px solid #d5e0cd;
            background: #fafaf8;
            color: #2E3B23;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            user-select: none;
        }
        .dia-chip input:checked + label { background: #6B8F47; border-color: #55733a; color: #ffffff; }
        .dia-chip input:focus-visible + label { box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.3); }
        .dias-selector.is-invalid .dia-chip label { border-color: #ef4444; }

        /* ---------- Resultado de la validación ---------- */
        .prog-resultado {
            border-radius: 10px;
            padding: 1.1rem 1.35rem;
            font-size: 0.85rem;
            line-height: 1.55;
            display: none;
        }
        .prog-resultado.is-visible { display: block; }
        .prog-resultado.is-error {
            background: #dc2626;
            border: 1px solid #b91c1c;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.25);
        }
        .prog-resultado.is-error ul {
            margin: 0;
            padding-left: 1.35rem;
            color: #ffffff;
            list-style-type: disc;
        }
        .prog-resultado.is-error li {
            margin-bottom: 0.35rem;
            color: #ffffff;
        }
        .prog-resultado.is-error .prog-resultado-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 800;
            font-size: 1rem;
            margin-bottom: 0.65rem;
            color: #ffffff;
        }
        .prog-resultado.is-ok {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-left: 4px solid #16a34a;
            color: #14532d;
        }
        .prog-resultado.is-ok .prog-resultado-title {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 800;
            font-size: 0.95rem;
            color: #14532d;
            margin-bottom: 0.4rem;
        }
        .prog-resultado ul { margin: 0; padding-left: 1.25rem; }
        .prog-resultado li { margin-bottom: 0.2rem; }
        .prog-aviso {
            margin-top: 0.7rem;
            padding-top: 0.55rem;
            border-top: 1px dashed rgba(255, 255, 255, 0.35);
            color: #fef08a;
        }
        .prog-resultado.is-ok .prog-aviso {
            border-top-color: currentColor;
            color: #78350f;
        }
        .prog-grupo-resultado { margin-top: 0.7rem; }
        .prog-grupo-resultado:first-of-type { margin-top: 0; }
        .prog-sugerencias-box {
            margin-top: 0.85rem;
            padding-top: 0.65rem;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
        }
        .prog-sugerencias-title {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 800;
            font-size: 0.95rem;
            margin-bottom: 0.45rem;
            color: #ffffff;
        }

        .btn-modal-validate {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.6rem 1.1rem;
            border-radius: 10px;
            border: 1px solid #6B8F47;
            background: #f1f7ed;
            color: #2E3B23;
            font-family: inherit;
            font-size: 0.85rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-modal-validate:hover:not(:disabled) { background: #e3efdb; }
        .btn-modal-validate:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-modal-submit:disabled { opacity: 0.5; cursor: not-allowed; }

        /* ---------- Botones de acción en tabla ---------- */
        .btn-vac-approve,
        .btn-action-view {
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
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-vac-approve { background-color: #16a34a; border: 1px solid #15803d; color: #ffffff; }
        .btn-vac-approve:hover { background-color: #15803d; transform: translateY(-1px); }
        .btn-action-view { background-color: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }
        .btn-action-view:hover { background-color: #dbeafe; }

        /* ---------- Historial ---------- */
        .historial-item { border-left: 3px solid #6B8F47; padding: 0.4rem 0 0.4rem 0.9rem; margin-bottom: 0.9rem; }
        .historial-item-head { display: flex; justify-content: space-between; gap: 1rem; font-size: 0.8rem; color: #7A7A5C; }
        .historial-item-head strong { color: #2E3B23; font-size: 0.88rem; }
        .historial-item-detalle { margin-top: 0.25rem; font-size: 0.82rem; color: #334155; white-space: pre-line; }

        /* ---------- Select2 ---------- */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            background-color: #fafaf8;
        }
        .select2-container--default .select2-selection--single { height: 42px; display: flex; align-items: center; }
        .select2-container--default .select2-selection--multiple { min-height: 42px; padding: 2px 6px; }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #2E3B23; font-size: 0.86rem; line-height: 40px; padding-left: 0.85rem; padding-right: 2.2rem;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; right: 0.5rem; }
        .select2-container--default.select2-container--disabled .select2-selection--single { background-color: #f1f5f9; cursor: not-allowed; }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #edf5e8; border: 1px solid #c9dcbd; color: #2E3B23; border-radius: 6px; font-size: 0.8rem; padding: 2px 6px;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove { color: #55733a; }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: #6B8F47; box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.2);
        }
        select.is-invalid + .select2-container .select2-selection--single,
        select.is-invalid + .select2-container .select2-selection--multiple { border-color: #ef4444; }
        .select2-dropdown { border: 1px solid #d5e0cd; border-radius: 12px; overflow: hidden; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15); }
        .select2-container--default .select2-search--dropdown { padding: 0.5rem; }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid #d5e0cd; border-radius: 8px; padding: 0.45rem 0.65rem; font-size: 0.86rem; outline: none;
        }
        .select2-container--default .select2-results__option { font-size: 0.84rem; padding: 0.5rem 0.75rem; }
        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable,
        .select2-container--default .select2-results__option--highlighted[aria-selected] { background-color: #6B8F47; color: #ffffff; }
        .select2-container--default .select2-results__option--selected,
        .select2-container--default .select2-results__option[aria-selected=true] { background-color: #edf5e8; color: #2E3B23; }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Programaciones</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="programacionesInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="programacionesInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="programacionesInfoPopover">
                    <p style="margin: 0 0 0.5rem 0;"><strong style="color: #2E3B23;">Lista de Programaciones:</strong> muestra el listado de las programaciones generadas. Desde aquí se puede registrar una nueva programación individual, realizar una programación masiva, modificar o eliminar una programación, ver el historial de cambios y finalizarla.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Nueva Programación:</strong> se genera a partir de un grupo de personal. Antes de guardar se debe validar la disponibilidad.</p>
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-secondary" id="btnOpenMasiva" title="Genera varias programaciones a la vez a partir de grupos de personal.">
                <i class="fa-solid fa-layer-group"></i><span>Programación Masiva</span>
            </button>
            <button type="button" class="btn-page-primary" id="btnOpenCreateProgramacion" title="Registra una nueva programación en base a un grupo de personal.">
                <i class="fa-solid fa-plus"></i><span>Nueva Programación</span>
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
                <input type="text" id="searchProgramacionesInput" class="vehiculos-search-input" placeholder="Buscar por código o grupo..." autocomplete="off">
            </div>

            <div class="toolbar-filters">
                <div class="toolbar-filter">
                    <label for="filterEstadoProg">Estado:</label>
                    <select id="filterEstadoProg" class="toolbar-select" style="min-width: 130px;">
                        <option value="Todos">Todos</option>
                        <option value="Programada">Programada</option>
                        <option value="Finalizada">Finalizada</option>
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterTurnoProg">Turno:</label>
                    <select id="filterTurnoProg" class="toolbar-select" style="min-width: 120px;">
                        <option value="Todos">Todos</option>
                        @foreach ($turnos as $turno => $horario)
                            <option value="{{ $turno }}">{{ $turno }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="toolbar-filter">
                    <label for="filterZonaProg">Zona:</label>
                    <select id="filterZonaProg" class="toolbar-select" style="min-width: 160px;">
                        <option value="Todas">Todas</option>
                        @foreach ($zonas as $zona)
                            <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabla de programaciones (Yajra DataTables) -->
    <div class="app-card" style="padding: 1.25rem;">
        <div class="catalogos-table-wrap">
            <table id="programacionesTable" style="width: 100%;">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Grupo</th>
                        <th>Periodo</th>
                        <th>Turno</th>
                        <th>Zona</th>
                        <th>Vehículo</th>
                        <th style="text-align: center;">Días</th>
                        <th>Conductor</th>
                        <th>Ayudantes</th>
                        <th style="text-align: center;">Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <!-- Modal Nueva / Editar Programación -->
    <div class="modal-overlay" id="modalProgramacion" role="dialog" aria-modal="true" aria-labelledby="modalProgramacionTitle">
        <div class="modal-dialog-large" style="max-width: 760px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon"><i class="fa-solid fa-calendar-plus"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalProgramacionTitle">Nueva Programación</h2>
                        <p class="modal-subtitle-text">Genera la programación en base a un grupo de personal</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalProgramacion()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formProgramacion" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <input type="hidden" id="programacion_id" name="programacion_id">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="prog-form-row">
                        <div class="form-group-custom">
                            <label for="fecha_inicio" class="form-label-custom">Fecha de inicio <span class="req">*</span></label>
                            <input type="date" id="fecha_inicio" name="fecha_inicio" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha_inicio"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="fecha_fin" class="form-label-custom">Fecha de fin <span class="req">*</span></label>
                            <input type="date" id="fecha_fin" name="fecha_fin" class="form-control-custom" required>
                            <span class="form-error-text" id="err_fecha_fin"></span>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label for="grupo_personal_id" class="form-label-custom">Grupo de personal <span class="req">*</span></label>
                        <select id="grupo_personal_id" name="grupo_personal_id" class="form-control-custom" required>
                            <option value="">Buscar grupo de personal</option>
                            @foreach ($grupos as $grupo)
                                <option value="{{ $grupo['id'] }}">{{ $grupo['nombre'] }} — {{ $grupo['turno'] }} · {{ $grupo['zona_label'] }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_grupo_personal_id"></span>
                    </div>

                    <div class="prog-grupo-info" id="grupoInfo">
                        <div><small>Turno</small><span id="infoTurno">—</span></div>
                        <div><small>Zona</small><span id="infoZona">—</span></div>
                        <div><small>Vehículo</small><span id="infoVehiculo">—</span></div>
                    </div>

                    <div class="form-group-custom">
                        <label class="form-label-custom">Días <span class="req">*</span></label>
                        <div class="dias-selector" id="diasSelector">
                            @foreach ($dias as $numero => $nombreDia)
                                <div class="dia-chip">
                                    <input type="checkbox" id="dia_{{ $numero }}" name="dias[]" value="{{ $numero }}">
                                    <label for="dia_{{ $numero }}" title="{{ $nombreDia }}">{{ mb_substr($nombreDia, 0, 3) }}</label>
                                </div>
                            @endforeach
                        </div>
                        <span class="form-error-text" id="err_dias"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="conductor_id" class="form-label-custom">Conductor <span class="req">*</span></label>
                        <select id="conductor_id" name="conductor_id" class="form-control-custom" required>
                            <option value="">Buscar conductor por nombre o DNI</option>
                            @foreach ($conductores as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_conductor_id"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="ayudantes" class="form-label-custom">Ayudantes <span class="req">*</span></label>
                        <select id="ayudantes" name="ayudantes[]" class="form-control-custom" multiple required>
                            @foreach ($ayudantes as $p)
                                <option value="{{ $p->id }}">{{ $p->nombre_completo }} - {{ $p->dni }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_ayudantes"></span>
                    </div>

                    <div class="prog-resultado" id="resultadoProgramacion" role="status" aria-live="polite"></div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalProgramacion()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="button" class="btn-modal-validate" id="btnValidarProgramacion">
                        <i class="fa-solid fa-clipboard-check"></i><span>Validar Disponibilidad</span>
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveProgramacion" disabled>
                        <i class="fa-regular fa-floppy-disk"></i><span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Programación Masiva -->
    <div class="modal-overlay" id="modalMasiva" role="dialog" aria-modal="true" aria-labelledby="modalMasivaTitle">
        <div class="modal-dialog-large" style="max-width: 720px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon"><i class="fa-solid fa-layer-group"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalMasivaTitle">Programación Masiva</h2>
                        <p class="modal-subtitle-text">Genera una programación por cada grupo con los datos de su plantilla</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalMasiva()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formMasiva" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                    <div class="prog-form-row">
                        <div class="form-group-custom">
                            <label for="masiva_fecha_inicio" class="form-label-custom">Fecha de inicio <span class="req">*</span></label>
                            <input type="date" id="masiva_fecha_inicio" name="fecha_inicio" class="form-control-custom" required>
                            <span class="form-error-text" id="errm_fecha_inicio"></span>
                        </div>
                        <div class="form-group-custom">
                            <label for="masiva_fecha_fin" class="form-label-custom">Fecha de fin <span class="req">*</span></label>
                            <input type="date" id="masiva_fecha_fin" name="fecha_fin" class="form-control-custom" required>
                            <span class="form-error-text" id="errm_fecha_fin"></span>
                        </div>
                    </div>

                    <div class="form-group-custom">
                        <label for="masiva_grupos" class="form-label-custom" style="display: flex; justify-content: space-between;">
                            <span>Grupos de personal <span class="req">*</span></span>
                            <a href="#" id="btnSeleccionarTodosGrupos" style="font-weight: 700; color: #55733a;">Seleccionar todos</a>
                        </label>
                        <select id="masiva_grupos" name="grupos[]" class="form-control-custom" multiple required>
                            @foreach ($grupos as $grupo)
                                <option value="{{ $grupo['id'] }}">{{ $grupo['nombre'] }} — {{ $grupo['turno'] }} · {{ $grupo['zona_label'] }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="errm_grupos"></span>
                    </div>

                    <div class="prog-resultado" id="resultadoMasiva" role="status" aria-live="polite"></div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalMasiva()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="button" class="btn-modal-validate" id="btnValidarMasiva">
                        <i class="fa-solid fa-clipboard-check"></i><span>Validar Disponibilidad</span>
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveMasiva" disabled>
                        <i class="fa-regular fa-floppy-disk"></i><span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Historial de cambios -->
    <div class="modal-overlay" id="modalHistorial" role="dialog" aria-modal="true" aria-labelledby="modalHistorialTitle">
        <div class="modal-dialog-large" style="max-width: 620px;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalHistorialTitle">Historial de cambios</h2>
                        <p class="modal-subtitle-text" id="historialSubtitle">—</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalHistorial()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="modal-body-scroll" id="historialBody"></div>
            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" onclick="closeModalHistorial()">Cerrar</button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/es.js"></script>
<script>
    const GRUPOS = @json($grupos->keyBy('id'));
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    const urlBase = "{{ url('/programacion') }}";
    let programacionesTable = null;
    let enEdicion = false;

    // ---------- Popover de información ----------
    (function () {
        const btn = document.getElementById('programacionesInfoBtn');
        const pop = document.getElementById('programacionesInfoPopover');
        if (!btn || !pop) return;
        const setOpen = (open) => {
            pop.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        btn.addEventListener('click', (e) => { e.stopPropagation(); setOpen(!pop.classList.contains('is-open')); });
        document.addEventListener('click', (e) => { if (!pop.contains(e.target)) setOpen(false); });
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    })();

    const escapeHtml = (texto) => $('<div>').text(texto ?? '').html();
    const listaHtml = (items) => '<ul>' + items.map((i) => `<li>${escapeHtml(i)}</li>`).join('') + '</ul>';

    function hoy() {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }

    // Asegura que una opción exista en el select (p. ej. personal que ya no figura como activo).
    function asegurarOpcion(selector, id, label) {
        if (!id || $(`${selector} option[value="${id}"]`).length) return;
        $(selector).append($('<option>', { value: id, text: label, 'data-temporal': '1' }));
    }

    // =====================================================================
    // Programación individual
    // =====================================================================
    function limpiarErrores() {
        $('#formProgramacion .form-error-text').text('');
        $('#formProgramacion .form-control-custom').removeClass('is-invalid');
        $('#diasSelector').removeClass('is-invalid');
    }

    function mostrarResultado(selector, { valido, errores = [], avisos = [], sugerencias = [], mensajeOk = '' }) {
        const $box = $(selector).removeClass('is-error is-ok').addClass('is-visible');
        let html;
        if (valido) {
            $box.addClass('is-ok');
            html = `<div class="prog-resultado-title"><i class="fa-solid fa-circle-check"></i><span>${escapeHtml(mensajeOk)}</span></div>`;
        } else {
            $box.addClass('is-error');
            html = `<div class="prog-resultado-title"><i class="fa-solid fa-triangle-exclamation"></i><span>Hay errores que corregir</span></div>${listaHtml(errores)}`;
            if (sugerencias && sugerencias.length) {
                html += `<div class="prog-sugerencias-box">
                    <div class="prog-sugerencias-title"><i class="fa-solid fa-lightbulb"></i><span>Sugerencias:</span></div>
                    ${listaHtml(sugerencias)}
                </div>`;
            }
        }
        if (avisos.length) html += `<div class="prog-aviso"><strong>Aviso:</strong>${listaHtml(avisos)}</div>`;
        $box.html(html);

        const el = document.querySelector(selector);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function setValidado(validado) {
        $('#btnSaveProgramacion').prop('disabled', !validado);
        if (!validado) $('#resultadoProgramacion').removeClass('is-visible is-error is-ok').empty();
    }

    function llenarInfoGrupo(grupo) {
        $('#infoTurno').text(grupo ? `${grupo.turno} (${grupo.horario})` : '—');
        $('#infoZona').text(grupo ? grupo.zona_label : '—');
        $('#infoVehiculo').text(grupo ? grupo.vehiculo_label : '—');
    }

    function cargarPlantilla(grupo) {
        llenarInfoGrupo(grupo);
        $('#diasSelector input').prop('checked', false);
        if (!grupo) {
            $('#conductor_id').val('').trigger('change.select2');
            $('#ayudantes').val([]).trigger('change.select2');
            return;
        }
        (grupo.dias || []).forEach((d) => $(`#dia_${d}`).prop('checked', true));
        asegurarOpcion('#conductor_id', grupo.conductor_id, grupo.conductor_label);
        (grupo.ayudantes || []).forEach((a) => asegurarOpcion('#ayudantes', a.id, a.label));
        $('#conductor_id').val(grupo.conductor_id).trigger('change.select2');
        $('#ayudantes').val(grupo.ayudantes.map((a) => String(a.id))).trigger('change.select2');
    }

    function resetFormularioProgramacion() {
        $('#formProgramacion')[0].reset();
        $('#formProgramacion option[data-temporal="1"]').remove();
        $('#programacion_id').val('');
        $('#grupo_personal_id').prop('disabled', false).val('').trigger('change.select2');
        cargarPlantilla(null);
        limpiarErrores();
        setValidado(false);
    }

    function openModalProgramacion() { document.getElementById('modalProgramacion').classList.add('active'); }
    function closeModalProgramacion() { document.getElementById('modalProgramacion').classList.remove('active'); }

    function nuevaProgramacion() {
        enEdicion = false;
        resetFormularioProgramacion();
        $('#fecha_inicio, #fecha_fin').attr('min', hoy());
        $('#modalProgramacionTitle').text('Nueva Programación');
        openModalProgramacion();
    }

    function editarProgramacion(p) {
        enEdicion = true;
        resetFormularioProgramacion();

        $('#fecha_inicio, #fecha_fin').removeAttr('min');
        $('#programacion_id').val(p.id);
        $('#fecha_inicio').val(p.fecha_inicio);
        $('#fecha_fin').val(p.fecha_fin);

        // El grupo no se cambia al modificar: solo se muestra el de origen.
        $('#grupo_personal_id option[data-temporal="1"]').remove();
        asegurarOpcion('#grupo_personal_id', p.grupo_personal_id || -1, p.grupo_nombre);
        $('#grupo_personal_id').val(p.grupo_personal_id || -1).prop('disabled', true).trigger('change.select2');
        llenarInfoGrupo({ turno: p.turno, horario: p.horario, zona_label: p.zona_label, vehiculo_label: p.vehiculo_label });

        (p.dias || []).forEach((d) => $(`#dia_${d}`).prop('checked', true));
        asegurarOpcion('#conductor_id', p.conductor_id, p.conductor_label);
        (p.ayudantes || []).forEach((a) => asegurarOpcion('#ayudantes', a.id, a.label));
        $('#conductor_id').val(p.conductor_id).trigger('change.select2');
        $('#ayudantes').val(p.ayudantes.map((a) => String(a.id))).trigger('change.select2');

        setValidado(false);
        $('#modalProgramacionTitle').text(`Modificar Programación ${p.codigo}`);
        openModalProgramacion();
    }

    function mostrarErroresCampos(errs, prefijo = 'err_') {
        for (const key in errs) {
            const campo = key.split('.')[0];
            const $err = $(`#${prefijo}${campo}`);
            if (!$err.text()) $err.text(errs[key][0]);
            $(`#${campo}`).addClass('is-invalid');
            if (campo === 'dias') $('#diasSelector').addClass('is-invalid');
        }
    }

    // Datos del formulario; en modo edición el select de grupo está deshabilitado y no se envía.
    const datosProgramacion = () => $('#formProgramacion').serialize();

    function validarDisponibilidad() {
        limpiarErrores();
        setValidado(false);

        const $btn = $('#btnValidarProgramacion');
        const html = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Validando...</span>');

        $.ajax({
            url: `${urlBase}/validar`,
            type: 'POST',
            data: datosProgramacion(),
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                mostrarResultado('#resultadoProgramacion', {
                    valido: res.valido,
                    errores: res.errores,
                    avisos: res.avisos,
                    sugerencias: res.sugerencias || [],
                    mensajeOk: `Disponibilidad confirmada: ${res.total_fechas} fecha(s) a programar. Ya puede guardar.`
                });
                $('#btnSaveProgramacion').prop('disabled', !res.valido);
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    mostrarErroresCampos((xhr.responseJSON && xhr.responseJSON.errors) || {});
                } else {
                    Swal.fire('Error', 'No se pudo validar la disponibilidad.', 'error');
                }
            },
            complete: function () { $btn.prop('disabled', false).html(html); }
        });
    }

    function guardarProgramacion() {
        limpiarErrores();

        const $btn = $('#btnSaveProgramacion');
        const html = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

        const id = $('#programacion_id').val();

        $.ajax({
            url: id ? `${urlBase}/${id}` : urlBase,
            type: id ? 'PUT' : 'POST',
            data: datosProgramacion(),
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                closeModalProgramacion();
                programacionesTable.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 2000, showConfirmButton: false });
            },
            error: function (xhr) {
                const json = xhr.responseJSON || {};
                if (xhr.status === 422 && json.errores) {
                    mostrarResultado('#resultadoProgramacion', {
                        valido: false,
                        errores: json.errores,
                        sugerencias: json.sugerencias || []
                    });
                } else if (xhr.status === 422) {
                    mostrarErroresCampos(json.errors || {});
                    if (json.message && !json.errors) Swal.fire('Atención', json.message, 'warning');
                } else {
                    Swal.fire('Error', 'Ocurrió un error al guardar la programación.', 'error');
                }
            },
            complete: function () { $btn.html(html); }
        });
    }

    // =====================================================================
    // Programación masiva
    // =====================================================================
    function openModalMasiva() { document.getElementById('modalMasiva').classList.add('active'); }
    function closeModalMasiva() { document.getElementById('modalMasiva').classList.remove('active'); }

    function limpiarErroresMasiva() {
        $('#formMasiva .form-error-text').text('');
        $('#formMasiva .form-control-custom').removeClass('is-invalid');
    }

    function setValidadoMasiva(validado) {
        $('#btnSaveMasiva').prop('disabled', !validado);
        if (!validado) $('#resultadoMasiva').removeClass('is-visible is-error is-ok').empty();
    }

    function mostrarResultadoMasiva(res) {
        const $box = $('#resultadoMasiva').removeClass('is-error is-ok').addClass('is-visible is-' + (res.valido ? 'ok' : 'error'));
        const titulo = res.valido
            ? `<div class="prog-resultado-title"><i class="fa-solid fa-circle-check"></i><span>Disponibilidad confirmada para ${res.resultados.length} grupo(s). Ya puede guardar.</span></div>`
            : '<div class="prog-resultado-title"><i class="fa-solid fa-triangle-exclamation"></i><span>Hay errores que corregir en la programación masiva:</span></div>';

        const detalle = res.resultados.map((r) => {
            let h = `<div class="prog-grupo-resultado"><strong>${escapeHtml(r.grupo)}</strong> — `;
            h += r.errores.length ? '<span style="font-weight:700; color:#ffffff;">con inconsistencias</span>' : `${r.total_fechas} fecha(s)`;
            if (r.errores.length) h += listaHtml(r.errores);
            if (r.sugerencias && r.sugerencias.length) {
                h += `<div class="prog-sugerencias-box">
                    <div class="prog-sugerencias-title"><i class="fa-solid fa-lightbulb"></i><span>Sugerencias:</span></div>
                    ${listaHtml(r.sugerencias)}
                </div>`;
            }
            if (r.avisos.length) h += `<div class="prog-aviso"><strong>Aviso:</strong>${listaHtml(r.avisos)}</div>`;
            return h + '</div>';
        }).join('');

        $box.html(titulo + detalle);

        const el = document.getElementById('resultadoMasiva');
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function validarMasiva() {
        limpiarErroresMasiva();
        setValidadoMasiva(false);

        const $btn = $('#btnValidarMasiva');
        const html = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Validando...</span>');

        $.ajax({
            url: `${urlBase}/masiva/validar`,
            type: 'POST',
            data: $('#formMasiva').serialize(),
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                mostrarResultadoMasiva(res);
                $('#btnSaveMasiva').prop('disabled', !res.valido);
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    mostrarErroresCampos((xhr.responseJSON && xhr.responseJSON.errors) || {}, 'errm_');
                } else {
                    Swal.fire('Error', 'No se pudo validar la disponibilidad.', 'error');
                }
            },
            complete: function () { $btn.prop('disabled', false).html(html); }
        });
    }

    function guardarMasiva() {
        const $btn = $('#btnSaveMasiva');
        const html = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

        $.ajax({
            url: `${urlBase}/masiva`,
            type: 'POST',
            data: $('#formMasiva').serialize(),
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                closeModalMasiva();
                programacionesTable.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Guardado', text: res.message, timer: 2000, showConfirmButton: false });
            },
            error: function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Ocurrió un error al guardar las programaciones.';
                Swal.fire('Atención', msg, 'warning');
                setValidadoMasiva(false);
            },
            complete: function () { $btn.html(html); }
        });
    }

    // =====================================================================
    // Acciones de la tabla
    // =====================================================================
    function accionConConfirmacion({ titulo, texto, icono, color, boton, url, tipo, exito }) {
        Swal.fire({
            title: titulo, text: texto, icon: icono, showCancelButton: true,
            confirmButtonColor: color, cancelButtonColor: '#64748b',
            confirmButtonText: boton, cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;

            $.ajax({
                url: url,
                type: tipo,
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: exito, text: res.message, timer: 1800, showConfirmButton: false });
                    programacionesTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Atención', (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo completar la acción.', 'warning');
                }
            });
        });
    }

    function openModalHistorial() { document.getElementById('modalHistorial').classList.add('active'); }
    function closeModalHistorial() { document.getElementById('modalHistorial').classList.remove('active'); }

    function verHistorial(id, codigo) {
        $('#historialSubtitle').text(codigo);
        $('#historialBody').html('<p style="color:#7A7A5C;"><i class="fa-solid fa-spinner fa-spin"></i> Cargando...</p>');
        openModalHistorial();

        $.get(`${urlBase}/${id}/historial`, function (res) {
            if (!res.eventos.length) {
                $('#historialBody').html('<p style="color:#7A7A5C;">Sin registros de cambios.</p>');
                return;
            }
            $('#historialBody').html(res.eventos.map((e) => `
                <div class="historial-item">
                    <div class="historial-item-head"><strong>${escapeHtml(e.accion)}</strong><span>${escapeHtml(e.fecha)} · ${escapeHtml(e.usuario)}</span></div>
                    <div class="historial-item-detalle">${escapeHtml(e.detalle)}</div>
                </div>`).join(''));
        }).fail(function () {
            $('#historialBody').html('<p style="color:#b91c1c;">No se pudo cargar el historial.</p>');
        });
    }

    $(document).ready(function () {
        if ($.fn.select2) {
            const base = { width: '100%', language: 'es' };
            const enModal = { ...base, dropdownParent: $('#modalProgramacion') };
            $('#grupo_personal_id').select2({ ...enModal, placeholder: 'Buscar grupo de personal', allowClear: true });
            $('#conductor_id').select2({ ...enModal, placeholder: 'Buscar conductor por nombre o DNI', allowClear: true });
            $('#ayudantes').select2({ ...enModal, placeholder: 'Buscar y seleccionar ayudantes' });
            $('#masiva_grupos').select2({ ...base, dropdownParent: $('#modalMasiva'), placeholder: 'Seleccione los grupos' });
        }

        programacionesTable = $('#programacionesTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[0, 'desc']],
            ajax: {
                url: "{{ route('programacion.data') }}",
                data: function (d) {
                    d.estado = $('#filterEstadoProg').val();
                    d.turno = $('#filterTurnoProg').val();
                    d.zona_id = $('#filterZonaProg').val();
                }
            },
            columns: [
                { data: 'codigo', name: 'codigo' },
                { data: 'grupo_nombre', name: 'grupo_nombre' },
                { data: 'periodo', name: 'periodo', searchable: false },
                { data: 'turno', name: 'turno', searchable: false },
                { data: 'zona_nombre', name: 'zona_nombre', orderable: false, searchable: false },
                { data: 'vehiculo_placa', name: 'vehiculo_placa', orderable: false, searchable: false },
                { data: 'dias_chips', name: 'dias_chips', orderable: false, searchable: false, className: 'text-center' },
                { data: 'conductor_nombre', name: 'conductor_nombre', orderable: false, searchable: false },
                { data: 'ayudantes_nombres', name: 'ayudantes_nombres', orderable: false, searchable: false },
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
                zeroRecords: "No se encontraron programaciones",
                emptyTable: "Aún no hay programaciones generadas",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });

        $('#filterEstadoProg, #filterTurnoProg, #filterZonaProg').on('change', () => programacionesTable.ajax.reload());

        let timerBusqueda = null;
        document.getElementById('searchProgramacionesInput').addEventListener('input', function () {
            clearTimeout(timerBusqueda);
            timerBusqueda = setTimeout(() => programacionesTable.search(this.value).draw(), 300);
        });

        // Botones del encabezado y de la tabla
        $('#btnOpenCreateProgramacion').on('click', nuevaProgramacion);
        $('#btnOpenMasiva').on('click', function () {
            $('#formMasiva')[0].reset();
            $('#masiva_grupos').val([]).trigger('change.select2');
            $('#masiva_fecha_inicio, #masiva_fecha_fin').attr('min', hoy());
            limpiarErroresMasiva();
            setValidadoMasiva(false);
            openModalMasiva();
        });

        $(document).on('click', '.btn-editar-programacion', function () {
            let data = $(this).data('programacion');
            if (typeof data === 'string') { try { data = JSON.parse(data); } catch (e) {} }
            editarProgramacion(data);
        });

        $(document).on('click', '.btn-historial-programacion', function () {
            verHistorial($(this).data('id'), $(this).data('nombre'));
        });

        $(document).on('click', '.btn-finalizar-programacion', function () {
            const id = $(this).data('id');
            accionConConfirmacion({
                titulo: '¿Finalizar programación?',
                texto: `La programación ${$(this).data('nombre')} pasará a estado Finalizada y ya no podrá modificarse ni eliminarse.`,
                icono: 'question', color: '#16a34a', boton: 'Sí, finalizar',
                url: `${urlBase}/${id}/finalizar`, tipo: 'PATCH', exito: 'Finalizada'
            });
        });

        $(document).on('click', '.btn-eliminar-programacion', function () {
            const id = $(this).data('id');
            accionConConfirmacion({
                titulo: '¿Eliminar programación?',
                texto: `¿Está seguro de eliminar la programación ${$(this).data('nombre')}? Esta acción no se puede deshacer.`,
                icono: 'warning', color: '#ef4444', boton: 'Sí, eliminar',
                url: `${urlBase}/${id}`, tipo: 'DELETE', exito: 'Eliminada'
            });
        });

        // Al elegir un grupo se precargan sus datos (el usuario puede cambiarlos antes de generar).
        $('#grupo_personal_id').on('change', function () {
            if (enEdicion) return;
            cargarPlantilla(GRUPOS[$(this).val()] || null);
            setValidado(false);
        });

        // Cualquier cambio invalida la validación previa.
        $('#formProgramacion').on('input change', 'input, select', function (e) {
            if (e.target.id === 'grupo_personal_id') return;
            setValidado(false);
        });
        $('#formMasiva').on('input change', 'input, select', () => setValidadoMasiva(false));

        $('#btnValidarProgramacion').on('click', validarDisponibilidad);
        $('#formProgramacion').on('submit', function (e) { e.preventDefault(); guardarProgramacion(); });

        $('#btnValidarMasiva').on('click', validarMasiva);
        $('#formMasiva').on('submit', function (e) { e.preventDefault(); guardarMasiva(); });
        $('#btnSeleccionarTodosGrupos').on('click', function (e) {
            e.preventDefault();
            $('#masiva_grupos').val(Object.keys(GRUPOS)).trigger('change');
        });

        // Cerrar con clic en el fondo o con Escape
        ['modalProgramacion', 'modalMasiva', 'modalHistorial'].forEach((id) => {
            $(`#${id}`).on('click', function (e) { if (e.target === this) this.classList.remove('active'); });
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') $('.modal-overlay.active').removeClass('active');
        });
    });
</script>
@endpush
