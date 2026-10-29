@extends('layouts.app')

@section('title', 'Dashboard General - EcoRutas')

@push('styles')
    <style>
        /* Encabezado General del Dashboard */
        .dashboard-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .dashboard-title-group h1 {
            font-size: 1.45rem;
            font-weight: 700;
            color: #0284c7;
            margin: 0;
            line-height: 1.2;
        }

        .dashboard-title-group p {
            font-size: 0.85rem;
            color: #64748b;
            margin: 0.25rem 0 0 0;
        }

        .btn-ir-programacion {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 0.6rem 1.15rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.88rem;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .btn-ir-programacion:hover {
            background-color: #0369a1;
            color: #ffffff;
            transform: translateY(-1px);
        }

        /* 4 Tarjetas de Métricas de Encabezado */
        .dash-metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.1rem;
            margin-bottom: 1.25rem;
        }

        @media (max-width: 992px) {
            .dash-metrics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 576px) {
            .dash-metrics-grid {
                grid-template-columns: 1fr;
            }
        }

        .dash-metric-card {
            border-radius: 10px;
            padding: 1.15rem 1.25rem;
            color: #ffffff;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 95px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        .dash-metric-card.blue {
            background-color: #0284c7;
        }

        .dash-metric-card.green {
            background-color: #16a34a;
        }

        .dash-metric-card.red {
            background-color: #dc2626;
        }

        .dash-metric-card.amber {
            background-color: #f59e0b;
        }

        .dash-metric-val {
            font-size: 1.9rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.35rem;
        }

        .dash-metric-label {
            font-size: 0.86rem;
            font-weight: 600;
            opacity: 0.95;
            letter-spacing: 0.01em;
        }

        .dash-metric-watermark {
            position: absolute;
            right: 0.85rem;
            top: 50%;
            transform: translateY(-50%);
            font-size: 3rem;
            opacity: 0.22;
            pointer-events: none;
        }

        /* Barra de Filtros */
        .dash-filter-card {
            background: #ffffff;
            border: 1px solid var(--border-color, #e2e8f0);
            border-radius: 10px;
            padding: 0.9rem 1.25rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }

        [data-theme="dark"] .dash-filter-card {
            background: #1e293b;
            border-color: #334155;
        }

        .dash-filter-form {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .filter-field-group {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .filter-field-group label {
            font-weight: 700;
            font-size: 0.88rem;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin: 0;
            white-space: nowrap;
        }

        [data-theme="dark"] .filter-field-group label {
            color: #cbd5e1;
        }

        .dash-input-control {
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 0.45rem 0.75rem;
            font-size: 0.88rem;
            background: #ffffff;
            color: #1e293b;
            outline: none;
            min-width: 170px;
        }

        [data-theme="dark"] .dash-input-control {
            background: #0f172a;
            border-color: #334155;
            color: #f8fafc;
        }

        .btn-dash-search {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 0.48rem 1.25rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-dash-search:hover {
            background-color: #0369a1;
        }

        /* Grilla de Zonas / Programaciones */
        .dash-zones-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
            gap: 1.25rem;
        }

        .zone-dash-card {
            background: #ffffff;
            border-radius: 10px;
            border: 1px solid var(--border-color, #e2e8f0);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .zone-dash-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        }

        [data-theme="dark"] .zone-dash-card {
            background: #1e293b;
            border-color: #334155;
        }

        .zone-card-topbar {
            padding: 0.65rem 1rem;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .zone-card-topbar.complete {
            background-color: #16a34a;
        }

        .zone-card-topbar.incomplete {
            background-color: #dc2626;
        }

        .zone-card-body {
            padding: 1.1rem 1.15rem;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            flex: 1;
        }

        .zone-cols-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.5rem;
            text-align: center;
        }

        .zone-col-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
        }

        .zone-col-icon {
            font-size: 1.1rem;
            color: #0284c7;
        }

        .zone-col-label {
            font-size: 0.75rem;
            color: #64748b;
            font-weight: 600;
            text-transform: capitalize;
        }

        .zone-col-value {
            font-size: 0.88rem;
            font-weight: 700;
            color: #1e293b;
        }

        [data-theme="dark"] .zone-col-value {
            color: #f1f5f9;
        }

        .zone-status-badge-wrap {
            display: flex;
            justify-content: center;
            margin: 0.2rem 0;
        }

        .badge-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.35rem 1.25rem;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 0.85rem;
            color: #ffffff;
        }

        .badge-status-pill.complete {
            background-color: #16a34a;
        }

        .badge-status-pill.incomplete {
            background-color: #dc2626;
        }

        .zone-attendance-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.65rem;
        }

        .att-badge-box {
            padding: 0.45rem 0.5rem;
            border-radius: 6px;
            text-align: center;
            font-weight: 700;
            font-size: 0.82rem;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .att-badge-box.green {
            background-color: #16a34a;
        }

        .att-badge-box.red {
            background-color: #dc2626;
        }

        .btn-ver-detalles {
            width: 100%;
            background-color: #0284c7;
            color: #ffffff;
            border: none;
            padding: 0.55rem;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.88rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            transition: background 0.15s ease;
        }

        .btn-ver-detalles:hover {
            background-color: #0369a1;
        }

        .empty-dash-state {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3.5rem 1.5rem;
            background: #ffffff;
            border-radius: 10px;
            border: 1px dashed #cbd5e1;
        }

        [data-theme="dark"] .empty-dash-state {
            background: #1e293b;
            border-color: #334155;
        }

        /* Modal Detalles y Cambio de Personal */
        .crew-member-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.85rem 1rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.65rem;
            background: #f8fafc;
        }

        [data-theme="dark"] .crew-member-card {
            background: #0f172a;
            border-color: #334155;
        }

        .crew-info-left {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .crew-role-pill {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: 4px;
            display: inline-block;
            width: fit-content;
        }

        .crew-role-pill.conductor {
            background: #e0f2fe;
            color: #0284c7;
        }

        .crew-role-pill.ayudante {
            background: #f3e8ff;
            color: #9333ea;
        }

        .crew-status-badge {
            font-size: 0.78rem;
            font-weight: 700;
            padding: 0.25rem 0.6rem;
            border-radius: 6px;
        }

        .crew-status-badge.presente {
            background: #dcfce7;
            color: #15803d;
        }

        .crew-status-badge.faltante {
            background: #fee2e2;
            color: #b91c1c;
        }

        .btn-cambiar-personal {
            background: #f59e0b;
            color: #ffffff;
            border: none;
            padding: 0.35rem 0.75rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: background 0.15s ease;
        }

        .btn-cambiar-personal:hover {
            background: #d97706;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="dashboard-header-row">
        <div class="dashboard-title-group">
            <h1>Dashboard General</h1>
            <p>Monitoreo y gestión de programaciones en tiempo real</p>
        </div>
        <div>
            <a href="{{ route('programacion.index') }}" class="btn-ir-programacion">
                <i class="fa-solid fa-calendar-days"></i>
                <span>Ir al Módulo de Programación</span>
            </a>
        </div>
    </div>

    <!-- 4 Tarjetas de Métricas -->
    <div class="dash-metrics-grid">
        <!-- 1. Total Programaciones -->
        <div class="dash-metric-card blue">
            <div>
                <div class="dash-metric-val" id="metricTotal">{{ $stats['total'] }}</div>
                <div class="dash-metric-label">Total Programaciones</div>
            </div>
            <div class="dash-metric-watermark">
                <i class="fa-solid fa-calendar-check"></i>
            </div>
        </div>

        <!-- 2. Programaciones Completas -->
        <div class="dash-metric-card green">
            <div>
                <div class="dash-metric-val" id="metricCompletas">{{ $stats['completas'] }}</div>
                <div class="dash-metric-label">Programaciones Completas</div>
            </div>
            <div class="dash-metric-watermark">
                <i class="fa-solid fa-circle-check"></i>
            </div>
        </div>

        <!-- 3. Programaciones Incompletas -->
        <div class="dash-metric-card red">
            <div>
                <div class="dash-metric-val" id="metricIncompletas">{{ $stats['incompletas'] }}</div>
                <div class="dash-metric-label">Programaciones Incompletas</div>
            </div>
            <div class="dash-metric-watermark">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
        </div>

        <!-- 4. Personal Faltante -->
        <div class="dash-metric-card amber">
            <div>
                <div class="dash-metric-val" id="metricFaltantes">{{ $stats['faltantes'] }}</div>
                <div class="dash-metric-label">Personal Faltante</div>
            </div>
            <div class="dash-metric-watermark">
                <i class="fa-solid fa-user-clock"></i>
            </div>
        </div>
    </div>

    <!-- Barra de Filtros (Fecha, Turno, Buscar) -->
    <div class="dash-filter-card">
        <form id="filterForm" class="dash-filter-form" onsubmit="event.preventDefault(); aplicarFiltro();">
            <div class="filter-field-group">
                <label for="filtroFecha">
                    <i class="fa-regular fa-calendar" style="color: #0284c7;"></i>
                    <span>Fecha:</span>
                </label>
                <input type="date" id="filtroFecha" name="fecha" class="dash-input-control" value="{{ $fecha }}">
            </div>

            <div class="filter-field-group">
                <label for="filtroTurno">
                    <i class="fa-solid fa-list-ul" style="color: #0284c7;"></i>
                    <span>Turno:</span>
                </label>
                <select id="filtroTurno" name="turno" class="dash-input-control">
                    <option value="Todos" {{ $turnoSeleccionado === 'Todos' ? 'selected' : '' }}>Todos los turnos</option>
                    @foreach ($turnos as $t)
                        <option value="{{ $t }}" {{ $turnoSeleccionado === $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="btn-dash-search" id="btnBuscar">
                <i class="fa-solid fa-magnifying-glass"></i>
                <span>Buscar</span>
            </button>
        </form>
    </div>

    <!-- Grilla de Tarjetas por Zona -->
    <div class="dash-zones-grid" id="zonesGridContainer">
        @forelse ($cards as $card)
            <div class="zone-dash-card" id="card_detalle_{{ $card['detalle_id'] }}">
                <div class="zone-card-topbar {{ $card['es_completo'] ? 'complete' : 'incomplete' }}">
                    <i class="fa-solid fa-location-dot"></i>
                    <span>Zona {{ $card['zona_nombre'] }}</span>
                </div>
                <div class="zone-card-body">
                    <div class="zone-cols-row">
                        <div class="zone-col-item">
                            <i class="fa-regular fa-clock zone-col-icon"></i>
                            <span class="zone-col-label">Turno</span>
                            <span class="zone-col-value">{{ $card['turno'] }}</span>
                        </div>
                        <div class="zone-col-item">
                            <i class="fa-solid fa-users zone-col-icon"></i>
                            <span class="zone-col-label">Grupo</span>
                            <span class="zone-col-value">{{ $card['grupo_nombre'] }}</span>
                        </div>
                        <div class="zone-col-item">
                            <i class="fa-solid fa-truck zone-col-icon"></i>
                            <span class="zone-col-label">Vehículo</span>
                            <span class="zone-col-value">{{ $card['vehiculo_placa'] }}</span>
                        </div>
                    </div>

                    <div class="zone-status-badge-wrap">
                        @if ($card['es_completo'])
                            <span class="badge-status-pill complete">
                                <i class="fa-solid fa-check"></i>
                                <span>Completo</span>
                            </span>
                        @else
                            <span class="badge-status-pill incomplete">
                                <i class="fa-solid fa-exclamation"></i>
                                <span>Incompleto</span>
                            </span>
                        @endif
                    </div>

                    <div class="zone-attendance-row">
                        <div class="att-badge-box green">
                            <i class="fa-solid fa-user"></i>
                            <span>{{ $card['presentes_count'] }} Presentes</span>
                        </div>
                        <div class="att-badge-box red">
                            <i class="fa-solid fa-user"></i>
                            <span>{{ $card['faltantes_count'] }} Faltantes</span>
                        </div>
                    </div>

                    <button type="button" class="btn-ver-detalles" onclick="verDetalles({{ $card['detalle_id'] }})">
                        <i class="fa-regular fa-eye"></i>
                        <span>Ver Detalles</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="empty-dash-state" id="emptyStateMsg">
                <i class="fa-regular fa-calendar-xmark" style="font-size: 2.5rem; color: #94a3b8; margin-bottom: 0.75rem;"></i>
                <h3 style="font-size: 1.1rem; color: #475569; margin: 0 0 0.5rem 0;">No se encontraron programaciones</h3>
                <p style="font-size: 0.88rem; color: #64748b; margin: 0;">No existen rutas programadas para la fecha y turno seleccionados.</p>
            </div>
        @endforelse
    </div>

    <!-- Modal Ver Detalles de Programación -->
    <div class="modal-overlay" id="modalDetalles" role="dialog" aria-modal="true" aria-labelledby="modalDetallesTitle">
        <div class="modal-dialog-large" style="max-width: 620px; border-radius: 12px; overflow: hidden;">
            <div style="background-color: #0284c7; color: #ffffff; padding: 1rem 1.25rem; display: flex; align-items: center; justify-content: space-between;">
                <h2 style="margin: 0; font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;" id="modalDetallesTitle">
                    <i class="fa-solid fa-circle-info"></i>
                    <span id="modalDetalleZonaNombre">Detalle de Zona</span>
                </h2>
                <button type="button" class="btn-close-custom" onclick="closeModalDetalles()" aria-label="Cerrar modal" style="background: none; border: none; color: #ffffff; font-size: 1.25rem; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div style="padding: 1.25rem; background: #ffffff; max-height: 80vh; overflow-y: auto;">
                <!-- Ficha informativa de la zona -->
                <div style="background: #f1f5f9; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.2rem; font-size: 0.86rem; display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                    <div><strong>Fecha:</strong> <span id="mdFecha">—</span></div>
                    <div><strong>Turno:</strong> <span id="mdTurno">—</span></div>
                    <div><strong>Grupo:</strong> <span id="mdGrupo">—</span></div>
                    <div><strong>Vehículo:</strong> <span id="mdVehiculo">—</span></div>
                </div>

                <div style="margin-bottom: 0.85rem; display: flex; align-items: center; justify-content: space-between;">
                    <h3 style="font-size: 0.95rem; font-weight: 700; color: #1e293b; margin: 0;">
                        Personal Asignado y Asistencia
                    </h3>
                    <div id="mdBadgeResumen"></div>
                </div>

                <!-- Lista de Conductor y Ayudantes -->
                <div id="crewMembersList">
                    <!-- Dinámico vía JS -->
                </div>
            </div>

            <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                <button type="button" class="btn-modal-cancel-red" onclick="closeModalDetalles()" style="background-color: #64748b;">
                    <span>Cerrar</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Reemplazar Personal -->
    <div class="modal-overlay" id="modalReemplazar" role="dialog" aria-modal="true" aria-labelledby="modalReemplazarTitle" style="z-index: 1060;">
        <div class="modal-dialog-large" style="max-width: 500px; border-radius: 12px; overflow: hidden;">
            <div style="background-color: #0284c7; color: #ffffff; padding: 1rem 1.25rem; display: flex; align-items: center; justify-content: space-between;">
                <h2 style="margin: 0; font-size: 1.1rem; font-weight: 700; display: flex; align-items: center; gap: 0.5rem;" id="modalReemplazarTitle">
                    <i class="fa-solid fa-user-pen"></i>
                    <span>Cambiar Personal por Faltante</span>
                </h2>
                <button type="button" class="btn-close-custom" onclick="closeModalReemplazar()" aria-label="Cerrar modal" style="background: none; border: none; color: #ffffff; font-size: 1.25rem; cursor: pointer;">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formReemplazar" novalidate onsubmit="event.preventDefault(); guardarCambioPersonal();" style="display: flex; flex-direction: column; background: #ffffff;">
                <input type="hidden" id="rp_detalle_id">
                <input type="hidden" id="rp_id_anterior">
                <input type="hidden" id="rp_rol">

                <div style="padding: 1.25rem; display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label class="form-label-custom">Personal a Reemplazar</label>
                        <input type="text" id="rp_nombre_anterior" class="form-control-custom" readonly style="background: #f1f5f9; font-weight: 700;">
                    </div>

                    <div>
                        <label for="rp_id_nuevo" class="form-label-custom">Personal Disponible <span class="req">*</span></label>
                        <select id="rp_id_nuevo" class="form-control-custom" required>
                            <option value="">Seleccione un colaborador disponible...</option>
                        </select>
                        <span class="form-error-text" id="err_rp_nuevo" style="display: none; color: #dc2626; font-size: 0.8rem; margin-top: 0.2rem;"></span>
                    </div>

                    <div>
                        <label for="rp_motivo" class="form-label-custom">Motivo del Cambio <span class="req">*</span></label>
                        <select id="rp_motivo" class="form-control-custom" required>
                            <option value="">Seleccione un motivo...</option>
                            @foreach ($motivos as $m)
                                <option value="{{ $m->nombre }}">{{ $m->nombre }}</option>
                            @endforeach
                        </select>
                        <span class="form-error-text" id="err_rp_motivo" style="display: none; color: #dc2626; font-size: 0.8rem; margin-top: 0.2rem;"></span>
                    </div>

                    <div>
                        <label for="rp_descripcion" class="form-label-custom">Observación adicional</label>
                        <input type="text" id="rp_descripcion" class="form-control-custom" placeholder="Detalle adicional sobre el cambio (opcional)">
                    </div>
                </div>

                <div style="padding: 0.85rem 1.25rem; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 0.75rem;">
                    <button type="button" class="btn-modal-cancel-red" onclick="closeModalReemplazar()">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" class="btn-modal-save-blue" id="btnConfirmarReemplazo">
                        <i class="fa-regular fa-floppy-disk"></i>
                        <span>Confirmar Cambio</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let currentDetalleData = null;

        function aplicarFiltro() {
            const fecha = $('#filtroFecha').val();
            const turno = $('#filtroTurno').val();
            const btn = $('#btnBuscar');

            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Buscando...');

            $.ajax({
                url: "{{ route('dashboard') }}",
                method: 'GET',
                data: { fecha: fecha, turno: turno },
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i> Buscar');
                    if (res.success) {
                        $('#metricTotal').text(res.stats.total);
                        $('#metricCompletas').text(res.stats.completas);
                        $('#metricIncompletas').text(res.stats.incompletas);
                        $('#metricFaltantes').text(res.stats.faltantes);

                        renderCards(res.cards);
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i> Buscar');
                    AppAlert.error('Ocurrió un error al cargar la información del dashboard.');
                }
            });
        }

        function renderCards(cards) {
            const container = $('#zonesGridContainer');
            container.empty();

            if (!cards || cards.length === 0) {
                container.html(`
                    <div class="empty-dash-state" id="emptyStateMsg">
                        <i class="fa-regular fa-calendar-xmark" style="font-size: 2.5rem; color: #94a3b8; margin-bottom: 0.75rem;"></i>
                        <h3 style="font-size: 1.1rem; color: #475569; margin: 0 0 0.5rem 0;">No se encontraron programaciones</h3>
                        <p style="font-size: 0.88rem; color: #64748b; margin: 0;">No existen rutas programadas para la fecha y turno seleccionados.</p>
                    </div>
                `);
                return;
            }

            cards.forEach(card => {
                const isComplete = card.es_completo;
                const topbarClass = isComplete ? 'complete' : 'incomplete';
                const statusBadge = isComplete
                    ? `<span class="badge-status-pill complete"><i class="fa-solid fa-check"></i> Completo</span>`
                    : `<span class="badge-status-pill incomplete"><i class="fa-solid fa-exclamation"></i> Incompleto</span>`;

                const html = `
                    <div class="zone-dash-card" id="card_detalle_${card.detalle_id}">
                        <div class="zone-card-topbar ${topbarClass}">
                            <i class="fa-solid fa-location-dot"></i>
                            <span>Zona ${card.zona_nombre}</span>
                        </div>
                        <div class="zone-card-body">
                            <div class="zone-cols-row">
                                <div class="zone-col-item">
                                    <i class="fa-regular fa-clock zone-col-icon"></i>
                                    <span class="zone-col-label">Turno</span>
                                    <span class="zone-col-value">${card.turno}</span>
                                </div>
                                <div class="zone-col-item">
                                    <i class="fa-solid fa-users zone-col-icon"></i>
                                    <span class="zone-col-label">Grupo</span>
                                    <span class="zone-col-value">${card.grupo_nombre}</span>
                                </div>
                                <div class="zone-col-item">
                                    <i class="fa-solid fa-truck zone-col-icon"></i>
                                    <span class="zone-col-label">Vehículo</span>
                                    <span class="zone-col-value">${card.vehiculo_placa}</span>
                                </div>
                            </div>

                            <div class="zone-status-badge-wrap">
                                ${statusBadge}
                            </div>

                            <div class="zone-attendance-row">
                                <div class="att-badge-box green">
                                    <i class="fa-solid fa-user"></i>
                                    <span>${card.presentes_count} Presentes</span>
                                </div>
                                <div class="att-badge-box red">
                                    <i class="fa-solid fa-user"></i>
                                    <span>${card.faltantes_count} Faltantes</span>
                                </div>
                            </div>

                            <button type="button" class="btn-ver-detalles" onclick="verDetalles(${card.detalle_id})">
                                <i class="fa-regular fa-eye"></i>
                                <span>Ver Detalles</span>
                            </button>
                        </div>
                    </div>
                `;
                container.append(html);
            });
        }

        function verDetalles(detalleId) {
            AppAlert.loading('Cargando detalles...', 'Obteniendo personal y asistencia de la zona');

            $.ajax({
                url: `/dashboard/detalles/${detalleId}`,
                method: 'GET',
                dataType: 'json',
                success: function(res) {
                    AppAlert.closeLoading();
                    if (res.success && res.data) {
                        currentDetalleData = res.data;
                        poblarModalDetalles(res.data);
                        $('#modalDetalles').addClass('active');
                    }
                },
                error: function(xhr) {
                    AppAlert.closeLoading();
                    AppAlert.error('No se pudo cargar la información del detalle.');
                }
            });
        }

        function poblarModalDetalles(data) {
            $('#modalDetalleZonaNombre').text(`Zona ${data.zona_nombre}`);
            $('#mdFecha').text(data.fecha_formatted);
            $('#mdTurno').text(data.turno);
            $('#mdGrupo').text(data.grupo_nombre);
            $('#mdVehiculo').text(data.vehiculo);

            const badgeWrap = $('#mdBadgeResumen');
            if (data.es_completo) {
                badgeWrap.html(`<span class="crew-status-badge presente"><i class="fa-solid fa-check"></i> Completo (${data.presentes_count}/${data.presentes_count})</span>`);
            } else {
                badgeWrap.html(`<span class="crew-status-badge faltante"><i class="fa-solid fa-triangle-exclamation"></i> Incompleto (${data.faltantes_count} Faltantes)</span>`);
            }

            const list = $('#crewMembersList');
            list.empty();

            // 1. Conductor
            if (data.conductor) {
                const c = data.conductor;
                const statusBadge = c.presente
                    ? `<span class="crew-status-badge presente"><i class="fa-solid fa-check"></i> Presente</span>`
                    : `<span class="crew-status-badge faltante"><i class="fa-solid fa-xmark"></i> Faltante</span>`;

                const changeBtn = !c.presente
                    ? `<button type="button" class="btn-cambiar-personal" onclick="abrirModalReemplazo(${data.detalle_id}, ${c.id}, '${escapeHtml(c.nombre)}', 'Conductor')">
                           <i class="fa-solid fa-arrows-rotate"></i> Cambiar Conductor
                       </button>`
                    : '';

                list.append(`
                    <div class="crew-member-card">
                        <div class="crew-info-left">
                            <span class="crew-role-pill conductor">Conductor</span>
                            <strong style="color: #1e293b; font-size: 0.92rem;">${escapeHtml(c.nombre)}</strong>
                            <small style="color: #64748b;">DNI: ${escapeHtml(c.dni || '—')}</small>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.75rem;">
                            ${statusBadge}
                            ${changeBtn}
                        </div>
                    </div>
                `);
            }

            // 2. Ayudantes
            if (data.ayudantes && data.ayudantes.length > 0) {
                data.ayudantes.forEach(a => {
                    const statusBadge = a.presente
                        ? `<span class="crew-status-badge presente"><i class="fa-solid fa-check"></i> Presente</span>`
                        : `<span class="crew-status-badge faltante"><i class="fa-solid fa-xmark"></i> Faltante</span>`;

                    const changeBtn = !a.presente
                        ? `<button type="button" class="btn-cambiar-personal" onclick="abrirModalReemplazo(${data.detalle_id}, ${a.id}, '${escapeHtml(a.nombre)}', 'Ayudante')">
                               <i class="fa-solid fa-arrows-rotate"></i> Cambiar Ayudante
                           </button>`
                        : '';

                    list.append(`
                        <div class="crew-member-card">
                            <div class="crew-info-left">
                                <span class="crew-role-pill ayudante">Ayudante</span>
                                <strong style="color: #1e293b; font-size: 0.92rem;">${escapeHtml(a.nombre)}</strong>
                                <small style="color: #64748b;">DNI: ${escapeHtml(a.dni || '—')}</small>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                ${statusBadge}
                                ${changeBtn}
                            </div>
                        </div>
                    `);
                });
            }
        }

        function closeModalDetalles() {
            $('#modalDetalles').removeClass('active');
        }

        function abrirModalReemplazo(detalleId, idAnterior, nombreAnterior, rol) {
            $('#rp_detalle_id').val(detalleId);
            $('#rp_id_anterior').val(idAnterior);
            $('#rp_rol').val(rol);
            $('#rp_nombre_anterior').val(`${nombreAnterior} (${rol})`);
            $('#rp_motivo').val('');
            $('#rp_descripcion').val('');
            $('#err_rp_nuevo').hide().text('');
            $('#err_rp_motivo').hide().text('');

            // Poblar lista de disponibles
            const selectNuevo = $('#rp_id_nuevo');
            selectNuevo.empty().append('<option value="">Seleccione un colaborador disponible...</option>');

            const disponibles = rol === 'Conductor'
                ? currentDetalleData.disponibles_conductores
                : currentDetalleData.disponibles_ayudantes;

            if (disponibles && disponibles.length > 0) {
                disponibles.forEach(item => {
                    selectNuevo.append(`<option value="${item.id}">${item.label}</option>`);
                });
            } else {
                selectNuevo.append('<option value="" disabled>No hay colaboradores disponibles en este turno</option>');
            }

            $('#modalReemplazar').addClass('active');
        }

        function closeModalReemplazar() {
            $('#modalReemplazar').removeClass('active');
        }

        function guardarCambioPersonal() {
            $('#err_rp_nuevo').hide().text('');
            $('#err_rp_motivo').hide().text('');

            const detalleId = $('#rp_detalle_id').val();
            const idAnterior = $('#rp_id_anterior').val();
            const idNuevo = $('#rp_id_nuevo').val();
            const rol = $('#rp_rol').val();
            const motivo = $('#rp_motivo').val();
            const descripcion = $('#rp_descripcion').val();

            if (!idNuevo) {
                $('#err_rp_nuevo').text('Debe seleccionar un personal disponible de reemplazo.').show();
                return;
            }
            if (!motivo) {
                $('#err_rp_motivo').text('Seleccione un motivo para registrar el cambio.').show();
                return;
            }

            const btn = $('#btnConfirmarReemplazo');
            btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Guardando...');

            $.ajax({
                url: `/dashboard/cambiar-personal/${detalleId}`,
                method: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    id_anterior: idAnterior,
                    id_nuevo: idNuevo,
                    rol: rol,
                    motivo: motivo,
                    descripcion: descripcion
                },
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false).html('<i class="fa-regular fa-floppy-disk"></i> Confirmar Cambio');
                    if (res.success) {
                        closeModalReemplazar();
                        AppAlert.success(res.message);

                        // Recargar detalles y refrescar cards
                        verDetalles(detalleId);
                        aplicarFiltro();
                    } else {
                        AppAlert.error(res.message || 'No se pudo completar el reemplazo.');
                    }
                },
                error: function(xhr) {
                    btn.prop('disabled', false).html('<i class="fa-regular fa-floppy-disk"></i> Confirmar Cambio');
                    const msg = xhr.responseJSON?.message || 'Error al procesar el cambio de personal.';
                    AppAlert.error(msg);
                }
            });
        }

        function escapeHtml(text) {
            if (!text) return '';
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }
    </script>
@endpush
