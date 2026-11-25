@extends('layouts.app')

@section('title', 'Rutas de Recojo - EcoRutas')

@push('styles')
    <style>
        /* ---------- Página: mapa a la izquierda, lista a la derecha ---------- */
        .zonas-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(330px, 1fr);
            gap: 1.25rem;
            align-items: stretch;
            height: calc(100vh - 215px);
            min-height: 520px;
        }
        .zonas-map-card {
            position: relative;
            padding: 0;
            overflow: hidden;
        }
        .zonas-map {
            width: 100%;
            height: 100%;
            position: relative;
            z-index: 0;
        }
        .zonas-legend {
            position: absolute;
            left: 12px;
            bottom: 12px;
            z-index: 500;
            background-color: rgba(255, 255, 255, 0.94);
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            padding: 0.5rem 0.75rem;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
            font-size: 0.72rem;
            font-weight: 600;
            color: #2E3B23;
        }
        .zonas-legend-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .zonas-legend-line {
            display: inline-block;
            width: 26px;
            height: 0;
            border-top: 3px solid #6B8F47;
        }
        .zonas-legend-line.is-dashed { border-top-style: dashed; }
        .zonas-legend-line.is-ruta { border-top-color: #2E3B23; }

        .zonas-list-panel {
            display: flex;
            flex-direction: column;
            padding: 0;
            min-height: 0;
            overflow: hidden;
        }
        .zonas-list-header {
            padding: 1rem 1rem 0.75rem;
            border-bottom: 1px solid #edebe1;
            display: flex;
            flex-direction: column;
            gap: 0.6rem;
        }
        .zonas-list-meta {
            font-size: 0.8rem;
            font-weight: 600;
            color: #7A7A5C;
        }
        .zonas-lista {
            flex: 1;
            overflow-y: auto;
            padding: 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        @media (max-width: 1100px) {
            .zonas-layout {
                grid-template-columns: 1fr;
                height: auto;
            }
            .zonas-map-card { height: 55vh; min-height: 380px; }
            .zonas-list-panel { max-height: 70vh; }
        }

        /* ---------- Tarjetas de zona (tipo listado) ---------- */
        .zona-item {
            flex-shrink: 0;   /* sin esto las tarjetas se encogen y la lista nunca hace scroll */
            --zona-color: #6B8F47;
            background-color: #ffffff;
            border: 1px solid rgba(201, 199, 176, 0.65);
            border-radius: 14px;
            overflow: hidden;
            transition: box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .zona-item:hover {
            border-color: var(--zona-color);
        }
        .zona-item.is-selected {
            border-color: var(--zona-color);
            box-shadow: 0 6px 16px rgba(46, 59, 35, 0.12);
        }
        .zona-item-head {
            display: flex;
            align-items: stretch;
            width: 100%;
            gap: 0.85rem;
            padding: 0.85rem 1rem 0.85rem 0;
            background: none;
            border: none;
            text-align: left;
            font-family: inherit;
            cursor: pointer;
        }
        .zona-item-colorbar {
            width: 6px;
            flex-shrink: 0;
            background-color: var(--zona-color);
            border-radius: 0 6px 6px 0;
        }
        .zona-item-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .zona-item-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .zona-codigo {
            font-family: monospace;
            font-size: 0.74rem;
            font-weight: 700;
            color: #2E3B23;
            background-color: #f1f7ed;
            border: 1px solid #d5e0cd;
            padding: 1px 8px;
            border-radius: 6px;
        }
        .zona-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 700;
        }
        .zona-badge-activa {
            background-color: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }
        .zona-badge-inactiva {
            background-color: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }
        .zona-item-nombre {
            font-size: 1rem;
            font-weight: 800;
            color: #2E3B23;
            margin: 0;
        }
        .zona-item-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.3rem 1rem;
            font-size: 0.78rem;
            color: #64748b;
        }
        .zona-item-meta i {
            width: 14px;
            text-align: center;
            color: #7A7A5C;
        }
        .zona-item-chevron {
            align-self: center;
            color: #94a3b8;
            font-size: 0.8rem;
            transition: transform 0.2s ease;
        }
        .zona-item.is-selected .zona-item-chevron {
            transform: rotate(180deg);
        }
        .zona-item-detalle {
            padding: 0 1rem 1rem 1.15rem;
            border-top: 1px dashed #e4e2d8;
            margin-left: 6px;
        }
        .zona-detalle-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.6rem 1rem;
            margin: 0.85rem 0;
        }
        .zona-detalle-grid dt {
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #7A7A5C;
        }
        .zona-detalle-grid dd {
            margin: 0;
            font-size: 0.84rem;
            font-weight: 600;
            color: #2E3B23;
        }
        .zona-rutas-title {
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #7A7A5C;
            margin-bottom: 0.4rem;
        }
        .zona-rutas ul {
            list-style: none;
            margin: 0 0 0.85rem 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 0.3rem;
        }
        .zona-rutas li {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            font-size: 0.78rem;
            padding: 0.4rem 0.6rem;
            background-color: #fafaf8;
            border: 1px solid #edebe1;
            border-radius: 8px;
        }
        .zona-ruta-nombre {
            font-weight: 700;
            color: #2E3B23;
        }
        .zona-ruta-nombre i {
            color: #6B8F47;
            margin-right: 0.3rem;
        }
        .zona-ruta-meta {
            color: #64748b;
            white-space: nowrap;
        }
        .zona-ruta-vacia {
            color: #94a3b8;
            justify-content: center !important;
        }
        .zona-item-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .zona-link-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            height: 34px;
            padding: 0 0.7rem;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            text-decoration: none;
            background-color: #ffffff;
            color: #2E3B23;
            border: 1px solid #d5e0cd;
            transition: all 0.15s ease;
        }
        .zona-link-btn:hover {
            background-color: #f4f6f0;
        }
        .zona-link-btn.is-primary {
            background-color: #6B8F47;
            border-color: #6B8F47;
            color: #ffffff;
        }
        .zona-link-btn.is-primary:hover {
            background-color: #557238;
        }
        .zonas-vacio {
            text-align: center;
            padding: 2rem 1rem;
            color: #7A7A5C;
            font-size: 0.88rem;
        }
        .zonas-vacio i {
            display: block;
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
            color: #c9c7b0;
        }

        /* ---------- Modal grande: mapa a la izquierda, datos a la derecha ---------- */
        .modal-dialog-large.zona-modal {
            width: calc(100vw - 2rem);
            max-width: 1900px;
            height: 92vh;
            max-height: 92vh;
        }
        .zona-modal-body {
            flex: 1;
            min-height: 0;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 390px;
        }
        .zona-modal-map-wrap {
            position: relative;
            min-height: 0;
        }
        .zona-modal-map-wrap .zonas-map {
            position: absolute;
            inset: 0;
            height: 100%;
        }
        .zona-form-panel {
            overflow-y: auto;
            padding: 1.25rem 1.5rem;
            border-left: 1px solid #edebe1;
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            background-color: #ffffff;
        }
        .zona-form-section {
            font-size: 0.68rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #7A7A5C;
            margin-top: 0.25rem;
        }
        .zona-modal-expandido .zona-modal-body {
            grid-template-columns: 1fr;
        }
        .zona-modal-expandido .zona-form-panel {
            display: none;
        }
        @media (max-width: 900px) {
            .zona-modal-body {
                grid-template-columns: 1fr;
                grid-template-rows: 55% 1fr;
            }
            .zona-form-panel {
                border-left: none;
                border-top: 1px solid #edebe1;
            }
        }

        /* Buscador de direcciones sobre el mapa */
        .zona-map-search {
            position: absolute;
            top: 12px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            width: min(430px, 56%);
        }
        .zona-map-search-box {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            background-color: #ffffff;
            border: 1px solid #d5e0cd;
            border-radius: 9999px;
            padding: 0.3rem 0.4rem 0.3rem 0.85rem;
            box-shadow: 0 4px 12px rgba(46, 59, 35, 0.18);
        }
        .zona-map-search-box i {
            color: #7A7A5C;
        }
        .zona-map-search-box input {
            flex: 1;
            min-width: 0;
            border: none !important;
            background: transparent !important;
            padding: 0.3rem 0.2rem !important;
            font-size: 0.84rem;
            color: #2E3B23;
            outline: none !important;
            box-shadow: none !important;
        }
        .zona-map-search-box button {
            border: none;
            background-color: #6B8F47;
            color: #ffffff;
            font-size: 0.76rem;
            font-weight: 700;
            font-family: inherit;
            padding: 0.4rem 0.85rem;
            border-radius: 9999px;
            cursor: pointer;
        }
        .zona-map-search-results {
            margin-top: 0.4rem;
            background-color: #ffffff;
            border: 1px solid #d5e0cd;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 20px rgba(46, 59, 35, 0.18);
            display: none;
        }
        .zona-map-search-results.is-open {
            display: block;
        }
        .zona-busqueda-item {
            display: block;
            width: 100%;
            text-align: left;
            padding: 0.55rem 0.85rem;
            font-size: 0.8rem;
            font-family: inherit;
            color: #2E3B23;
            background: none;
            border: none;
            border-bottom: 1px solid #f0eee6;
            cursor: pointer;
        }
        .zona-busqueda-item:last-child { border-bottom: none; }
        .zona-busqueda-item:hover { background-color: #f4f6f0; }
        .zona-busqueda-item.is-info {
            color: #7A7A5C;
            cursor: default;
        }

        /* Herramientas propias sobre el mapa (editar vértices, borrar, ampliar) */
        .zona-map-tools {
            position: absolute;
            top: 64px;
            right: 10px;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
            align-items: flex-end;
        }
        .zona-map-tools button {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background-color: #ffffff;
            border: 1px solid #d5e0cd;
            color: #2E3B23;
            font-size: 0.76rem;
            font-weight: 700;
            font-family: inherit;
            padding: 0.45rem 0.75rem;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(46, 59, 35, 0.15);
        }
        .zona-map-tools button:hover { background-color: #f4f6f0; }
        .zona-map-tools button.is-active {
            background-color: #6B8F47;
            border-color: #6B8F47;
            color: #ffffff;
        }
        .zona-map-area {
            position: absolute;
            left: 12px;
            bottom: 12px;
            z-index: 1000;
            background-color: rgba(46, 59, 35, 0.92);
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.4rem 0.85rem;
            border-radius: 9999px;
        }

        /* Estado del perímetro en el formulario */
        .zona-estado {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            padding: 0.65rem 0.8rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 600;
            line-height: 1.4;
        }
        .zona-estado i { margin-top: 2px; }
        .zona-estado-info {
            background-color: #f1f5f9;
            color: #475569;
        }
        .zona-estado-ok {
            background-color: #dcfce7;
            color: #166534;
        }
        .zona-estado-error {
            background-color: #fee2e2;
            color: #991b1b;
        }
        .zona-ayuda {
            font-size: 0.76rem;
            color: #7A7A5C;
            line-height: 1.5;
            margin: 0;
            padding-left: 1.1rem;
        }

        /* ---------- Google Maps: evita conflictos con los estilos base del proyecto ---------- */
        .gm-style img,
        .gm-style svg {
            max-width: none !important;
            max-height: none !important;
        }
        .zonas-map-aviso {
            position: absolute;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 1.5rem;
            background-color: #FAF7EE;
            color: #7A7A5C;
            font-size: 0.9rem;
            font-weight: 600;
            z-index: 5;
        }
        .zonas-map-aviso.is-visible { display: flex; }

        /* Etiqueta de zona sobre el mapa */
        .zona-label {
            background-color: rgba(255, 255, 255, 0.92);
            border: 1px solid #d5e0cd;
            color: #2E3B23;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            white-space: nowrap;
            pointer-events: none;
        }
        .zona-label-tenue { opacity: 0.75; }
        .zona-pin {
            width: 14px;
            height: 14px;
            border-radius: 9999px;
            border: 2px solid #ffffff;
            box-shadow: 0 1px 4px rgba(0, 0, 0, 0.35);
        }

        /* Filtro por estado */
        .zonas-filtros {
            display: flex;
            gap: 0.4rem;
            flex-wrap: wrap;
        }
        .zonas-filtro {
            border: 1px solid #d5e0cd;
            background-color: #ffffff;
            color: #2E3B23;
            font-family: inherit;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.25rem 0.7rem;
            border-radius: 9999px;
            cursor: pointer;
        }
        .zonas-filtro:hover { background-color: #f4f6f0; }
        .zonas-filtro.is-active {
            background-color: #6B8F47;
            border-color: #6B8F47;
            color: #ffffff;
        }
        .zona-badge-sinper {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }


        /* ---------- Rutas ---------- */
        .rutas-select {
            width: 100%;
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            padding: 0.5rem 0.7rem;
            font-family: inherit;
            font-size: 0.84rem;
            font-weight: 600;
            color: #2E3B23;
            background-color: #ffffff;
        }
        .rutas-select:focus {
            outline: none;
            border-color: #6B8F47;
            box-shadow: 0 0 0 2px rgba(107, 143, 71, 0.2);
        }
        .ruta-vista-estado {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 500;
            max-width: min(420px, 70%);
            background-color: rgba(255, 255, 255, 0.95);
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            padding: 0.4rem 0.75rem;
            font-size: 0.76rem;
            font-weight: 700;
            color: #2E3B23;
            display: none;
            gap: 0.45rem;
            align-items: center;
        }
        .ruta-vista-estado.is-visible { display: flex; }
        .ruta-vista-estado.is-aviso { color: #92400e; background-color: #fffbeb; border-color: #fcd34d; }
        .zonas-legend-dot {
            display: inline-block;
            width: 14px;
            height: 14px;
            border-radius: 9999px;
            border: 2px solid #ffffff;
            box-shadow: 0 0 0 1px #c9c7b0;
            margin: 0 6px 0 6px;
        }

        /* Puntos numerados sobre el mapa */
        .ruta-pin {
            width: 26px;
            height: 26px;
            border-radius: 9999px;
            border: 2px solid #ffffff;
            box-shadow: 0 1px 5px rgba(0, 0, 0, 0.45);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 800;
            display: flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            cursor: grab;
        }
        .ruta-pin.is-inicio { background-color: #22c55e; }
        .ruta-pin.is-fin { background-color: #ef4444; }
        .ruta-pin.is-paso {
            width: 22px;
            height: 22px;
            background-color: #2E3B23;
            color: #F6D998;
        }
        .ruta-pin.is-fijo { cursor: pointer; }

        /* Lista de puntos en el formulario */
        .ruta-puntos {
            flex-shrink: 0;   /* sin esto la lista se encoge a cero dentro del panel con scroll */
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            max-height: 300px;
            overflow-y: auto;
            padding-right: 2px;
        }
        .ruta-puntos:empty::before {
            content: 'Aún no hay puntos. Haga clic en el mapa para marcar el inicio de la ruta.';
            font-size: 0.78rem;
            color: #94a3b8;
        }
        .ruta-punto-fila {
            flex-shrink: 0;
            display: grid;
            grid-template-columns: 62px minmax(0, 1fr) 30px;
            gap: 0.35rem;
            align-items: center;
            padding: 0.45rem 0.5rem;
            background-color: #fafaf8;
            border: 1px solid #edebe1;
            border-radius: 10px;
        }
        .ruta-punto-tag {
            font-size: 0.68rem;
            font-weight: 800;
            text-align: center;
            padding: 3px 0;
            border-radius: 9999px;
            color: #ffffff;
            background-color: #2E3B23;
        }
        .ruta-punto-tag.is-inicio { background-color: #22c55e; }
        .ruta-punto-tag.is-fin { background-color: #ef4444; }
        .zona-coord-quitar {
            border: none;
            background-color: #ef4444;
            color: #ffffff;
            border-radius: 6px;
            height: 28px;
            cursor: pointer;
            font-size: 0.72rem;
        }
        .zona-coord-quitar:hover { background-color: #dc2626; }
        .ruta-punto-ubic {
            border: none;
            background: none;
            padding: 0;
            text-align: left;
            font-family: monospace;
            font-size: 0.74rem;
            color: #2E3B23;
            cursor: pointer;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .ruta-punto-ubic:hover { text-decoration: underline; }
        .ruta-punto-ref {
            grid-column: 1 / -1;
            min-width: 0;
            border: 1px solid #d5e0cd;
            border-radius: 6px;
            padding: 0.3rem 0.45rem;
            font-size: 0.76rem;
            font-family: inherit;
            color: #2E3B23;
            background-color: #ffffff;
        }
        .ruta-punto-ref:focus {
            outline: none;
            border-color: #6B8F47;
            box-shadow: 0 0 0 2px rgba(107, 143, 71, 0.2);
        }
        .ruta-nota {
            font-size: 0.78rem;
            line-height: 1.45;
            color: #475569;
            background-color: #f1f7ed;
            border: 1px solid #d5e0cd;
            border-radius: 10px;
            padding: 0.55rem 0.75rem;
        }
        .zona-estado-aviso {
            background-color: #fffbeb;
            color: #92400e;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Rutas de Recojo</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="rutasInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="rutasInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="rutasInfoPopover">
                    Recorridos de recojo de cada zona. Cada ruta tiene un punto de inicio, un punto final y puntos de paso opcionales, todos dentro del perímetro de su zona. El trazado por calles se propone automáticamente y se ajusta moviendo los puntos.
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-primary" id="btnNuevaRuta">
                <i class="fa-solid fa-plus"></i><span>Ruta</span>
            </button>
        </div>
    </div>

    <!-- Mapa (izquierda) y listado de rutas (derecha) -->
    <div class="zonas-layout">
        <div class="app-card zonas-map-card">
            <div id="mapaRutas" class="zonas-map"></div>
            <div class="zonas-map-aviso" id="mapaRutasAviso"></div>
            <div class="ruta-vista-estado" id="rutaVistaEstado"></div>
            <div class="zonas-legend">
                <div class="zonas-legend-item"><span class="zonas-legend-line"></span> Perímetro de la zona</div>
                <div class="zonas-legend-item"><span class="zonas-legend-line is-ruta"></span> Ruta seleccionada</div>
                <div class="zonas-legend-item"><span class="zonas-legend-dot" style="background-color:#22c55e"></span> Inicio</div>
                <div class="zonas-legend-item"><span class="zonas-legend-dot" style="background-color:#ef4444"></span> Fin</div>
                <div class="zonas-legend-item"><span class="zonas-legend-dot" style="background-color:#2E3B23"></span> Punto de paso</div>
            </div>
        </div>

        <aside class="app-card zonas-list-panel">
            <div class="zonas-list-header">
                <div class="vehiculos-search-wrap" style="min-width: 0;">
                    <span class="vehiculos-search-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="rutasBuscar" class="vehiculos-search-input" placeholder="Buscar por nombre, código o zona..." autocomplete="off">
                </div>
                <select id="rutasZona" class="rutas-select" aria-label="Filtrar por zona"></select>
                <div class="zonas-filtros" id="rutasFiltros">
                    <button type="button" class="zonas-filtro is-active" data-filtro="todas">Todas</button>
                    <button type="button" class="zonas-filtro" data-filtro="Activa">Activas</button>
                    <button type="button" class="zonas-filtro" data-filtro="Inactiva">Inactivas</button>
                </div>
                <div class="zonas-list-meta" id="rutasContador"></div>
            </div>
            <div class="zonas-lista" id="rutasLista"></div>
        </aside>
    </div>

    <!-- Modal crear / editar ruta -->
    <div class="modal-overlay" id="modalRuta" role="dialog" aria-modal="true" aria-labelledby="modalRutaTitle">
        <div class="modal-dialog-large zona-modal" id="rutaModalDialog">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-route"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalRutaTitle">Nueva Ruta</h2>
                        <p class="modal-subtitle-text">Marque el inicio y el final en el mapa y ajuste los puntos de la ruta</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" id="btnCerrarRuta" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="zona-modal-body">
                <!-- Mapa (izquierda) -->
                <div class="zona-modal-map-wrap">
                    <div id="mapaModalRuta" class="zonas-map"></div>

                    <div class="zona-map-search" id="rutaMapSearch">
                        <div class="zona-map-search-box">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="rutaBuscarDireccion" placeholder="Buscar dirección o lugar en el distrito..." autocomplete="off">
                            <button type="button" id="btnBuscarRuta">Buscar</button>
                        </div>
                        <div class="zona-map-search-results" id="rutaBuscarResultados"></div>
                    </div>

                    <div class="zona-map-tools" id="rutaMapTools">
                        <button type="button" id="btnAmpliarMapa"><i class="fa-solid fa-expand"></i><span>Ampliar mapa</span></button>
                        <button type="button" id="btnModoPaso"><i class="fa-solid fa-location-pin"></i><span>Agregar punto de paso</span></button>
                        <button type="button" id="btnInvertir"><i class="fa-solid fa-arrows-rotate"></i><span>Invertir sentido</span></button>
                        <button type="button" id="btnLimpiarPuntos"><i class="fa-solid fa-trash-can"></i><span>Quitar todos los puntos</span></button>
                    </div>

                    <div class="zona-map-area" id="rutaResumen">Sin calcular</div>
                </div>

                <!-- Datos de la ruta (derecha) -->
                <form id="formRuta" class="zona-form-panel" novalidate>
                    <div class="zona-form-section">Datos de la ruta</div>

                    <div class="form-group-custom">
                        <label for="ruta_codigo" class="form-label-custom">Código de ruta</label>
                        <input type="text" id="ruta_codigo" class="form-control-custom" disabled>
                    </div>

                    <div class="form-group-custom">
                        <label for="ruta_nombre" class="form-label-custom">Nombre de la ruta <span class="req">*</span></label>
                        <input type="text" id="ruta_nombre" class="form-control-custom" placeholder="Ej. Ruta Matutina Norte" maxlength="120" autocomplete="off">
                        <span class="form-error-text" id="err_ruta_nombre"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="ruta_zona" class="form-label-custom">Zona <span class="req">*</span></label>
                        <select id="ruta_zona" class="form-control-custom"></select>
                        <span class="form-error-text" id="err_ruta_zona"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="ruta_estado" class="form-label-custom">Estado <span class="req">*</span></label>
                        <select id="ruta_estado" class="form-control-custom">
                            <option value="Activa">Activa</option>
                            <option value="Inactiva">Inactiva</option>
                        </select>
                    </div>

                    <div class="form-group-custom">
                        <label for="ruta_descripcion" class="form-label-custom">Descripción</label>
                        <textarea id="ruta_descripcion" class="form-control-custom" rows="3" maxlength="500" placeholder="Agregue una descripción de la ruta"></textarea>
                        <span class="form-error-text" id="err_ruta_descripcion"></span>
                    </div>

                    <div class="zona-form-section">Puntos de la ruta</div>

                    <div class="zona-estado zona-estado-info" id="rutaEstadoBox"></div>
                    <div class="ruta-puntos" id="rutaPuntosLista"></div>
                    <span class="form-error-text" id="err_ruta_puntos"></span>

                    <div class="ruta-nota">
                        <strong>Ruta sugerida automáticamente</strong> por el camino más rápido entre los puntos. Ajuste los puntos para que recorra las calles de la zona.
                    </div>

                    <ul class="zona-ayuda">
                        <li>Haga clic en el mapa para marcar el inicio y luego el final. Todos los puntos deben quedar dentro del perímetro de la zona.</li>
                        <li>Arrastre un punto para moverlo. Haga clic sobre la línea para añadir un punto de paso y clic derecho sobre un punto para quitarlo.</li>
                        <li>El buscador solo lleva el mapa al lugar; el punto lo define usted con un clic.</li>
                        <li>"Ampliar mapa" oculta este panel para trabajar con más detalle.</li>
                    </ul>
                </form>
            </div>

            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" id="btnCancelarRuta">Cancelar</button>
                <button type="submit" form="formRuta" class="btn-modal-submit" id="btnGuardarRuta" disabled>
                    <i class="fa-solid fa-check"></i>
                    <span>Guardar Ruta</span>
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
@if ($googleKey)
<script>
    // Cargador oficial de Google Maps (las librerías se piden con importLibrary).
    (g=>{var h,a,k,p="The Google Maps JavaScript API",c="google",l="importLibrary",q="__ib__",m=document,b=window;b=b[c]||(b[c]={});var d=b.maps||(b.maps={}),r=new Set,e=new URLSearchParams,u=()=>h||(h=new Promise(async(f,n)=>{await (a=m.createElement("script"));e.set("libraries",[...r]+"");for(k in g)e.set(k.replace(/[A-Z]/g,t=>"_"+t[0].toLowerCase()),g[k]);e.set("callback",c+".maps."+q);a.src=`https://maps.${c}apis.com/maps/api/js?`+e;d[q]=f;a.onerror=()=>h=n(Error(p+" could not load."));a.nonce=m.querySelector("script[nonce]")?.nonce||"";m.head.append(a)}));d[l]?console.warn(p+" only loads once. Ignoring:",g):d[l]=(f,...n)=>r.add(f)&&u().then(()=>d[l](f,...n))})({
        key: @json($googleKey),
        v: "weekly",
        language: "es",
        region: "PE"
    });
</script>
@endif
<script src="https://cdn.jsdelivr.net/npm/@turf/turf@6.5.0/turf.min.js"></script>
<script>
(function () {
    'use strict';

    // ======================================================================
    // Configuración
    // ======================================================================
    const URL_ZONAS = @json(route('zonas.index'));
    const RUTAS_URLS = {
        store: @json(route('zonas.rutas.store')),
        update: @json(route('zonas.rutas.update', ['ruta' => '__ID__'])),
        destroy: @json(route('zonas.rutas.destroy', ['ruta' => '__ID__']))
    };
    const GOOGLE = { key: @json($googleKey), mapId: @json($googleMapId) };

    const CENTRO = { lat: -6.7714, lng: -79.8409 };   // Chiclayo
    const ZOOM = 13;
    const MAX_PUNTOS = 60;                 // igual que el servidor
    const INTERMEDIOS_POR_TRAMO = 10;      // máximo de puntos intermedios por consulta (categoría básica de la API)
    const CONSULTAS_MAX = 200;             // tope de consultas a Google por visita a la página (seguridad)
    const RETRASO_CALCULO_MS = 500;        // espera tras el último cambio antes de recalcular
    const PALETA = ['#6B8F47', '#2563eb', '#d97706', '#9333ea', '#0d9488', '#dc2626', '#db2777', '#4f46e5'];

    // ======================================================================
    // Utilidades
    // ======================================================================
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const mismo = (a, b) => a !== null && a !== undefined && b !== null && b !== undefined && String(a) === String(b);
    const feature = (geom) => ({ type: 'Feature', properties: {}, geometry: geom });
    const aPath = (geom) => geom.coordinates[0].map(([lng, lat]) => ({ lat: lat, lng: lng }));
    const redondear = (n) => Math.round(n * 1e7) / 1e7;
    const toast = (icon, title) => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3500, timerProgressBar: true });
    const esperar = (ms) => new Promise((r) => setTimeout(r, ms));
    const el = (id) => document.getElementById(id);
    const div = (clase, texto) => {
        const d = document.createElement('div');
        d.className = clase;
        if (texto !== undefined) d.textContent = texto;
        return d;
    };
    const colorDeZona = (z) => {
        const n = (parseInt(z.id, 10) || 1) - 1;
        return PALETA[((n % PALETA.length) + PALETA.length) % PALETA.length];
    };
    const fmtDistancia = (m) => (m === null || m === undefined ? '—' : (m >= 1000 ? (m / 1000).toFixed(1) + ' km' : Math.round(m) + ' m'));
    const fmtDuracion = (s) => {
        if (s === null || s === undefined) return '—';
        const min = Math.max(1, Math.round(s / 60));
        if (min < 60) return min + ' min';
        const h = Math.floor(min / 60);
        const r = min % 60;
        return h + ' h' + (r ? ' ' + r + ' min' : '');
    };
    const tipoDe = (i, n) => (i === 0 ? 'inicio' : (i === n - 1 ? 'fin' : 'paso'));
    const textoTipo = (i, n) => (i === 0 ? 'Inicio' : (i === n - 1 ? 'Fin' : 'Paso ' + i));

    function centroDe(geom) {
        const f = feature(geom);
        let c = turf.centroid(f);
        if (!turf.booleanPointInPolygon(c, f)) c = turf.pointOnFeature(f);
        const [lng, lat] = c.geometry.coordinates;
        return { lat: lat, lng: lng };
    }

    function leerLatLng(p) {
        return {
            lat: typeof p.lat === 'function' ? p.lat() : p.lat,
            lng: typeof p.lng === 'function' ? p.lng() : p.lng
        };
    }

    // Distancia aproximada en metros entre dos puntos (Haversine)
    function distM(a, b) {
        const R = 6371008.8;
        const rad = Math.PI / 180;
        const f1 = a.lat * rad;
        const f2 = b.lat * rad;
        const df = f2 - f1;
        const dl = (b.lng - a.lng) * rad;
        const h = Math.sin(df / 2) ** 2 + Math.cos(f1) * Math.cos(f2) * Math.sin(dl / 2) ** 2;
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
    }

    // Distancia en metros de un punto a un segmento recto (plano local)
    function distPuntoSegmento(p, a, b) {
        const k = 111320;
        const c = Math.cos(p.lat * Math.PI / 180);
        const px = (p.lng - a.lng) * k * c;
        const py = (p.lat - a.lat) * k;
        const bx = (b.lng - a.lng) * k * c;
        const by = (b.lat - a.lat) * k;
        const l2 = bx * bx + by * by;
        let t = l2 ? (px * bx + py * by) / l2 : 0;
        t = Math.max(0, Math.min(1, t));
        return Math.hypot(px - t * bx, py - t * by);
    }

    function ajustarA(mapa, geoms, relleno, zoomMax) {
        const b = new google.maps.LatLngBounds();
        geoms.forEach((g) => g.coordinates[0].forEach(([lng, lat]) => b.extend({ lat: lat, lng: lng })));
        if (b.isEmpty()) return;
        mapa.fitBounds(b, relleno);
        if (zoomMax) {
            google.maps.event.addListenerOnce(mapa, 'idle', () => { if (mapa.getZoom() > zoomMax) mapa.setZoom(zoomMax); });
        }
    }

    function ajustarAPuntos(mapa, pts, relleno, zoomMax) {
        const b = new google.maps.LatLngBounds();
        pts.forEach((p) => b.extend({ lat: p.lat, lng: p.lng }));
        if (b.isEmpty()) return;
        mapa.fitBounds(b, relleno);
        if (zoomMax) {
            google.maps.event.addListenerOnce(mapa, 'idle', () => { if (mapa.getZoom() > zoomMax) mapa.setZoom(zoomMax); });
        }
    }

    function opcionesMapa() {
        return {
            center: CENTRO,
            zoom: ZOOM,
            mapId: GOOGLE.mapId,
            mapTypeControl: true,
            mapTypeControlOptions: { mapTypeIds: ['roadmap', 'hybrid'] },
            streetViewControl: false,
            fullscreenControl: false,
            clickableIcons: false,
            gestureHandling: 'greedy'
        };
    }

    // ======================================================================
    // Datos
    // ======================================================================
    let zonas = @json($zonasData).map((z) => Object.assign({}, z, { color: colorDeZona(z) }));
    let rutas = @json($rutasData);

    const zonaDe = (id) => zonas.find((z) => mismo(z.id, id));
    const rutaDe = (id) => rutas.find((r) => mismo(r.id, id));
    const zonasConPerimetro = () => zonas.filter((z) => z.perimetro);
    const zonasParaCrear = () => zonas.filter((z) => z.perimetro && z.estado === 'Activa');

    // ======================================================================
    // Trazado por calles (Google Routes)
    // ----------------------------------------------------------------------
    // La ruta se calcula por tramos de hasta 10 puntos intermedios, sin tráfico, para mantenerse
    // en la categoría básica (con cupo gratuito) de la API. Los tramos ya calculados se guardan
    // solo en la memoria de la página: así, al mover un punto solo se vuelve a pedir el tramo
    // afectado. El trazado NO se guarda en la base de datos.
    // ======================================================================
    let RutaGoogle = null;               // google.maps.routes.Route
    const cacheTramos = new Map();       // clave del tramo -> promesa con su resultado
    let consultas = 0;                   // consultas hechas a Google en esta visita

    const claveTramo = (pts) => pts.map((p) => p.lat.toFixed(7) + ',' + p.lng.toFixed(7)).join('|');

    // Cada tramo: origen + hasta 10 intermedios + destino. El destino de un tramo es el origen del siguiente.
    function dividirEnTramos(pts) {
        const tramos = [];
        const paso = INTERMEDIOS_POR_TRAMO + 1;
        for (let i = 0; i < pts.length - 1; i += paso) {
            tramos.push(pts.slice(i, Math.min(i + paso, pts.length - 1) + 1));
        }
        return tramos;
    }

    async function consultarTramo(pts, comoParadas) {
        consultas++;
        const peticion = {
            origin: { lat: pts[0].lat, lng: pts[0].lng },
            destination: { lat: pts[pts.length - 1].lat, lng: pts[pts.length - 1].lng },
            intermediates: pts.slice(1, -1).map((p) => ({ location: { lat: p.lat, lng: p.lng }, via: !comoParadas })),
            travelMode: 'DRIVING',
            routingPreference: 'TRAFFIC_UNAWARE',
            fields: ['path', 'distanceMeters', 'durationMillis']
        };
        const resp = await RutaGoogle.computeRoutes(peticion);
        const r = resp && resp.routes && resp.routes[0];
        if (!r || !r.path || r.path.length < 2) throw new Error('Google no devolvió una ruta');
        return {
            path: r.path.map(leerLatLng),
            distancia: Math.round(r.distanceMeters || 0),
            duracion: Math.round((r.durationMillis || 0) / 1000)
        };
    }

    async function consultarTramoOSRM(pts) {
        const coords = pts.map(p => `${p.lng},${p.lat}`).join(';');
        const url = `https://router.project-osrm.org/route/v1/driving/${coords}?overview=full&geometries=geojson`;
        const resp = await fetch(url);
        if (!resp.ok) throw new Error('OSRM HTTP error');
        const data = await resp.json();
        if (!data.routes || !data.routes.length) throw new Error('OSRM sin ruta');
        const r = data.routes[0];
        return {
            path: r.geometry.coordinates.map(c => ({ lat: c[1], lng: c[0] })),
            distancia: Math.round(r.distance || 0),
            duracion: Math.round(r.duration || 0)
        };
    }

    function pedirTramo(pts) {
        const clave = claveTramo(pts);
        if (cacheTramos.has(clave)) return cacheTramos.get(clave);

        const promesa = (async () => {
            if (RutaGoogle) {
                // Primero con puntos de paso ("via"); si Google no encuentra camino, se reintenta tratándolos como paradas.
                const intentos = pts.length > 2 ? [false, true] : [false];
                for (const comoParadas of intentos) {
                    if (consultas >= CONSULTAS_MAX) break;
                    try {
                        return await consultarTramo(pts, comoParadas);
                    } catch (err) {
                        console.warn('Ruta: no se pudo calcular un tramo con Google', err);
                    }
                }
            }

            // Fallback a OSRM para garantizar el trazado exacto por calles
            try {
                return await consultarTramoOSRM(pts);
            } catch (errOsrm) {
                console.warn('Ruta: OSRM tampoco pudo calcular el tramo', errOsrm);
            }

            return { fallo: 'google' };
        })();

        cacheTramos.set(clave, promesa);
        promesa.then((r) => { if (r.fallo) cacheTramos.delete(clave); });
        return promesa;
    }

    // pts: [{lat, lng}, ...] (mínimo 2). Devuelve { path, completo, motivo, distancia, duracion }.
    // Si algún tramo falla, ese tramo se une con línea recta y la distancia/duración quedan en null.
    async function calcularTrazado(pts) {
        const tramos = dividirEnTramos(pts);
        const resultados = await Promise.all(tramos.map(pedirTramo));
        let path = [];
        let distancia = 0;
        let duracion = 0;
        let completo = true;
        let motivo = null;

        resultados.forEach((r, i) => {
            if (r.fallo) {
                completo = false;
                motivo = motivo || r.fallo;
                path = path.concat(tramos[i]);
            } else {
                path = path.concat(r.path);
                distancia += r.distancia;
                duracion += r.duracion;
            }
        });

        return { path, completo, motivo, distancia: completo ? distancia : null, duracion: completo ? duracion : null };
    }

    function textoFallo(motivo) {
        if (motivo === 'limite') return 'Se alcanzó el límite de consultas de esta visita. Recargue la página para volver a calcular. Mientras tanto se muestra una línea recta.';
        if (motivo === 'sin-api') return 'El servicio de rutas de Google no está disponible (revise que Routes API esté habilitada para la clave). Se muestra una línea recta.';
        return 'No se pudo calcular el trazado por calles. Se muestra una línea recta entre los puntos.';
    }

    // Índice (1..n-1) donde debe insertarse un punto nuevo para que quede entre los dos puntos de la ruta más cercanos al clic.
    function indiceInsercion(pts, clic, path) {
        if (path && path.length > 1) {
            let k = 0;
            let mejor = Infinity;
            path.forEach((p, i) => {
                const d = distM(p, clic);
                if (d < mejor) { mejor = d; k = i; }
            });
            // Posición de cada punto de la ruta dentro del trazado (siempre avanzando)
            let desde = 0;
            const idx = pts.map((p) => {
                let b = desde;
                let md = Infinity;
                for (let i = desde; i < path.length; i++) {
                    const d = distM(path[i], p);
                    if (d < md) { md = d; b = i; }
                }
                desde = b;
                return b;
            });
            for (let j = 0; j < pts.length - 1; j++) {
                if (k >= idx[j] && k <= idx[j + 1]) return j + 1;
            }
        }
        // Respaldo: el segmento recto más cercano
        let mejorJ = 0;
        let mejorD = Infinity;
        for (let j = 0; j < pts.length - 1; j++) {
            const d = distPuntoSegmento(clic, pts[j], pts[j + 1]);
            if (d < mejorD) { mejorD = d; mejorJ = j; }
        }
        return mejorJ + 1;
    }

    function estiloLinea(linea, aproximada, color, grosor) {
        if (aproximada) {
            linea.setOptions({
                strokeOpacity: 0,
                icons: [{ icon: { path: 'M 0,-1 0,1', strokeOpacity: 0.9, strokeColor: color, scale: 3 }, offset: '0', repeat: '14px' }]
            });
        } else {
            linea.setOptions({ strokeColor: color, strokeOpacity: 0.92, strokeWeight: grosor, icons: [] });
        }
    }

    // ======================================================================
    // Popover de información
    // ======================================================================
    (function () {
        const btn = el('rutasInfoBtn');
        const pop = el('rutasInfoPopover');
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

    // ======================================================================
    // Mapa principal: perímetros de las zonas y ruta seleccionada
    // ======================================================================
    let Mapa, AdvancedMarkerElement, AutocompleteSuggestion, AutocompleteSessionToken, Geocoder;
    let mapa = null;
    let googleListo = false;
    const graficosZonas = {};       // id de zona -> { poly, etiqueta }
    let capaRuta = [];
    let rutaSelId = null;
    let zonaFiltroId = null;
    let tokenVista = 0;             // evita que un cálculo viejo pise a uno más reciente

    function avisoMapa(texto) {
        const aviso = el('mapaRutasAviso');
        aviso.textContent = texto;
        aviso.classList.add('is-visible');
    }
    window.gm_authFailure = () => avisoMapa('Google rechazó la clave del mapa. Revise que la clave permita este sitio web (localhost o el dominio) y las 4 APIs habilitadas.');

    function crearPin(tipo, i, fijo) {
        const d = div('ruta-pin is-' + tipo + (fijo ? ' is-fijo' : ''));
        d.textContent = tipo === 'inicio' ? 'I' : (tipo === 'fin' ? 'F' : String(i));
        return d;
    }

    function crearMarcador(destino, p, tipo, i, titulo, arrastrable) {
        return new AdvancedMarkerElement({
            map: destino,
            position: { lat: p.lat, lng: p.lng },
            content: crearPin(tipo, i, !arrastrable),
            gmpDraggable: !!arrastrable,
            zIndex: tipo === 'paso' ? 12 : 13,
            title: titulo
        });
    }

    function quitarCapa(lista) {
        lista.forEach((o) => { if (o.setMap) o.setMap(null); else o.map = null; });
        lista.length = 0;
    }

    function mensajeVista(texto, aviso, cargando) {
        const e = el('rutaVistaEstado');
        if (!texto) { e.classList.remove('is-visible', 'is-aviso'); e.innerHTML = ''; return; }
        e.classList.add('is-visible');
        e.classList.toggle('is-aviso', !!aviso);
        e.innerHTML = '<i class="fa-solid ' + (cargando ? 'fa-spinner fa-spin' : 'fa-triangle-exclamation') + '"></i><span>' + esc(texto) + '</span>';
    }

    function dibujarPerimetros() {
        if (!googleListo) return;
        Object.keys(graficosZonas).forEach((k) => {
            graficosZonas[k].poly.setMap(null);
            graficosZonas[k].etiqueta.map = null;
            delete graficosZonas[k];
        });

        zonasConPerimetro().forEach((z) => {
            const poly = new google.maps.Polygon({ paths: aPath(z.perimetro), map: mapa, clickable: false, zIndex: 1 });
            const contenido = div('zona-label');
            const fuerte = document.createElement('strong');
            fuerte.textContent = z.codigo;
            contenido.appendChild(fuerte);
            contenido.appendChild(document.createTextNode(' · ' + z.nombre));
            const etiqueta = new AdvancedMarkerElement({ map: mapa, position: centroDe(z.perimetro), content: contenido, gmpClickable: true, zIndex: 3 });
            etiqueta.addEventListener('gmp-click', () => filtrarPorZona(mismo(zonaFiltroId, z.id) ? null : z.id));
            graficosZonas[z.id] = { poly, etiqueta };
        });
        aplicarEstilosPerimetros();
    }

    function aplicarEstilosPerimetros() {
        if (!googleListo) return;
        const r = rutaSelId !== null ? rutaDe(rutaSelId) : null;
        const resaltada = r ? r.zona_id : zonaFiltroId;

        zonas.forEach((z) => {
            const g = graficosZonas[z.id];
            if (!g) return;
            const hay = resaltada !== null && resaltada !== undefined;
            const sel = hay && mismo(resaltada, z.id);
            g.poly.setOptions({
                fillColor: z.color,
                fillOpacity: sel ? 0.22 : (hay ? 0.04 : 0.12),
                strokeColor: z.color,
                strokeOpacity: sel ? 0.95 : (hay ? 0.25 : 0.6),
                strokeWeight: sel ? 3 : 2
            });
        });
    }

    function ajustarVistaGeneral() {
        if (!googleListo) return;
        const z = zonaFiltroId !== null ? zonaDe(zonaFiltroId) : null;
        if (z && z.perimetro) { ajustarA(mapa, [z.perimetro], 40, 17); return; }
        const geoms = zonasConPerimetro().map((x) => x.perimetro);
        if (geoms.length) ajustarA(mapa, geoms, 30);
        else { mapa.setCenter(CENTRO); mapa.setZoom(ZOOM); }
    }

    function decodificarPolyline(str) {
        let index = 0, lat = 0, lng = 0, coordinates = [], shift = 0, result = 0, byte = null, latitude_change, longitude_change;
        if (!str || typeof str !== 'string') return [];
        while (index < str.length) {
            byte = null; shift = 0; result = 0;
            do { byte = str.charCodeAt(index++) - 63; result |= (byte & 0x1f) << shift; shift += 5; } while (byte >= 0x20);
            latitude_change = ((result & 1) ? ~(result >> 1) : (result >> 1));
            shift = 0; result = 0;
            do { byte = str.charCodeAt(index++) - 63; result |= (byte & 0x1f) << shift; shift += 5; } while (byte >= 0x20);
            longitude_change = ((result & 1) ? ~(result >> 1) : (result >> 1));
            lat += latitude_change; lng += longitude_change;
            coordinates.push({ lat: lat / 1e5, lng: lng / 1e5 });
        }
        return coordinates;
    }

    async function mostrarRuta(r) {
        quitarCapa(capaRuta);
        mensajeVista(null);
        const miToken = ++tokenVista;
        if (!googleListo || !r || r.puntos.length < 2) return;

        const pts = r.puntos.map((p) => ({ lat: p.lat, lng: p.lng }));
        // Primero una línea recta provisional; se reemplaza con el trazado por calles
        const linea = new google.maps.Polyline({ map: mapa, path: pts, zIndex: 10, clickable: false });
        estiloLinea(linea, true, '#2E3B23', 5);
        capaRuta.push(linea);
        pts.forEach((p, i) => capaRuta.push(crearMarcador(mapa, p, tipoDe(i, pts.length), i, textoTipo(i, pts.length), false)));

        const z = zonaDe(r.zona_id);
        if (z && z.perimetro) ajustarA(mapa, [z.perimetro], 40, 17);

        // 1. Si la ruta ya tiene trazado guardado en la base de datos (vigente por 20 días)
        if (r.polyline) {
            const pathDecodificado = decodificarPolyline(r.polyline);
            if (pathDecodificado && pathDecodificado.length > 0) {
                linea.setPath(pathDecodificado);
                estiloLinea(linea, false, '#2E3B23', 5);
                const expiraTexto = r.expira_en ? ` · Vigente en BD hasta ${new Date(r.expira_en).toLocaleDateString()}` : ' · Guardado en BD';
                mensajeVista(`Trazado por calles recuperado de la base de datos${expiraTexto}`, false, false);
                return;
            }
        }

        // 2. Solo si no está en la BD se consulta a la API
        mensajeVista('Calculando el trazado por calles...', false, true);
        const res = await calcularTrazado(pts);
        if (miToken !== tokenVista) return;

        linea.setPath(res.path);
        estiloLinea(linea, !res.completo, '#2E3B23', 5);
        if (res.completo) mensajeVista(null);
        else mensajeVista(textoFallo(res.motivo), true);
    }

    function seleccionarRuta(id) {
        rutaSelId = id;
        aplicarEstilosPerimetros();
        renderLista();
        mostrarRuta(rutaDe(id));
        const tarjeta = document.querySelector('[data-ruta-id="' + id + '"]');
        if (tarjeta) tarjeta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function deseleccionarRuta() {
        if (rutaSelId === null) return;
        rutaSelId = null;
        tokenVista++;
        quitarCapa(capaRuta);
        mensajeVista(null);
        aplicarEstilosPerimetros();
        renderLista();
    }

    function filtrarPorZona(id) {
        zonaFiltroId = (id === '' || id === null || id === undefined) ? null : id;
        zonaFiltroEl.value = zonaFiltroId !== null ? String(zonaFiltroId) : '';
        const sel = rutaSelId !== null ? rutaDe(rutaSelId) : null;
        if (sel && zonaFiltroId !== null && !mismo(sel.zona_id, zonaFiltroId)) deseleccionarRuta();
        aplicarEstilosPerimetros();
        renderLista();
        ajustarVistaGeneral();
    }

    // ======================================================================
    // Listado de rutas (derecha)
    // ======================================================================
    const listaEl = el('rutasLista');
    const buscarEl = el('rutasBuscar');
    const contadorEl = el('rutasContador');
    const zonaFiltroEl = el('rutasZona');
    let filtroEstado = 'todas';

    function llenarFiltroZonas() {
        const cuenta = {};
        rutas.forEach((r) => { cuenta[r.zona_id] = (cuenta[r.zona_id] || 0) + 1; });
        zonaFiltroEl.innerHTML = '<option value="">Todas las zonas</option>' + zonas.map((z) =>
            '<option value="' + esc(z.id) + '">' + esc(z.codigo) + ' · ' + esc(z.nombre) + ' (' + (cuenta[z.id] || 0) + ')</option>'
        ).join('');
        zonaFiltroEl.value = zonaFiltroId !== null ? String(zonaFiltroId) : '';
    }

    function visibles() {
        const q = buscarEl.value.trim().toLowerCase();
        return rutas.filter((r) => {
            if (zonaFiltroId !== null && !mismo(r.zona_id, zonaFiltroId)) return false;
            if (filtroEstado !== 'todas' && r.estado !== filtroEstado) return false;
            const z = zonaDe(r.zona_id);
            return !q || [r.nombre, r.codigo, z ? z.nombre : '', z ? z.codigo : ''].join(' ').toLowerCase().includes(q);
        });
    }

    function renderLista() {
        const lista = visibles();
        const filtrando = buscarEl.value.trim() !== '' || filtroEstado !== 'todas' || zonaFiltroId !== null;

        contadorEl.textContent = filtrando
            ? lista.length + ' de ' + rutas.length + (rutas.length === 1 ? ' ruta' : ' rutas')
            : rutas.length + (rutas.length === 1 ? ' ruta' : ' rutas');

        if (!lista.length) {
            let msg = 'No se encontraron rutas con ese filtro.';
            if (!rutas.length) msg = 'Aún no hay rutas registradas. Use el botón "+ Ruta" para crear la primera.';
            else if (zonaFiltroId !== null && buscarEl.value.trim() === '' && filtroEstado === 'todas') msg = 'Esta zona aún no tiene rutas. Use el botón "+ Ruta" para crear la primera.';
            listaEl.innerHTML = '<div class="zonas-vacio"><i class="fa-solid fa-route"></i>' + msg + '</div>';
            return;
        }

        listaEl.innerHTML = lista.map((r) => {
            const z = zonaDe(r.zona_id) || { codigo: '—', nombre: 'Zona', distrito: '', color: '#6B8F47' };
            const seleccionada = mismo(rutaSelId, r.id);
            const badge = '<span class="zona-badge zona-badge-' + (r.estado === 'Activa' ? 'activa' : 'inactiva') + '">' + esc(r.estado) + '</span>';
            const pasos = Math.max(0, r.puntos.length - 2);

            let detalle = '';
            if (seleccionada) {
                detalle =
                    '<div class="zona-item-detalle">' +
                        '<dl class="zona-detalle-grid">' +
                            '<div><dt>Código</dt><dd>' + esc(r.codigo) + '</dd></div>' +
                            '<div><dt>Zona</dt><dd>' + esc(z.codigo) + ' · ' + esc(z.nombre) + '</dd></div>' +
                            '<div><dt>Distrito</dt><dd>' + esc(z.distrito) + '</dd></div>' +
                            '<div><dt>Puntos</dt><dd>' + r.puntos.length + ' (' + pasos + ' de paso)</dd></div>' +
                            '<div><dt>Distancia</dt><dd>' + fmtDistancia(r.distancia_m) + '</dd></div>' +
                            '<div><dt>Duración aprox.</dt><dd>' + fmtDuracion(r.duracion_s) + '</dd></div>' +
                            (r.expira_en ? '<div style="grid-column: 1 / -1"><dt>Trazado en BD</dt><dd style="color:#166534; font-weight:600; font-size:0.75rem;"><i class="fa-solid fa-database"></i> Vigente hasta ' + new Date(r.expira_en).toLocaleDateString() + ' (sin consumo de API)</dd></div>' : '') +
                            (r.descripcion ? '<div style="grid-column: 1 / -1"><dt>Descripción</dt><dd style="font-weight:500">' + esc(r.descripcion) + '</dd></div>' : '') +
                        '</dl>' +
                        '<div class="zona-item-acciones" style="display:flex; flex-wrap:wrap; gap:8px;">' +
                            '<button type="button" class="btn-action-edit" data-accion="editar"><i class="fa-solid fa-pen-to-square"></i><span>Editar</span></button>' +
                            '<button type="button" class="btn-action-delete" data-accion="eliminar"><i class="fa-solid fa-trash-can"></i><span>Eliminar</span></button>' +
                            '<button type="button" class="btn-action-renew" data-accion="renovar" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; border-radius:8px; padding:6px 12px; font-size:0.76rem; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:5px;"><i class="fa-solid fa-arrows-rotate"></i><span>Renovar Trazado (20 días)</span></button>' +
                        '</div>' +
                    '</div>';
            }

            return '<article class="zona-item' + (seleccionada ? ' is-selected' : '') + '" data-ruta-id="' + esc(r.id) + '" style="--zona-color:' + z.color + '">' +
                '<button type="button" class="zona-item-head" data-accion="seleccionar">' +
                    '<span class="zona-item-colorbar"></span>' +
                    '<div class="zona-item-main">' +
                        '<div class="zona-item-top"><span class="zona-codigo">' + esc(r.codigo) + '</span><span>' + badge + '</span></div>' +
                        '<h3 class="zona-item-nombre">' + esc(r.nombre) + '</h3>' +
                        '<div class="zona-item-meta">' +
                            '<span><i class="fa-solid fa-draw-polygon"></i>' + esc(z.codigo) + ' · ' + esc(z.nombre) + '</span>' +
                            '<span><i class="fa-solid fa-road"></i>' + (r.distancia_m !== null ? fmtDistancia(r.distancia_m) + (r.duracion_s !== null ? ' · ' + fmtDuracion(r.duracion_s) : '') : 'Distancia sin calcular') + '</span>' +
                        '</div>' +
                    '</div>' +
                    '<i class="fa-solid fa-chevron-down zona-item-chevron"></i>' +
                '</button>' +
                detalle +
            '</article>';
        }).join('');
    }

    buscarEl.addEventListener('input', renderLista);
    zonaFiltroEl.addEventListener('change', () => filtrarPorZona(zonaFiltroEl.value));

    el('rutasFiltros').addEventListener('click', (e) => {
        const b = e.target.closest('[data-filtro]');
        if (!b) return;
        filtroEstado = b.getAttribute('data-filtro');
        el('rutasFiltros').querySelectorAll('.zonas-filtro').forEach((x) => x.classList.toggle('is-active', x === b));
        renderLista();
    });

    listaEl.addEventListener('click', (e) => {
        const item = e.target.closest('[data-ruta-id]');
        if (!item) return;
        const ruta = rutaDe(item.getAttribute('data-ruta-id'));
        if (!ruta) return;

        const accion = e.target.closest('[data-accion]')?.getAttribute('data-accion');
        if (accion === 'editar') { abrirModalRuta(ruta, null); return; }
        if (accion === 'eliminar') { eliminarRuta(ruta); return; }
        if (accion === 'renovar') { renovarTrazado(ruta); return; }
        if (accion === 'seleccionar') {
            if (mismo(rutaSelId, ruta.id)) deseleccionarRuta(); else seleccionarRuta(ruta.id);
        }
    });

    async function renovarTrazado(ruta) {
        mensajeVista('Renovando trazado por calles y almacenando en BD por 20 días...', false, true);
        try {
            const resp = await fetch(`/zonas-rutas/rutas/${ruta.id}/regenerar-cache`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf(),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            });
            const data = await resp.json().catch(() => ({}));
            if (resp.ok && data.success && data.data) {
                aplicarRutaGuardada(data.data);
                seleccionarRuta(data.data.id);
                Swal.fire({
                    icon: 'success',
                    title: '¡Trazado Renovado!',
                    text: data.message || 'El trazado por calles se ha almacenado en la base de datos por 20 días.',
                    timer: 2500,
                    showConfirmButton: false
                });
            } else {
                mensajeVista(null);
                Swal.fire({ icon: 'warning', title: 'Atención', text: data.message || 'No se pudo renovar el trazado.' });
            }
        } catch (err) {
            mensajeVista(null);
            Swal.fire('Error', 'No se pudo conectar con el servidor para renovar la ruta.', 'error');
        }
    }

    // ======================================================================
    // Guardar / eliminar
    // ======================================================================
    function aplicarRutaGuardada(ruta) {
        const i = rutas.findIndex((r) => mismo(r.id, ruta.id));
        if (i >= 0) rutas[i] = ruta; else rutas.push(ruta);
        rutas.sort((a, b) => String(a.codigo).localeCompare(String(b.codigo)));

        // Si los filtros actuales esconderían la ruta guardada, se limpian para que pueda verse
        if (filtroEstado !== 'todas' && filtroEstado !== ruta.estado) {
            filtroEstado = 'todas';
            el('rutasFiltros').querySelectorAll('.zonas-filtro').forEach((x) => x.classList.toggle('is-active', x.getAttribute('data-filtro') === 'todas'));
        }
        buscarEl.value = '';
        if (zonaFiltroId !== null && !mismo(zonaFiltroId, ruta.zona_id)) zonaFiltroId = null;

        llenarFiltroZonas();
        seleccionarRuta(ruta.id);
    }

    function eliminarRuta(ruta) {
        Swal.fire({
            title: '¿Eliminar ruta?',
            text: '¿Está seguro de eliminar "' + ruta.nombre + '"? Se eliminarán también sus puntos. Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(async (result) => {
            if (!result.isConfirmed) return;

            try {
                const resp = await fetch(RUTAS_URLS.destroy.replace('__ID__', encodeURIComponent(ruta.id)), {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() }
                });
                const data = await resp.json().catch(() => ({}));
                if (resp.ok && data.success) {
                    rutas = rutas.filter((r) => !mismo(r.id, ruta.id));
                    if (mismo(rutaSelId, ruta.id)) { rutaSelId = null; tokenVista++; quitarCapa(capaRuta); mensajeVista(null); }
                    aplicarEstilosPerimetros();
                    llenarFiltroZonas();
                    renderLista();
                    toast('success', data.message || 'Ruta eliminada correctamente.');
                } else {
                    Swal.fire({ icon: 'warning', title: 'No se pudo eliminar', text: data.message || 'La ruta no se pudo eliminar.' });
                }
            } catch (err) {
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            }
        });
    }

    // ======================================================================
    // Modal: crear / editar ruta
    // ======================================================================
    const modalEl = el('modalRuta');
    const dialogEl = el('rutaModalDialog');
    const nombreEl = el('ruta_nombre');
    const zonaSelEl = el('ruta_zona');
    const estadoSelEl = el('ruta_estado');
    const descEl = el('ruta_descripcion');
    const btnGuardar = el('btnGuardarRuta');
    const puntosEl = el('rutaPuntosLista');

    let mapaModal = null;
    let iniciandoMapa = null;
    let rutaEditando = null;
    let zonaModalId = null;
    let zonaFeature = null;          // perímetro de la zona elegida (para validar con Turf)
    let poligonoZona = null;
    let lineaModal = null;
    let marcadoresModal = [];
    let puntos = [];                 // [{ lat, lng, direccion, place_id }] en orden: inicio, pasos, fin
    let modoPaso = false;
    let calcId = 0;
    let calculando = false;
    let resultado = null;            // último resultado de calcularTrazado()
    let timerCalculo = null;
    let guardando = false;
    let avisoClicDado = false;
    let marcadorBusqueda = null;

    function llenarZonasModal(zonaId, editando) {
        const lista = editando ? zonas.filter((z) => mismo(z.id, zonaId)) : zonasParaCrear();
        zonaSelEl.innerHTML = '<option value="">Seleccione una zona</option>' + lista.map((z) =>
            '<option value="' + esc(z.id) + '">' + esc(z.codigo) + ' · ' + esc(z.nombre) + ' (' + esc(z.distrito) + ')</option>'
        ).join('');
        zonaSelEl.value = zonaId !== null && zonaId !== undefined ? String(zonaId) : '';
        zonaSelEl.disabled = !!editando;     // la zona de una ruta no se cambia
    }

    const dentroDeZona = (p) => !!zonaFeature && turf.booleanPointInPolygon(turf.point([p.lng, p.lat]), zonaFeature);

    // Dos puntos consecutivos en el mismo lugar no forman un tramo (el servidor aplica la misma regla)
    function hayRepetidos(lista) {
        for (let i = 1; i < lista.length; i++) {
            if (distM(lista[i - 1], lista[i]) < 1) return true;
        }
        return false;
    }

    // ---------- Mapa del modal ----------
    function inicializarMapaModal() {
        if (!iniciandoMapa) iniciandoMapa = prepararMapaModal();
        return iniciandoMapa;
    }

    async function prepararMapaModal() {
        mapaModal = new Mapa(el('mapaModalRuta'), opcionesMapa());

        await new Promise((resolver) => {
            google.maps.event.addListenerOnce(mapaModal, 'idle', resolver);
            setTimeout(resolver, 5000);
        });

        lineaModal = new google.maps.Polyline({ map: mapaModal, path: [], zIndex: 10, clickable: true });
        estiloLinea(lineaModal, false, '#2E3B23', 5);

        // Clic sobre la línea: añade un punto de paso entre los dos puntos más cercanos
        lineaModal.addListener('click', (e) => {
            if (!e.latLng) return;
            const ll = { lat: e.latLng.lat(), lng: e.latLng.lng() };
            agregarPunto(ll, indiceInsercion(puntos, ll, resultado && resultado.path));
        });
        mapaModal.addListener('click', (e) => {
            if (e.latLng) alClicMapa({ lat: e.latLng.lat(), lng: e.latLng.lng() });
        });

        // El buscador y las herramientas no deben mover el mapa al hacer clic
        ['rutaMapSearch', 'rutaMapTools'].forEach((id) => {
            const e = el(id);
            ['click', 'dblclick', 'mousedown', 'wheel', 'touchstart', 'pointerdown'].forEach((ev) => e.addEventListener(ev, (x) => x.stopPropagation()));
        });
    }

    let distritoViewport = null;      // límites aproximados del distrito de la zona (Geocoding)
    const cacheDistritos = {};

    async function prepararDistrito() {
        distritoViewport = null;
        sugerencias = [];
        const z = zonaModalId ? zonaDe(zonaModalId) : null;
        if (!z || !Geocoder) return;

        const clave = [z.distrito, z.provincia, z.departamento].join('|');
        if (cacheDistritos[clave] === undefined) {
            try {
                const r = await new Geocoder().geocode({ address: [z.distrito, z.provincia, z.departamento].join(', ') + ', Perú', region: 'PE' });
                const g = r.results && r.results[0] ? r.results[0].geometry : null;
                cacheDistritos[clave] = g && g.viewport ? g.viewport : null;
            } catch (err) {
                cacheDistritos[clave] = null;
            }
        }
        if (!mismo(z.id, zonaModalId)) return;       // se eligió otra zona mientras tanto
        distritoViewport = cacheDistritos[clave];
    }

    function cargarZonaEnModal(ajustarVista) {
        if (poligonoZona) { poligonoZona.setMap(null); poligonoZona = null; }
        const z = zonaModalId ? zonaDe(zonaModalId) : null;
        zonaFeature = z && z.perimetro ? feature(z.perimetro) : null;

        if (z && z.perimetro) {
            poligonoZona = new google.maps.Polygon({
                paths: aPath(z.perimetro), map: mapaModal, clickable: false, zIndex: 1,
                fillColor: z.color, fillOpacity: 0.12, strokeColor: z.color, strokeOpacity: 0.95, strokeWeight: 3
            });
            if (ajustarVista) ajustarA(mapaModal, [z.perimetro], 40, 18);
        }
        prepararDistrito();
    }

    // ---------- Puntos ----------
    function dibujarMarcadores() {
        quitarCapa(marcadoresModal);
        puntos.forEach((p, i) => {
            const tipo = tipoDe(i, puntos.length);
            const m = crearMarcador(mapaModal, p, tipo, i, textoTipo(i, puntos.length), true);
            m.addListener('dragend', () => moverPunto(i, leerLatLng(m.position)));
            if (m.content) {
                m.content.addEventListener('contextmenu', (ev) => {
                    ev.preventDefault();
                    ev.stopPropagation();
                    quitarPunto(i);
                });
            }
            marcadoresModal.push(m);
        });
    }

    function agregarPunto(p, indice) {
        if (puntos.length >= MAX_PUNTOS) { toast('warning', 'Una ruta admite como máximo ' + MAX_PUNTOS + ' puntos.'); return false; }
        const nuevo = { lat: redondear(p.lat), lng: redondear(p.lng), direccion: '', place_id: null };
        if (!dentroDeZona(nuevo)) { toast('warning', 'El punto debe quedar dentro del perímetro de la zona.'); return false; }

        const copia = puntos.slice();
        copia.splice(indice, 0, nuevo);
        if (hayRepetidos(copia)) { toast('warning', 'Ya hay un punto en ese lugar.'); return false; }

        puntos = copia;
        dibujarMarcadores();
        renderPuntos();
        programarCalculo(false);
        return true;
    }

    function moverPunto(i, nueva) {
        nueva = { lat: redondear(nueva.lat), lng: redondear(nueva.lng) };
        const copia = puntos.map((p, k) => (k === i ? Object.assign({}, p, nueva) : p));
        if (!dentroDeZona(nueva)) {
            toast('warning', 'El punto debe quedar dentro del perímetro de la zona.');
            dibujarMarcadores();           // vuelve a su lugar anterior
            return;
        }
        if (hayRepetidos(copia)) {
            toast('warning', 'Ya hay un punto en ese lugar.');
            dibujarMarcadores();
            return;
        }
        puntos = copia;
        renderPuntos();
        programarCalculo(false);
    }

    function quitarPunto(i) {
        puntos = puntos.filter((_, k) => k !== i);
        dibujarMarcadores();
        renderPuntos();
        programarCalculo(false);
    }

    function alClicMapa(ll) {
        if (!zonaModalId) { toast('info', 'Seleccione primero la zona de la ruta.'); return; }
        if (puntos.length < 2) { agregarPunto(ll, puntos.length); return; }
        if (modoPaso) { agregarPunto(ll, indiceInsercion(puntos, ll, resultado && resultado.path)); return; }
        if (!avisoClicDado) {
            avisoClicDado = true;
            toast('info', 'Para añadir un punto de paso, haga clic sobre la línea de la ruta o use "Agregar punto de paso".');
        }
    }

    function actualizarCursor() {
        if (!mapaModal) return;
        mapaModal.setOptions({ draggableCursor: (puntos.length < 2 || modoPaso) ? 'crosshair' : 'grab' });
    }

    function setModoPaso(activo) {
        modoPaso = activo;
        el('btnModoPaso').classList.toggle('is-active', activo);
        actualizarCursor();
    }

    function renderPuntos() {
        const n = puntos.length;
        puntosEl.innerHTML = puntos.map((p, i) =>
            '<div class="ruta-punto-fila">' +
                '<span class="ruta-punto-tag is-' + tipoDe(i, n) + '">' + esc(textoTipo(i, n)) + '</span>' +
                '<button type="button" class="ruta-punto-ubic" data-ir="' + i + '" title="Centrar en el mapa">' + p.lat.toFixed(6) + ', ' + p.lng.toFixed(6) + '</button>' +
                '<button type="button" class="zona-coord-quitar" data-quitar="' + i + '" title="Quitar este punto"><i class="fa-solid fa-xmark"></i></button>' +
                '<input type="text" class="ruta-punto-ref" data-ref="' + i + '" maxlength="255" placeholder="Referencia (opcional), ej. frente al mercado" value="' + esc(p.direccion || '') + '">' +
            '</div>'
        ).join('');
        el('err_ruta_puntos').textContent = '';
        actualizarCursor();
        pintarEstado();
        actualizarBotonGuardar();
    }

    puntosEl.addEventListener('click', (e) => {
        const q = e.target.closest('[data-quitar]');
        if (q) { quitarPunto(parseInt(q.getAttribute('data-quitar'), 10)); return; }
        const ir = e.target.closest('[data-ir]');
        if (ir && mapaModal) {
            const p = puntos[parseInt(ir.getAttribute('data-ir'), 10)];
            if (p) mapaModal.panTo({ lat: p.lat, lng: p.lng });
        }
    });
    puntosEl.addEventListener('input', (e) => {
        const r = e.target.closest('[data-ref]');
        if (!r) return;
        const p = puntos[parseInt(r.getAttribute('data-ref'), 10)];
        if (p) p.direccion = r.value;
    });

    // ---------- Cálculo del trazado ----------
    function programarCalculo(inmediato) {
        clearTimeout(timerCalculo);
        calcId++;                  // invalida cualquier cálculo en curso
        resultado = null;

        if (puntos.length < 2) {
            calculando = false;
            if (lineaModal) lineaModal.setPath([]);
            pintarEstado();
            actualizarBotonGuardar();
            return;
        }

        calculando = true;
        if (lineaModal) {
            // Línea recta provisional mientras llega el trazado por calles
            lineaModal.setPath(puntos.map((p) => ({ lat: p.lat, lng: p.lng })));
            estiloLinea(lineaModal, true, '#2E3B23', 5);
        }
        pintarEstado();
        actualizarBotonGuardar();
        timerCalculo = setTimeout(ejecutarCalculo, inmediato ? 0 : RETRASO_CALCULO_MS);
    }

    async function ejecutarCalculo() {
        const id = calcId;
        const res = await calcularTrazado(puntos.map((p) => ({ lat: p.lat, lng: p.lng })));
        if (id !== calcId) return;           // hubo otro cambio mientras tanto

        calculando = false;
        resultado = res;
        lineaModal.setPath(res.path);
        estiloLinea(lineaModal, !res.completo, '#2E3B23', 5);
        pintarEstado();
        actualizarBotonGuardar();
    }

    function pintarEstado() {
        const box = el('rutaEstadoBox');
        let clase = 'info';
        let icono = 'fa-circle-info';
        let html;

        if (!zonaModalId) html = 'Seleccione la zona de la ruta para comenzar.';
        else if (puntos.length === 0) html = 'Haga clic en el mapa para marcar el <strong>punto de inicio</strong>.';
        else if (puntos.length === 1) html = 'Marque ahora el <strong>punto final</strong> de la ruta.';
        else if (calculando || !resultado) { icono = 'fa-spinner fa-spin'; html = 'Calculando la ruta por calles...'; }
        else if (resultado.completo) {
            clase = 'ok'; icono = 'fa-circle-check';
            html = 'Ruta calculada: <strong>' + fmtDistancia(resultado.distancia) + '</strong> · ' + fmtDuracion(resultado.duracion) + ' aprox. (sin tráfico)';
        } else {
            clase = 'aviso'; icono = 'fa-triangle-exclamation';
            html = esc(textoFallo(resultado.motivo)) + ' Puede guardar la ruta igualmente; su distancia quedará sin calcular.';
        }
        box.className = 'zona-estado zona-estado-' + clase;
        box.innerHTML = '<i class="fa-solid ' + icono + '"></i><span>' + html + '</span>';

        const resumen = el('rutaResumen');
        if (puntos.length >= 2 && !calculando && resultado && resultado.completo) resumen.textContent = fmtDistancia(resultado.distancia) + ' · ' + fmtDuracion(resultado.duracion);
        else if (puntos.length >= 2 && (calculando || !resultado)) resumen.textContent = 'Calculando...';
        else resumen.textContent = 'Sin calcular';
    }

    function actualizarBotonGuardar() {
        btnGuardar.disabled = !(nombreEl.value.trim().length >= 2 && zonaModalId && puntos.length >= 2 && !calculando && !guardando);
    }

    // ---------- Apertura y cierre ----------
    async function abrirModalRuta(ruta, zonaIdInicial) {
        if (!googleListo) {
            Swal.fire({ icon: 'info', title: 'Mapa no disponible', text: 'El mapa de Google no está disponible, por eso no se pueden marcar los puntos de la ruta. Revise la configuración de la clave.' });
            return;
        }
        const editando = !!ruta;
        const elegibles = zonasParaCrear();
        if (!editando && !elegibles.length) {
            Swal.fire({
                icon: 'info', title: 'No hay zonas disponibles',
                text: zonas.length ? 'Para crear una ruta se necesita al menos una zona activa con perímetro asignado.' : 'Primero cree una zona y asígnele un perímetro.'
            });
            return;
        }

        rutaEditando = ruta || null;
        if (editando) {
            zonaModalId = ruta.zona_id;
        } else {
            const candidata = zonaIdInicial !== null && zonaIdInicial !== undefined ? zonaIdInicial : zonaFiltroId;
            zonaModalId = elegibles.some((z) => mismo(z.id, candidata)) ? candidata : (elegibles.length === 1 ? elegibles[0].id : null);
        }

        puntos = editando ? ruta.puntos.map((p) => ({ lat: p.lat, lng: p.lng, direccion: p.direccion || '', place_id: p.place_id || null })) : [];
        resultado = null;
        calculando = false;
        avisoClicDado = false;
        sugerencias = [];

        el('modalRutaTitle').textContent = editando ? 'Editar Ruta' : 'Nueva Ruta';
        el('ruta_codigo').value = editando ? ruta.codigo : 'Se asigna al guardar';
        nombreEl.value = editando ? ruta.nombre : '';
        nombreEl.classList.remove('is-invalid');
        estadoSelEl.value = editando ? ruta.estado : 'Activa';
        descEl.value = editando && ruta.descripcion ? ruta.descripcion : '';
        ['err_ruta_nombre', 'err_ruta_zona', 'err_ruta_descripcion', 'err_ruta_puntos'].forEach((id) => { el(id).textContent = ''; });
        llenarZonasModal(zonaModalId, editando);
        el('rutaBuscarDireccion').value = '';
        el('rutaBuscarResultados').classList.remove('is-open');
        dialogEl.classList.remove('zona-modal-expandido');
        el('btnAmpliarMapa').querySelector('span').textContent = 'Ampliar mapa';
        el('btnAmpliarMapa').querySelector('i').className = 'fa-solid fa-expand';
        el('btnModoPaso').classList.remove('is-active');
        modoPaso = false;
        renderPuntos();

        modalEl.classList.add('active');
        btnGuardar.disabled = true;

        await esperar(150);
        try {
            await inicializarMapaModal();
        } catch (err) {
            console.error(err);
            Swal.fire({ icon: 'error', title: 'No se pudo iniciar el mapa', text: 'Recargue la página e intente nuevamente.' });
            return;
        }
        google.maps.event.trigger(mapaModal, 'resize');

        cargarZonaEnModal(true);
        dibujarMarcadores();
        actualizarCursor();
        programarCalculo(true);
    }

    function cerrarModalRuta() {
        modalEl.classList.remove('active');
        clearTimeout(timerCalculo);
        calcId++;
        calculando = false;
        quitarCapa(marcadoresModal);
        if (lineaModal) lineaModal.setPath([]);
        if (poligonoZona) { poligonoZona.setMap(null); poligonoZona = null; }
        if (marcadorBusqueda) { marcadorBusqueda.map = null; marcadorBusqueda = null; }
        setModoPaso(false);
        rutaEditando = null;
    }

    zonaSelEl.addEventListener('change', async () => {
        const nueva = zonaSelEl.value === '' ? null : zonaSelEl.value;
        if (mismo(nueva, zonaModalId) || (nueva === null && zonaModalId === null)) return;

        if (puntos.length) {
            const r = await Swal.fire({
                title: '¿Cambiar de zona?',
                text: 'Los puntos marcados se quitarán, porque pertenecen a la zona anterior.',
                icon: 'question', showCancelButton: true, confirmButtonColor: '#6B8F47',
                confirmButtonText: 'Sí, cambiar', cancelButtonText: 'Cancelar'
            });
            if (!r.isConfirmed) { zonaSelEl.value = zonaModalId !== null ? String(zonaModalId) : ''; return; }
            puntos = [];
            dibujarMarcadores();
            renderPuntos();
            programarCalculo(true);
        }
        zonaModalId = nueva;
        el('err_ruta_zona').textContent = '';
        cargarZonaEnModal(true);
        pintarEstado();
        actualizarBotonGuardar();
    });

    nombreEl.addEventListener('input', () => {
        nombreEl.classList.remove('is-invalid');
        el('err_ruta_nombre').textContent = '';
        actualizarBotonGuardar();
    });

    // ---------- Herramientas sobre el mapa ----------
    el('btnModoPaso').addEventListener('click', () => {
        if (puntos.length < 2) { toast('info', 'Primero marque el punto de inicio y el punto final.'); return; }
        setModoPaso(!modoPaso);
    });

    el('btnInvertir').addEventListener('click', () => {
        if (puntos.length < 2) return;
        puntos = puntos.slice().reverse();
        dibujarMarcadores();
        renderPuntos();
        programarCalculo(false);
    });

    el('btnLimpiarPuntos').addEventListener('click', async () => {
        if (!puntos.length) return;
        const r = await Swal.fire({
            title: '¿Quitar todos los puntos?', text: 'Se borrarán el inicio, el final y los puntos de paso de esta ruta.',
            icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444',
            confirmButtonText: 'Sí, quitar', cancelButtonText: 'Cancelar'
        });
        if (!r.isConfirmed) return;
        puntos = [];
        dibujarMarcadores();
        renderPuntos();
        programarCalculo(true);
    });

    el('btnAmpliarMapa').addEventListener('click', function () {
        const expandido = dialogEl.classList.toggle('zona-modal-expandido');
        this.querySelector('span').textContent = expandido ? 'Mostrar datos' : 'Ampliar mapa';
        this.querySelector('i').className = expandido ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
        setTimeout(() => google.maps.event.trigger(mapaModal, 'resize'), 200);
    });

    // ---------- Buscador de direcciones (solo mueve el mapa; el punto lo marca el usuario) ----------
    let sugerencias = [];
    let tokenBusqueda = null;
    let busquedaTimer = null;

    async function pedirSugerencias() {
        const q = el('rutaBuscarDireccion').value.trim();
        const resultados = el('rutaBuscarResultados');
        if (q.length < 3) { resultados.classList.remove('is-open'); sugerencias = []; return; }

        if (!tokenBusqueda) tokenBusqueda = new AutocompleteSessionToken();
        resultados.classList.add('is-open');
        resultados.innerHTML = '<div class="zona-busqueda-item is-info">Buscando...</div>';

        try {
            const peticion = { input: q, sessionToken: tokenBusqueda, includedRegionCodes: ['pe'], language: 'es', region: 'pe' };
            if (distritoViewport) {
                peticion.locationRestriction = distritoViewport;      // solo resultados dentro del distrito de la zona
            } else {
                const centro = mapaModal.getCenter();
                peticion.locationBias = { center: { lat: centro.lat(), lng: centro.lng() }, radius: 50000 };
            }
            const resp = await AutocompleteSuggestion.fetchAutocompleteSuggestions(peticion);
            sugerencias = (resp.suggestions || []).filter((s) => s.placePrediction);

            if (!sugerencias.length) {
                resultados.innerHTML = '<div class="zona-busqueda-item is-info">No se encontraron resultados.</div>';
                return;
            }
            resultados.innerHTML = sugerencias.map((s, i) =>
                '<button type="button" class="zona-busqueda-item" data-i="' + i + '">' + esc(s.placePrediction.text.toString()) + '</button>'
            ).join('');
        } catch (err) {
            sugerencias = [];
            resultados.innerHTML = '<div class="zona-busqueda-item is-info">No se pudo realizar la búsqueda.</div>';
        }
    }

    async function irASugerencia(i) {
        const s = sugerencias[i];
        if (!s) return;
        try {
            const lugar = s.placePrediction.toPlace();
            await lugar.fetchFields({ fields: ['location', 'viewport'] });
            tokenBusqueda = null;   // la sesión termina al elegir un lugar

            if (lugar.viewport && lugar.viewport.getNorthEast) mapaModal.fitBounds(lugar.viewport);
            else { mapaModal.setCenter(lugar.location); mapaModal.setZoom(17); }
            if (mapaModal.getZoom() > 18) mapaModal.setZoom(18);

            // Solo una marca de referencia: no es un punto de la ruta y no se guarda
            if (marcadorBusqueda) marcadorBusqueda.map = null;
            const pin = div('zona-pin');
            pin.style.backgroundColor = '#F6D998';
            pin.style.borderColor = '#2E3B23';
            marcadorBusqueda = new AdvancedMarkerElement({ map: mapaModal, position: lugar.location, content: pin, zIndex: 30 });
            toast('info', 'Haga clic en el mapa para marcar el punto exacto.');
        } catch (err) {
            toast('error', 'No se pudo ubicar ese lugar.');
        }
        el('rutaBuscarResultados').classList.remove('is-open');
    }

    el('rutaBuscarDireccion').addEventListener('input', () => {
        clearTimeout(busquedaTimer);
        busquedaTimer = setTimeout(pedirSugerencias, 280);
    });
    el('rutaBuscarDireccion').addEventListener('keydown', async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        clearTimeout(busquedaTimer);
        if (!sugerencias.length) await pedirSugerencias();
        irASugerencia(0);
    });
    el('btnBuscarRuta').addEventListener('click', async () => {
        clearTimeout(busquedaTimer);
        if (!sugerencias.length) await pedirSugerencias();
        irASugerencia(0);
    });
    el('rutaBuscarResultados').addEventListener('click', (e) => {
        const item = e.target.closest('button[data-i]');
        if (item) irASugerencia(parseInt(item.getAttribute('data-i'), 10));
    });

    // ---------- Envío ----------
    function mostrarErroresServidor(errores, mensaje) {
        let atendido = false;
        if (errores.nombre) { el('err_ruta_nombre').textContent = errores.nombre[0]; nombreEl.classList.add('is-invalid'); atendido = true; }
        if (errores.zona_id) { el('err_ruta_zona').textContent = errores.zona_id[0]; atendido = true; }
        if (errores.descripcion) { el('err_ruta_descripcion').textContent = errores.descripcion[0]; atendido = true; }
        const clave = Object.keys(errores).find((k) => k === 'puntos' || k.indexOf('puntos.') === 0 || k === 'distancia_m' || k === 'duracion_s');
        if (clave) { el('err_ruta_puntos').textContent = errores[clave][0]; atendido = true; }
        if (!atendido) Swal.fire({ icon: 'warning', title: 'No se pudo guardar', text: mensaje || 'Hay datos que no son válidos.' });
    }

    async function enviarRuta(payload) {
        const editando = !!rutaEditando;
        const url = editando ? RUTAS_URLS.update.replace('__ID__', encodeURIComponent(rutaEditando.id)) : RUTAS_URLS.store;

        const original = btnGuardar.innerHTML;
        guardando = true;
        btnGuardar.disabled = true;
        btnGuardar.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>';

        try {
            const resp = await fetch(url, {
                method: editando ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify(payload)
            });
            const data = await resp.json().catch(() => ({}));

            if (resp.ok && data.success) {
                cerrarModalRuta();
                aplicarRutaGuardada(data.data);
                toast('success', data.message || 'Ruta guardada correctamente.');
            } else if (resp.status === 422 && data.errors) {
                mostrarErroresServidor(data.errors, data.message);
            } else {
                Swal.fire({ icon: 'warning', title: 'No se pudo guardar', text: data.message || 'Ocurrió un error al guardar la ruta.' });
            }
        } catch (err) {
            Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
        } finally {
            guardando = false;
            btnGuardar.innerHTML = original;
            actualizarBotonGuardar();
        }
    }

    el('formRuta').addEventListener('submit', async (e) => {
        e.preventDefault();
        const nombre = nombreEl.value.trim().replace(/\s+/g, ' ');

        if (nombre.length < 2) {
            nombreEl.classList.add('is-invalid');
            el('err_ruta_nombre').textContent = nombre ? 'El nombre debe tener al menos 2 caracteres.' : 'El nombre de la ruta es obligatorio.';
            return;
        }
        if (!zonaModalId) { el('err_ruta_zona').textContent = 'Seleccione la zona de la ruta.'; return; }
        if (puntos.length < 2) { el('err_ruta_puntos').textContent = 'Marque al menos el punto de inicio y el punto final.'; return; }
        if (calculando || guardando) return;

        const fuera = puntos.findIndex((p) => !dentroDeZona(p));
        if (fuera >= 0) { el('err_ruta_puntos').textContent = 'El ' + textoTipo(fuera, puntos.length).toLowerCase() + ' está fuera del perímetro de la zona.'; return; }
        if (hayRepetidos(puntos)) { el('err_ruta_puntos').textContent = 'Hay dos puntos consecutivos en el mismo lugar.'; return; }

        const repetido = rutas.some((r) => mismo(r.zona_id, zonaModalId) && r.nombre.toLowerCase() === nombre.toLowerCase() && !(rutaEditando && mismo(r.id, rutaEditando.id)));
        if (repetido) {
            nombreEl.classList.add('is-invalid');
            el('err_ruta_nombre').textContent = 'Ya existe una ruta con ese nombre en la zona seleccionada.';
            return;
        }

        const completo = !!(resultado && resultado.completo);
        if (!completo) {
            const r = await Swal.fire({
                icon: 'warning', title: 'La distancia no se pudo calcular',
                text: 'La ruta se guardará con sus puntos, pero sin distancia ni duración. ¿Desea guardarla de todos modos?',
                showCancelButton: true, confirmButtonColor: '#6B8F47', confirmButtonText: 'Sí, guardar', cancelButtonText: 'Volver'
            });
            if (!r.isConfirmed) return;
        }

        const payload = {
            nombre: nombre,
            descripcion: descEl.value.trim() || null,
            estado: estadoSelEl.value,
            distancia_m: completo ? resultado.distancia : null,
            duracion_s: completo ? resultado.duracion : null,
            puntos: puntos.map((p) => ({ lat: p.lat, lng: p.lng, direccion: (p.direccion || '').trim() || null, place_id: p.place_id || null }))
        };
        if (!rutaEditando) payload.zona_id = parseInt(zonaModalId, 10);
        enviarRuta(payload);
    });

    // ---------- Apertura, cierre y atajos ----------
    el('btnNuevaRuta').addEventListener('click', () => abrirModalRuta(null, null));
    el('btnCerrarRuta').addEventListener('click', cerrarModalRuta);
    el('btnCancelarRuta').addEventListener('click', cerrarModalRuta);
    modalEl.addEventListener('click', (e) => { if (e.target === modalEl) cerrarModalRuta(); });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !modalEl.classList.contains('active')) return;
        if (typeof Swal.isVisible === 'function' && Swal.isVisible()) return;
        if (modoPaso) { setModoPaso(false); return; }
        cerrarModalRuta();
    });

    // ======================================================================
    // Arranque
    // ======================================================================
    async function arrancar() {
        // Enlaces desde la página de Zonas: ?zona=ID  y  ?zona=ID&nueva=1
        const params = new URLSearchParams(window.location.search);
        const zonaParam = params.get('zona');
        const abrirNueva = params.get('nueva') === '1';
        if (zonaParam && zonaDe(zonaParam)) zonaFiltroId = zonaDe(zonaParam).id;

        llenarFiltroZonas();
        renderLista();

        if (!GOOGLE.key || !GOOGLE.mapId) {
            avisoMapa('Falta configurar GOOGLE_MAPS_API_KEY y GOOGLE_MAPS_MAP_ID en el archivo .env (y en config/services.php).');
            return;
        }

        try {
            const [libMapas, libMarcas, libLugares, libGeo] = await Promise.all([
                google.maps.importLibrary('maps'),
                google.maps.importLibrary('marker'),
                google.maps.importLibrary('places'),
                google.maps.importLibrary('geocoding')
            ]);
            Mapa = libMapas.Map;
            AdvancedMarkerElement = libMarcas.AdvancedMarkerElement;
            AutocompleteSuggestion = libLugares.AutocompleteSuggestion;
            AutocompleteSessionToken = libLugares.AutocompleteSessionToken;
            Geocoder = libGeo.Geocoder;
        } catch (err) {
            avisoMapa('No se pudo cargar Google Maps. Revise la conexión y la configuración de la clave.');
            return;
        }

        // El servicio de rutas se carga aparte: si falla, el mapa sigue funcionando con líneas rectas
        try {
            const libRutas = await google.maps.importLibrary('routes');
            RutaGoogle = libRutas.Route && libRutas.Route.computeRoutes ? libRutas.Route : null;
        } catch (err) {
            RutaGoogle = null;
        }

        mapa = new Mapa(el('mapaRutas'), opcionesMapa());
        googleListo = true;
        mapa.addListener('click', deseleccionarRuta);

        dibujarPerimetros();
        ajustarVistaGeneral();

        if (abrirNueva && zonaFiltroId !== null) {
            const z = zonaDe(zonaFiltroId);
            if (z && z.perimetro && z.estado === 'Activa') abrirModalRuta(null, z.id);
            else toast('info', 'Solo se pueden crear rutas en zonas activas con perímetro asignado.');
        }
        if (abrirNueva || zonaParam) {
            // Se limpia "nueva" de la dirección para que recargar la página no abra el formulario otra vez
            params.delete('nueva');
            const q = params.toString();
            window.history.replaceState(null, '', window.location.pathname + (q ? '?' + q : ''));
        }
    }

    arrancar();
})();
</script>
@endpush