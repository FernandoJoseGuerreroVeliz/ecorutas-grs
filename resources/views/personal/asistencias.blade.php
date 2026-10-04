@extends('layouts.app')

@section('title', 'Control de Asistencias - EcoRutas')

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
            <span style="font-weight: 700; color: #6B8F47; text-transform: uppercase; font-size: 0.78rem; letter-spacing: 0.5px;">MÓDULO PERSONAL / ASISTENCIAS</span>
        </div>
        <h1 style="font-size: 1.85rem; font-weight: 800; color: #2E3B23; margin: 0 0 0.25rem 0; line-height: 1.2;">Control de Asistencias</h1>
        <p style="color: #64748b; font-size: 0.92rem; margin: 0;">Marcación en tiempo real de cuadrillas, turnos de recojo y registro diario de ingreso/salida.</p>
    </div>

    <div class="vehiculos-toolbar-card" style="background: #ffffff; padding: 0.85rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; border: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">
        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Desde:</label>
                <input type="date" id="filterFechaInicio" class="form-control" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}" style="padding: 0.45rem 0.75rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Hasta:</label>
                <input type="date" id="filterFechaFin" class="form-control" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}" style="padding: 0.45rem 0.75rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem;">
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 180px;">
                <label style="font-weight: 600; font-size: 0.88rem; color: #475569; margin: 0;">Buscar:</label>
                <input type="text" id="filterBuscarEmpleado" class="form-control" placeholder="DNI o nombres..." style="padding: 0.45rem 0.75rem; border-radius: 8px; border: 1px solid #cbd5e1; font-size: 0.88rem; width: 280px; min-width: 220px;">
            </div>

            <button type="button" id="btnFiltrarAsistencias" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.45rem 1rem; border-radius: 8px; font-size: 0.88rem; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.3rem;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
                <span>Filtrar</span>
            </button>
        </div>

        <div style="display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap; margin-left: auto;">
            <button type="button" id="btnOpenKiosco" style="background-color: #ffffff; color: #2E3B23; border: 1px solid #cbd5e1; padding: 0.55rem 1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; transition: all 0.15s ease;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Marcación Rápida (Kiosco)</span>
            </button>
            <button type="button" id="btnOpenCreateAsistencia" style="background-color: #2E3B23; color: #ffffff; border: none; padding: 0.55rem 1.1rem; font-size: 0.88rem; font-weight: 600; border-radius: 9px; display: inline-flex; align-items: center; gap: 0.4rem; cursor: pointer; box-shadow: 0 2px 4px rgba(46,59,35,0.15); transition: all 0.15s ease;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Registrar Asistencia</span>
            </button>
        </div>
    </div>

    <div class="vehiculos-table-card" style="background: var(--card-bg, #ffffff); border-radius: 16px; padding: 1.25rem; border: 1px solid var(--border-color, #e2e8f0); box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">
        <div class="table-responsive">
            <table id="asistenciasTable" class="display responsive nowrap w-100" style="width: 100%;">
                <thead>
                    <tr>
                        <th>DNI</th>
                        <th>Empleado</th>
                        <th>Fecha y Hora</th>
                        <th>Tipo</th>
                        <th>Estado</th>
                        <th>Turno</th>
                        <th>Notas</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <div id="modalKiosco" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
        <div class="custom-modal-content" style="background: #ffffff; width: 100%; max-width: 450px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; margin: auto;">
            <div class="custom-modal-header" style="background: #2d3b23; color: #ffffff; padding: 1.1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h3 style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #ffffff;">Marcación Rápida</h3>
                </div>
                <button type="button" onclick="closeModalKiosco()" style="background: transparent; border: none; color: #ffffff; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="formKiosco" style="padding: 1.5rem;">
                @csrf
                <div style="text-align: center; margin-bottom: 1.25rem;">
                    <span style="display: inline-block; background: #e0f2fe; color: #0369a1; padding: 0.4rem 0.8rem; border-radius: 20px; font-weight: 700; font-size: 0.85rem;">
                        {{ \Carbon\Carbon::now()->format('d/m/Y') }} - <span id="kioscoReloj">{{ \Carbon\Carbon::now()->format('H:i:s') }}</span>
                    </span>
                </div>

                <div style="margin-bottom: 1.2rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">DNI *</label>
                    <input type="text" id="kiosco_dni" name="dni" maxlength="8" class="form-control" placeholder="Ingrese 8 dígitos del DNI" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 1rem; text-align: center; font-weight: 700; letter-spacing: 1px;">
                    <span class="text-danger" id="err_kiosco_dni" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.4rem; color: #334155;">Contraseña *</label>
                    <input type="password" id="kiosco_password" name="password" class="form-control" placeholder="Contraseña personal" required style="width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.9rem;">
                    <span class="text-danger" id="err_kiosco_password" style="color: #ef4444; font-size: 0.8rem; display: block; margin-top: 0.25rem;"></span>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                    <button type="button" onclick="closeModalKiosco()" style="background: #ef4444; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnSubmitKiosco" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        <span>Registrar Marcación</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

                <div id="modalAsistencia" class="custom-modal-overlay" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 1rem;">
        <div class="custom-modal-content" style="background: #ffffff; width: 100%; max-width: 760px; border-radius: 16px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); overflow: hidden; margin: auto;">
            <div class="custom-modal-header" style="background: #2d3b23; color: #ffffff; padding: 1.1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <h3 id="modalAsistenciaTitle" style="font-size: 1.1rem; font-weight: 700; margin: 0; color: #ffffff;">Nueva Asistencia</h3>
                </div>
                <button type="button" onclick="closeModalAsistencia()" style="background: transparent; border: none; color: #ffffff; cursor: pointer;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="formAsistencia" style="padding: 1.5rem;">
                @csrf
                <input type="hidden" id="asistencia_id" name="asistencia_id">

                <div style="margin-bottom: 1.1rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.88rem; margin-bottom: 0.35rem; color: #334155;">Empleado *</label>
                    <select id="personal_id" name="personal_id" class="form-control select2" required style="width: 100%;">
                        <option value="">Seleccione al colaborador</option>
                        @foreach($personales as $p)
                            <option value="{{ $p->id }}">{{ $p->nombre_completo }} - DNI: {{ $p->dni }}</option>
                        @endforeach
                    </select>
                    <span class="text-danger" id="err_personal_id" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                </div>

                <!-- Info Card del Colaborador (Iconos Monocromáticos) -->
                <div id="colaboradorInfoCard" style="display: none; background: #f0f9ff; border: 1px solid #bae6fd; border-radius: 10px; padding: 1rem; margin-bottom: 1.25rem;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; font-size: 0.84rem; margin-bottom: 0.75rem; color: #0369a1;">
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#0284c7"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <strong style="color: #0284c7;">Nombre completo:</strong> <span id="cardNombreCompleto" style="color: #0f172a; font-weight: 600;">-</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#0284c7"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 012-2h2a2 2 0 012 2v1m-4 0h4"/></svg>
                            <strong style="color: #0284c7;">DNI:</strong> <span id="cardDni" style="color: #0f172a; font-weight: 600;">-</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#0284c7"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                            <strong style="color: #0284c7;">Email:</strong> <span id="cardEmail" style="color: #334155;">-</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 0.4rem;">
                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#0284c7"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                            <strong style="color: #0284c7;">Teléfono:</strong> <span id="cardTelefono" style="color: #334155;">-</span>
                        </div>
                    </div>
                    <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 0.75rem;">
                        <div style="font-size: 0.8rem; font-weight: 700; color: #475569; margin-bottom: 0.35rem; display: flex; align-items: center; gap: 0.35rem;">
                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="#475569"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Registros del día:</span>
                        </div>
                        <p id="cardRegistrosText" style="font-size: 0.82rem; color: #64748b; margin: 0 0 0.4rem 0;">No hay registros para este día.</p>
                        <div id="cardBadgeAlert" style="background: #fef08a; color: #854d0e; padding: 0.45rem 0.75rem; border-radius: 6px; font-size: 0.78rem; font-weight: 700; display: flex; align-items: center; gap: 0.35rem;">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span id="cardBadgeAlertText">Primer registro del turno - debe ser ENTRADA</span>
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 1rem; margin-bottom: 1.1rem;">
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Fecha *</label>
                        <input type="date" id="fecha" name="fecha" class="form-control" value="{{ \Carbon\Carbon::today()->format('Y-m-d') }}" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                        <span class="text-danger" id="err_fecha" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Hora *</label>
                        <input type="time" id="hora" name="hora" class="form-control" value="{{ \Carbon\Carbon::now()->format('H:i') }}" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                        <span class="text-danger" id="err_hora" style="color: #ef4444; font-size: 0.78rem; display: block; margin-top: 0.2rem;"></span>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Turno *</label>
                        <select id="turno" name="turno" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.85rem;">
                            <option value="Mañana (06:00 - 14:00)">Mañana (06:00 - 14:00)</option>
                            <option value="Tarde (14:00 - 22:00)">Tarde (14:00 - 22:00)</option>
                            <option value="Noche (22:00 - 06:00)">Noche (22:00 - 06:00)</option>
                        </select>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.1rem;">
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Tipo *</label>
                        <select id="tipo" name="tipo" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                            <option value="Entrada">Entrada</option>
                            <option value="Salida">Salida</option>
                        </select>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Estado *</label>
                        <select id="estado" name="estado" class="form-control" required style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem;">
                            <option value="Presente">Presente</option>
                            <option value="Tardanza">Tardanza</option>
                            <option value="Ausente">Ausente</option>
                            <option value="Justificado">Justificado</option>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-weight: 600; font-size: 0.85rem; margin-bottom: 0.35rem; color: #334155;">Notas</label>
                    <textarea id="notas" name="notas" rows="2" class="form-control" placeholder="Agregue notas adicionales sobre la asistencia..." style="width: 100%; padding: 0.55rem 0.75rem; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 0.88rem; resize: vertical;"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 0.75rem; border-top: 1px solid #f1f5f9; padding-top: 1.25rem;">
                    <button type="button" onclick="closeModalAsistencia()" style="background: #ef4444; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Cancelar</span>
                    </button>
                    <button type="submit" id="btnSaveAsistencia" style="background: #2d3b23; color: #ffffff; border: none; padding: 0.6rem 1.25rem; border-radius: 8px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 0.4rem;">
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
    let asistenciasTable;

    function initSelect2Asistencia() {
        if ($.fn.select2) {
            $('#personal_id').select2({
                dropdownParent: $('#modalAsistencia'),
                placeholder: 'Busque por nombre, apellido o DNI del empleado',
                allowClear: true,
                width: '100%'
            });
        }
    }

    function closeModalKiosco() {
        $('#modalKiosco').css('display', 'none');
    }

    function closeModalAsistencia() {
        $('#modalAsistencia').css('display', 'none');
    }

    function editarAsistencia(asistencia) {
        $('.text-danger').text('');
        $('#asistencia_id').val(asistencia.id);
        $('#personal_id').val(asistencia.personal_id).prop('disabled', true).trigger('change');
        
        if (asistencia.fecha) {
            $('#fecha').val(asistencia.fecha.split('T')[0]);
        }
        if (asistencia.hora) {
            $('#hora').val(asistencia.hora.substring(0, 5));
        }

        $('#turno').val(asistencia.turno);
        $('#tipo').val(asistencia.tipo);
        $('#estado').val(asistencia.estado);
        $('#notas').val(asistencia.notas || '');

        $('#modalAsistenciaTitle').text('Editar Asistencia');
        $('#modalAsistencia').css('display', 'flex');
        initSelect2Asistencia();
    }

    function eliminarAsistencia(id) {
        Swal.fire({
            title: '¿Eliminar asistencia?',
            text: '¿Está seguro de eliminar este registro de asistencia?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: `{{ url('/personal/asistencias') }}/${id}`,
                    type: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                    success: function(res) {
                        if (res.success) {
                            Swal.fire({ icon: 'success', title: 'Eliminado', text: res.message, timer: 1500, showConfirmButton: false });
                            asistenciasTable.ajax.reload(null, false);
                        }
                    },
                    error: function(xhr) {
                        Swal.fire('Error', 'No se pudo eliminar la asistencia.', 'error');
                    }
                });
            }
        });
    }

    $(document).ready(function() {
        setInterval(function() {
            const now = new Date();
            const timeStr = now.toTimeString().split(' ')[0];
            $('#kioscoReloj').text(timeStr);
        }, 1000);

        $('#kiosco_dni').on('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
        });

        asistenciasTable = $('#asistenciasTable').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: "{{ route('personal.asistencias.data') }}",
                data: function(d) {
                    d.fecha_inicio = $('#filterFechaInicio').val();
                    d.fecha_fin = $('#filterFechaFin').val();
                    d.buscar_empleado = $('#filterBuscarEmpleado').val();
                }
            },
            columns: [
                { data: 'personal.dni', name: 'personal.dni' },
                { data: 'empleado_nombre', name: 'personal.nombres' },
                { data: 'fecha_hora_formatted', name: 'fecha' },
                { data: 'tipo', name: 'tipo' },
                { data: 'estado', name: 'estado' },
                { data: 'turno', name: 'turno' },
                { data: 'notas', name: 'notas' },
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

        $('#btnFiltrarAsistencias, #filterFechaInicio, #filterFechaFin').on('change click', function() {
            asistenciasTable.ajax.reload();
        });

        $('#filterBuscarEmpleado').on('keyup', function(e) {
            if (e.key === 'Enter') {
                asistenciasTable.ajax.reload();
            }
        });

        $('#btnOpenKiosco').on('click', function() {
            $('#formKiosco')[0].reset();
            $('.text-danger').text('');
            $('#modalKiosco').css('display', 'flex');
            setTimeout(() => $('#kiosco_dni').focus(), 150);
        });

        $('#formKiosco').on('submit', function(e) {
            e.preventDefault();
            $('.text-danger').text('');

            const $btn = $('#btnSubmitKiosco');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).css('opacity', '0.7').html(`
                <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Procesando...</span>
            `);

            $.ajax({
                url: "{{ route('personal.asistencias.marcacion') }}",
                type: 'POST',
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (res.success) {
                        closeModalKiosco();
                        asistenciasTable.ajax.reload(null, false);
                        Swal.fire({ icon: 'success', title: 'Marcación Exitosa', text: res.message, timer: 2000, showConfirmButton: false });
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const errs = xhr.responseJSON.errors || {};
                        for (let field in errs) {
                            $(`#err_kiosco_${field}`).text(errs[field][0]);
                        }
                        if (xhr.responseJSON.message) {
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else if (xhr.status === 404) {
                        Swal.fire('No encontrado', xhr.responseJSON.message || 'DNI no registrado', 'error');
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar la marcación.', 'error');
                    }
                },
                complete: function() {
                    $btn.prop('disabled', false).css('opacity', '1').html(originalHtml);
                }
            });
        });

        $('#personal_id').on('change', function() {
            const val = $(this).val();
            if (!val) {
                $('#colaboradorInfoCard').slideUp(150);
                return;
            }

            $.ajax({
                url: `{{ url('/personal/asistencias/registros-dia') }}/${val}`,
                type: 'GET',
                success: function(res) {
                    if (res.success) {
                        $('#cardNombreCompleto').text(res.personal.nombre_completo);
                        $('#cardDni').text(res.personal.dni);
                        $('#cardEmail').text(res.personal.email || 'No registrado');
                        $('#cardTelefono').text(res.personal.telefono || 'No registrado');

                        if (res.registros_count === 0) {
                            $('#cardRegistrosText').text('No hay registros para este día.');
                            $('#cardBadgeAlert').css({'background': '#fef08a', 'color': '#854d0e'}).html('<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> <span>Primer registro del turno - debe ser ENTRADA</span>');
                            $('#tipo').val('Entrada');
                            $('#tipoHelpText').text('🔒 Primer registro del turno - debe ser ENTRADA').css('color', '#ca8a04');
                        } else {
                            $('#cardRegistrosText').text(`Se han encontrado ${res.registros_count} registro(s) para el día de hoy.`);
                            if (res.siguiente_tipo === 'Salida') {
                                $('#cardBadgeAlert').css({'background': '#e0f2fe', 'color': '#0369a1'}).html('<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> <span>Registro activo detectado - la siguiente marcación debe ser SALIDA</span>');
                                $('#tipo').val('Salida');
                                $('#tipoHelpText').text('🔒 Siguiente registro del turno - debe ser SALIDA').css('color', '#0284c7');
                            } else {
                                $('#cardBadgeAlert').css({'background': '#fef08a', 'color': '#854d0e'}).html('<svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg> <span>Último registro cerrado - la siguiente marcación debe ser ENTRADA</span>');
                                $('#tipo').val('Entrada');
                                $('#tipoHelpText').text('🔒 Nuevo registro del turno - debe ser ENTRADA').css('color', '#ca8a04');
                            }
                        }

                        if (res.turno_default) {
                            $('#turno').val(res.turno_default);
                        }

                        $('#colaboradorInfoCard').slideDown(200);
                    }
                }
            });
        });

        $('#btnOpenCreateAsistencia').on('click', function() {
            $('#formAsistencia')[0].reset();
            $('#asistencia_id').val('');
            $('#personal_id').val('').trigger('change').prop('disabled', false);
            $('#colaboradorInfoCard').css('display', 'none');
            $('#modalAsistenciaTitle').text('Nueva Asistencia');
            $('.text-danger').text('');

            // Cargar fecha y hora actual en tiempo real
            const now = new Date();
            const year = now.getFullYear();
            const month = String(now.getMonth() + 1).padStart(2, '0');
            const day = String(now.getDate()).padStart(2, '0');
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');

            $('#fecha').val(`${year}-${month}-${day}`);
            $('#hora').val(`${hours}:${minutes}`);

            // Calcular turno automático según hora actual
            const h = now.getHours();
            let turnoAuto = 'Mañana (06:00 - 14:00)';
            if (h >= 14 && h < 22) {
                turnoAuto = 'Tarde (14:00 - 22:00)';
            } else if (h >= 22 || h < 6) {
                turnoAuto = 'Noche (22:00 - 06:00)';
            }
            $('#turno').val(turnoAuto);

            $('#modalAsistencia').css('display', 'flex');
            initSelect2Asistencia();
        });

        $('#formAsistencia').on('submit', function(e) {
            e.preventDefault();
            $('.text-danger').text('');

            const $btn = $('#btnSaveAsistencia');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).css('opacity', '0.7').html(`
                <svg style="animation: spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity: 0.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity: 0.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Guardando...</span>
            `);

            const id = $('#asistencia_id').val();
            const url = id ? `{{ url('/personal/asistencias') }}/${id}` : "{{ route('personal.asistencias.store') }}";
            const method = id ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                data: $(this).serialize(),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
                success: function(res) {
                    if (res.success) {
                        closeModalAsistencia();
                        asistenciasTable.ajax.reload(null, false);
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
                            Swal.fire('Atención', xhr.responseJSON.message, 'warning');
                        }
                    } else {
                        Swal.fire('Error', 'Ocurrió un error al procesar el registro.', 'error');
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