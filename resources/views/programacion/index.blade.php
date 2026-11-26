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
        @keyframes pulseGps {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7); }
            70% { transform: scale(1.05); box-shadow: 0 0 0 10px rgba(34, 197, 94, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(34, 197, 94, 0); }
        }
        .pulse-dot-live {
            width: 10px; height: 10px; border-radius: 50%; background: #22c55e;
            box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.7);
            animation: pulseGps 1.8s infinite;
            display: inline-block;
        }
        .prog-form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.9rem;
            align-items: start;
        }
        @media (max-width: 600px) {
            .prog-form-row { grid-template-columns: 1fr; }
        }

        .modal-desglose-grid {
            display: grid;
            grid-template-columns: 380px 1fr;
            gap: 1.25rem;
            align-items: start;
        }
        @media (max-width: 991px) {
            .modal-desglose-grid {
                grid-template-columns: 1fr;
            }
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

        /* ---------- Select2 con aspecto coherente y chips interactivos ---------- */
        .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single,
        .select2-container--default .select2-selection--multiple {
            border: 1px solid #d5e0cd !important;
            border-radius: 10px !important;
            background-color: #fafaf8 !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease !important;
        }
        .select2-container--default .select2-selection--single { height: 42px !important; display: flex !important; align-items: center !important; }
        .select2-container--default .select2-selection--multiple {
            min-height: 42px !important;
            padding: 4px 8px !important;
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #2E3B23 !important; font-size: 0.86rem !important; line-height: 40px !important; padding-left: 0.85rem !important; padding-right: 2.2rem !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #94a3b8 !important; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px !important; right: 0.5rem !important; }
        .select2-container--default.select2-container--disabled .select2-selection--single { background-color: #f1f5f9 !important; cursor: not-allowed !important; }
        .select2-container--default .select2-selection--multiple .select2-selection__rendered {
            display: flex !important;
            flex-wrap: wrap !important;
            align-items: center !important;
            gap: 6px !important;
            width: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice {
            background-color: #eef6ea !important;
            border: 1px solid #c2deb0 !important;
            color: #2E3B23 !important;
            border-radius: 20px !important;
            font-size: 0.82rem !important;
            font-weight: 600 !important;
            padding: 4px 10px 4px 12px !important;
            margin: 2px 0 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 8px !important;
            position: relative !important;
            transition: all 0.15s ease !important;
            cursor: pointer !important;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03) !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice:hover {
            background-color: #e3f2dc !important;
            border-color: #6B8F47 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__display {
            padding: 0 !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 5px !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
            position: static !important;
            background: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            color: #64748b !important;
            border-radius: 50% !important;
            width: 20px !important;
            height: 20px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 0.95rem !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            cursor: pointer !important;
            padding: 0 !important;
            margin-left: 4px !important;
            transition: all 0.15s ease !important;
        }
        .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
            background: #ef4444 !important;
            border-color: #dc2626 !important;
            color: #ffffff !important;
            transform: scale(1.15) !important;
        }
        .select2-container--default .select2-selection--multiple .select2-search--inline {
            flex: 1 1 120px !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
            width: 100% !important;
            border: none !important;
            outline: none !important;
            box-shadow: none !important;
            background: transparent !important;
            font-size: 0.85rem !important;
            color: #2E3B23 !important;
            margin: 0 !important;
            padding: 4px 6px !important;
            height: 30px !important;
            line-height: 30px !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--multiple,
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--multiple {
            border-color: #6B8F47 !important; box-shadow: 0 0 0 3px rgba(107, 143, 71, 0.2) !important;
            background-color: #ffffff !important;
        }
        select.is-invalid + .select2-container .select2-selection--single,
        select.is-invalid + .select2-container .select2-selection--multiple { border-color: #ef4444 !important; }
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

        /* ---------- Pestañas de Navegación ---------- */
        .prog-tabs-bar {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            border-bottom: 2px solid #e2e8f0;
        }
        .prog-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            font-size: 0.92rem;
            font-weight: 700;
            color: #64748b;
            background: transparent;
            border: none;
            border-bottom: 3px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-bottom: -2px;
        }
        .prog-tab-btn:hover { color: #2E3B23; }
        .prog-tab-btn.active { color: #55733a; border-bottom-color: #6B8F47; }

        /* ---------- Botones de Exportación ---------- */
        .btn-export-group { display: inline-flex; align-items: center; gap: 0.35rem; }
        .btn-export-item {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.45rem 0.8rem;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            border: 1px solid transparent;
        }
        .btn-export-excel { background: #dcfce7; color: #166534; border-color: #86efac; }
        .btn-export-excel:hover { background: #bbf7d0; }
        .btn-export-pdf { background: #fee2e2; color: #991b1b; border-color: #fca5a5; }
        .btn-export-pdf:hover { background: #fecaca; }
        .btn-export-print { background: #f1f5f9; color: #334155; border-color: #cbd5e1; }
        .btn-export-print:hover { background: #e2e8f0; }
        .btn-export-cols { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
        .btn-export-cols:hover { background: #dbeafe; }

        /* ---------- 3 Columnas Modificar Programación ---------- */
        .modificar-grid-cols {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
        }
        @media (max-width: 900px) {
            .modificar-grid-cols { grid-template-columns: 1fr; }
        }
        .col-cambio-card {
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            overflow: hidden;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        }
        .col-cambio-header {
            padding: 0.45rem 0.75rem;
            font-weight: 700;
            font-size: 0.82rem;
            color: #ffffff;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .col-cambio-header.turno { background: #0284c7; }
        .col-cambio-header.vehiculo { background: #d97706; }
        .col-cambio-header.personal { background: #16a34a; }

        .col-cambio-body {
            padding: 0.65rem 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            flex: 1;
        }
        .col-cambio-body .form-label-custom {
            font-size: 0.74rem;
            font-weight: 700;
            margin-bottom: 2px;
            color: #475569;
        }
        .col-cambio-body .form-control-custom {
            height: 33px;
            padding: 0.35rem 0.6rem;
            font-size: 0.8rem;
        }
        .col-cambio-body .select2-container--default .select2-selection--single {
            height: 33px !important;
            border-color: #cbd5e1 !important;
            border-radius: 8px !important;
        }
        .col-cambio-body .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 31px !important;
            font-size: 0.8rem !important;
            padding-left: 0.6rem !important;
            padding-right: 1.8rem !important;
        }
        .col-cambio-body .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 31px !important;
            right: 0.35rem !important;
        }
        .btn-add-cambio {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            padding: 0.45rem 0.75rem;
            border-radius: 7px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s ease;
            margin-top: auto;
        }
        .btn-add-cambio.turno { background: #0284c7; color: #ffffff; }
        .btn-add-cambio.turno:hover { background: #0369a1; }
        .btn-add-cambio.vehiculo { background: #d97706; color: #ffffff; }
        .btn-add-cambio.vehiculo:hover { background: #b45309; }
        .btn-add-cambio.personal { background: #16a34a; color: #ffffff; }
        .btn-add-cambio.personal:hover { background: #15803d; }

        .cambio-alert-ok {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
            padding: 0.3rem 0.55rem;
            border-radius: 6px;
            font-size: 0.74rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        /* ---------- Tabla Cambios Registrados ---------- */
        .cambios-reg-section {
            margin-top: 0.4rem;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
            overflow: hidden;
            background: #ffffff;
            flex-shrink: 0;
        }
        .cambios-reg-header {
            background: #0284c7;
            color: #ffffff;
            padding: 0.45rem 0.85rem;
            font-weight: 800;
            font-size: 0.84rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .cambios-reg-table-scroll {
            max-height: 190px;
            overflow-y: auto;
            width: 100%;
        }
        .cambios-reg-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.8rem;
        }
        .cambios-reg-table th {
            background: #f8fafc;
            color: #475569;
            padding: 0.45rem 0.7rem;
            border-bottom: 1px solid #e2e8f0;
            font-weight: 700;
            text-align: left;
            position: sticky;
            top: 0;
            z-index: 1;
        }
        .cambios-reg-table td {
            padding: 0.45rem 0.7rem;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        @keyframes rowPulseAdd {
            0% { background-color: #dcfce7; }
            100% { background-color: transparent; }
        }
        .row-highlight-new {
            animation: rowPulseAdd 2s ease-out;
        }

        /* ---------- Cards Programación Masiva ---------- */
        .masiva-grupos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
            gap: 1rem;
            max-height: 520px;
            overflow-y: auto;
            padding: 0.25rem;
        }
        .masiva-grupo-card {
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            padding: 0.9rem;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
            position: relative;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.15s ease;
        }
        .masiva-grupo-card.is-excluded {
            opacity: 0.45;
            background: #f8fafc;
        }
        .masiva-grupo-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 800;
            font-size: 0.95rem;
            color: #2E3B23;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 0.45rem;
        }
        .masiva-dias-selector {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        .masiva-dia-chip {
            cursor: pointer;
            margin: 0;
            user-select: none;
        }
        .masiva-dia-badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 5px;
            font-size: 0.72rem;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            color: #64748b;
            transition: all 0.15s ease;
        }
        .masiva-dia-badge:hover {
            border-color: #059669;
            color: #059669;
        }
        .masiva-dia-badge.active {
            background: #059669;
            color: #ffffff;
            border-color: #059669;
        }
        .filter-turnos-pills {
            display: flex;
            gap: 0.4rem;
            flex-wrap: wrap;
            align-items: center;
        }
        .turnos-pill {
            padding: 0.35rem 0.8rem;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .turnos-pill:hover { border-color: #0284c7; color: #0284c7; }
        .turnos-pill.active {
            background: #0284c7;
            color: #ffffff;
            border-color: #0284c7;
        }
        .masiva-feriados-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        .feriado-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: #eff6ff;
            color: #1e40af;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 0.76rem;
            font-weight: 700;
        }
        .modal-body-scroll {
            scrollbar-width: thin;
            scrollbar-color: #cbd5e1 #f8fafc;
            min-height: 0;
        }
        .modal-body-scroll::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .modal-body-scroll::-webkit-scrollbar-track {
            background: #f8fafc;
            border-radius: 4px;
        }
        .modal-body-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        .modal-body-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        @media (max-width: 768px) {
            .page-header {
                flex-direction: column;
                align-items: stretch;
                gap: 0.75rem;
            }
            .page-header-actions {
                width: 100%;
                display: flex;
                flex-wrap: wrap;
                gap: 0.5rem;
            }
            .page-header-actions .btn-page-primary,
            .page-header-actions .btn-page-secondary {
                flex: 1;
                justify-content: center;
            }
        }

        @media print {
            aside, .app-sidebar, .sidebar, .app-header, header, nav, .topbar,
            .page-header-actions, .filter-card, .btn-export-item, .dataTables_length,
            .dataTables_filter, .dataTables_paginate, .dataTables_info, .modal-overlay,
            .tab-bar, .th-check, .td-check, .th-actions, .td-actions {
                display: none !important;
            }
            body, .app-content, .content, main {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
        }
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
                    <p style="margin: 0 0 0.5rem 0;"><strong style="color: #2E3B23;">Lista de Programaciones:</strong> muestra el listado de las programaciones generadas. Desde aquí se puede registrar una nueva programación individual, realizar una programación masiva, modificar o reprogramar días específicos, ver el historial de cambios y finalizar.</p>
                    <p style="margin: 0;"><strong style="color: #2E3B23;">Lotes y Días:</strong> se puede gestionar el lote completo o ingresar a la pestaña de Días Programados para reprogramar fechas puntuales.</p>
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

    <!-- Pestañas de Navegación -->
    <div class="prog-tabs-bar">
        <button type="button" class="prog-tab-btn active" id="tabBtnLotes" onclick="switchProgTab('lotes')">
            <i class="fa-solid fa-layer-group"></i><span>Lotes de Programación</span>
        </button>
        <button type="button" class="prog-tab-btn" id="tabBtnDias" onclick="switchProgTab('dias')">
            <i class="fa-solid fa-calendar-days"></i><span>Días Programados</span>
        </button>
    </div>

    <!-- Contenido Pestaña 1: Lotes de Programación -->
    <div id="tabContentLotes">
        <!-- Barra de búsqueda y filtros -->
        <div class="vehiculos-toolbar-card">
            <div class="vehiculos-toolbar-flex" style="flex-wrap: wrap; gap: 0.75rem;">
                <div class="vehiculos-search-wrap" style="flex: 1; min-width: 220px;">
                    <span class="vehiculos-search-icon">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" id="searchProgramacionesInput" class="vehiculos-search-input" placeholder="Buscar por código o grupo..." autocomplete="off">
                </div>

                <div class="toolbar-filters" style="flex-wrap: wrap; gap: 0.5rem;">
                    <div class="toolbar-filter">
                        <label for="filterEstadoProg">Estado:</label>
                        <select id="filterEstadoProg" class="toolbar-select" style="min-width: 120px;">
                            <option value="Todos">Todos</option>
                            <option value="Programada">Programada</option>
                            <option value="Finalizada">Finalizada</option>
                        </select>
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterTurnoProg">Turno:</label>
                        <select id="filterTurnoProg" class="toolbar-select" style="min-width: 110px;">
                            <option value="Todos">Todos</option>
                            @foreach ($turnos as $turno => $horario)
                                <option value="{{ $turno }}">{{ $turno }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterZonaProg">Zona:</label>
                        <select id="filterZonaProg" class="toolbar-select" style="min-width: 140px;">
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
        <div class="app-card" style="padding: 1.25rem; min-width: 0; max-width: 100%; overflow: hidden;">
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
                            <th style="text-align: center;">Estado</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Contenido Pestaña 2: Días Programados -->
    <div id="tabContentDias" style="display: none;">
        <!-- Barra de filtros de días -->
        <div class="vehiculos-toolbar-card">
            <div class="vehiculos-toolbar-flex" style="flex-wrap: wrap; gap: 0.75rem;">
                <div class="vehiculos-search-wrap" style="flex: 1; min-width: 220px;">
                    <span class="vehiculos-search-icon">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input type="text" id="searchDiasInput" class="vehiculos-search-input" placeholder="Buscar por conductor, ayudante, placa..." autocomplete="off">
                </div>

                <div class="toolbar-filters" style="flex-wrap: wrap; gap: 0.5rem;">
                    <div class="toolbar-filter">
                        <label for="filterFechaDesde">Desde:</label>
                        <input type="date" id="filterFechaDesde" class="toolbar-select" style="min-width: 130px;">
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterFechaHasta">Hasta:</label>
                        <input type="date" id="filterFechaHasta" class="toolbar-select" style="min-width: 130px;">
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterEstadoDia">Estado:</label>
                        <select id="filterEstadoDia" class="toolbar-select" style="min-width: 130px;">
                            <option value="Todos">Todos</option>
                            <option value="Programado">Programado</option>
                            <option value="Reprogramado">Reprogramado</option>
                            <option value="Finalizado">Finalizado</option>
                            <option value="Cancelado">Cancelado</option>
                        </select>
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterTurnoDia">Turno:</label>
                        <select id="filterTurnoDia" class="toolbar-select" style="min-width: 120px;">
                            <option value="Todos">Todos</option>
                            @foreach ($turnos as $turno => $horario)
                                <option value="{{ $turno }}">{{ $turno }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="toolbar-filter">
                        <label for="filterZonaDia">Zona:</label>
                        <select id="filterZonaDia" class="toolbar-select" style="min-width: 150px;">
                            <option value="Todas">Todas</option>
                            @foreach ($zonas as $zona)
                                <option value="{{ $zona->id }}">{{ $zona->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Botones de Exportación -->
                <div class="btn-export-group">
                    <button type="button" class="btn-export-item btn-export-excel" id="btnExportExcel" title="Exportar a Excel">
                        <i class="fa-solid fa-file-excel"></i><span>Excel</span>
                    </button>
                    <button type="button" class="btn-export-item btn-export-pdf" id="btnExportPdf" title="Exportar a PDF">
                        <i class="fa-solid fa-file-pdf"></i><span>PDF</span>
                    </button>
                    <button type="button" class="btn-export-item btn-export-print" id="btnExportPrint" title="Imprimir tabla">
                        <i class="fa-solid fa-print"></i><span>Imprimir</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Barra de Acciones Masivas para Días Seleccionados -->
        <div id="barAccionesMasivasDias" style="display: none; align-items: center; justify-content: space-between; background: #e0f2fe; border: 1px solid #bae6fd; border-radius: 10px; padding: 0.65rem 1rem; margin-bottom: 0.85rem; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
            <div style="display: flex; align-items: center; gap: 0.5rem;">
                <i class="fa-solid fa-check-double" style="color: #0284c7; font-size: 1.1rem;"></i>
                <span style="font-size: 0.88rem; color: #0369a1; font-weight: 700;"><span id="lblDiasSeleccionadosCount">0</span> día(s) seleccionado(s)</span>
            </div>
            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="button" class="btn-page-primary" id="btnAbrirModificarMasivoDias" style="padding: 0.4rem 0.95rem; font-size: 0.82rem;">
                    <i class="fa-solid fa-arrows-rotate"></i><span>Modificar Selección Masiva</span>
                </button>
                <button type="button" class="btn-page-secondary" id="btnDeseleccionarDias" style="padding: 0.4rem 0.85rem; font-size: 0.82rem; background: #ffffff;">
                    <i class="fa-solid fa-xmark"></i><span>Desmarcar todos</span>
                </button>
            </div>
        </div>

        <!-- Tabla de Días Programados -->
        <div class="app-card" style="padding: 1.25rem; min-width: 0; max-width: 100%; overflow: hidden;">
            <div class="catalogos-table-wrap">
                <table id="diasTable" style="width: 100%;">
                    <thead>
                        <tr>
                            <th style="width: 38px; text-align: center;"><input type="checkbox" id="checkAllDias" title="Seleccionar todos los días visibles"></th>
                            <th>Fecha</th>
                            <th style="text-align: center;">Estado</th>
                            <th>Zona</th>
                            <th>Turnos</th>
                            <th>Vehículo</th>
                            <th>Conductor</th>
                            <th>Ayudantes</th>
                            <th style="text-align: center;">Acciones</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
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
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.25rem;">
                            <label for="ayudantes" class="form-label-custom" style="margin-bottom: 0;">Ayudantes <span class="req">*</span></label>
                            <small style="color: #7A7A5C;">Haga clic sobre un ayudante para reemplazarlo con otro del catálogo</small>
                        </div>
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

    <!-- Modal Programación Masiva (Páginas 1 y 2 del PDF) -->
    <div class="modal-overlay" id="modalProgramacionMasiva" role="dialog" aria-modal="true" aria-labelledby="modalProgramacionMasivaTitle">
        <div class="modal-dialog-large" style="max-width: 1040px; width: 95%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon"><i class="fa-solid fa-layer-group"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalProgramacionMasivaTitle">Programación Masiva</h2>
                        <p class="modal-subtitle-text">Permite generar la programación de todos los grupos creados. Seleccione el rango de fechas y configure la tripulación.</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalProgramacionMasiva()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formProgramacionMasiva" style="display: flex; flex-direction: column; flex: 1; overflow: hidden;" novalidate>
                @csrf
                <input type="hidden" id="masiva_programacion_id" name="programacion_id">
                <input type="hidden" name="control_feriados" value="1">

                <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem; padding: 1.25rem;">
                    <!-- Barra Superior: Fechas y Botón Validar Disponibilidad -->
                    <div style="display: flex; gap: 1rem; align-items: flex-end; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 170px;">
                            <label for="masiva_fecha_inicio" class="form-label-custom">Fecha de inicio <span class="req">*</span></label>
                            <input type="date" id="masiva_fecha_inicio" name="fecha_inicio" class="form-control-custom" required>
                            <span class="form-error-text" id="err_masiva_fecha_inicio"></span>
                        </div>
                        <div style="flex: 1; min-width: 170px;">
                            <label for="masiva_fecha_fin" class="form-label-custom">Fecha de fin <span class="req">*</span></label>
                            <input type="date" id="masiva_fecha_fin" name="fecha_fin" class="form-control-custom" required>
                            <span class="form-error-text" id="err_masiva_fecha_fin"></span>
                        </div>
                        <div style="margin-bottom: 2px;">
                            <button type="button" class="btn-modal-validate" id="btnValidarProgramacionMasiva" style="height: 38px; padding: 0 1.25rem;">
                                <i class="fa-solid fa-clipboard-check"></i><span>Validar Disponibilidad</span>
                            </button>
                        </div>
                    </div>

                    <!-- Filtro por Turno -->
                    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                        <span style="font-size: 0.82rem; font-weight: 700; color: #334155;">Filtrar por Turno:</span>
                        <div class="filter-turnos-pills" id="masivaTurnosFilter">
                            <button type="button" class="turnos-pill active" data-turno="Todos">Todos los Turnos</button>
                            <button type="button" class="turnos-pill" data-turno="Mañana">Mañana</button>
                            <button type="button" class="turnos-pill" data-turno="Tarde">Tarde</button>
                            <button type="button" class="turnos-pill" data-turno="Noche">Noche</button>
                        </div>
                    </div>

                    <!-- Feriados en el Rango -->
                    <div class="masiva-feriados-box" id="masivaFeriadosBox">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
                            <span style="font-size: 0.82rem; font-weight: 700; color: #334155;">Días Feriados en el Rango Seleccionado:</span>
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <label style="font-size: 0.8rem; font-weight: 600; color: #64748b; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                                    <input type="checkbox" id="masiva_desactivar_todos_feriados" checked>
                                    <span>Excluir días feriados detectados</span>
                                </label>
                            </div>
                        </div>
                        <div id="masivaFeriadosList" style="display: flex; flex-wrap: wrap; gap: 0.45rem; min-height: 24px; align-items: center;">
                            <small style="color: #94a3b8;">Seleccione fechas de inicio y fin para evaluar feriados en el rango.</small>
                        </div>
                    </div>

                    <!-- Grupos de Trabajo (Cards por cada grupo) -->
                    <div>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <strong style="color: #1e293b; font-size: 0.92rem;">Grupos de Trabajo</strong>
                            <small style="color: #64748b;">Puede personalizar el turno, zona, vehículo, días y tripulación de cada grupo.</small>
                        </div>

                        <div class="masiva-grupos-grid" id="masivaGruposGrid">
                            @forelse ($grupos as $grupo)
                                <?php
                                    $capacidad = (int) ($grupo['vehiculo_capacidad'] ?? 3);
                                    $numAyudantes = max(1, min(4, $capacidad - 1));
                                ?>
                                <div class="masiva-grupo-card" data-grupo-id="{{ $grupo['id'] }}" data-turno="{{ $grupo['turno'] }}">
                                    <div class="masiva-grupo-header">
                                        <span style="font-size: 0.92rem; font-weight: 800; color: #1e293b; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $grupo['nombre'] }}">{{ $grupo['nombre'] }}</span>
                                        <label style="cursor: pointer; display: inline-flex; align-items: center; gap: 0.3rem;" title="Incluir / Excluir este grupo de la programación">
                                            <span style="font-size: 0.74rem; font-weight: 600; color: #64748b;">Incluir</span>
                                            <input type="checkbox" class="masiva-check-grupo" name="grupos[]" value="{{ $grupo['id'] }}" checked>
                                        </label>
                                    </div>

                                    <!-- Turno y Zona -->
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;">
                                        <div>
                                            <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 2px;">Turno:</label>
                                            <select name="tripulacion[{{ $grupo['id'] }}][turno]" class="form-control-custom masiva-turno-select" style="font-size: 0.78rem; padding: 0.3rem 0.4rem; height: 32px;">
                                                @foreach ($turnos as $t => $h)
                                                    <option value="{{ $t }}" {{ $t == $grupo['turno'] ? 'selected' : '' }}>{{ $t }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 2px;">Zona:</label>
                                            <select name="tripulacion[{{ $grupo['id'] }}][zona_id]" class="form-control-custom masiva-zona-select" style="font-size: 0.78rem; padding: 0.3rem 0.4rem; height: 32px;">
                                                @foreach ($zonas as $z)
                                                    <option value="{{ $z->id }}" {{ $z->id == $grupo['zona_id'] ? 'selected' : '' }}>{{ $z->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- Vehículo -->
                                    <div>
                                        <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 2px;">Vehículo:</label>
                                        <select name="tripulacion[{{ $grupo['id'] }}][vehiculo_id]" class="form-control-custom masiva-vehiculo-select" style="font-size: 0.78rem; padding: 0.3rem 0.4rem; height: 32px;">
                                            @foreach ($vehiculos as $v)
                                                <option value="{{ $v['id'] }}" data-capacidad="{{ $v['capacidad'] }}" {{ $v['id'] == $grupo['vehiculo_id'] ? 'selected' : '' }}>
                                                    {{ $v['label'] }} (Cap: {{ $v['capacidad'] }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <!-- Días Operativos -->
                                    <div>
                                        <input type="hidden" name="tripulacion[{{ $grupo['id'] }}][dias_enviados]" value="1">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 3px;">
                                            <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 0;">Días Operativos:</label>
                                            <small class="masiva-dias-count" style="font-size: 0.7rem; color: #64748b;">{{ count($grupo['dias'] ?? []) }} día(s)</small>
                                        </div>
                                        <div class="masiva-dias-selector">
                                            @foreach ($dias as $num => $nom)
                                                @php $activo = in_array($num, $grupo['dias'] ?? []); @endphp
                                                <label class="masiva-dia-chip">
                                                    <input type="checkbox" name="tripulacion[{{ $grupo['id'] }}][dias][]" value="{{ $num }}" class="masiva-dia-check" {{ $activo ? 'checked' : '' }} style="display: none;">
                                                    <span class="masiva-dia-badge {{ $activo ? 'active' : '' }}" title="{{ $nom }}">{{ mb_substr($nom, 0, 3) }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div style="border-top: 1px dashed #e2e8f0; margin: 0.1rem 0;"></div>

                                    <!-- Conductor -->
                                    <div style="display: flex; flex-direction: column; gap: 0.2rem;">
                                        <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 0;">Conductor:</label>
                                        <select name="tripulacion[{{ $grupo['id'] }}][conductor_id]" class="form-control-custom masiva-conductor-select" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;">
                                            <option value="">Seleccione conductor</option>
                                            @foreach ($conductores as $c)
                                                <option value="{{ $c->id }}" {{ $c->id == $grupo['conductor_id'] ? 'selected' : '' }}>{{ $c->nombre_completo }}</option>
                                            @endforeach
                                        </select>
                                        <div class="masiva-status-hint" id="status_cond_{{ $grupo['id'] }}">
                                            <small style="color: #059669; font-size: 0.72rem;"><i class="fa-solid fa-circle-check"></i> Seleccione técnico para validar</small>
                                        </div>
                                    </div>

                                    <!-- Ayudantes -->
                                    <div class="masiva-ayudantes-container" data-grupo-id="{{ $grupo['id'] }}" style="display: flex; flex-direction: column; gap: 0.45rem;">
                                        @for ($i = 0; $i < 4; $i++)
                                            @php
                                                $visible = $i < $numAyudantes;
                                                $defaultAyudanteId = $grupo['ayudantes'][$i]['id'] ?? '';
                                            @endphp
                                            <div class="masiva-ayudante-row" data-index="{{ $i }}" style="{{ $visible ? '' : 'display: none;' }} display: flex; flex-direction: column; gap: 0.2rem;">
                                                <label class="form-label-custom" style="font-size: 0.74rem; margin-bottom: 0;">Ayudante {{ $i + 1 }}:</label>
                                                <select name="tripulacion[{{ $grupo['id'] }}][ayudantes][]" class="form-control-custom masiva-ayudante-select" style="font-size: 0.82rem; padding: 0.35rem 0.5rem;" {{ $visible ? '' : 'disabled' }}>
                                                    <option value="">Seleccione ayudante</option>
                                                    @foreach ($ayudantes as $a)
                                                        <option value="{{ $a->id }}" {{ $a->id == $defaultAyudanteId ? 'selected' : '' }}>{{ $a->nombre_completo }}</option>
                                                    @endforeach
                                                </select>
                                                <div class="masiva-status-hint" id="status_ayu_{{ $grupo['id'] }}_{{ $i }}">
                                                    <small style="color: #059669; font-size: 0.72rem;"><i class="fa-solid fa-circle-check"></i> Seleccione técnico para validar</small>
                                                </div>
                                            </div>
                                        @endfor
                                    </div>
                                </div>
                            @empty
                                <div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #64748b;">
                                    No hay grupos de personal creados. Debe crear grupos primero en el módulo de Grupos de Personal.
                                </div>
                            @endforelse
                        </div>
                    </div>

                    <!-- Panel: Resultado de Validación General (Página 2 del PDF) -->
                    <div id="resultadoValidacionGeneral" style="display: none; border-radius: 10px; border: 1px solid #cbd5e1; background: #ffffff; padding: 0.9rem; margin-top: 0.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.65rem;">
                            <div style="display: flex; align-items: center; gap: 0.45rem;">
                                <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626;"></i>
                                <strong style="color: #1e293b; font-size: 0.88rem;">Resultado de Validación General</strong>
                            </div>
                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                <span id="badgeValErrores" style="background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; padding: 2px 8px; border-radius: 6px; font-weight: 700; font-size: 0.78rem;">
                                    Con Errores: <span id="numValErrores">0</span>
                                </span>
                                <span id="badgeValAdvertencias" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; padding: 2px 8px; border-radius: 6px; font-weight: 700; font-size: 0.78rem;">
                                    Con Advertencias: <span id="numValAdvertencias">0</span>
                                </span>
                            </div>
                        </div>

                        <!-- Pestañas de grupos evaluados -->
                        <div id="valGruposTabs" style="display: flex; gap: 0.35rem; flex-wrap: wrap; margin-bottom: 0.75rem;"></div>

                        <!-- Contenedor del desglose de validación -->
                        <div id="valDetalleBox" style="background: #fff5f5; border: 1px solid #fecaca; border-radius: 8px; padding: 0.85rem; font-size: 0.82rem;">
                            <div id="valBannerDiasNoCubiertos" style="display: none; background: #ef4444; color: #ffffff; padding: 0.45rem 0.75rem; border-radius: 6px; font-weight: 700; margin-bottom: 0.65rem;">
                                Días no cubiertos: <span id="textDiasNoCubiertos"></span>
                            </div>
                            <div id="valSeccionErrores" style="display: none; margin-bottom: 0.5rem;">
                                <div style="font-weight: 700; color: #b91c1c; margin-bottom: 0.25rem;">Errores:</div>
                                <ul id="valListaErrores" style="margin: 0; padding-left: 1.25rem; color: #b91c1c; display: flex; flex-direction: column; gap: 0.2rem;"></ul>
                            </div>
                            <div id="valSeccionAdvertencias" style="display: none;">
                                <div style="font-weight: 700; color: #b45309; margin-bottom: 0.25rem;">Advertencias:</div>
                                <ul id="valListaAdvertencias" style="margin: 0; padding-left: 1.25rem; color: #b45309; display: flex; flex-direction: column; gap: 0.2rem;"></ul>
                            </div>
                            <div id="valSeccionOk" style="display: none; color: #15803d; font-weight: 700;">
                                <i class="fa-solid fa-circle-check"></i> Todos los grupos seleccionados están disponibles y listos para programar.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer-styled">
                    <button type="button" class="btn-modal-cancel" onclick="closeModalProgramacionMasiva()">
                        <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                    </button>
                    <button type="submit" class="btn-modal-submit" id="btnSaveProgramacionMasiva" disabled>
                        <i class="fa-regular fa-floppy-disk"></i><span>Guardar</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Modificar Programación Masiva (Días Seleccionados) -->
    <div class="modal-overlay" id="modalModificarMasivoDias" role="dialog" aria-modal="true" aria-labelledby="modalModificarMasivoDiasTitle">
        <div class="modal-dialog-large" style="max-width: 1040px; width: 95%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fa-solid fa-arrows-rotate"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalModificarMasivoDiasTitle">Modificar Programación Masiva</h2>
                        <p class="modal-subtitle-text" id="modalModificarMasivoDiasSubtitle">Permite actualizar masivamente el turno, vehículo o personal de los días seleccionados.</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalModificarMasivoDias()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.85rem; padding: 1.1rem 1.4rem;">
                <div id="masivoDiasSeleccionadosInfo" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.55rem 0.85rem; font-size: 0.82rem; color: #334155; display: flex; align-items: center; justify-content: space-between;">
                    <span><i class="fa-solid fa-calendar-check" style="color: #0284c7; margin-right: 0.35rem;"></i>Modificando <strong id="lblCantDiasMasivoModal">0</strong> fecha(s) seleccionada(s).</span>
                    <small id="lblFechasMasivoModal" style="color: #64748b; font-family: monospace;"></small>
                </div>

                <!-- 3 Columnas: Turno, Vehículo, Personal -->
                <div class="modificar-grid-cols">
                    <!-- Columna 1: Cambio de Turno -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header turno">
                            <i class="fa-solid fa-clock"></i><span>Cambio de Turno</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label for="modmas_nuevo_turno" class="form-label-custom">Nuevo Turno</label>
                                <select id="modmas_nuevo_turno" class="form-control-custom">
                                    <option value="">Seleccione un nuevo turno</option>
                                    @foreach ($turnos as $turno => $horario)
                                        <option value="{{ $turno }}">{{ $turno }} ({{ $horario }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_pred_turno" class="form-label-custom">Motivo predefinido</label>
                                <select id="modmas_motivo_pred_turno" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Turno'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_desc_turno" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="modmas_motivo_desc_turno" class="form-control-custom" placeholder="Ingrese el motivo del cambio de turno masivo">
                            </div>
                            <button type="button" class="btn-add-cambio turno" id="btnAddCambioMasivoTurno">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>

                    <!-- Columna 2: Cambio de Vehículo -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header vehiculo">
                            <i class="fa-solid fa-truck"></i><span>Cambio de Vehículo</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label for="modmas_nuevo_vehiculo" class="form-label-custom">Nuevo vehículo</label>
                                <select id="modmas_nuevo_vehiculo" class="form-control-custom">
                                    <option value="">Seleccione un nuevo vehículo</option>
                                    @foreach ($vehiculos as $v)
                                        <option value="{{ $v['id'] }}">{{ $v['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_pred_vehiculo" class="form-label-custom">Motivo predefinido</label>
                                <select id="modmas_motivo_pred_vehiculo" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Vehiculo'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_desc_vehiculo" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="modmas_motivo_desc_vehiculo" class="form-control-custom" placeholder="Ingrese el motivo del cambio de vehículo masivo">
                            </div>
                            <button type="button" class="btn-add-cambio vehiculo" id="btnAddCambioMasivoVehiculo">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>

                    <!-- Columna 3: Cambio de Personal -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header personal">
                            <i class="fa-solid fa-users"></i><span>Cambio de Personal</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label for="modmas_rol_personal" class="form-label-custom">Rol a reemplazar</label>
                                <select id="modmas_rol_personal" class="form-control-custom">
                                    <option value="Conductor">Conductor</option>
                                    <option value="Ayudante">Ayudante</option>
                                </select>
                            </div>
                            <div>
                                <label for="modmas_nuevo_personal" class="form-label-custom">Nuevo personal</label>
                                <select id="modmas_nuevo_personal" class="form-control-custom">
                                    <option value="">Buscar empleado disponible...</option>
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_pred_personal" class="form-label-custom">Motivo predefinido</label>
                                <select id="modmas_motivo_pred_personal" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Personal'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="modmas_motivo_desc_personal" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="modmas_motivo_desc_personal" class="form-control-custom" placeholder="Ingrese el motivo del cambio de personal masivo">
                            </div>
                            <button type="button" class="btn-add-cambio personal" id="btnAddCambioMasivoPersonal">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sección: Cambios Registrados -->
                <div class="cambios-reg-section">
                    <div class="cambios-reg-header" id="headerCambiosMasivos">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <span>Cambios Masivos a Aplicar</span>
                        </div>
                        <span class="badge-cambios-count" style="display: none; background: #ffffff; color: #0284c7; padding: 2px 8px; border-radius: 10px; font-weight: 800; font-size: 0.76rem; margin-left: auto;">0 cambios</span>
                    </div>
                    <div class="cambios-reg-table-scroll" style="max-height: 190px; overflow-y: auto;">
                        <table class="cambios-reg-table" id="tablaCambiosMasivosRegistrados">
                            <thead>
                                <tr>
                                    <th>Tipo de cambio</th>
                                    <th>Rol / Destino</th>
                                    <th>Valor nuevo</th>
                                    <th>Motivo</th>
                                    <th>Descripción</th>
                                    <th style="text-align: center; width: 70px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCambiosMasivosRegistrados">
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #64748b; padding: 1.1rem;">
                                        <i class="fa-solid fa-circle-info"></i> No hay cambios agregados. Use los botones superiores para registrar cambios en lote.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="prog-resultado" id="resultadoModificarMasivoDias" role="status" aria-live="polite"></div>
            </div>

            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" onclick="closeModalModificarMasivoDias()">
                    <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                </button>
                <button type="button" class="btn-modal-validate" id="btnValidarModificarMasivoDias">
                    <i class="fa-solid fa-clipboard-check"></i><span>Validar Disponibilidad</span>
                </button>
                <button type="submit" class="btn-modal-submit" id="btnSaveModificarMasivoDias" disabled>
                    <i class="fa-regular fa-floppy-disk"></i><span>Guardar Cambios Masivos</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Modificar Programación (Día Específico) -->
    <div class="modal-overlay" id="modalModificarDia" role="dialog" aria-modal="true" aria-labelledby="modalModificarDiaTitle">
        <div class="modal-dialog-large" style="max-width: 1040px; width: 95%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fa-solid fa-arrows-rotate"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalModificarDiaTitle">Modificar Programación</h2>
                        <p class="modal-subtitle-text" id="modalModificarDiaSubtitle">Permite actualizar la programación de un día específico. Se puede cambiar el turno, el vehículo o el personal.</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalModificarDia()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.85rem; padding: 1.1rem 1.4rem;">
                <input type="hidden" id="mod_detalle_id">

                <!-- 3 Columnas: Turno, Vehículo, Personal -->
                <div class="modificar-grid-cols">
                    <!-- Columna 1: Cambio de Turno -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header turno">
                            <i class="fa-solid fa-clock"></i><span>Cambio de Turno</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label class="form-label-custom">Turno actual</label>
                                <input type="text" id="mod_turno_actual" class="form-control-custom" readonly style="background: #f1f5f9; font-weight: 700;">
                            </div>
                            <div>
                                <label for="mod_nuevo_turno" class="form-label-custom">Nuevo Turno</label>
                                <select id="mod_nuevo_turno" class="form-control-custom">
                                    <option value="">Seleccione un nuevo turno</option>
                                    @foreach ($turnos as $turno => $horario)
                                        <option value="{{ $turno }}">{{ $turno }} ({{ $horario }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_pred_turno" class="form-label-custom">Motivo predefinido</label>
                                <select id="mod_motivo_pred_turno" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Turno'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_desc_turno" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="mod_motivo_desc_turno" class="form-control-custom" placeholder="Ingrese el motivo del cambio de turno">
                            </div>
                            <div class="cambio-alert-ok" id="alertTurnoOk" style="display: none;">
                                <i class="fa-solid fa-circle-check"></i><span>Turno seleccionado para el cambio</span>
                            </div>
                            <button type="button" class="btn-add-cambio turno" id="btnAddCambioTurno">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>

                    <!-- Columna 2: Cambio de Vehículo -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header vehiculo">
                            <i class="fa-solid fa-truck"></i><span>Cambio de Vehículo</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label class="form-label-custom">Vehículo actual</label>
                                <input type="text" id="mod_vehiculo_actual" class="form-control-custom" readonly style="background: #f1f5f9; font-weight: 700;">
                            </div>
                            <div>
                                <label for="mod_nuevo_vehiculo" class="form-label-custom">Nuevo vehículo</label>
                                <select id="mod_nuevo_vehiculo" class="form-control-custom">
                                    <option value="">Seleccione un nuevo vehículo</option>
                                    @foreach ($vehiculos as $v)
                                        <option value="{{ $v['id'] }}">{{ $v['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_pred_vehiculo" class="form-label-custom">Motivo predefinido</label>
                                <select id="mod_motivo_pred_vehiculo" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Vehiculo'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_desc_vehiculo" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="mod_motivo_desc_vehiculo" class="form-control-custom" placeholder="Ingrese el motivo del cambio de vehículo">
                            </div>
                            <div class="cambio-alert-ok" id="alertVehiculoOk" style="display: none;">
                                <i class="fa-solid fa-circle-check"></i><span>Vehículo seleccionado para el cambio</span>
                            </div>
                            <button type="button" class="btn-add-cambio vehiculo" id="btnAddCambioVehiculo">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>

                    <!-- Columna 3: Cambio de Personal -->
                    <div class="col-cambio-card">
                        <div class="col-cambio-header personal">
                            <i class="fa-solid fa-users"></i><span>Cambio de Personal</span>
                        </div>
                        <div class="col-cambio-body">
                            <div>
                                <label for="mod_personal_actual" class="form-label-custom">Personal actual</label>
                                <select id="mod_personal_actual" class="form-control-custom">
                                    <option value="">Seleccione un personal</option>
                                </select>
                            </div>
                            <div>
                                <label for="mod_nuevo_personal" class="form-label-custom">Nuevo personal</label>
                                <select id="mod_nuevo_personal" class="form-control-custom">
                                    <option value="">Buscar empleado disponible...</option>
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_pred_personal" class="form-label-custom">Motivo predefinido</label>
                                <select id="mod_motivo_pred_personal" class="form-control-custom">
                                    <option value="">Seleccione un motivo</option>
                                    @foreach ($motivosPredefinidos['Personal'] as $mot)
                                        <option value="{{ $mot }}">{{ $mot }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="mod_motivo_desc_personal" class="form-label-custom">Motivo del cambio</label>
                                <input type="text" id="mod_motivo_desc_personal" class="form-control-custom" placeholder="Ingrese el motivo del cambio de personal">
                            </div>
                            <div class="cambio-alert-ok" id="alertPersonalOk" style="display: none;">
                                <i class="fa-solid fa-circle-check"></i><span>Personal seleccionado para el cambio</span>
                            </div>
                            <button type="button" class="btn-add-cambio personal" id="btnAddCambioPersonal">
                                <i class="fa-solid fa-plus"></i><span>Agregar cambio</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Sección: Cambios Registrados -->
                <div class="cambios-reg-section">
                    <div class="cambios-reg-header" id="headerCambiosRegistrados">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <i class="fa-solid fa-clipboard-list"></i>
                            <span>Cambios Registrados</span>
                        </div>
                        <span class="badge-cambios-count" style="display: none; background: #ffffff; color: #0284c7; padding: 2px 8px; border-radius: 10px; font-weight: 800; font-size: 0.76rem; margin-left: auto;">0 cambios</span>
                    </div>
                    <div class="cambios-reg-table-scroll" style="max-height: 190px; overflow-y: auto;">
                        <table class="cambios-reg-table" id="tablaCambiosRegistrados">
                            <thead>
                                <tr>
                                    <th style="width: 120px;">Tipo de cambio</th>
                                    <th>Valor anterior</th>
                                    <th>Valor nuevo</th>
                                    <th>Motivo</th>
                                    <th>Descripción</th>
                                    <th style="text-align: center; width: 70px;">Acción</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyCambiosRegistrados">
                                <tr>
                                    <td colspan="6" style="text-align: center; color: #64748b; padding: 1.1rem;">
                                        <i class="fa-solid fa-circle-info"></i> No hay cambios registrados. Agregue cambios usando los botones superiores.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="prog-resultado" id="resultadoModificarDia" role="status" aria-live="polite"></div>
            </div>

            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" onclick="closeModalModificarDia()">
                    <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cancelar
                </button>
                <button type="button" class="btn-modal-submit" id="btnSaveModificarDia" disabled>
                    <i class="fa-regular fa-floppy-disk"></i><span>Guardar Cambios</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Ver Desglose de Programación en Lote -->
    <div class="modal-overlay" id="modalDetalleLote" role="dialog" aria-modal="true" aria-labelledby="modalDetalleLoteTitle">
        <div class="modal-dialog-large" style="max-width: 1240px; width: 96%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon" style="background: #e0f2fe; color: #0369a1;"><i class="fa-solid fa-layer-group"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalDetalleLoteTitle">Desglose de Programación</h2>
                        <p class="modal-subtitle-text" id="modalDetalleLoteSubtitle">Información completa y desglose de días programados</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDetalleLote()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="overflow-y: auto;">
                <div class="modal-desglose-grid">
                    <!-- Columna Izquierda: Datos generales del lote y métricas -->
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <!-- Tarjeta de Metadatos Generales -->
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 1rem;">
                            <div style="display: flex; flex-direction: column; gap: 0.8rem; font-size: 0.84rem;">
                                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0; padding-bottom: 0.65rem;">
                                    <div>
                                        <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Código</span>
                                        <strong style="color: #0f172a; font-size: 1.05rem;" id="detLoteCodigo">—</strong>
                                    </div>
                                    <span id="detLoteEstadoBadge"></span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                    <div>
                                        <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Grupo</span>
                                        <strong style="color: #0f172a; font-size: 0.88rem;" id="detLoteGrupo">—</strong>
                                    </div>
                                    <div>
                                        <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Turno</span>
                                        <span style="color: #334155; font-size: 0.85rem;" id="detLoteTurno">—</span>
                                    </div>
                                </div>

                                <div>
                                    <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Periodo</span>
                                    <span style="color: #334155; font-size: 0.85rem;" id="detLotePeriodo">—</span>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.75rem;">
                                    <div>
                                        <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Zona</span>
                                        <span style="color: #334155; font-size: 0.85rem;" id="detLoteZona">—</span>
                                    </div>
                                    <div>
                                        <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase;">Vehículo</span>
                                        <span style="color: #334155; font-size: 0.85rem;" id="detLoteVehiculo">—</span>
                                    </div>
                                </div>

                                <div style="padding-top: 0.65rem; border-top: 1px dashed #cbd5e1;">
                                    <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.25rem;">Conductor Base</span>
                                    <div style="display: flex; align-items: center; gap: 0.4rem; color: #1e293b; font-size: 0.85rem;">
                                        <i class="fa-solid fa-id-card" style="color: #0284c7;"></i>
                                        <span id="detLoteConductor">—</span>
                                    </div>
                                </div>

                                <div>
                                    <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.25rem;">Ayudantes Base</span>
                                    <div id="detLoteAyudantes" style="display: flex; flex-wrap: wrap; gap: 0.35rem;">—</div>
                                </div>

                                <div style="padding-top: 0.5rem; border-top: 1px dashed #cbd5e1;">
                                    <span style="display: block; color: #64748b; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; margin-bottom: 0.3rem;">Días Semanales Programados</span>
                                    <div id="detLoteDiasChips" style="display: flex; flex-wrap: wrap; gap: 0.3rem;"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Tarjeta de Resumen de Métricas -->
                        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 0.85rem;">
                            <span style="display: block; color: #475569; font-size: 0.75rem; font-weight: 800; text-transform: uppercase; margin-bottom: 0.6rem; letter-spacing: 0.5px;">
                                <i class="fa-solid fa-chart-simple" style="color: #6B8F47; margin-right: 0.3rem;"></i>Resumen de Fechas
                            </span>
                            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.55rem;">
                                <div style="grid-column: span 2; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 0.5rem 0.75rem; display: flex; justify-content: space-between; align-items: center;">
                                    <span style="font-size: 0.78rem; color: #475569; font-weight: 700;">Total de Días</span>
                                    <span style="font-size: 1.15rem; font-weight: 800; color: #0f172a;" id="detLoteCountTotal">0</span>
                                </div>
                                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 0.5rem 0.65rem; text-align: center;">
                                    <span style="font-size: 0.7rem; color: #166534; font-weight: 700; text-transform: uppercase; display: block;">Programados</span>
                                    <span style="font-size: 1.15rem; font-weight: 800; color: #15803d;" id="detLoteCountProgramados">0</span>
                                </div>
                                <div style="background: #fefce8; border: 1px solid #fef08a; border-radius: 8px; padding: 0.5rem 0.65rem; text-align: center;">
                                    <span style="font-size: 0.7rem; color: #854d0e; font-weight: 700; text-transform: uppercase; display: block;">Reprogramados</span>
                                    <span style="font-size: 1.15rem; font-weight: 800; color: #a16207;" id="detLoteCountReprogramados">0</span>
                                </div>
                                <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 0.5rem 0.65rem; text-align: center;">
                                    <span style="font-size: 0.7rem; color: #1e40af; font-weight: 700; text-transform: uppercase; display: block;">Finalizados</span>
                                    <span style="font-size: 1.15rem; font-weight: 800; color: #2563eb;" id="detLoteCountFinalizados">0</span>
                                </div>
                                <div style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 0.5rem 0.65rem; text-align: center;">
                                    <span style="font-size: 0.7rem; color: #991b1b; font-weight: 700; text-transform: uppercase; display: block;">Cancelados</span>
                                    <span style="font-size: 1.15rem; font-weight: 800; color: #dc2626;" id="detLoteCountCancelados">0</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Columna Derecha: Tabla con el desglose de días programados -->
                    <div style="border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #ffffff; display: flex; flex-direction: column;">
                        <div style="background: #f1f5f9; padding: 0.65rem 1rem; font-weight: 700; font-size: 0.88rem; color: #334155; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #e2e8f0;">
                            <span><i class="fa-solid fa-calendar-days" style="color: #6B8F47; margin-right: 0.4rem;"></i>Días Programados del Lote</span>
                            <small style="color: #64748b; font-weight: 600; font-size: 0.8rem;" id="detLoteTotalRowsLabel">—</small>
                        </div>
                        <div style="max-height: 520px; overflow-y: auto;">
                            <table style="width: 100%; border-collapse: collapse; font-size: 0.82rem;" id="tablaDetallesLote">
                                <thead>
                                    <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; position: sticky; top: 0; z-index: 2;">
                                        <th style="padding: 0.6rem 0.75rem; text-align: left;">Fecha</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: left;">Turno</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: left;">Vehículo</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: left;">Conductor</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: left;">Ayudantes</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: center;">Estado</th>
                                        <th style="padding: 0.6rem 0.75rem; text-align: center;">Cambios</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyDetallesLote">
                                    <tr><td colspan="7" style="text-align: center; color: #64748b; padding: 2rem;">Cargando detalles...</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer-styled" style="justify-content: space-between;">
                <button type="button" class="btn-page-secondary" id="btnIrADiasLote" style="padding: 0.45rem 0.9rem; font-size: 0.85rem;">
                    <i class="fa-solid fa-arrow-up-right-from-square" style="margin-right: 0.35rem;"></i>Ver en pestaña Días Programados
                </button>
                <button type="button" class="btn-modal-cancel" onclick="closeModalDetalleLote()">
                    <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Detalles del Grupo (Personal Asignado e Historial de Cambios) -->
    <div class="modal-overlay" id="modalDetalleDia" role="dialog" aria-modal="true" aria-labelledby="modalDetalleDiaTitle">
        <div class="modal-dialog-large" style="max-width: 1160px; width: 95%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon" style="background: #dcfce7; color: #166534;"><i class="fa-solid fa-users-gear"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalDetalleDiaTitle">Detalles del Grupo</h2>
                        <p class="modal-subtitle-text" id="modalDetalleDiaSubtitle">Muestra información del grupo, así como el historial de los cambios realizados.</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalDetalleDia()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 1rem;">
                <!-- Tarjeta: Datos Operativos del Día -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.65rem 0.9rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.65rem; font-size: 0.82rem;">
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Estado del Día</span>
                        <div id="detDiaEstadoBadge" style="margin-top: 2px;">—</div>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Turno Operativo</span>
                        <span style="color: #1e293b; font-weight: 600;" id="detDiaTurno">—</span>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Zona Asignada</span>
                        <span style="color: #1e293b; font-weight: 600;" id="detDiaZona">—</span>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Vehículo</span>
                        <span style="color: #1e293b; font-weight: 600;" id="detDiaVehiculo">—</span>
                    </div>
                </div>

                <!-- Sección 1: Personal Asignado -->
                <div style="border-radius: 12px; border: 1px solid #d5e0cd; overflow: hidden; background: #ffffff;">
                    <div style="background: #16a34a; color: #ffffff; padding: 0.55rem 0.9rem; font-weight: 800; font-size: 0.88rem; display: flex; align-items: center; gap: 0.45rem;">
                        <i class="fa-solid fa-user-check"></i><span>Personal Asignado</span>
                    </div>
                    <div id="listaPersonalAsignadoDia" style="padding: 0.75rem 0.85rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 0.6rem;">
                        <!-- JS rellena aquí -->
                    </div>
                </div>

                <!-- Sección 2: Historial de Cambios -->
                <div style="border-radius: 12px; border: 1px solid #cbd5e1; overflow: hidden; background: #ffffff;">
                    <div style="background: #0284c7; color: #ffffff; padding: 0.55rem 0.9rem; font-weight: 800; font-size: 0.88rem; display: flex; justify-content: space-between; align-items: center;">
                        <span><i class="fa-solid fa-clock-rotate-left" style="margin-right: 0.4rem;"></i>Historial de Cambios Registrados</span>
                        <span id="detDiaTotalCambiosBadge" style="background: rgba(255, 255, 255, 0.25); color: #ffffff; padding: 2px 8px; border-radius: 9999px; font-size: 0.72rem; font-weight: 700;">0 cambio(s)</span>
                    </div>
                    <div style="max-height: 380px; overflow-y: auto; overflow-x: auto;">
                        <table style="width: 100%; min-width: 900px; border-collapse: collapse; font-size: 0.82rem;" id="tablaHistorialCambiosDia">
                            <thead>
                                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0; color: #475569; position: sticky; top: 0; z-index: 2;">
                                    <th style="padding: 0.55rem 0.75rem; text-align: left; width: 140px; white-space: nowrap;">FECHA</th>
                                    <th style="padding: 0.55rem 0.75rem; text-align: left; width: 130px; white-space: nowrap;">TIPO</th>
                                    <th style="padding: 0.55rem 0.75rem; text-align: left; width: 190px;">ANTERIOR</th>
                                    <th style="padding: 0.55rem 0.75rem; text-align: left; width: 210px;">NUEVO</th>
                                    <th style="padding: 0.55rem 0.75rem; text-align: left;">MOTIVO</th>
                                    <th style="padding: 0.55rem 0.75rem; text-align: left; width: 170px; white-space: nowrap;">RESPONSABLE</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyHistorialCambiosDia">
                                <tr><td colspan="6" style="text-align: center; color: #64748b; padding: 1.5rem;">Sin cambios registrados en este día.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer-styled" style="justify-content: flex-end;">
                <button type="button" class="btn-modal-cancel" style="background: #ef4444; color: #ffffff; border-color: #dc2626;" onclick="closeModalDetalleDia()">
                    <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cerrar
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Seguimiento de Recorrido (En Vivo / Histórico) -->
    <div class="modal-overlay" id="modalRecorridoDia" role="dialog" aria-modal="true" aria-labelledby="modalRecorridoDiaTitle">
        <div class="modal-dialog-large" style="max-width: 1100px; width: 95%;">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon" style="background: #e0f2fe; color: #0284c7;"><i class="fa-solid fa-map-location-dot"></i></div>
                    <div>
                        <h2 class="modal-title-text" id="modalRecorridoDiaTitle">Seguimiento de Recorrido</h2>
                        <p class="modal-subtitle-text" id="modalRecorridoDiaSubtitle">Monitoreo en tiempo real y trazado del camión recolector</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" onclick="closeModalRecorridoDia()" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal-body-scroll" style="display: flex; flex-direction: column; gap: 0.9rem;">
                <!-- Tarjeta de Información Operativa -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 0.75rem 1rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 0.8rem; font-size: 0.82rem;">
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Estado de la Ruta</span>
                        <div id="recDiaEstadoBadge" style="margin-top: 3px;">—</div>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Vehículo / Conductor</span>
                        <span style="color: #1e293b; font-weight: 700;" id="recDiaVehiculoConductor">—</span>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Zona / Horario</span>
                        <span style="color: #1e293b; font-weight: 600;" id="recDiaZonaTurno">—</span>
                    </div>
                    <div>
                        <span style="display: block; color: #64748b; font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Velocidad / Transmisión</span>
                        <span style="color: #0284c7; font-weight: 700;" id="recDiaVelocidadLatido">—</span>
                    </div>
                </div>

                <!-- Contenedor del Mapa -->
                <div style="position: relative; border-radius: 12px; overflow: hidden; border: 1px solid #cbd5e1; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
                    <div id="mapRecorridoDia" style="height: 480px; width: 100%; background: #e2e8f0;"></div>

                    <!-- Leyenda Flotante -->
                    <div style="position: absolute; bottom: 12px; left: 12px; z-index: 1000; background: rgba(255,255,255,0.95); padding: 8px 12px; border-radius: 8px; font-size: 0.76rem; border: 1px solid #cbd5e1; display: flex; flex-direction: column; gap: 4px; box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="display: inline-block; width: 18px; height: 3px; background: #3b82f6; border-top: 2px dashed #1d4ed8;"></span>
                            <span style="color: #334155; font-weight: 600;">Ruta Teórica / Planificada</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="display: inline-block; width: 18px; height: 4px; background: #16a34a; border-radius: 2px;"></span>
                            <span style="color: #334155; font-weight: 600;">Recorrido Real Transmitido</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <span style="font-size: 1rem;">🚛</span>
                            <span style="color: #334155; font-weight: 600;">Posición del Camión Recolector</span>
                        </div>
                    </div>

                    <!-- Controles Flotantes para el Administrador -->
                    <div style="position: absolute; top: 12px; right: 12px; z-index: 1000; display: flex; gap: 6px;">
                        <button type="button" id="btnCentrarCamionRec" style="background: #ffffff; color: #0f172a; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; font-size: 0.76rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <i class="fa-solid fa-crosshairs"></i> Centrar en Camión
                        </button>
                        <button type="button" id="btnRefrescarRecorrido" style="background: #ffffff; color: #0284c7; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 10px; font-size: 0.76rem; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 4px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                            <i class="fa-solid fa-arrows-rotate"></i> Actualizar
                        </button>
                    </div>
                </div>

                <!-- Resumen de Auditoría / Distancia -->
                <div id="recDiaAuditBar" style="background: #f1f5f9; padding: 8px 12px; border-radius: 8px; font-size: 0.8rem; color: #475569; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                    <span id="recDiaResumenPuntos">0 puntos GPS registrados</span>
                    <span id="recDiaTiemposRecorrido">Inicio: — | Fin: —</span>
                </div>
            </div>

            <div class="modal-footer-styled" style="justify-content: flex-end;">
                <button type="button" class="btn-modal-cancel" style="background: #ef4444; color: #ffffff; border-color: #dc2626;" onclick="closeModalRecorridoDia()">
                    <i class="fa-solid fa-xmark" style="margin-right: 0.3rem;"></i>Cerrar
                </button>
            </div>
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
@if (!empty($googleKey))
<script>
    (g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
        key: @json($googleKey),
        v: "weekly",
        language: "es",
        region: "PE"
    });
</script>
@endif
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
    // Catálogos globales y helper de Ayudantes (reemplazo y chip)
    // =====================================================================
    window.catalogoAyudantes = @json($ayudantes);
    window.catalogoConductores = @json($conductores);
    window.gruposData = @json($grupos);

    function formatAyudanteChip(data) {
        if (!data.id) return data.text;
        return $(`
            <span class="ayudante-chip-inner" data-id="${data.id}" title="Haga clic para reemplazar este ayudante">
                <i class="fa-solid fa-user" style="font-size: 0.72rem; color: #55733a; margin-right: 4px;"></i>
                <span class="ayudante-chip-text">${escapeHtml(data.text)}</span>
                <span class="ayudante-chip-swap" style="margin-left: 6px; color: #6B8F47; font-size: 0.75rem;" title="Haga clic para reemplazar este ayudante"><i class="fa-solid fa-arrows-rotate"></i></span>
            </span>
        `);
    }

    function reemplazarAyudante(selectId, currentId, currentLabel) {
        const $select = $(`#${selectId}`);
        const actualVals = ($select.val() || []).map(String);
        const catalogo = window.catalogoAyudantes || [];

        const disponibles = catalogo.filter((a) => String(a.id) === String(currentId) || !actualVals.includes(String(a.id)));

        if (!disponibles.length) {
            Swal.fire('Información', 'No hay otros ayudantes activos disponibles para realizar el reemplazo.', 'info');
            return;
        }

        let optionsHtml = '<option value="">-- Seleccione el ayudante de reemplazo --</option>';
        disponibles.forEach((a) => {
            const selected = String(a.id) === String(currentId) ? 'selected' : '';
            const nombre = a.nombre_completo ? `${a.nombre_completo} - ${a.dni}` : `${a.nombres} ${a.apellidos} - ${a.dni}`;
            optionsHtml += `<option value="${a.id}" ${selected}>${escapeHtml(nombre)}</option>`;
        });

        Swal.fire({
            title: 'Reemplazar ayudante',
            html: `
                <div style="text-align: left; font-size: 0.88rem; color: #475569; margin-bottom: 0.75rem;">
                    Seleccione el nuevo ayudante para reemplazar a: <br>
                    <strong style="color: #2E3B23; font-size: 0.95rem;">${escapeHtml(currentLabel)}</strong>
                </div>
                <select id="swalSelectReemplazo" class="form-control-custom" style="width: 100%;">
                    ${optionsHtml}
                </select>
            `,
            showCancelButton: true,
            confirmButtonText: '<i class="fa-solid fa-arrows-rotate" style="margin-right: 5px;"></i>Reemplazar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#6B8F47',
            cancelButtonColor: '#64748b',
            focusConfirm: false,
            preConfirm: () => {
                const val = document.getElementById('swalSelectReemplazo').value;
                if (!val) {
                    Swal.showValidationMessage('Debe seleccionar un ayudante de reemplazo.');
                    return false;
                }
                return val;
            }
        }).then((res) => {
            if (!res.isConfirmed) return;
            const nuevoId = String(res.value);
            if (nuevoId === String(currentId)) return;

            const nuevoAyd = catalogo.find((a) => String(a.id) === nuevoId);
            if (nuevoAyd) {
                const label = nuevoAyd.nombre_completo ? `${nuevoAyd.nombre_completo} - ${nuevoAyd.dni}` : `${nuevoAyd.nombres} ${nuevoAyd.apellidos} - ${nuevoAyd.dni}`;
                asegurarOpcion(`#${selectId}`, nuevoId, label);
            }

            let vals = ($select.val() || []).map(String);
            const idx = vals.indexOf(String(currentId));
            if (idx !== -1) {
                vals[idx] = nuevoId;
            } else {
                vals.push(nuevoId);
            }
            $select.val(vals).trigger('change');

            Swal.fire({
                icon: 'success',
                title: 'Ayudante reemplazado',
                text: 'Se actualizó el ayudante en la lista.',
                timer: 1400,
                showConfirmButton: false
            });
        });
    }

    function poblarSelectPorRol($select, rol, excluirId = null) {
        $select.empty().append('<option value="">Buscar empleado disponible...</option>');
        if (!rol) {
            $select.val('').trigger('change');
            return;
        }

        const catalogo = rol === 'Ayudante' ? (window.catalogoAyudantes || []) : (window.catalogoConductores || []);
        catalogo.forEach((p) => {
            if (!excluirId || String(p.id) !== String(excluirId)) {
                const label = (p.nombre_completo || `${p.nombres} ${p.apellidos}`) + (p.dni ? ` - ${p.dni}` : '');
                $select.append(`<option value="${p.id}">${escapeHtml(label)}</option>`);
            }
        });
        $select.val('').trigger('change');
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

    function mostrarErroresCampos(errs, prefijo = 'err_') {
        for (const key in errs) {
            const campo = key.split('.')[0];
            const $err = $(`#${prefijo}${campo}`);
            if (!$err.text()) $err.text(errs[key][0]);
            $(`#${campo}`).addClass('is-invalid');
            if (campo === 'dias') {
                $('#diasSelector').addClass('is-invalid');
                $('#masivaDiasSelector').addClass('is-invalid');
            }
        }
    }

    // =====================================================================
    // Control de Pestañas (Lotes vs Días Programados)
    // =====================================================================
    let diasTable = null;
    let filterProgIdDia = null;
    let currentTab = 'lotes';

    window.switchProgTab = function(tab) {
        currentTab = tab;
        if (tab === 'lotes') {
            $('#tabBtnLotes').addClass('active');
            $('#tabBtnDias').removeClass('active');
            $('#tabContentLotes').show();
            $('#tabContentDias').hide();
            if (programacionesTable) programacionesTable.columns.adjust().draw();
        } else {
            $('#tabBtnDias').addClass('active');
            $('#tabBtnLotes').removeClass('active');
            $('#tabContentDias').show();
            $('#tabContentLotes').hide();
            if (!diasTable) {
                initDiasTable();
            } else {
                diasTable.columns.adjust().draw();
            }
        }
    };

    let selectedDiasIds = new Set();

    function updateBarAccionesMasivas() {
        const count = selectedDiasIds.size;
        $('#lblDiasSeleccionadosCount').text(count);
        if (count > 0) {
            $('#barAccionesMasivasDias').fadeIn(150);
        } else {
            $('#barAccionesMasivasDias').fadeOut(150);
            $('#checkAllDias').prop('checked', false);
        }
    }

    function initDiasTable() {
        diasTable = $('#diasTable').DataTable({
            processing: true,
            serverSide: true,
            dom: 'lrtip',
            order: [[1, 'asc']],
            ajax: {
                url: "{{ route('programacion.dias.data') }}",
                data: function (d) {
                    d.fecha_desde = $('#filterFechaDesde').val();
                    d.fecha_hasta = $('#filterFechaHasta').val();
                    d.estado = $('#filterEstadoDia').val();
                    d.turno = $('#filterTurnoDia').val();
                    d.zona_id = $('#filterZonaDia').val();
                    if (filterProgIdDia) d.programacion_id = filterProgIdDia;
                }
            },
            columns: [
                { data: 'checkbox', name: 'checkbox', orderable: false, searchable: false, className: 'text-center' },
                { data: 'fecha', name: 'fecha' },
                { data: 'estado_badge', name: 'estado', className: 'text-center' },
                { data: 'zona_nombre', name: 'zona_nombre', orderable: false },
                { data: 'turno_badge', name: 'turno' },
                { data: 'vehiculo_label', name: 'vehiculo_label', orderable: false },
                { data: 'conductor_nombre', name: 'conductor_nombre', orderable: false },
                { data: 'ayudantes_nombres', name: 'ayudantes_nombres', orderable: false },
                { data: 'acciones', name: 'acciones', orderable: false, searchable: false, className: 'text-center' }
            ],
            drawCallback: function () {
                $('.check-dia-item').each(function () {
                    if (selectedDiasIds.has($(this).val())) {
                        $(this).prop('checked', true);
                    }
                });
                const totalVisible = $('.check-dia-item:not(:disabled)').length;
                const checkedVisible = $('.check-dia-item:not(:disabled):checked').length;
                $('#checkAllDias').prop('checked', totalVisible > 0 && totalVisible === checkedVisible);
            },
            language: {
                processing: "Procesando...",
                lengthMenu: "Mostrar _MENU_ registros",
                info: "Mostrando _START_ a _END_ de _TOTAL_ días",
                infoEmpty: "Mostrando 0 a 0 de 0 días",
                infoFiltered: "(filtrado de _MAX_ días totales)",
                loadingRecords: "Cargando...",
                zeroRecords: "No se encontraron días programados",
                emptyTable: "No hay fechas programadas con los filtros seleccionados",
                paginate: { first: "Primero", previous: "Anterior", next: "Siguiente", last: "Último" }
            }
        });

        $(document).on('change', '.check-dia-item', function () {
            const id = $(this).val();
            if (this.checked) {
                selectedDiasIds.add(id);
            } else {
                selectedDiasIds.delete(id);
            }
            updateBarAccionesMasivas();
            const totalVisible = $('.check-dia-item:not(:disabled)').length;
            const checkedVisible = $('.check-dia-item:not(:disabled):checked').length;
            $('#checkAllDias').prop('checked', totalVisible > 0 && totalVisible === checkedVisible);
        });

        $('#checkAllDias').on('change', function () {
            const isChecked = this.checked;
            $('.check-dia-item:not(:disabled)').each(function () {
                $(this).prop('checked', isChecked);
                const id = $(this).val();
                if (isChecked) {
                    selectedDiasIds.add(id);
                } else {
                    selectedDiasIds.delete(id);
                }
            });
            updateBarAccionesMasivas();
        });

        $('#btnDeseleccionarDias').on('click', function () {
            selectedDiasIds.clear();
            $('.check-dia-item').prop('checked', false);
            $('#checkAllDias').prop('checked', false);
            updateBarAccionesMasivas();
        });
    }

    // =====================================================================
    // 1. Nueva Programación / Edición por Lote (Grupo y Rango de Fechas)
    // =====================================================================
    function openModalProgramacion() { document.getElementById('modalProgramacion').classList.add('active'); }
    function closeModalProgramacion() { document.getElementById('modalProgramacion').classList.remove('active'); }

    function setValidado(validado) {
        $('#btnSaveProgramacion').prop('disabled', !validado);
        if (!validado) $('#resultadoProgramacion').removeClass('is-visible is-error is-ok').empty();
    }

    function limpiarErrores() {
        $('#formProgramacion .form-error-text').text('');
        $('#formProgramacion .is-invalid').removeClass('is-invalid');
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
        (grupo.ayudantes || []).forEach((a) => (a.id || a) && asegurarOpcion('#ayudantes', a.id || a, a.label || a));
        $('#conductor_id').val(grupo.conductor_id).trigger('change.select2');
        $('#ayudantes').val((grupo.ayudantes || []).map((a) => String(a.id || a))).trigger('change.select2');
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

    function nuevaProgramacion() {
        enEdicion = false;
        resetFormularioProgramacion();
        $('#fecha_inicio, #fecha_fin').attr('min', hoy());
        $('#modalProgramacionTitle').text('Nueva Programación');
        openModalProgramacion();
    }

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
                if (diasTable) diasTable.ajax.reload(null, false);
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
    // 2. Programación Masiva (Páginas 1 y 2 del PDF)
    // =====================================================================
    let masivaUltimaValidacion = null;

    function openModalProgramacionMasiva() { document.getElementById('modalProgramacionMasiva').classList.add('active'); }
    function closeModalProgramacionMasiva() { document.getElementById('modalProgramacionMasiva').classList.remove('active'); }

    function resetFormularioMasiva() {
        $('#formProgramacionMasiva')[0].reset();
        $('#formProgramacionMasiva .form-error-text').text('');
        $('#formProgramacionMasiva .form-control-custom').removeClass('is-invalid');
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
        $('#masiva_programacion_id').val('');
        $('#masiva_fecha_inicio, #masiva_fecha_fin').attr('min', hoy());
        $('#modalProgramacionMasivaTitle').text('Programación Masiva');
        $('#masivaFeriadosList').html('<small style="color: #94a3b8;">Seleccione fechas de inicio y fin para evaluar feriados en el rango.</small>');
        $('#resultadoValidacionGeneral').hide();
        $('.masiva-grupo-card').removeClass('is-excluded').css('border-color', '#cbd5e1').show();
        $('.masiva-check-grupo').prop('checked', true);
        $('.masiva-grupo-card select, .masiva-grupo-card input').prop('disabled', false);

        $('.masiva-grupo-card').each(function () {
            const $card = $(this);
            const turno = $card.find('.masiva-turno-select').val();
            if (turno) $card.attr('data-turno', turno);

            // Re-sync chips de días
            $card.find('.masiva-dia-check').each(function () {
                $(this).closest('.masiva-dia-chip').find('.masiva-dia-badge').toggleClass('active', this.checked);
            });
            const count = $card.find('.masiva-dia-check:checked').length;
            $card.find('.masiva-dias-count').text(`${count} día(s)`);

            // Re-sync capacidad de vehículo y slots de ayudantes
            const cap = parseInt($card.find('.masiva-vehiculo-select option:selected').data('capacidad') || 3, 10);
            const maxAyu = Math.max(1, Math.min(4, cap - 1));
            $card.find('.masiva-ayudante-row').each(function (idx) {
                const $row = $(this);
                const $select = $row.find('.masiva-ayudante-select');
                if (idx < maxAyu) {
                    $row.show();
                    $select.prop('disabled', false);
                } else {
                    $row.hide();
                    $select.val('').prop('disabled', true);
                }
                if ($.fn.select2 && $select.data('select2')) {
                    $select.trigger('change.select2');
                }
            });
        });

        $('.masiva-status-hint').html('<small style="color: #059669; font-size: 0.72rem;"><i class="fa-solid fa-circle-check"></i> Seleccione técnico para validar</small>');
        $('#masivaTurnosFilter .turnos-pill').removeClass('active');
        $('#masivaTurnosFilter .turnos-pill[data-turno="Todos"]').addClass('active');
        inicializarOpcionesTripulacionMasiva();
    }

    function actualizarOpcionesTripulacionCard($card) {
        const conductorId = $card.find('.masiva-conductor-select').val();
        const $ayudanteSelects = $card.find('.masiva-ayudante-select:not(:disabled)');

        const selectedAyudantes = [];
        $ayudanteSelects.each(function () {
            const val = $(this).val();
            if (val) selectedAyudantes.push(val);
        });

        $ayudanteSelects.each(function () {
            const currentVal = $(this).val();
            $(this).find('option').each(function () {
                const optVal = $(this).val();
                if (!optVal) return;

                const ocupadoPorOtroAyudante = optVal !== currentVal && selectedAyudantes.includes(optVal);
                const ocupadoPorConductor = conductorId && optVal === conductorId;

                $(this).prop('disabled', ocupadoPorOtroAyudante || ocupadoPorConductor);
            });
            if ($.fn.select2 && $(this).data('select2')) {
                $(this).trigger('change.select2');
            }
        });
    }

    function inicializarOpcionesTripulacionMasiva() {
        $('.masiva-grupo-card').each(function () {
            actualizarOpcionesTripulacionCard($(this));
        });
    }

    // Toggle de días operativos
    $(document).on('change', '.masiva-dia-check', function () {
        const $badge = $(this).closest('.masiva-dia-chip').find('.masiva-dia-badge');
        $badge.toggleClass('active', this.checked);
        const $card = $(this).closest('.masiva-grupo-card');
        const count = $card.find('.masiva-dia-check:checked').length;
        $card.find('.masiva-dias-count').text(`${count} día(s)`);
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    // Cambio de turno en la tarjeta
    $(document).on('change', '.masiva-turno-select', function () {
        const $card = $(this).closest('.masiva-grupo-card');
        const nuevoTurno = $(this).val();
        $card.attr('data-turno', nuevoTurno);
        const activeTurno = $('#masivaTurnosFilter .turnos-pill.active').data('turno');
        if (activeTurno && activeTurno !== 'Todos') {
            if (nuevoTurno === activeTurno) {
                $card.show();
            } else {
                $card.hide();
            }
        }
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    // Cambio de zona en la tarjeta
    $(document).on('change', '.masiva-zona-select', function () {
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    // Cambio de vehículo en la tarjeta (re-ajustar slots de ayudantes por capacidad)
    $(document).on('change', '.masiva-vehiculo-select', function () {
        const $card = $(this).closest('.masiva-grupo-card');
        const cap = parseInt($(this).find('option:selected').data('capacidad') || 3, 10);
        const maxAyu = Math.max(1, Math.min(4, cap - 1));

        $card.find('.masiva-ayudante-row').each(function (idx) {
            const $row = $(this);
            const $select = $row.find('.masiva-ayudante-select');
            if (idx < maxAyu) {
                $row.show();
                $select.prop('disabled', false);
            } else {
                $row.hide();
                $select.val('').prop('disabled', true);
            }
            if ($.fn.select2 && $select.data('select2')) {
                $select.trigger('change.select2');
            }
        });

        actualizarOpcionesTripulacionCard($card);
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    $(document).on('change', '.masiva-ayudante-select', function () {
        const $card = $(this).closest('.masiva-grupo-card');
        const selectedVal = $(this).val();
        const $thisSelect = $(this);

        if (selectedVal) {
            const conductorId = $card.find('.masiva-conductor-select').val();
            if (conductorId && selectedVal === conductorId) {
                const nombre = $thisSelect.find('option:selected').text();
                $thisSelect.val('');
                Swal.fire({
                    icon: 'warning',
                    title: 'Personal ya asignado',
                    text: `El colaborador "${nombre}" ya está seleccionado como conductor en esta cuadrilla.`,
                    confirmButtonColor: '#059669',
                });
                actualizarOpcionesTripulacionCard($card);
                return;
            }

            let count = 0;
            $card.find('.masiva-ayudante-select:not(:disabled)').each(function () {
                if ($(this).val() === selectedVal) count++;
            });

            if (count > 1) {
                const nombre = $thisSelect.find('option:selected').text();
                $thisSelect.val('');
                Swal.fire({
                    icon: 'warning',
                    title: 'Ayudante duplicado',
                    text: `El colaborador "${nombre}" ya está seleccionado como ayudante en esta cuadrilla.`,
                    confirmButtonColor: '#059669',
                });
                actualizarOpcionesTripulacionCard($card);
                return;
            }
        }

        actualizarOpcionesTripulacionCard($card);
    });

    $(document).on('change', '.masiva-conductor-select', function () {
        const $card = $(this).closest('.masiva-grupo-card');
        const conductorId = $(this).val();

        if (conductorId) {
            $card.find('.masiva-ayudante-select:not(:disabled)').each(function () {
                if ($(this).val() === conductorId) {
                    const nombre = $(this).find('option:selected').text();
                    $(this).val('');
                    Swal.fire({
                        icon: 'warning',
                        title: 'Conflicto de rol',
                        text: `El colaborador "${nombre}" fue asignado como conductor, por lo que se retiró de ayudante.`,
                        confirmButtonColor: '#059669',
                    });
                }
            });
        }

        actualizarOpcionesTripulacionCard($card);
    });

    function programacionMasiva() {
        resetFormularioMasiva();
        openModalProgramacionMasiva();
        inicializarOpcionesTripulacionMasiva();
    }

    // Filtrar cards por turno
    $(document).on('click', '#masivaTurnosFilter .turnos-pill', function () {
        $('#masivaTurnosFilter .turnos-pill').removeClass('active');
        $(this).addClass('active');
        const turno = $(this).data('turno');
        $('#masivaGruposGrid .masiva-grupo-card').each(function () {
            const cardTurno = $(this).data('turno');
            if (turno === 'Todos' || cardTurno === turno) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });

    // Checkbox para incluir o excluir grupo
    $(document).on('change', '.masiva-check-grupo', function () {
        const $card = $(this).closest('.masiva-grupo-card');
        if (this.checked) {
            $card.removeClass('is-excluded');
            $card.find('select, input:not(.masiva-check-grupo)').prop('disabled', false);
            // Re-apply vehicle capacity for ayudantes
            const cap = parseInt($card.find('.masiva-vehiculo-select option:selected').data('capacidad') || 3, 10);
            const maxAyu = Math.max(1, Math.min(4, cap - 1));
            $card.find('.masiva-ayudante-row').each(function (idx) {
                if (idx >= maxAyu) {
                    $(this).hide().find('select').prop('disabled', true);
                }
            });
        } else {
            $card.addClass('is-excluded');
            $card.find('select, input:not(.masiva-check-grupo)').prop('disabled', true);
        }
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    // Desactivar todos los feriados
    $(document).on('change', '#masiva_desactivar_todos_feriados', function () {
        const isChecked = this.checked;
        $('.masiva-feriado-check').prop('checked', isChecked);
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    $(document).on('change', '.masiva-feriado-check', function () {
        const total = $('.masiva-feriado-check').length;
        const checked = $('.masiva-feriado-check:checked').length;
        $('#masiva_desactivar_todos_feriados').prop('checked', total > 0 && total === checked);
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
    });

    function verificarFeriadosMasiva() {
        const inicio = $('#masiva_fecha_inicio').val();
        const fin = $('#masiva_fecha_fin').val();
        if (!inicio || !fin) return;

        $.get(`${urlBase}/feriados-rango?inicio=${inicio}&fin=${fin}`, function (res) {
            const $box = $('#masivaFeriadosList');
            if (!res.feriados || !res.feriados.length) {
                $box.html('<small style="color: #64748b;"><i class="fa-solid fa-circle-check" style="color: #16a34a;"></i> No hay feriados en este rango de fechas.</small>');
                return;
            }
            $box.html(res.feriados.map((f) => `
                <label class="feriado-chip" style="cursor: pointer; user-select: none;">
                    <input type="checkbox" class="masiva-feriado-check" name="feriados_omitir[]" value="${escapeHtml(f.fecha_iso)}" checked>
                    <i class="fa-solid fa-calendar-xmark" style="color: #ef4444;"></i>
                    <span>${escapeHtml(f.fecha)}: ${escapeHtml(f.descripcion)}</span>
                </label>
            `).join(''));
        });
    }

    $(document).on('change', '#masiva_fecha_inicio, #masiva_fecha_fin', function () {
        $('#btnSaveProgramacionMasiva').prop('disabled', true);
        verificarFeriadosMasiva();
    });

    function validarDisponibilidadMasiva() {
        $('#formProgramacionMasiva .form-error-text').text('');
        $('#btnSaveProgramacionMasiva').prop('disabled', true);

        const inicio = $('#masiva_fecha_inicio').val();
        const fin = $('#masiva_fecha_fin').val();
        if (!inicio) { $('#err_masiva_fecha_inicio').text('Seleccione la fecha de inicio.'); return; }
        if (!fin) { $('#err_masiva_fecha_fin').text('Seleccione la fecha de fin.'); return; }

        const gruposSeleccionados = $('.masiva-check-grupo:checked').length;
        if (!gruposSeleccionados) {
            Swal.fire('Atención', 'Debe marcar al menos un grupo de trabajo para la programación masiva.', 'warning');
            return;
        }

        const $btn = $('#btnValidarProgramacionMasiva');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Validando...</span>');

        const postData = $('#formProgramacionMasiva').serialize();

        $.ajax({
            url: "{{ route('programacion.masiva.validar') }}",
            type: 'POST',
            data: postData,
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                masivaUltimaValidacion = res;
                mostrarResultadoValidacionMasiva(res);
                $('#btnSaveProgramacionMasiva').prop('disabled', !res.valido);
            },
            error: function (xhr) {
                if (xhr.status === 422) {
                    const errors = (xhr.responseJSON && xhr.responseJSON.errors) || {};
                    mostrarErroresCampos(errors, 'err_masiva_');
                    const firstMsg = Object.values(errors).flat()[0] || xhr.responseJSON?.message || 'Por favor revise los campos del formulario.';
                    Swal.fire('Validación incompleta', firstMsg, 'warning');
                } else {
                    Swal.fire('Error', 'No se pudo validar la disponibilidad masiva.', 'error');
                }
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    }

    function mostrarResultadoValidacionMasiva(res) {
        $('#resultadoValidacionGeneral').slideDown(200);
        $('#numValErrores').text(res.total_errores || 0);
        $('#numValAdvertencias').text(res.total_avisos || 0);

        if (res.total_errores > 0) {
            $('#badgeValErrores').show();
        } else {
            $('#badgeValErrores').hide();
        }
        if (res.total_avisos > 0) {
            $('#badgeValAdvertencias').show();
        } else {
            $('#badgeValAdvertencias').hide();
        }

        // Pestañas por grupo
        const $tabs = $('#valGruposTabs').empty();
        $tabs.append('<button type="button" class="turnos-pill active btn-val-grupo-tab" data-grupo-id="all">Resumen General</button>');
        (res.resultados || []).forEach((r) => {
            const hasErr = r.errores && r.errores.length > 0;
            const dot = hasErr ? '<span style="color:#ef4444; margin-left:3px; font-weight:900;">●</span>' : '';
            $tabs.append(`<button type="button" class="turnos-pill btn-val-grupo-tab" data-grupo-id="${r.grupo_id}">${escapeHtml(r.grupo)}${dot}</button>`);
        });

        // Actualizar hints individuales y resaltar tarjetas con inconsistencias
        $('.masiva-grupo-card').css('border-color', '#cbd5e1');
        $('.masiva-status-hint').html('<small style="color: #059669; font-size: 0.72rem;"><i class="fa-solid fa-circle-check"></i> Disponible</small>');
        (res.resultados || []).forEach((r) => {
            if (r.errores && r.errores.length > 0) {
                $(`.masiva-grupo-card[data-grupo-id="${r.grupo_id}"]`).css('border-color', '#ef4444');
                r.errores.forEach((err) => {
                    const errLower = err.toLowerCase();
                    if (errLower.includes('conductor')) {
                        $(`#status_cond_${r.grupo_id}`).html(`<small style="color: #ef4444; font-size: 0.72rem;"><i class="fa-solid fa-circle-xmark"></i> ${escapeHtml(err)}</small>`);
                    } else if (errLower.includes('ayudante')) {
                        $(`[id^="status_ayu_${r.grupo_id}_"]`).first().html(`<small style="color: #ef4444; font-size: 0.72rem;"><i class="fa-solid fa-circle-xmark"></i> ${escapeHtml(err)}</small>`);
                    }
                });
            }
        });

        renderDetalleGrupoValidacion('all');
    }

    $(document).on('click', '.btn-val-grupo-tab', function () {
        $('.btn-val-grupo-tab').removeClass('active');
        $(this).addClass('active');
        renderDetalleGrupoValidacion($(this).data('grupo-id'));
    });

    function renderDetalleGrupoValidacion(grupoId) {
        if (!masivaUltimaValidacion) return;

        let errores = [];
        let avisos = [];

        if (grupoId === 'all') {
            (masivaUltimaValidacion.resultados || []).forEach((r) => {
                errores.push(...(r.errores || []));
                avisos.push(...(r.avisos || []));
            });
        } else {
            const grupoInfo = (masivaUltimaValidacion.resultados || []).find((r) => String(r.grupo_id) === String(grupoId));
            if (grupoInfo) {
                errores = grupoInfo.errores || [];
                avisos = grupoInfo.avisos || [];
            }
        }

        errores = Array.from(new Set(errores));
        avisos = Array.from(new Set(avisos));

        const $secErr = $('#valSeccionErrores').hide();
        const $secAvi = $('#valSeccionAdvertencias').hide();
        const $secOk = $('#valSeccionOk').hide();

        if (errores.length > 0) {
            $secErr.show();
            $('#valListaErrores').html(errores.map((e) => `<li>${escapeHtml(e)}</li>`).join(''));
        }
        if (avisos.length > 0) {
            $secAvi.show();
            $('#valListaAdvertencias').html(avisos.map((a) => `<li>${escapeHtml(a)}</li>`).join(''));
        }
        if (errores.length === 0 && avisos.length === 0) {
            $secOk.show();
        }
    }

    function guardarProgramacionMasiva() {
        $('#formProgramacionMasiva .form-error-text').text('');
        const $btn = $('#btnSaveProgramacionMasiva');
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

        $.ajax({
            url: "{{ route('programacion.masiva.store') }}",
            type: 'POST',
            data: $('#formProgramacionMasiva').serialize(),
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                closeModalProgramacionMasiva();
                programacionesTable.ajax.reload(null, false);
                if (diasTable) diasTable.ajax.reload(null, false);
                Swal.fire({
                    icon: 'success',
                    title: 'Programación Masiva Registrada',
                    text: res.message || 'Se registraron las programaciones exitosamente.',
                    timer: 2500,
                    showConfirmButton: false
                });
            },
            error: function (xhr) {
                const json = xhr.responseJSON || {};
                const errors = json.errors || {};
                const firstMsg = Object.values(errors).flat()[0] || json.message || 'Ocurrió un error al guardar la programación masiva.';
                Swal.fire('Atención', firstMsg, 'warning');
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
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
        (p.ayudantes || []).forEach((a) => (a.id || a) && asegurarOpcion('#ayudantes', a.id || a, a.label || a));
        $('#conductor_id').val(p.conductor_id).trigger('change.select2');
        $('#ayudantes').val((p.ayudantes || []).map((a) => String(a.id || a))).trigger('change.select2');

        setValidado(false);
        $('#modalProgramacionTitle').text(`Modificar Programación ${p.codigo}`);
        openModalProgramacion();
    }

    // =====================================================================
    // Modificación Masiva de Días Seleccionados
    // =====================================================================
    let cambiosMasivosPendientes = [];

    function openModalModificarMasivoDias() { document.getElementById('modalModificarMasivoDias').classList.add('active'); }
    function closeModalModificarMasivoDias() { document.getElementById('modalModificarMasivoDias').classList.remove('active'); }

    $(document).on('click', '#btnAbrirModificarMasivoDias', function () {
        if (!selectedDiasIds.size) {
            Swal.fire('Atención', 'Seleccione al menos un día programado para modificar.', 'warning');
            return;
        }

        cambiosMasivosPendientes = [];
        renderTablaCambiosMasivos();
        $('#lblCantDiasMasivoModal').text(selectedDiasIds.size);
        $('#resultadoModificarMasivoDias').removeClass('is-visible is-error is-ok').empty();
        $('#btnSaveModificarMasivoDias').prop('disabled', true);

        $('#modmas_nuevo_turno, #modmas_motivo_pred_turno, #modmas_nuevo_vehiculo, #modmas_motivo_pred_vehiculo, #modmas_nuevo_personal, #modmas_motivo_pred_personal').val('').trigger('change');
        $('#modmas_motivo_desc_turno, #modmas_motivo_desc_vehiculo, #modmas_motivo_desc_personal').val('');
        $('#modmas_rol_personal').val('Conductor').trigger('change');

        openModalModificarMasivoDias();
    });

    $(document).on('change', '#modmas_rol_personal', function () {
        const rol = $(this).val();
        poblarSelectPorRol($('#modmas_nuevo_personal'), rol);
    });

    $(document).on('change', '#modmas_motivo_pred_turno', function () {
        const mot = $(this).val();
        $('#modmas_motivo_desc_turno').val(MOTIVOS_TEXTOS_SUGERIDOS['Turno'][mot] || mot);
    });
    $(document).on('change', '#modmas_motivo_pred_vehiculo', function () {
        const mot = $(this).val();
        $('#modmas_motivo_desc_vehiculo').val(MOTIVOS_TEXTOS_SUGERIDOS['Vehiculo'][mot] || mot);
    });
    $(document).on('change', '#modmas_motivo_pred_personal', function () {
        const mot = $(this).val();
        $('#modmas_motivo_desc_personal').val(MOTIVOS_TEXTOS_SUGERIDOS['Personal'][mot] || mot);
    });

    function renderTablaCambiosMasivos(lastAddedIndex = null) {
        const $tbody = $('#tbodyCambiosMasivosRegistrados').empty();
        const $headerBadge = $('#headerCambiosMasivos .badge-cambios-count');

        if (!cambiosMasivosPendientes.length) {
            $tbody.html('<tr><td colspan="6" style="text-align: center; color: #64748b; padding: 1.1rem;"><i class="fa-solid fa-circle-info"></i> No hay cambios agregados. Use los botones superiores para registrar cambios en lote.</td></tr>');
            $('#btnSaveModificarMasivoDias').prop('disabled', true);
            $headerBadge.hide().text('0 cambios');
            return;
        }

        cambiosMasivosPendientes.forEach((c, idx) => {
            const isJustAdded = lastAddedIndex !== null && idx === lastAddedIndex;
            const rowClass = isJustAdded ? 'class="row-highlight-new"' : '';
            $tbody.append(`
                <tr ${rowClass}>
                    <td><strong>${escapeHtml(c.tipo)}</strong></td>
                    <td>${escapeHtml(c.rol || 'General')}</td>
                    <td><strong style="color: #0284c7;">${escapeHtml(c.valor_nuevo)}</strong></td>
                    <td>${escapeHtml(c.motivo)}</td>
                    <td style="color: #64748b; font-size: 0.8rem;">${escapeHtml(c.descripcion || '—')}</td>
                    <td style="text-align: center;">
                        <button type="button" class="btn-action-delete btn-quitar-cambio-masivo" data-index="${idx}" title="Quitar cambio" style="padding: 2px 8px; font-size: 0.75rem;">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
            `);
        });

        $headerBadge.show().text(`${cambiosMasivosPendientes.length} cambio(s)`);

        const $target = $('#modalModificarMasivoDias .cambios-reg-section');
        if ($target.length && $target[0].scrollIntoView) {
            $target[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }

        $('#btnSaveModificarMasivoDias').prop('disabled', true);
    }

    $(document).on('click', '.btn-quitar-cambio-masivo', function () {
        const idx = $(this).data('index');
        cambiosMasivosPendientes.splice(idx, 1);
        renderTablaCambiosMasivos();
    });

    $(document).on('click', '#btnAddCambioMasivoTurno', function () {
        const nuevo = $('#modmas_nuevo_turno').val();
        const motivo = $('#modmas_motivo_pred_turno').val();
        const desc = $('#modmas_motivo_desc_turno').val();

        if (!nuevo) { Swal.fire('Atención', 'Seleccione un nuevo turno.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de turno.', 'warning'); return; }

        cambiosMasivosPendientes = cambiosMasivosPendientes.filter((c) => c.tipo !== 'Turno');
        cambiosMasivosPendientes.push({
            tipo: 'Turno',
            nuevo_id: nuevo,
            valor_nuevo: nuevo,
            motivo: motivo,
            descripcion: desc
        });
        renderTablaCambiosMasivos(cambiosMasivosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de turno agregado a la lista masiva'
        });
    });

    $(document).on('click', '#btnAddCambioMasivoVehiculo', function () {
        const nuevoId = $('#modmas_nuevo_vehiculo').val();
        const nuevoLabel = $('#modmas_nuevo_vehiculo option:selected').text();
        const motivo = $('#modmas_motivo_pred_vehiculo').val();
        const desc = $('#modmas_motivo_desc_vehiculo').val();

        if (!nuevoId) { Swal.fire('Atención', 'Seleccione un nuevo vehículo.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de vehículo.', 'warning'); return; }

        cambiosMasivosPendientes = cambiosMasivosPendientes.filter((c) => c.tipo !== 'Vehículo');
        cambiosMasivosPendientes.push({
            tipo: 'Vehículo',
            nuevo_id: nuevoId,
            valor_nuevo: nuevoLabel,
            motivo: motivo,
            descripcion: desc
        });
        renderTablaCambiosMasivos(cambiosMasivosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de vehículo agregado a la lista masiva'
        });
    });

    $(document).on('click', '#btnAddCambioMasivoPersonal', function () {
        const rol = $('#modmas_rol_personal').val();
        const nuevoId = $('#modmas_nuevo_personal').val();
        const nuevoLabel = $('#modmas_nuevo_personal option:selected').text();
        const motivo = $('#modmas_motivo_pred_personal').val();
        const desc = $('#modmas_motivo_desc_personal').val();

        if (!nuevoId) { Swal.fire('Atención', 'Seleccione el nuevo personal disponible.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de personal.', 'warning'); return; }

        cambiosMasivosPendientes = cambiosMasivosPendientes.filter((c) => !(c.tipo === 'Personal' && c.rol === rol));
        cambiosMasivosPendientes.push({
            tipo: 'Personal',
            rol: rol,
            nuevo_id: nuevoId,
            valor_nuevo: `${rol}: ${nuevoLabel}`,
            motivo: motivo,
            descripcion: desc
        });
        renderTablaCambiosMasivos(cambiosMasivosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de personal agregado a la lista masiva'
        });
    });

    $(document).on('click', '#btnValidarModificarMasivoDias', function () {
        if (!cambiosMasivosPendientes.length) {
            Swal.fire('Atención', 'Debe agregar al menos un cambio antes de validar.', 'warning');
            return;
        }

        const $btn = $(this);
        const originalHtml = $btn.html();
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Validando disponibilidad...</span>');

        $.ajax({
            url: "{{ route('programacion.dias.masiva.validar-cambio') }}",
            type: 'POST',
            data: {
                ids: Array.from(selectedDiasIds),
                cambios: cambiosMasivosPendientes
            },
            headers: { 'X-CSRF-TOKEN': csrfToken },
            success: function (res) {
                if (res.valido) {
                    mostrarResultado('#resultadoModificarMasivoDias', {
                        valido: true,
                        mensajeOk: `Disponibilidad confirmada para las ${res.total_dias} fecha(s) seleccionadas. Puede proceder a guardar los cambios.`
                    });
                    $('#btnSaveModificarMasivoDias').prop('disabled', false);
                } else {
                    mostrarResultado('#resultadoModificarMasivoDias', {
                        valido: false,
                        errores: res.errores
                    });
                    $('#btnSaveModificarMasivoDias').prop('disabled', true);
                }
            },
            error: function (xhr) {
                const json = xhr.responseJSON || {};
                const errores = json.errores || [json.message || 'Error al validar la disponibilidad masiva.'];
                mostrarResultado('#resultadoModificarMasivoDias', { valido: false, errores: errores });
                $('#btnSaveModificarMasivoDias').prop('disabled', true);
            },
            complete: function () {
                $btn.prop('disabled', false).html(originalHtml);
            }
        });
    });

    $(document).on('click', '#btnSaveModificarMasivoDias', function () {
        if (!cambiosMasivosPendientes.length || !selectedDiasIds.size) return;

        const totalDias = selectedDiasIds.size;

        Swal.fire({
            title: '¿Confirmar reprogramación masiva?',
            text: `Esta acción es irreversible y afectará a múltiples programaciones en diferentes días (${totalDias} días seleccionados). ¿Desea confirmar o cancelar?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-check" style="margin-right: 4px;"></i>Confirmar',
            cancelButtonText: '<i class="fa-solid fa-xmark" style="margin-right: 4px;"></i>Cancelar',
            reverseButtons: true
        }).then((result) => {
            if (!result.isConfirmed) return;

            const $btn = $('#btnSaveModificarMasivoDias');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando cambios masivos...</span>');

            $.ajax({
                url: "{{ route('programacion.dias.masiva.guardar-cambios') }}",
                type: 'POST',
                data: {
                    ids: Array.from(selectedDiasIds),
                    cambios: cambiosMasivosPendientes
                },
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    closeModalModificarMasivoDias();
                    selectedDiasIds.clear();
                    updateBarAccionesMasivas();
                    if (diasTable) diasTable.ajax.reload(null, false);
                    programacionesTable.ajax.reload(null, false);
                    Swal.fire({
                        icon: 'success',
                        title: 'Reprogramación Masiva Exitosa',
                        text: res.message || 'Se han actualizado los días seleccionados a Reprogramado.',
                        timer: 2500,
                        showConfirmButton: false
                    });
                },
                error: function (xhr) {
                    const json = xhr.responseJSON || {};
                    const errores = json.errores || [json.message || 'Error al guardar los cambios masivos.'];
                    mostrarResultado('#resultadoModificarMasivoDias', { valido: false, errores: errores });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });

    // =====================================================================
    // Modificar Programación (Día Específico) - Páginas 2 y 3 del PDF
    // =====================================================================
    let currentDetalleDia = null;
    let cambiosPendientes = [];

    const MOTIVOS_TEXTOS_SUGERIDOS = {
        'Turno': {
            'Imprevistos': 'Habrá obras por la mañana que impedirán que ingresen las unidades',
            'Obras en la vía': 'Obras viales programadas en el sector impiden el recorrido matutino',
            'Restricción de horario': 'Restricciones municipales de tránsito pesado en horario diurno',
            'Reasignación operativa': 'Reasignación de cuadrilla por mayor generación de residuos nocturna',
            'Otro': ''
        },
        'Vehiculo': {
            'Falla mecánica': 'El vehículo actual presentó fallas mecánicas en el sistema de frenos',
            'Mantenimiento preventivo': 'Ingreso programado a taller para mantenimiento preventivo',
            'Falta de combustible': 'Desabastecimiento temporal de combustible en la unidad',
            'Reasignación operativa': 'Sustitución de vehículo por optimización de capacidad en ruta',
            'Otro': ''
        },
        'Personal': {
            'Descanso médico': 'Colaborador con descanso médico emitido por EsSalud',
            'Permiso personal': 'Permiso particular justificado otorgado por supervisión',
            'Falta injustificada': 'Inasistencia no reportada al inicio de la jornada',
            'Capacitación': 'Asistencia a jornada obligatoria de seguridad y salud en el trabajo',
            'Reasignación operativa': 'Apoyo en ruta alterna por sobrecarga de volumen',
            'Otro': ''
        }
    };

    function openModalModificarDia() { document.getElementById('modalModificarDia').classList.add('active'); }
    function closeModalModificarDia() { document.getElementById('modalModificarDia').classList.remove('active'); }

    let loteActualId = null;
    function openModalDetalleLote() { document.getElementById('modalDetalleLote').classList.add('active'); }
    function closeModalDetalleLote() { document.getElementById('modalDetalleLote').classList.remove('active'); }

    function verDetalleLote(programacionId) {
        loteActualId = programacionId;
        $('#tbodyDetallesLote').html('<tr><td colspan="7" style="text-align: center; color: #64748b; padding: 1.5rem;"><i class="fa-solid fa-spinner fa-spin"></i> Cargando desglose...</td></tr>');
        openModalDetalleLote();

        $.ajax({
            url: `${urlBase}/${programacionId}/detalle`,
            type: 'GET',
            success: function (res) {
                if (!res.success || !res.programacion) {
                    Swal.fire('Error', 'No se pudo cargar la información de la programación.', 'error');
                    closeModalDetalleLote();
                    return;
                }
                const p = res.programacion;

                $('#modalDetalleLoteTitle').text(`Desglose de Programación ${p.codigo}`);
                $('#modalDetalleLoteSubtitle').text(`${p.grupo_nombre} · Periodo: ${p.periodo}`);

                $('#detLoteCodigo').text(p.codigo);
                const estadoClass = p.estado === 'Programada' ? 'background: #dcfce7; color: #166534;' : 'background: #f1f5f9; color: #475569;';
                $('#detLoteEstadoBadge').html(`<span style="padding: 0.15rem 0.55rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 700; ${estadoClass}">${escapeHtml(p.estado)}</span>`);
                $('#detLoteGrupo').text(p.grupo_nombre);
                $('#detLotePeriodo').text(p.periodo);
                $('#detLoteTurno').text(p.turno ? `${p.turno} (${p.horario})` : '—');
                $('#detLoteZona').text(p.zona_nombre || '—');
                $('#detLoteVehiculo').text(p.vehiculo_label ? `${p.vehiculo_label} (Cap: ${p.vehiculo_capacidad})` : '—');

                $('#detLoteConductor').text(p.conductor_nombre ? `${p.conductor_nombre}${p.conductor_dni ? ' - ' + p.conductor_dni : ''}` : 'Sin asignar');

                if (p.ayudantes && p.ayudantes.length) {
                    $('#detLoteAyudantes').html(p.ayudantes.map((a) =>
                        `<span style="background: #e2e8f0; color: #334155; padding: 0.15rem 0.5rem; border-radius: 6px; font-size: 0.78rem;"><i class="fa-solid fa-user" style="font-size: 0.7rem; margin-right: 3px;"></i>${escapeHtml(a.nombre)}</span>`
                    ).join(''));
                } else {
                    $('#detLoteAyudantes').html('<span style="color: #94a3b8; font-style: italic;">Sin ayudantes asignados</span>');
                }

                if (p.dias && p.dias.length) {
                    $('#detLoteDiasChips').html(p.dias.map((d) =>
                        `<span style="background: #6B8F47; color: #ffffff; padding: 0.1rem 0.45rem; border-radius: 4px; font-size: 0.74rem; font-weight: 600;">${escapeHtml(d)}</span>`
                    ).join(''));
                } else {
                    $('#detLoteDiasChips').html('<span style="color: #94a3b8;">—</span>');
                }

                const c = p.conteo_estados || {};
                $('#detLoteCountTotal').text(c.total || 0);
                $('#detLoteCountProgramados').text(c.programados || 0);
                $('#detLoteCountReprogramados').text(c.reprogramados || 0);
                $('#detLoteCountFinalizados').text(c.finalizados || 0);
                $('#detLoteCountCancelados').text(c.cancelados || 0);
                $('#detLoteTotalRowsLabel').text(`${c.total || 0} día(s) generado(s)`);

                if (!p.detalles || !p.detalles.length) {
                    $('#tbodyDetallesLote').html('<tr><td colspan="7" style="text-align: center; color: #64748b; padding: 1.5rem;">No se encontraron días registrados para este lote.</td></tr>');
                    return;
                }

                const badgeEstado = (st) => {
                    const colors = {
                        'Programado': 'background: #dcfce7; color: #166534;',
                        'Reprogramado': 'background: #fef9c3; color: #854d0e;',
                        'Finalizado': 'background: #dbeafe; color: #1e40af;',
                        'Cancelado': 'background: #fee2e2; color: #991b1b;'
                    };
                    return `<span style="padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.73rem; font-weight: 700; ${colors[st] || 'background: #f1f5f9; color: #475569;'}">${escapeHtml(st)}</span>`;
                };

                const rowsHtml = p.detalles.map((d) => {
                    const ayudantesHtml = (d.ayudantes && d.ayudantes.length)
                        ? d.ayudantes.map((a) => `<span style="display: inline-block; background: #f1f5f9; color: #334155; padding: 0.1rem 0.4rem; border-radius: 4px; font-size: 0.72rem; margin: 1px;">${escapeHtml(a.nombre)}</span>`).join('')
                        : '<span style="color: #94a3b8;">—</span>';

                    const cambiosBadge = d.total_cambios > 0
                        ? `<span style="background: #e0f2fe; color: #0369a1; padding: 0.1rem 0.45rem; border-radius: 9999px; font-size: 0.72rem; font-weight: 700;"><i class="fa-solid fa-clock-rotate-left"></i> ${d.total_cambios}</span>`
                        : '<span style="color: #94a3b8; font-size: 0.75rem;">—</span>';

                    return `
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.5rem 0.75rem; font-weight: 600; color: #0f172a;">${escapeHtml(d.fecha)} <small style="color: #64748b; font-weight: 400;">(${escapeHtml(d.dia_semana)})</small></td>
                            <td style="padding: 0.5rem 0.75rem; color: #334155;">${escapeHtml(d.turno)}</td>
                            <td style="padding: 0.5rem 0.75rem; color: #334155;"><i class="fa-solid fa-truck" style="color: #6B8F47; font-size: 0.72rem; margin-right: 3px;"></i>${escapeHtml(d.vehiculo_placa)}</td>
                            <td style="padding: 0.5rem 0.75rem; color: #334155;">${escapeHtml(d.conductor_nombre)}</td>
                            <td style="padding: 0.5rem 0.75rem;">${ayudantesHtml}</td>
                            <td style="padding: 0.5rem 0.75rem; text-align: center;">${badgeEstado(d.estado)}</td>
                            <td style="padding: 0.5rem 0.75rem; text-align: center;">${cambiosBadge}</td>
                        </tr>
                    `;
                }).join('');

                $('#tbodyDetallesLote').html(rowsHtml);
            },
            error: function () {
                Swal.fire('Error', 'No se pudo cargar el desglose de la programación.', 'error');
                closeModalDetalleLote();
            }
        });
    }

    function openModalDetalleDia() { document.getElementById('modalDetalleDia').classList.add('active'); }
    function closeModalDetalleDia() { document.getElementById('modalDetalleDia').classList.remove('active'); }

    function verDetallesDia(id) {
        $.get(`${urlBase}/dias/${id}`, function (res) {
            if (!res.success) return;
            const det = res.detalle;
            $('#modalDetalleDiaTitle').text(`Detalles del Grupo - ${det.fecha}`);
            $('#modalDetalleDiaSubtitle').text(`${det.grupo_nombre} · ${det.programacion_codigo} · Turno ${det.turno} (${det.horario})`);

            // 0. Datos Operativos del Día
            const badgeColors = {
                'Programado': 'background: #dcfce7; color: #166534;',
                'Reprogramado': 'background: #fef9c3; color: #854d0e;',
                'Finalizado': 'background: #dbeafe; color: #1e40af;',
                'Cancelado': 'background: #fee2e2; color: #991b1b;'
            };
            const color = badgeColors[det.estado] || 'background: #f1f5f9; color: #475569;';
            $('#detDiaEstadoBadge').html(`<span style="display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 0.74rem; font-weight: 700; ${color}">${escapeHtml(det.estado || 'Programado')}</span>`);
            $('#detDiaTurno').text(det.turno ? `${det.turno} (${det.horario})` : '—');
            $('#detDiaZona').text(det.zona || '—');
            $('#detDiaVehiculo').text(det.vehiculo_label || '—');

            // 1. Personal Asignado
            const $lista = $('#listaPersonalAsignadoDia').empty();
            (res.personal_asignado || []).forEach((p) => {
                const isCond = p.rol === 'Conductor';
                const badgeStyle = isCond ? 'background: #0284c7; color: #ffffff;' : 'background: #16a34a; color: #ffffff;';
                $lista.append(`
                    <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.5rem 0.75rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; min-width: 0;">
                            <span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 0.72rem; font-weight: 800; flex-shrink: 0; ${badgeStyle}">${escapeHtml(p.rol)}</span>
                            <strong style="color: #2E3B23; font-size: 0.84rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${escapeHtml(p.nombre)}">${escapeHtml(p.nombre)}</strong>
                        </div>
                        <small style="color: #64748b; font-family: monospace; font-size: 0.76rem; flex-shrink: 0; margin-left: 0.5rem;">${escapeHtml(p.dni || '—')}</small>
                    </div>
                `);
            });

            // 2. Historial de Cambios
            const $tbody = $('#tbodyHistorialCambiosDia').empty();
            const totalCambios = (res.historial_cambios || []).length;
            $('#detDiaTotalCambiosBadge').text(`${totalCambios} cambio(s)`);

            if (!res.historial_cambios || !res.historial_cambios.length) {
                $tbody.append('<tr><td colspan="6" style="text-align: center; color: #64748b; padding: 1.5rem;">Sin cambios registrados en este día.</td></tr>');
            } else {
                res.historial_cambios.forEach((c) => {
                    const tipoStyle = c.tipo === 'Turno'
                        ? 'background: #fef3c7; color: #b45309; border: 1px solid #fde68a;'
                        : (c.tipo === 'Vehículo' ? 'background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;' : 'background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;');

                    const origenBadge = c.origen === 'masivo'
                        ? '<span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 700; background: #e0e7ff; color: #3730a3; border: 1px solid #c7d2fe; margin-left: 0.35rem;">Masivo</span>'
                        : '<span style="display: inline-block; padding: 1px 6px; border-radius: 4px; font-size: 0.68rem; font-weight: 700; background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; margin-left: 0.35rem;">Individual</span>';

                    $tbody.append(`
                        <tr style="border-bottom: 1px solid #f1f5f9;">
                            <td style="padding: 0.6rem 0.75rem; white-space: nowrap; color: #475569; font-size: 0.8rem; vertical-align: top;">
                                <i class="fa-regular fa-calendar" style="color: #94a3b8; margin-right: 3px;"></i>${escapeHtml(c.fecha)}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; vertical-align: top; white-space: nowrap;">
                                <span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-size: 0.72rem; font-weight: 700; ${tipoStyle}">${escapeHtml(c.tipo)}</span>${origenBadge}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #64748b; font-size: 0.81rem; vertical-align: top; line-height: 1.35; word-break: break-word;">
                                ${escapeHtml(c.anterior)}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; font-weight: 700; color: #1e293b; font-size: 0.82rem; vertical-align: top; line-height: 1.35; word-break: break-word;">
                                ${escapeHtml(c.nuevo)}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #334155; font-size: 0.81rem; vertical-align: top; line-height: 1.4; word-break: break-word;">
                                ${escapeHtml(c.motivo)}
                            </td>
                            <td style="padding: 0.6rem 0.75rem; color: #1e293b; font-size: 0.81rem; vertical-align: top;">
                                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 600;">
                                    <i class="fa-solid fa-user" style="color: #64748b; font-size: 0.75rem; flex-shrink: 0;"></i><span style="word-break: break-word;">${escapeHtml(c.usuario || 'Sistema')}</span>
                                </span>
                            </td>
                        </tr>
                    `);
                });
            }

            openModalDetalleDia();
        }).fail(function () {
            Swal.fire('Error', 'No se pudo cargar la información del día.', 'error');
        });
    }

    function abrirModificarDia(id) {
        $.get(`${urlBase}/dias/${id}`, function (res) {
            if (!res.success) return;
            currentDetalleDia = res.detalle;
            cambiosPendientes = [];

            $('#mod_detalle_id').val(currentDetalleDia.id);
            $('#modalModificarDiaTitle').text(`Modificar Programación - ${currentDetalleDia.fecha}`);
            $('#modalModificarDiaSubtitle').text(`${currentDetalleDia.grupo_nombre} · ${currentDetalleDia.programacion_codigo} · Zona: ${currentDetalleDia.zona}`);

            // 1. Valores actuales
            $('#mod_turno_actual').val(`${currentDetalleDia.turno} (${currentDetalleDia.horario})`);
            $('#mod_vehiculo_actual').val(currentDetalleDia.vehiculo_label);

            // Poblar select de Personal actual con conductor y ayudantes
            const $selPersActual = $('#mod_personal_actual').empty().append('<option value="">Seleccione un personal</option>');
            if (currentDetalleDia.conductor_id) {
                $selPersActual.append(`<option value="${currentDetalleDia.conductor_id}" data-rol="Conductor">Conductor: ${escapeHtml(currentDetalleDia.conductor_nombre)}</option>`);
            }
            (currentDetalleDia.ayudantes || []).forEach((a) => {
                $selPersActual.append(`<option value="${a.id}" data-rol="Ayudante">Ayudante: ${escapeHtml(a.nombre)}</option>`);
            });
            $selPersActual.val('').trigger('change');

            // Limpiar inputs de nuevos valores
            $('#mod_nuevo_turno').val('').trigger('change');
            $('#mod_motivo_pred_turno').val('');
            $('#mod_motivo_desc_turno').val('');
            $('#alertTurnoOk').hide();

            $('#mod_nuevo_vehiculo').val('').trigger('change');
            $('#mod_motivo_pred_vehiculo').val('');
            $('#mod_motivo_desc_vehiculo').val('');
            $('#alertVehiculoOk').hide();

            poblarSelectPorRol($('#mod_nuevo_personal'), null);
            $('#mod_motivo_pred_personal').val('');
            $('#mod_motivo_desc_personal').val('');
            $('#alertPersonalOk').hide();

            renderTablaCambiosRegistrados();
            $('#resultadoModificarDia').removeClass('is-visible is-error is-ok').empty();
            openModalModificarDia();
            $('#modalModificarDia .modal-body-scroll').scrollTop(0);
        }).fail(function () {
            Swal.fire('Error', 'No se pudo abrir el día para edición.', 'error');
        });
    }

    function renderTablaCambiosRegistrados(lastAddedIndex = null) {
        const $tbody = $('#tbodyCambiosRegistrados').empty();
        const $headerBadge = $('#headerCambiosRegistrados .badge-cambios-count');

        if (!cambiosPendientes.length) {
            $tbody.append('<tr><td colspan="6" style="text-align: center; color: #64748b; padding: 1.1rem;"><i class="fa-solid fa-circle-info"></i> No hay cambios registrados. Agregue cambios usando los botones superiores.</td></tr>');
            $('#btnSaveModificarDia').prop('disabled', true);
            $headerBadge.hide().text('0 cambios');
            return;
        }

        cambiosPendientes.forEach((c, index) => {
            const badgeClass = c.tipo === 'Turno'
                ? 'background: #fef3c7; color: #b45309;'
                : (c.tipo === 'Vehículo' ? 'background: #e0f2fe; color: #0369a1;' : 'background: #dcfce7; color: #15803d;');

            const isJustAdded = lastAddedIndex !== null && index === lastAddedIndex;
            const rowClass = isJustAdded ? 'class="row-highlight-new"' : '';

            $tbody.append(`
                <tr ${rowClass}>
                    <td><span style="display: inline-block; padding: 2px 7px; border-radius: 5px; font-weight: 700; font-size: 0.74rem; ${badgeClass}">${escapeHtml(c.tipo)}</span></td>
                    <td style="color: #64748b;">${escapeHtml(c.valor_anterior)}</td>
                    <td style="font-weight: 700; color: #1e293b;">${escapeHtml(c.valor_nuevo)}</td>
                    <td><strong>${escapeHtml(c.motivo)}</strong></td>
                    <td style="color: #475569;">${escapeHtml(c.descripcion || '—')}</td>
                    <td style="text-align: center;">
                        <button type="button" class="btn-action-delete btn-quitar-cambio" data-index="${index}" title="Quitar este cambio" style="padding: 2px 8px; font-size: 0.75rem;">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
            `);
        });

        $('#btnSaveModificarDia').prop('disabled', false);
        $headerBadge.show().text(`${cambiosPendientes.length} cambio(s)`);

        const $target = $('#modalModificarDia .cambios-reg-section');
        if ($target.length && $target[0].scrollIntoView) {
            $target[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    // Autocompletado del texto sugerido según motivo predefinido
    $('#mod_motivo_pred_turno').on('change', function () {
        const mot = $(this).val();
        $('#mod_motivo_desc_turno').val(MOTIVOS_TEXTOS_SUGERIDOS['Turno'][mot] || mot);
    });
    $('#mod_motivo_pred_vehiculo').on('change', function () {
        const mot = $(this).val();
        $('#mod_motivo_desc_vehiculo').val(MOTIVOS_TEXTOS_SUGERIDOS['Vehiculo'][mot] || mot);
    });
    $('#mod_motivo_pred_personal').on('change', function () {
        const mot = $(this).val();
        $('#mod_motivo_desc_personal').val(MOTIVOS_TEXTOS_SUGERIDOS['Personal'][mot] || mot);
    });

    // Filtro de nuevo personal según el rol elegido (Conductor vs Ayudante)
    $('#mod_personal_actual').on('change', function () {
        const $opt = $(this).find(':selected');
        const rol = $opt.data('rol');
        const actualId = $(this).val();
        poblarSelectPorRol($('#mod_nuevo_personal'), rol, actualId);
    });

    // Agregar cambio de Turno
    $('#btnAddCambioTurno').on('click', function () {
        const nuevo = $('#mod_nuevo_turno').val();
        const motivo = $('#mod_motivo_pred_turno').val();
        const desc = $('#mod_motivo_desc_turno').val();

        if (!nuevo) { Swal.fire('Atención', 'Seleccione un nuevo turno.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de turno.', 'warning'); return; }

        cambiosPendientes = cambiosPendientes.filter((c) => c.tipo !== 'Turno');
        cambiosPendientes.push({
            tipo: 'Turno',
            nuevo_id: nuevo,
            valor_anterior: currentDetalleDia.turno,
            valor_nuevo: nuevo,
            motivo: motivo,
            descripcion: desc
        });

        $('#alertTurnoOk').fadeIn();
        renderTablaCambiosRegistrados(cambiosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de turno agregado a la lista'
        });
    });

    // Agregar cambio de Vehículo
    $('#btnAddCambioVehiculo').on('click', function () {
        const nuevoId = $('#mod_nuevo_vehiculo').val();
        const nuevoLabel = $('#mod_nuevo_vehiculo option:selected').text();
        const motivo = $('#mod_motivo_pred_vehiculo').val();
        const desc = $('#mod_motivo_desc_vehiculo').val();

        if (!nuevoId) { Swal.fire('Atención', 'Seleccione un nuevo vehículo.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de vehículo.', 'warning'); return; }

        cambiosPendientes = cambiosPendientes.filter((c) => c.tipo !== 'Vehículo');
        cambiosPendientes.push({
            tipo: 'Vehículo',
            nuevo_id: nuevoId,
            valor_anterior: currentDetalleDia.vehiculo_label,
            valor_nuevo: nuevoLabel,
            motivo: motivo,
            descripcion: desc
        });

        $('#alertVehiculoOk').fadeIn();
        renderTablaCambiosRegistrados(cambiosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de vehículo agregado a la lista'
        });
    });

    // Agregar cambio de Personal
    $('#btnAddCambioPersonal').on('click', function () {
        const actualId = $('#mod_personal_actual').val();
        const actualLabel = $('#mod_personal_actual option:selected').text();
        const rol = $('#mod_personal_actual option:selected').data('rol') || 'Personal';
        const nuevoId = $('#mod_nuevo_personal').val();
        const nuevoLabel = $('#mod_nuevo_personal option:selected').text();
        const motivo = $('#mod_motivo_pred_personal').val();
        const desc = $('#mod_motivo_desc_personal').val();

        if (!actualId) { Swal.fire('Atención', 'Seleccione el personal que será reemplazado.', 'warning'); return; }
        if (!nuevoId) { Swal.fire('Atención', 'Seleccione el nuevo personal disponible.', 'warning'); return; }
        if (!motivo) { Swal.fire('Atención', 'Seleccione un motivo para el cambio de personal.', 'warning'); return; }
        if (actualId === nuevoId) { Swal.fire('Atención', 'El nuevo personal no puede ser la misma persona.', 'warning'); return; }

        cambiosPendientes = cambiosPendientes.filter((c) => !(c.tipo === 'Personal' && String(c.id_anterior) === String(actualId)));
        cambiosPendientes.push({
            tipo: 'Personal',
            rol: rol,
            id_anterior: actualId,
            nuevo_id: nuevoId,
            valor_anterior: actualLabel,
            valor_nuevo: nuevoLabel,
            motivo: motivo,
            descripcion: desc
        });

        $('#alertPersonalOk').fadeIn();
        renderTablaCambiosRegistrados(cambiosPendientes.length - 1);
        Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true }).fire({
            icon: 'success',
            title: 'Cambio de personal agregado a la lista'
        });
    });

    // Quitar cambio individual de la lista pendiente
    $(document).on('click', '.btn-quitar-cambio', function () {
        const idx = $(this).data('index');
        const removed = cambiosPendientes[idx];
        cambiosPendientes.splice(idx, 1);
        if (removed) {
            if (removed.tipo === 'Turno') $('#alertTurnoOk').hide();
            if (removed.tipo === 'Vehículo') $('#alertVehiculoOk').hide();
            if (removed.tipo === 'Personal') $('#alertPersonalOk').hide();
        }
        renderTablaCambiosRegistrados();
    });

    // Guardar los cambios registrados para el día
    $('#btnSaveModificarDia').on('click', function () {
        if (!cambiosPendientes.length) return;

        const id = $('#mod_detalle_id').val();
        const fecha = (currentDetalleDia && currentDetalleDia.fecha) ? ` del día ${currentDetalleDia.fecha}` : '';

        Swal.fire({
            title: '¿Confirmar reprogramación?',
            text: `Esta acción es irreversible y afectará a la programación${fecha}. ¿Desea confirmar o cancelar?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-check" style="margin-right: 4px;"></i>Confirmar',
            cancelButtonText: '<i class="fa-solid fa-xmark" style="margin-right: 4px;"></i>Cancelar',
            reverseButtons: true
        }).then((result) => {
            if (!result.isConfirmed) return;

            const $btn = $('#btnSaveModificarDia');
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>');

            $.ajax({
                url: `${urlBase}/dias/${id}/guardar-cambios`,
                type: 'POST',
                data: { cambios: cambiosPendientes },
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    closeModalModificarDia();
                    if (diasTable) diasTable.ajax.reload(null, false);
                    programacionesTable.ajax.reload(null, false);
                    Swal.fire({
                        icon: 'success',
                        title: 'Reprogramado',
                        text: res.message || 'La programación cambiará su estado a Reprogramado.',
                        timer: 2200,
                        showConfirmButton: false
                    });
                },
                error: function (xhr) {
                    const json = xhr.responseJSON || {};
                    const errores = json.errores || [json.message || 'Error al guardar los cambios.'];
                    mostrarResultado('#resultadoModificarDia', { valido: false, errores: errores });
                },
                complete: function () {
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        });
    });

    // Finalizar día puntual
    $(document).on('click', '.btn-finalizar-dia-btn', function () {
        const id = $(this).data('id');
        const fecha = $(this).data('fecha');
        Swal.fire({
            title: `¿Finalizar servicio del día ${fecha}?`,
            text: 'Este día puntual se marcará como Finalizado.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            confirmButtonText: 'Sí, finalizar día',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: `${urlBase}/dias/${id}/estado`,
                type: 'PATCH',
                data: { estado: 'Finalizado' },
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Finalizado', text: res.message, timer: 1800, showConfirmButton: false });
                    diasTable.ajax.reload(null, false);
                    programacionesTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo finalizar el día.', 'error');
                }
            });
        });
    });

    // Cancelar día puntual
    $(document).on('click', '.btn-cancelar-dia-btn', function () {
        const id = $(this).data('id');
        const fecha = $(this).data('fecha');
        Swal.fire({
            title: `¿Cancelar servicio del día ${fecha}?`,
            input: 'text',
            inputLabel: 'Motivo de la cancelación puntual:',
            inputPlaceholder: 'Ej. Feriado local imprevisto, cierre de vías...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            confirmButtonText: 'Sí, cancelar día',
            cancelButtonText: 'Volver',
            inputValidator: (value) => {
                if (!value) return '¡Debe ingresar un motivo para cancelar este día!';
            }
        }).then((result) => {
            if (!result.isConfirmed) return;
            $.ajax({
                url: `${urlBase}/dias/${id}/estado`,
                type: 'PATCH',
                data: { estado: 'Cancelado', motivo: result.value },
                headers: { 'X-CSRF-TOKEN': csrfToken },
                success: function (res) {
                    Swal.fire({ icon: 'success', title: 'Cancelado', text: res.message, timer: 1800, showConfirmButton: false });
                    diasTable.ajax.reload(null, false);
                    programacionesTable.ajax.reload(null, false);
                },
                error: function (xhr) {
                    Swal.fire('Error', (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudo cancelar el día.', 'error');
                }
            });
        });
    });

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
                    if (diasTable) diasTable.ajax.reload(null, false);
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

            // Modal Nueva Programación (Rango por Grupo)
            const enModal = { ...base, dropdownParent: $('#modalProgramacion') };
            $('#grupo_personal_id').select2({ ...enModal, placeholder: 'Buscar grupo de personal', allowClear: true });
            $('#conductor_id').select2({ ...enModal, placeholder: 'Buscar conductor por nombre o DNI', allowClear: true });
            $('#ayudantes').select2({
                ...enModal,
                placeholder: 'Buscar y seleccionar ayudantes',
                templateSelection: formatAyudanteChip,
                escapeMarkup: function (m) { return m; }
            });

            // Select2 en Modal Programación Masiva
            $('.masiva-conductor-select').select2({ width: '100%', dropdownParent: $('#modalProgramacionMasiva') });
            $('.masiva-ayudante-select').select2({ width: '100%', dropdownParent: $('#modalProgramacionMasiva') });

            // Select2 en Modal Modificar Masivo de Días
            $('#modmas_nuevo_turno').select2({ width: '100%', dropdownParent: $('#modalModificarMasivoDias') });
            $('#modmas_nuevo_vehiculo').select2({ width: '100%', dropdownParent: $('#modalModificarMasivoDias') });
            $('#modmas_nuevo_personal').select2({ width: '100%', dropdownParent: $('#modalModificarMasivoDias') });

            // Select2 en Modal Modificar Programación Día Individual
            $('#mod_nuevo_turno').select2({ width: '100%', dropdownParent: $('#modalModificarDia') });
            $('#mod_nuevo_vehiculo').select2({ width: '100%', dropdownParent: $('#modalModificarDia') });
            $('#mod_personal_actual').select2({ width: '100%', dropdownParent: $('#modalModificarDia') });
            $('#mod_nuevo_personal').select2({ width: '100%', dropdownParent: $('#modalModificarDia') });

            // Reemplazo interactivo de ayudantes al hacer clic en el chip
            $(document).on('click', '.select2-selection__choice', function (e) {
                if ($(e.target).closest('.select2-selection__choice__remove').length) {
                    return;
                }
                e.stopPropagation();
                e.preventDefault();

                const $choice = $(this);
                const $container = $choice.closest('.select2-container');
                const selectId = $container.prev('select').attr('id');
                const $select = $(`#${selectId}`);

                const $inner = $choice.find('.ayudante-chip-inner');
                let aId = $inner.attr('data-id');
                let aLabel = $inner.find('.ayudante-chip-text').text() || $choice.attr('title') || $choice.text();

                if (!aId) {
                    const clean = $.trim(aLabel.replace('×', ''));
                    $select.find('option:selected').each(function () {
                        if ($(this).text().trim() === clean) aId = $(this).val();
                    });
                }

                if (aId) {
                    reemplazarAyudante(selectId, aId, aLabel);
                }
            });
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

        // Búsqueda y filtros en Días Programados
        let timerBusquedaDias = null;
        document.getElementById('searchDiasInput').addEventListener('input', function () {
            clearTimeout(timerBusquedaDias);
            timerBusquedaDias = setTimeout(() => { if (diasTable) diasTable.search(this.value).draw(); }, 300);
        });

        $('#filterFechaDesde, #filterFechaHasta, #filterEstadoDia, #filterTurnoDia, #filterZonaDia').on('change', function () {
            filterProgIdDia = null;
            if (diasTable) diasTable.ajax.reload();
        });

        // Botón "Ver días de este lote" en tabla de Lotes
        $(document).on('click', '.btn-ver-dias-lote', function () {
            filterProgIdDia = $(this).data('id');
            switchProgTab('dias');
            if (diasTable) diasTable.ajax.reload();
        });

        // Ver Detalles del Grupo
        $(document).on('click', '.btn-ver-detalle-dia', function () {
            verDetallesDia($(this).data('id'));
        });

        // Modificar Programación del Día
        $(document).on('click', '.btn-modificar-dia', function () {
            abrirModificarDia($(this).data('id'));
        });

        // Exportaciones
        function abrirReporteImpresion() {
            const params = new URLSearchParams();

            const fechaDesde = $('#filterFechaDesde').val();
            const fechaHasta = $('#filterFechaHasta').val();
            const estado = $('#filterEstadoDia').val();
            const turno = $('#filterTurnoDia').val();
            const zonaId = $('#filterZonaDia').val();
            const search = diasTable ? diasTable.search() : '';

            if (fechaDesde) params.append('fecha_desde', fechaDesde);
            if (fechaHasta) params.append('fecha_hasta', fechaHasta);
            if (estado && estado !== 'Todos') params.append('estado', estado);
            if (turno && turno !== 'Todos') params.append('turno', turno);
            if (zonaId && zonaId !== 'Todas') params.append('zona_id', zonaId);
            if (typeof filterProgIdDia !== 'undefined' && filterProgIdDia) params.append('programacion_id', filterProgIdDia);
            if (search) params.append('search', search);

            if (typeof selectedDiasIds !== 'undefined' && selectedDiasIds && selectedDiasIds.size > 0) {
                params.append('ids', Array.from(selectedDiasIds).join(','));
            }

            const url = "{{ route('programacion.dias.imprimir') }}" + (params.toString() ? ('?' + params.toString()) : '');
            window.open(url, '_blank');
        }

        $('#btnExportPrint').on('click', abrirReporteImpresion);
        $('#btnExportPdf').on('click', abrirReporteImpresion);
        $('#btnExportExcel').on('click', function () {
            const params = new URLSearchParams();

            const fechaDesde = $('#filterFechaDesde').val();
            const fechaHasta = $('#filterFechaHasta').val();
            const estado = $('#filterEstadoDia').val();
            const turno = $('#filterTurnoDia').val();
            const zonaId = $('#filterZonaDia').val();
            const search = diasTable ? diasTable.search() : '';

            if (fechaDesde) params.append('fecha_desde', fechaDesde);
            if (fechaHasta) params.append('fecha_hasta', fechaHasta);
            if (estado && estado !== 'Todos') params.append('estado', estado);
            if (turno && turno !== 'Todos') params.append('turno', turno);
            if (zonaId && zonaId !== 'Todas') params.append('zona_id', zonaId);
            if (typeof filterProgIdDia !== 'undefined' && filterProgIdDia) params.append('programacion_id', filterProgIdDia);
            if (search) params.append('search', search);

            if (typeof selectedDiasIds !== 'undefined' && selectedDiasIds && selectedDiasIds.size > 0) {
                params.append('ids', Array.from(selectedDiasIds).join(','));
                Swal.fire({
                    icon: 'info',
                    title: 'Exportar Excel',
                    text: `Generando archivo con ${selectedDiasIds.size} día(s) seleccionado(s)...`,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Exportar Excel',
                    text: 'Generando descarga de días programados en Excel...',
                    timer: 2000,
                    showConfirmButton: false
                });
            }

            const url = "{{ route('programacion.dias.export-excel') }}" + (params.toString() ? ('?' + params.toString()) : '');
            window.location.href = url;
        });

        $('#btnExportExcel').on('click', function () {
            const params = new URLSearchParams();

            const fechaDesde = $('#filterFechaDesde').val();
            const fechaHasta = $('#filterFechaHasta').val();
            const estado = $('#filterEstadoDia').val();
            const turno = $('#filterTurnoDia').val();
            const zonaId = $('#filterZonaDia').val();
            const search = diasTable ? diasTable.search() : '';

            if (fechaDesde) params.append('fecha_desde', fechaDesde);
            if (fechaHasta) params.append('fecha_hasta', fechaHasta);
            if (estado && estado !== 'Todos') params.append('estado', estado);
            if (turno && turno !== 'Todos') params.append('turno', turno);
            if (zonaId && zonaId !== 'Todas') params.append('zona_id', zonaId);
            if (typeof filterProgIdDia !== 'undefined' && filterProgIdDia) params.append('programacion_id', filterProgIdDia);
            if (search) params.append('search', search);

            if (typeof selectedDiasIds !== 'undefined' && selectedDiasIds && selectedDiasIds.size > 0) {
                params.append('ids', Array.from(selectedDiasIds).join(','));
                Swal.fire({
                    icon: 'info',
                    title: 'Exportar Excel',
                    text: `Generando archivo con ${selectedDiasIds.size} día(s) seleccionado(s)...`,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Exportar Excel',
                    text: 'Generando descarga de días programados en Excel...',
                    timer: 2000,
                    showConfirmButton: false
                });
            }

            const url = "{{ route('programacion.dias.export-excel') }}" + (params.toString() ? ('?' + params.toString()) : '');
            window.location.href = url;
        });

        // Botones del encabezado y de la tabla
        $('#btnOpenCreateProgramacion').on('click', nuevaProgramacion);
        $('#btnOpenMasiva').on('click', programacionMasiva);

        // Eventos Modal Nueva / Editar Programación
        $('#grupo_personal_id').on('change', function () {
            if (enEdicion) return;
            const val = $(this).val();
            const grupo = GRUPOS[val] || (window.gruposData || []).find((g) => String(g.id) === String(val)) || null;
            cargarPlantilla(grupo);
            setValidado(false);
        });

        $('#formProgramacion').on('input change', 'input, select', function (e) {
            if (e.target.id === 'grupo_personal_id') return;
            setValidado(false);
        });

        $('#btnValidarProgramacion').on('click', validarDisponibilidad);
        $('#formProgramacion').on('submit', function (e) {
            e.preventDefault();
            guardarProgramacion();
        });

        // Eventos Modal Programación Masiva
        $('#formProgramacionMasiva').on('input change', 'input, select', function (e) {
            $('#btnSaveProgramacionMasiva').prop('disabled', true);
            $('#resultadoValidacionGeneral').slideUp(150);
        });

        $('#btnValidarProgramacionMasiva').on('click', validarDisponibilidadMasiva);
        $('#formProgramacionMasiva').on('submit', function (e) {
            e.preventDefault();
            guardarProgramacionMasiva();
        });

        // Acciones sobre filas de tabla de Programaciones
        $(document).on('click', '.btn-ver-detalle-lote', function () {
            verDetalleLote($(this).data('id'));
        });

        $('#btnIrADiasLote').on('click', function () {
            if (!loteActualId) return;
            const loteId = loteActualId;
            closeModalDetalleLote();
            filterProgIdDia = loteId;
            switchProgTab('dias');
            if (diasTable) diasTable.ajax.reload();
        });

        $(document).on('click', '.btn-editar-programacion', function () {
            let data = $(this).data('programacion');
            if (typeof data === 'string') { try { data = JSON.parse(data); } catch (e) {} }
            editarProgramacion(data);
        });

        $(document).on('click', '.btn-historial-programacion', function () {
            verHistorial($(this).data('id'), $(this).data('nombre'));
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

        // Cerrar con clic en el fondo o con Escape
        ['modalProgramacion', 'modalProgramacionMasiva', 'modalDetalleLote', 'modalModificarDia', 'modalModificarMasivoDias', 'modalDetalleDia', 'modalHistorial', 'modalRecorridoDia'].forEach((id) => {
            $(`#${id}`).on('click', function (e) { if (e.target === this) { this.classList.remove('active'); if (id === 'modalRecorridoDia') closeModalRecorridoDia(); } });
        });
        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                $('.modal-overlay.active').removeClass('active');
                closeModalRecorridoDia();
            }
        });

        // =====================================================================
        // SEGUIMIENTO DE RECORRIDO (EN VIVO / HISTÓRICO)
        // =====================================================================
        let mapRecorrido = null;
        let markerCamion = null;
        let polylinePlanificada = null;
        let polylineReal = null;
        let markerInicio = null;
        let markerFin = null;
        let timerTrackingRecorrido = null;
        let currentDetalleRecorridoId = null;

        window.openModalRecorridoDia = function() {
            document.getElementById('modalRecorridoDia').classList.add('active');
        };

        window.closeModalRecorridoDia = function() {
            document.getElementById('modalRecorridoDia').classList.remove('active');
            if (timerTrackingRecorrido) {
                clearInterval(timerTrackingRecorrido);
                timerTrackingRecorrido = null;
            }
            currentDetalleRecorridoId = null;
        };

        function decodeGooglePolyline(encoded) {
            if (!encoded) return [];
            var poly = [];
            var index = 0, len = encoded.length;
            var lat = 0, lng = 0;
            while (index < len) {
                var b, shift = 0, result = 0;
                do {
                    b = encoded.charCodeAt(index++) - 63;
                    result |= (b & 0x1f) << shift;
                    shift += 5;
                } while (b >= 0x20);
                var dlat = ((result & 1) != 0 ? ~(result >> 1) : (result >> 1));
                lat += dlat;
                shift = 0;
                result = 0;
                do {
                    b = encoded.charCodeAt(index++) - 63;
                    result |= (b & 0x1f) << shift;
                    shift += 5;
                } while (b >= 0x20);
                var dlng = ((result & 1) != 0 ? ~(result >> 1) : (result >> 1));
                lng += dlng;
                poly.push([lat / 1e5, lng / 1e5]);
            }
            return poly;
        }

        let infoWindowCamion = null;

        async function initMapRecorridoSiNoExiste() {
            if (!mapRecorrido) {
                const mapEl = document.getElementById('mapRecorridoDia');
                if (!mapEl) return;

                if (window.google && window.google.maps) {
                    if (window.google.maps.importLibrary) {
                        const { Map } = await google.maps.importLibrary('maps');
                        mapRecorrido = new Map(mapEl, {
                            center: { lat: -6.7714, lng: -79.8409 },
                            zoom: 14,
                            mapTypeControl: false,
                            streetViewControl: false,
                            fullscreenControl: false,
                            mapId: @json($googleMapId) || undefined
                        });
                    } else if (window.google.maps.Map) {
                        mapRecorrido = new google.maps.Map(mapEl, {
                            center: { lat: -6.7714, lng: -79.8409 },
                            zoom: 14,
                            mapTypeControl: false,
                            streetViewControl: false,
                            fullscreenControl: false
                        });
                    }
                    if (window.google.maps.InfoWindow) {
                        infoWindowCamion = new google.maps.InfoWindow();
                    }
                }
            }
            setTimeout(() => {
                if (mapRecorrido && window.google && window.google.maps) {
                    google.maps.event.trigger(mapRecorrido, 'resize');
                }
            }, 250);
        }

        function limpiarCapasRecorrido() {
            if (polylinePlanificada) { polylinePlanificada.setMap(null); polylinePlanificada = null; }
            if (polylineReal) { polylineReal.setMap(null); polylineReal = null; }
            if (markerCamion) { markerCamion.setMap(null); markerCamion = null; }
            if (markerInicio) { markerInicio.setMap(null); markerInicio = null; }
            if (markerFin) { markerFin.setMap(null); markerFin = null; }
            if (infoWindowCamion) { infoWindowCamion.close(); }
        }

        async function cargarRecorridoDia(detalleId, esPolling = false) {
            await initMapRecorridoSiNoExiste();

            $.ajax({
                url: `/programacion/dias/${detalleId}/recorrido`,
                method: 'GET',
                success: function(resp) {
                    if (!resp.success || !resp.detalle) return;
                    const d = resp.detalle;

                    // 1. Cabecera y datos
                    let badgeHtml = '';
                    if (d.es_en_curso) {
                        badgeHtml = '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border-radius:6px;font-size:0.76rem;font-weight:800;background:#dcfce7;color:#166534;border:1px solid #86efac;"><span class="pulse-dot-live"></span> EN CURSO (EN VIVO)</span>';
                    } else if (d.es_finalizado) {
                        badgeHtml = '<span style="display:inline-block;padding:4px 10px;border-radius:6px;font-size:0.76rem;font-weight:700;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">FINALIZADO</span>';
                    } else {
                        badgeHtml = `<span style="display:inline-block;padding:4px 10px;border-radius:6px;font-size:0.76rem;font-weight:700;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">${d.estado}</span>`;
                    }
                    $('#recDiaEstadoBadge').html(badgeHtml);

                    const veh = d.vehiculo ? `${d.vehiculo.placa} (${d.vehiculo.modelo || ''})` : 'Sin vehículo';
                    const cond = d.conductor ? d.conductor.nombre : 'Sin conductor';
                    $('#recDiaVehiculoConductor').text(`${veh} · ${cond}`);

                    const zonaNom = d.zona ? d.zona.nombre : '—';
                    $('#recDiaZonaTurno').text(`${zonaNom} · Turno ${d.turno} (${d.fecha})`);

                    if (d.ultima_posicion) {
                        $('#recDiaVelocidadLatido').html(`<strong>${d.ultima_posicion.velocidad_kmh} km/h</strong> · Latido: ${d.ultima_posicion.actualizado_en}`);
                    } else {
                        $('#recDiaVelocidadLatido').text(d.es_finalizado ? 'Ruta completada' : 'A la espera de señal GPS');
                    }

                    $('#recDiaResumenPuntos').html(`<strong>${d.total_puntos_recorridos}</strong> puntos GPS registrados · Ruta: ${d.ruta_planificada?.codigo || 'N/A'}`);
                    $('#recDiaTiemposRecorrido').text(`Inicio: ${d.hora_inicio} | Fin: ${d.hora_fin}`);

                    if (!mapRecorrido || !window.google || !window.google.maps) return;

                    // 2. Trazados en el Mapa
                    limpiarCapasRecorrido();
                    const bounds = new google.maps.LatLngBounds();
                    let hasBounds = false;

                    // a) Ruta planificada (teórica Google Routes / BD)
                    if (d.ruta_planificada && d.ruta_planificada.polyline) {
                        const ptsPlan = decodeGooglePolyline(d.ruta_planificada.polyline);
                        if (ptsPlan.length > 0) {
                            const pathPlan = ptsPlan.map(p => ({ lat: p[0], lng: p[1] }));
                            polylinePlanificada = new google.maps.Polyline({
                                path: pathPlan,
                                geodesic: true,
                                strokeColor: '#2563eb',
                                strokeOpacity: 0.7,
                                strokeWeight: 4,
                                map: mapRecorrido
                            });
                            pathPlan.forEach(pt => {
                                bounds.extend(pt);
                                hasBounds = true;
                            });
                        }
                    }

                    // b) Puntos de ruta inicio / fin
                    if (d.ruta_planificada && d.ruta_planificada.puntos && d.ruta_planificada.puntos.length > 0) {
                        const primerPunto = d.ruta_planificada.puntos[0];
                        const ultimoPunto = d.ruta_planificada.puntos[d.ruta_planificada.puntos.length - 1];

                        markerInicio = new google.maps.Marker({
                            position: { lat: parseFloat(primerPunto.lat), lng: parseFloat(primerPunto.lng) },
                            map: mapRecorrido,
                            title: 'Punto de Inicio de Ruta',
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 8,
                                fillColor: '#16a34a',
                                fillOpacity: 1,
                                strokeColor: '#ffffff',
                                strokeWeight: 2
                            }
                        });

                        markerFin = new google.maps.Marker({
                            position: { lat: parseFloat(ultimoPunto.lat), lng: parseFloat(ultimoPunto.lng) },
                            map: mapRecorrido,
                            title: 'Punto de Finalización de Ruta',
                            icon: {
                                path: google.maps.SymbolPath.CIRCLE,
                                scale: 8,
                                fillColor: '#dc2626',
                                fillOpacity: 1,
                                strokeColor: '#ffffff',
                                strokeWeight: 2
                            }
                        });

                        bounds.extend(markerInicio.getPosition());
                        bounds.extend(markerFin.getPosition());
                        hasBounds = true;
                    }

                    // c) Recorrido real transmitido por el camión
                    if (d.trazado_real && d.trazado_real.length > 0) {
                        const pathReal = d.trazado_real.map(p => ({ lat: parseFloat(p.lat), lng: parseFloat(p.lng) }));
                        polylineReal = new google.maps.Polyline({
                            path: pathReal,
                            geodesic: true,
                            strokeColor: '#16a34a',
                            strokeOpacity: 0.95,
                            strokeWeight: 5,
                            map: mapRecorrido
                        });
                        pathReal.forEach(pt => {
                            bounds.extend(pt);
                            hasBounds = true;
                        });
                    }

                    // d) Marcador de Camión (Última ubicación)
                    if (d.ultima_posicion) {
                        const posCamion = { lat: parseFloat(d.ultima_posicion.lat), lng: parseFloat(d.ultima_posicion.lng) };
                        bounds.extend(posCamion);
                        hasBounds = true;

                        markerCamion = new google.maps.Marker({
                            position: posCamion,
                            map: mapRecorrido,
                            title: `Camión: ${veh}`,
                            icon: {
                                url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40">
                                        <circle cx="20" cy="20" r="18" fill="#15803d" stroke="#ffffff" stroke-width="3"/>
                                        <text x="20" y="27" font-size="20" text-anchor="middle">🚛</text>
                                    </svg>
                                `),
                                scaledSize: new google.maps.Size(40, 40),
                                anchor: new google.maps.Point(20, 20)
                            }
                        });

                        const infoContent = `
                            <div style="font-family:sans-serif;padding:4px;min-width:180px;">
                                <strong style="font-size:13px;color:#166534;">${veh}</strong><br>
                                <span style="font-size:12px;color:#334155;">Conductor: ${cond}</span><br>
                                <span style="font-size:12px;color:#0284c7;">Velocidad: <b>${d.ultima_posicion.velocidad_kmh} km/h</b></span><br>
                                <small style="color:#64748b;">Actualizado: ${d.ultima_posicion.actualizado_en}</small>
                            </div>
                        `;

                        markerCamion.addListener('click', () => {
                            if (infoWindowCamion) {
                                infoWindowCamion.setContent(infoContent);
                                infoWindowCamion.open(mapRecorrido, markerCamion);
                            }
                        });

                        if (esPolling && infoWindowCamion) {
                            infoWindowCamion.setContent(infoContent);
                        }
                    }

                    // 3. Ajuste de zoom y centrado
                    if (!esPolling && hasBounds) {
                        mapRecorrido.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
                    }

                    // 4. Polling automático si está 'En Curso'
                    if (d.es_en_curso) {
                        if (!timerTrackingRecorrido) {
                            timerTrackingRecorrido = setInterval(() => {
                                if (currentDetalleRecorridoId) {
                                    cargarRecorridoDia(currentDetalleRecorridoId, true);
                                }
                            }, 5000);
                        }
                    } else {
                        if (timerTrackingRecorrido) {
                            clearInterval(timerTrackingRecorrido);
                            timerTrackingRecorrido = null;
                        }
                    }
                },
                error: function() {
                    $('#recDiaEstadoBadge').html('<span style="color:#ef4444;">Error al cargar datos</span>');
                }
            });
        }

        // Acciones de botones del modal de recorrido
        $(document).on('click', '.btn-ver-recorrido-dia', function () {
            const detalleId = $(this).data('id');
            currentDetalleRecorridoId = detalleId;
            openModalRecorridoDia();
            cargarRecorridoDia(detalleId, false);
        });

        $('#btnCentrarCamionRec').on('click', function () {
            if (markerCamion && mapRecorrido) {
                mapRecorrido.panTo(markerCamion.getPosition());
                mapRecorrido.setZoom(16);
                if (infoWindowCamion) {
                    infoWindowCamion.open(mapRecorrido, markerCamion);
                }
            }
        });

        $('#btnRefrescarRecorrido').on('click', function () {
            if (currentDetalleRecorridoId) {
                cargarRecorridoDia(currentDetalleRecorridoId, false);
            }
        });

        inicializarOpcionesTripulacionMasiva();
    });
</script>
@endpush
