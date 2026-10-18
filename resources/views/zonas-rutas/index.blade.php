@extends('layouts.app')

@section('title', 'Zonas y Perímetros - EcoRutas')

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

        /* Lista de coordenadas del perímetro */
        .zona-coords {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
        }
        .zona-coord-fila {
            display: grid;
            grid-template-columns: 22px minmax(0, 1fr) minmax(0, 1fr) 30px;
            gap: 0.35rem;
            align-items: center;
        }
        .zona-coord-cab {
            font-size: 0.66rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #7A7A5C;
        }
        .zona-coord-n {
            font-size: 0.7rem;
            font-weight: 800;
            color: #7A7A5C;
            text-align: center;
        }
        .zona-coord-fila input {
            min-width: 0;
            border: 1px solid #d5e0cd;
            border-radius: 6px;
            padding: 0.3rem 0.45rem;
            font-size: 0.78rem;
            font-family: inherit;
            color: #2E3B23;
            background-color: #ffffff;
        }
        .zona-coord-fila input:focus {
            outline: none;
            border-color: #6B8F47;
            box-shadow: 0 0 0 2px rgba(107, 143, 71, 0.2);
        }
        .zona-coord-fila input.is-invalid {
            border-color: #dc2626;
            background-color: #fef2f2;
        }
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
        .zona-coords-lista {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
            max-height: 240px;
            overflow-y: auto;
            padding-right: 2px;
        }
        .zona-coords-lista:empty::before {
            content: 'Aún no hay coordenadas. Dibuje el perímetro en el mapa o agréguelas aquí.';
            font-size: 0.78rem;
            color: #94a3b8;
            padding: 0.3rem 0;
        }
        .zona-coords-acciones {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }
        .zona-coords-acciones .zona-link-btn {
            height: 32px;
            font-family: inherit;
            cursor: pointer;
        }
        .zona-coords-error {
            color: #dc2626;
            font-size: 0.74rem;
            font-weight: 600;
        }
        .zona-coords-error:empty { display: none; }
        .zona-coords-nota {
            font-size: 0.74rem;
            color: #7A7A5C;
        }
    </style>
@endpush

@section('content')
    <!-- Encabezado de página -->
    <div class="page-header">
        <div class="page-title-row">
            <h1 class="page-title">Zonas y Perímetros</h1>
            <div class="page-info-wrap">
                <button type="button" class="page-info-btn" id="zonasInfoBtn" aria-label="Información de la página" aria-expanded="false" aria-controls="zonasInfoPopover">
                    <i class="fa-solid fa-circle-info"></i>
                </button>
                <div class="page-info-popover" id="zonasInfoPopover">
                    Delimitación geográfica de zonas urbanas para el servicio de recojo. Las zonas pueden compartir bordes, pero no pueden solaparse.
                </div>
            </div>
        </div>
        <div class="page-header-actions">
            <button type="button" class="btn-page-primary" id="btnNuevaZona">
                <i class="fa-solid fa-plus"></i><span>Zona</span>
            </button>
        </div>
    </div>

    <!-- Mapa con todas las zonas (izquierda) y listado de zonas (derecha) -->
    <div class="zonas-layout">
        <div class="app-card zonas-map-card">
            <div id="mapaZonas" class="zonas-map"></div>
            <div class="zonas-map-aviso" id="mapaZonasAviso"></div>
            <div class="zonas-legend">
                <div class="zonas-legend-item"><span class="zonas-legend-line"></span> Zona activa</div>
                <div class="zonas-legend-item"><span class="zonas-legend-line is-dashed"></span> Zona inactiva</div>
                <div class="zonas-legend-item"><span class="zonas-legend-line is-ruta"></span> Ruta de la zona seleccionada</div>
            </div>
        </div>

        <aside class="app-card zonas-list-panel">
            <div class="zonas-list-header">
                <div class="vehiculos-search-wrap" style="min-width: 0;">
                    <span class="vehiculos-search-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="zonasBuscar" class="vehiculos-search-input" placeholder="Buscar por nombre, código o distrito..." autocomplete="off">
                </div>
                <div class="zonas-filtros" id="zonasFiltros">
                    <button type="button" class="zonas-filtro is-active" data-filtro="todas">Todas</button>
                    <button type="button" class="zonas-filtro" data-filtro="Activa">Activas</button>
                    <button type="button" class="zonas-filtro" data-filtro="Inactiva">Inactivas</button>
                    <button type="button" class="zonas-filtro" data-filtro="sin">Sin perímetro</button>
                </div>
                <div class="zonas-list-meta" id="zonasContador"></div>
            </div>
            <div class="zonas-lista" id="zonasLista"></div>
        </aside>
    </div>

    <!-- Modal crear / editar zona -->
    <div class="modal-overlay" id="modalZona" role="dialog" aria-modal="true" aria-labelledby="modalZonaTitle">
        <div class="modal-dialog-large zona-modal" id="zonaModalDialog">
            <div class="modal-header-styled">
                <div class="modal-header-info">
                    <div class="modal-header-icon">
                        <i class="fa-solid fa-draw-polygon"></i>
                    </div>
                    <div>
                        <h2 class="modal-title-text" id="modalZonaTitle">Nueva Zona</h2>
                        <p class="modal-subtitle-text">Dibuje el perímetro en el mapa y complete los datos de la zona</p>
                    </div>
                </div>
                <button type="button" class="btn-close-modal" id="btnCerrarZona" aria-label="Cerrar modal">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="zona-modal-body">
                <!-- Mapa (izquierda) -->
                <div class="zona-modal-map-wrap">
                    <div id="mapaModalZona" class="zonas-map"></div>

                    <div class="zona-map-search" id="zonaMapSearch">
                        <div class="zona-map-search-box">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="zonaBuscarDireccion" placeholder="Buscar dirección o lugar en el distrito..." autocomplete="off">
                            <button type="button" id="btnBuscarDireccion">Buscar</button>
                        </div>
                        <div class="zona-map-search-results" id="zonaBuscarResultados"></div>
                    </div>

                    <div class="zona-map-tools">
                        <button type="button" id="btnAmpliarMapa"><i class="fa-solid fa-expand"></i><span>Ampliar mapa</span></button>
                        <button type="button" id="btnDibujarPoligono"><i class="fa-solid fa-draw-polygon"></i><span>Dibujar polígono</span></button>
                        <button type="button" id="btnDibujarRectangulo"><i class="fa-regular fa-square"></i><span>Dibujar rectángulo</span></button>
                        <button type="button" id="btnEditarVertices"><i class="fa-solid fa-pen-ruler"></i><span>Editar vértices</span></button>
                        <button type="button" id="btnBorrarPerimetro"><i class="fa-solid fa-trash-can"></i><span>Borrar perímetro</span></button>
                    </div>

                    <div class="zona-map-area" id="zonaAreaBadge">Área: —</div>
                </div>

                <!-- Datos de la zona (derecha) -->
                <form id="formZona" class="zona-form-panel" novalidate>
                    <div class="zona-form-section">Datos de la zona</div>

                    <div class="form-group-custom">
                        <label for="zona_codigo" class="form-label-custom">Código de zona</label>
                        <input type="text" id="zona_codigo" class="form-control-custom" disabled>
                    </div>

                    <div class="form-group-custom">
                        <label for="zona_nombre" class="form-label-custom">Nombre de la zona <span class="req">*</span></label>
                        <input type="text" id="zona_nombre" class="form-control-custom" placeholder="Ej. Zona Este" maxlength="120" autocomplete="off">
                        <span class="form-error-text" id="err_zona_nombre"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="zona_descripcion" class="form-label-custom">Descripción</label>
                        <textarea id="zona_descripcion" class="form-control-custom" rows="3" maxlength="500" placeholder="Agregue una descripción de la zona"></textarea>
                        <span class="form-error-text" id="err_zona_descripcion"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="zona_residuos" class="form-label-custom">Residuos promedio (kg/día)</label>
                        <input type="text" id="zona_residuos" class="form-control-custom" inputmode="decimal" placeholder="Ej. 150.50" autocomplete="off">
                        <span class="form-error-text" id="err_zona_residuos"></span>
                    </div>

                    <div class="zona-form-section">Ubicación</div>

                    <div class="form-group-custom">
                        <label for="zona_departamento" class="form-label-custom">Departamento <span class="req">*</span></label>
                        <select id="zona_departamento" class="form-control-custom"></select>
                    </div>
                    <div class="form-group-custom">
                        <label for="zona_provincia" class="form-label-custom">Provincia <span class="req">*</span></label>
                        <select id="zona_provincia" class="form-control-custom"></select>
                    </div>
                    <div class="form-group-custom">
                        <label for="zona_distrito" class="form-label-custom">Distrito <span class="req">*</span></label>
                        <select id="zona_distrito" class="form-control-custom"></select>
                        <span class="form-error-text" id="err_zona_distrito"></span>
                    </div>

                    <div class="form-group-custom">
                        <label for="zona_estado" class="form-label-custom">Estado <span class="req">*</span></label>
                        <select id="zona_estado" class="form-control-custom">
                            <option value="Activa">Activa</option>
                            <option value="Inactiva">Inactiva</option>
                        </select>
                    </div>

                    <div class="zona-form-section">Perímetro</div>

                    <div class="form-group-custom">
                        <label for="zona_area" class="form-label-custom">Área (calculada)</label>
                        <input type="text" id="zona_area" class="form-control-custom" disabled placeholder="Se calcula al dibujar">
                    </div>

                    <div class="zona-estado zona-estado-info" id="zonaPerimetroEstado"></div>

                    <div class="zona-form-section">Coordenadas del perímetro</div>

                    <div class="zona-coords">
                        <div class="zona-coord-fila zona-coord-cab"><span></span><span>Latitud</span><span>Longitud</span><span></span></div>
                        <div class="zona-coords-lista" id="zonaCoordsLista"></div>
                        <span class="zona-coords-error" id="zonaCoordsError"></span>
                        <div class="zona-coords-acciones">
                            <button type="button" class="zona-link-btn is-primary" id="btnAgregarCoord"><i class="fa-solid fa-plus"></i><span>Agregar coordenada</span></button>
                            <button type="button" class="zona-link-btn" id="btnPegarCoords"><i class="fa-solid fa-paste"></i><span>Pegar coordenadas</span></button>
                            <button type="button" class="zona-link-btn" id="btnLimpiarCoords"><i class="fa-solid fa-rotate-left"></i><span>Limpiar mapa y coordenadas</span></button>
                        </div>
                        <span class="zona-coords-nota">Mínimo 3 coordenadas para definir un perímetro. Los cambios en la lista se reflejan en el mapa y viceversa.</span>
                    </div>

                    <ul class="zona-ayuda">
                        <li>Dibuje un polígono o un rectángulo, o escriba las coordenadas en la lista.</li>
                        <li>Las zonas ya creadas aparecen atenuadas; puede compartir su borde, pero no pisarlas. Los vértices cercanos a un borde vecino se ajustan solos.</li>
                        <li>Puede guardar la zona sin perímetro y asignarlo después.</li>
                        <li>"Ampliar mapa" oculta este panel para dibujar con más detalle.</li>
                    </ul>
                </form>
            </div>

            <div class="modal-footer-styled">
                <button type="button" class="btn-modal-cancel" id="btnCancelarZona">Cancelar</button>
                <button type="submit" form="formZona" class="btn-modal-submit" id="btnGuardarZona" disabled>
                    <i class="fa-solid fa-check"></i>
                    <span>Guardar Zona</span>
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
<script src="https://unpkg.com/terra-draw@1.37.0/dist/terra-draw.umd.js"></script>
<script src="https://unpkg.com/terra-draw-google-maps-adapter@1.7.0/dist/terra-draw-google-maps-adapter.umd.js"></script>
<script>
(function () {
    'use strict';

    // ======================================================================
    // Configuración
    // ======================================================================
    const URL_RUTAS = @json(route('zonas.rutas'));
    const ZONAS_URLS = {
        store: @json(route('zonas.store')),
        update: @json(route('zonas.update', ['zona' => '__ID__'])),
        destroy: @json(route('zonas.destroy', ['zona' => '__ID__']))
    };
    const GOOGLE = { key: @json($googleKey), mapId: @json($googleMapId) };

    // [[id, nombre, [[id, nombre, [[id, nombre], ...]], ...]], ...]  (departamento > provincia > distrito)
    const UBIGEO = @json($ubigeo);

    const CENTRO = { lat: -6.7714, lng: -79.8409 };   // Chiclayo
    const ZOOM = 13;
    const UMBRAL_SOLAPE_M2 = 5;       // solapes menores a esto se ignoran (bordes compartidos)
    const AREA_MINIMA_M2 = 500;       // mismo mínimo que el servidor
    const AJUSTE_BORDE_M = 5;         // los vértices a menos de esta distancia de una zona vecina se pegan a ella
    const PIXELES_VERTICE = 12;       // imán al dibujar: distancia en pantalla a un vértice vecino
    const PIXELES_BORDE = 9;          // imán al dibujar: distancia en pantalla a un borde vecino
    const PALETA = ['#6B8F47', '#2563eb', '#d97706', '#9333ea', '#0d9488', '#dc2626', '#db2777', '#4f46e5'];

    // ======================================================================
    // Utilidades
    // ======================================================================
    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const mismo = (a, b) => String(a) === String(b);
    const feature = (geom) => ({ type: 'Feature', properties: {}, geometry: geom });
    const aPath = (geom) => geom.coordinates[0].map(([lng, lat]) => ({ lat: lat, lng: lng }));
    const fmtKg = (kg) => (kg === null || kg === undefined ? '—' : Number(kg).toLocaleString('es-PE', { maximumFractionDigits: 2 }) + ' kg/día');
    const fmtKm2 = (m2) => (m2 === null || m2 === undefined ? '—' : (m2 / 1e6).toFixed(3) + ' km²');
    const colorDeZona = (z) => {
        const n = (parseInt(z.id, 10) || 1) - 1;
        return PALETA[((n % PALETA.length) + PALETA.length) % PALETA.length];
    };
    const toast = (icon, title) => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3500, timerProgressBar: true });
    const esperar = (ms) => new Promise((r) => setTimeout(r, ms));
    const el = (id) => document.getElementById(id);
    const div = (clase, texto) => {
        const d = document.createElement('div');
        d.className = clase;
        if (texto !== undefined) d.textContent = texto;
        return d;
    };

    function centroDe(geom) {
        const f = feature(geom);
        let c = turf.centroid(f);
        if (!turf.booleanPointInPolygon(c, f)) c = turf.pointOnFeature(f);
        const [lng, lat] = c.geometry.coordinates;
        return { lat: lat, lng: lng };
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
    let zonas = @json($zonasData);

    function normalizar(z) {
        const rutas = z.rutas || [];
        return Object.assign({}, z, {
            rutas: rutas,
            rutas_count: z.rutas_count ?? rutas.length,
            rutas_activas: z.rutas_activas ?? rutas.filter((r) => r.estado === 'Activa').length,
            color: colorDeZona(z),
            area_m2: z.perimetro ? (z.area_m2 ?? turf.area(feature(z.perimetro))) : null
        });
    }
    zonas = zonas.map(normalizar);

    // ======================================================================
    // Popover de información
    // ======================================================================
    (function () {
        const btn = el('zonasInfoBtn');
        const pop = el('zonasInfoPopover');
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
    // Mapa principal: todas las zonas
    // ======================================================================
    let Mapa, AdvancedMarkerElement, AutocompleteSuggestion, AutocompleteSessionToken, Geocoder;
    let mapa = null;
    let googleListo = false;
    const graficos = {};        // id de zona -> { poly, borde, etiqueta }
    let capaRutas = [];
    let zonaSelId = null;

    function avisoMapa(texto) {
        const aviso = el('mapaZonasAviso');
        aviso.textContent = texto;
        aviso.classList.add('is-visible');
    }
    window.gm_authFailure = () => avisoMapa('Google rechazó la clave del mapa. Revise que la clave permita este sitio web (localhost o el dominio) y las 4 APIs habilitadas.');

    function estilo(z, tipo) {
        const base = { color: z.color, weight: 2, opacity: 0.9, fillOpacity: 0.2 };
        if (tipo === 'seleccionada') { base.weight = 4; base.fillOpacity = 0.4; }
        if (tipo === 'apagada') { base.opacity = 0.45; base.fillOpacity = 0.08; }
        if (tipo === 'hover') { base.fillOpacity = 0.32; }
        return base;
    }

    // Google no dibuja bordes punteados en polígonos: para zonas inactivas el borde es una línea aparte.
    function pintarGrafico(g, z, e) {
        const inactiva = z.estado === 'Inactiva';
        g.poly.setOptions({
            fillColor: e.color, fillOpacity: e.fillOpacity,
            strokeColor: e.color, strokeOpacity: inactiva ? 0 : e.opacity, strokeWeight: inactiva ? 0 : e.weight
        });
        if (g.borde) {
            g.borde.setOptions({
                icons: [{
                    icon: { path: 'M 0,-1 0,1', strokeOpacity: e.opacity, strokeColor: e.color, scale: e.weight },
                    offset: '0',
                    repeat: (e.weight * 4 + 4) + 'px'
                }]
            });
        }
    }

    function crearGrafico(z, destino, tenue) {
        const path = aPath(z.perimetro);
        const g = {
            poly: new google.maps.Polygon({ paths: path, map: destino, clickable: !tenue, zIndex: 1 }),
            borde: z.estado === 'Inactiva'
                ? new google.maps.Polyline({ path: path, map: destino, clickable: false, strokeOpacity: 0, zIndex: 2 })
                : null
        };
        const contenido = div('zona-label' + (tenue ? ' zona-label-tenue' : ''));
        const fuerte = document.createElement('strong');
        fuerte.textContent = z.codigo;
        contenido.appendChild(fuerte);
        contenido.appendChild(document.createTextNode(' · ' + z.nombre));
        g.etiqueta = new AdvancedMarkerElement({ map: destino, position: centroDe(z.perimetro), content: contenido, gmpClickable: !tenue, zIndex: 3 });
        return g;
    }

    function quitarGrafico(g) {
        g.poly.setMap(null);
        if (g.borde) g.borde.setMap(null);
        g.etiqueta.map = null;
    }

    function estadoBase(z) {
        if (zonaSelId === null) return 'normal';
        return mismo(zonaSelId, z.id) ? 'seleccionada' : 'apagada';
    }

    function aplicarEstilos() {
        zonas.forEach((z) => {
            if (graficos[z.id]) pintarGrafico(graficos[z.id], z, estilo(z, estadoBase(z)));
        });
    }

    function dibujarZonas() {
        if (!googleListo) return;
        Object.keys(graficos).forEach((k) => { quitarGrafico(graficos[k]); delete graficos[k]; });

        zonas.forEach((z) => {
            if (!z.perimetro) return;
            const g = crearGrafico(z, mapa, false);
            g.poly.addListener('click', () => seleccionar(z.id));
            g.poly.addListener('mouseover', () => { if (!mismo(zonaSelId, z.id)) pintarGrafico(g, z, estilo(z, 'hover')); });
            g.poly.addListener('mouseout', () => aplicarEstilos());
            g.etiqueta.addEventListener('gmp-click', () => seleccionar(z.id));
            graficos[z.id] = g;
        });
        aplicarEstilos();
    }

    function limpiarRutas() {
        capaRutas.forEach((o) => { if (o.setMap) o.setMap(null); else o.map = null; });
        capaRutas = [];
    }

    // Por ahora las rutas se muestran uniendo sus puntos; el trazado por calles llega con la gestión de rutas.
    function dibujarRutas() {
        limpiarRutas();
        if (!googleListo) return;
        const z = zonas.find((x) => mismo(x.id, zonaSelId));
        if (!z) return;

        z.rutas.forEach((r) => {
            const pts = r.puntos || [];
            if (pts.length < 2) return;
            const activa = r.estado === 'Activa';
            const linea = new google.maps.Polyline({
                map: mapa, zIndex: 10,
                path: pts.map(([lat, lng]) => ({ lat: lat, lng: lng })),
                strokeColor: activa ? '#2E3B23' : '#64748b', strokeOpacity: activa ? 0.95 : 0.7, strokeWeight: 4
            });
            capaRutas.push(linea);
            const marca = (p, color) => {
                const c = div('zona-pin');
                c.style.backgroundColor = color;
                return new AdvancedMarkerElement({ map: mapa, position: { lat: p[0], lng: p[1] }, content: c, zIndex: 11, title: r.nombre });
            };
            capaRutas.push(marca(pts[0], '#22c55e'));
            capaRutas.push(marca(pts[pts.length - 1], '#ef4444'));
        });
    }

    function ajustarVistaGeneral() {
        if (!googleListo) return;
        const geoms = zonas.filter((z) => z.perimetro).map((z) => z.perimetro);
        if (geoms.length) ajustarA(mapa, geoms, 30);
        else { mapa.setCenter(CENTRO); mapa.setZoom(ZOOM); }
    }

    function seleccionar(id) {
        zonaSelId = id;
        aplicarEstilos();
        dibujarRutas();
        const z = zonas.find((x) => mismo(x.id, id));
        if (googleListo && z && z.perimetro) ajustarA(mapa, [z.perimetro], 40, 16);
        renderLista();
        const tarjeta = document.querySelector('[data-zona-id="' + id + '"]');
        if (tarjeta) tarjeta.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function deseleccionar() {
        zonaSelId = null;
        aplicarEstilos();
        limpiarRutas();
        renderLista();
    }

    // ======================================================================
    // Listado de zonas (derecha)
    // ======================================================================
    const listaEl = el('zonasLista');
    const buscarEl = el('zonasBuscar');
    const contadorEl = el('zonasContador');
    let filtro = 'todas';

    function visibles() {
        const q = buscarEl.value.trim().toLowerCase();
        return zonas.filter((z) => {
            if (filtro === 'sin' && z.perimetro) return false;
            if ((filtro === 'Activa' || filtro === 'Inactiva') && z.estado !== filtro) return false;
            return !q || [z.nombre, z.codigo, z.distrito].join(' ').toLowerCase().includes(q);
        });
    }

    function renderLista() {
        const lista = visibles();
        const filtrando = buscarEl.value.trim() !== '' || filtro !== 'todas';

        contadorEl.textContent = filtrando
            ? lista.length + ' de ' + zonas.length + ' zonas'
            : zonas.length + (zonas.length === 1 ? ' zona' : ' zonas');

        if (!lista.length) {
            listaEl.innerHTML = '<div class="zonas-vacio"><i class="fa-solid fa-map-location-dot"></i>' +
                (zonas.length ? 'No se encontraron zonas con ese filtro.' : 'Aún no hay zonas registradas. Use el botón "+ Zona" para crear la primera.') + '</div>';
            return;
        }

        listaEl.innerHTML = lista.map((z) => {
            const seleccionada = mismo(zonaSelId, z.id);
            const badge = '<span class="zona-badge zona-badge-' + (z.estado === 'Activa' ? 'activa' : 'inactiva') + '">' + esc(z.estado) + '</span>' +
                (z.perimetro ? '' : ' <span class="zona-badge zona-badge-sinper">Sin perímetro</span>');
            const nRutas = z.rutas_count + (z.rutas_count === 1 ? ' ruta' : ' rutas');

            let detalle = '';
            if (seleccionada) {
                const rutasHtml = z.rutas.length
                    ? z.rutas.map((r) => '<li><span class="zona-ruta-nombre"><i class="fa-solid fa-route"></i>' + esc(r.nombre) + '</span><span class="zona-ruta-meta">' + esc(r.distancia || '') + (r.distancia ? ' · ' : '') + esc(r.estado) + '</span></li>').join('')
                    : '<li class="zona-ruta-vacia">Aún no tiene rutas registradas.</li>';
                const bloqueada = z.rutas_count > 0;

                detalle =
                    '<div class="zona-item-detalle">' +
                        '<dl class="zona-detalle-grid">' +
                            '<div><dt>Código</dt><dd>' + esc(z.codigo) + '</dd></div>' +
                            '<div><dt>Distrito</dt><dd>' + esc(z.distrito) + '</dd></div>' +
                            '<div><dt>Provincia</dt><dd>' + esc(z.provincia) + '</dd></div>' +
                            '<div><dt>Departamento</dt><dd>' + esc(z.departamento) + '</dd></div>' +
                            '<div><dt>Área</dt><dd>' + fmtKm2(z.area_m2) + '</dd></div>' +
                            '<div><dt>Rutas</dt><dd>' + z.rutas_count + ' (' + z.rutas_activas + ' activas)</dd></div>' +
                            '<div><dt>Residuos promedio</dt><dd>' + fmtKg(z.residuos_promedio_kg) + '</dd></div>' +
                            (z.descripcion ? '<div style="grid-column: 1 / -1"><dt>Descripción</dt><dd style="font-weight:500">' + esc(z.descripcion) + '</dd></div>' : '') +
                        '</dl>' +
                        '<div class="zona-rutas"><div class="zona-rutas-title">Rutas de la zona</div><ul>' + rutasHtml + '</ul></div>' +
                        '<div class="zona-item-acciones">' +
                            '<a class="zona-link-btn" href="' + URL_RUTAS + '?zona=' + encodeURIComponent(z.id) + '"><i class="fa-solid fa-route"></i><span>Ver rutas</span></a>' +
                            (z.perimetro ? '<a class="zona-link-btn is-primary" href="' + URL_RUTAS + '?zona=' + encodeURIComponent(z.id) + '&nueva=1"><i class="fa-solid fa-plus"></i><span>Ruta</span></a>' : '') +
                            (z.perimetro ? '' : '<button type="button" class="zona-link-btn is-primary" data-accion="asignar"><i class="fa-solid fa-draw-polygon"></i><span>Asignar perímetro</span></button>') +
                            '<button type="button" class="btn-action-edit" data-accion="editar"><i class="fa-solid fa-pen-to-square"></i><span>Editar</span></button>' +
                            '<button type="button" class="btn-action-delete" data-accion="eliminar"' + (bloqueada ? ' disabled title="No se puede eliminar: la zona tiene rutas registradas"' : '') + '><i class="fa-solid fa-trash-can"></i><span>Eliminar</span></button>' +
                        '</div>' +
                    '</div>';
            }

            return '<article class="zona-item' + (seleccionada ? ' is-selected' : '') + '" data-zona-id="' + esc(z.id) + '" style="--zona-color:' + z.color + '">' +
                '<button type="button" class="zona-item-head" data-accion="seleccionar">' +
                    '<span class="zona-item-colorbar"></span>' +
                    '<div class="zona-item-main">' +
                        '<div class="zona-item-top"><span class="zona-codigo">' + esc(z.codigo) + '</span><span>' + badge + '</span></div>' +
                        '<h3 class="zona-item-nombre">' + esc(z.nombre) + '</h3>' +
                        '<div class="zona-item-meta"><span><i class="fa-solid fa-location-dot"></i>' + esc(z.distrito) + '</span><span><i class="fa-solid fa-route"></i>' + nRutas + '</span></div>' +
                    '</div>' +
                    '<i class="fa-solid fa-chevron-down zona-item-chevron"></i>' +
                '</button>' +
                detalle +
            '</article>';
        }).join('');
    }

    buscarEl.addEventListener('input', renderLista);

    el('zonasFiltros').addEventListener('click', (e) => {
        const b = e.target.closest('[data-filtro]');
        if (!b) return;
        filtro = b.getAttribute('data-filtro');
        el('zonasFiltros').querySelectorAll('.zonas-filtro').forEach((x) => x.classList.toggle('is-active', x === b));
        renderLista();
    });

    listaEl.addEventListener('click', (e) => {
        const item = e.target.closest('[data-zona-id]');
        if (!item) return;
        if (e.target.closest('a')) return;

        const zona = zonas.find((z) => mismo(z.id, item.getAttribute('data-zona-id')));
        if (!zona) return;

        const accion = e.target.closest('[data-accion]')?.getAttribute('data-accion');
        if (accion === 'editar') { abrirModalZona(zona, false); return; }
        if (accion === 'asignar') { abrirModalZona(zona, true); return; }
        if (accion === 'eliminar') { eliminarZona(zona); return; }
        if (accion === 'seleccionar') {
            if (mismo(zonaSelId, zona.id)) deseleccionar(); else seleccionar(zona.id);
        }
    });

    listaEl.addEventListener('mouseover', (e) => {
        const item = e.target.closest('[data-zona-id]');
        if (!item) return;
        const z = zonas.find((x) => mismo(x.id, item.getAttribute('data-zona-id')));
        if (z && graficos[z.id] && !mismo(zonaSelId, z.id)) pintarGrafico(graficos[z.id], z, estilo(z, 'hover'));
    });
    listaEl.addEventListener('mouseout', () => aplicarEstilos());

    // ======================================================================
    // Guardar / eliminar
    // ======================================================================
    function aplicarZonaGuardada(zona) {
        const nueva = normalizar(zona);
        const i = zonas.findIndex((z) => mismo(z.id, nueva.id));
        if (i >= 0) zonas[i] = nueva; else zonas.push(nueva);
        zonas.sort((a, b) => String(a.codigo).localeCompare(String(b.codigo)));
        dibujarZonas();
        zonaSelId = nueva.id;
        aplicarEstilos();
        dibujarRutas();
        renderLista();
        if (googleListo && nueva.perimetro) ajustarA(mapa, [nueva.perimetro], 40, 16);
    }

    async function guardarZona(payload) {
        const editando = !!zonaEditando;
        const url = editando ? ZONAS_URLS.update.replace('__ID__', encodeURIComponent(zonaEditando.id)) : ZONAS_URLS.store;

        const btn = el('btnGuardarZona');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Guardando...</span>';

        try {
            const resp = await fetch(url, {
                method: editando ? 'PUT' : 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                body: JSON.stringify(payload)
            });
            const data = await resp.json().catch(() => ({}));

            if (resp.ok && data.success) {
                aplicarZonaGuardada(data.data);
                cerrarModalZona();
                toast('success', data.message || 'Zona guardada correctamente.');
            } else if (resp.status === 422 && data.errors) {
                mostrarErroresServidor(data.errors, data.message);
            } else {
                Swal.fire({ icon: 'warning', title: 'No se pudo guardar', text: data.message || 'Ocurrió un error al guardar la zona.' });
            }
        } catch (err) {
            Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
        } finally {
            btn.innerHTML = original;
            actualizarBotonGuardar();
        }
    }

    function mostrarErroresServidor(errores, mensaje) {
        let atendido = false;
        if (errores.nombre) { el('err_zona_nombre').textContent = errores.nombre[0]; nombreEl.classList.add('is-invalid'); atendido = true; }
        if (errores.descripcion) { el('err_zona_descripcion').textContent = errores.descripcion[0]; atendido = true; }
        if (errores.residuos_promedio_kg) { el('err_zona_residuos').textContent = errores.residuos_promedio_kg[0]; atendido = true; }
        if (errores.distrito_id) { el('err_zona_distrito').textContent = errores.distrito_id[0]; atendido = true; }
        if (errores.perimetro) { mostrarEstado('error', 'fa-triangle-exclamation', esc(errores.perimetro[0])); atendido = true; }
        if (!atendido) Swal.fire({ icon: 'warning', title: 'No se pudo guardar', text: mensaje || 'Hay datos que no son válidos.' });
    }

    function eliminarZona(zona) {
        if (zona.rutas_count > 0) {
            Swal.fire({ icon: 'info', title: 'No se puede eliminar', text: 'La zona "' + zona.nombre + '" tiene rutas registradas. Elimine primero sus rutas o cambie su estado a Inactiva.' });
            return;
        }
        Swal.fire({
            title: '¿Eliminar zona?',
            text: '¿Está seguro de eliminar "' + zona.nombre + '"? Esta acción no se puede deshacer.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then(async (result) => {
            if (!result.isConfirmed) return;

            try {
                const resp = await fetch(ZONAS_URLS.destroy.replace('__ID__', encodeURIComponent(zona.id)), {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() }
                });
                const data = await resp.json().catch(() => ({}));
                if (resp.ok && data.success) {
                    zonas = zonas.filter((z) => !mismo(z.id, zona.id));
                    if (mismo(zonaSelId, zona.id)) zonaSelId = null;
                    dibujarZonas();
                    limpiarRutas();
                    renderLista();
                    toast('success', data.message || 'Zona eliminada correctamente.');
                } else {
                    Swal.fire({ icon: 'warning', title: 'No se pudo eliminar', text: data.message || 'La zona no se pudo eliminar.' });
                }
            } catch (err) {
                Swal.fire('Error', 'No se pudo conectar con el servidor.', 'error');
            }
        });
    }

    // ======================================================================
    // Modal: crear / editar zona
    // ======================================================================
    const modalEl = el('modalZona');
    const dialogEl = el('zonaModalDialog');
    const nombreEl = el('zona_nombre');
    const depEl = el('zona_departamento');
    const provEl = el('zona_provincia');
    const distEl = el('zona_distrito');
    const estadoSelEl = el('zona_estado');
    const btnGuardar = el('btnGuardarZona');

    let mapaModal = null;
    let draw = null;
    let drawListo = null;
    let zonaEditando = null;
    let otrasZonas = [];          // gráficos tenues de las demás zonas (por id)
    let vecinos = [];             // anillos de las zonas vecinas, para el imán
    let perimId = null;           // id del perímetro dentro de Terra Draw
    let perimetro = { hay: false, valido: true, geometry: null };
    let marcadorBusqueda = null;
    let validarTimer = null;
    let ultimoUbigeo = null;

    // ---------- Departamento / provincia / distrito ----------
    function llenarSelect(select, filas, seleccionado) {
        select.innerHTML = filas.map((f) => '<option value="' + esc(f[0]) + '">' + esc(f[1]) + '</option>').join('');
        if (seleccionado !== null && seleccionado !== undefined && filas.some((f) => mismo(f[0], seleccionado))) select.value = String(seleccionado);
    }
    const provinciasDe = (depId) => (UBIGEO.find((d) => mismo(d[0], depId)) || [null, null, []])[2];
    const distritosDe = (depId, provId) => (provinciasDe(depId).find((p) => mismo(p[0], provId)) || [null, null, []])[2];

    function cargarUbigeo(depId, provId, distId) {
        if (depId === null && ultimoUbigeo) { depId = ultimoUbigeo[0]; provId = ultimoUbigeo[1]; distId = ultimoUbigeo[2]; }
        if (depId === null) {
            const dep = UBIGEO.find((d) => /lambayeque/i.test(d[1]));
            const prov = dep && dep[2].find((p) => /^chiclayo$/i.test(p[1]));
            const dist = prov && prov[2].find((d) => /^chiclayo$/i.test(d[1]));
            if (dep && prov && dist) { depId = dep[0]; provId = prov[0]; distId = dist[0]; }
        }
        llenarSelect(depEl, UBIGEO.map((d) => [d[0], d[1]]), depId);
        llenarSelect(provEl, provinciasDe(depEl.value).map((p) => [p[0], p[1]]), provId);
        llenarSelect(distEl, distritosDe(depEl.value, provEl.value), distId);
    }
    depEl.addEventListener('change', () => {
        llenarSelect(provEl, provinciasDe(depEl.value).map((p) => [p[0], p[1]]));
        llenarSelect(distEl, distritosDe(depEl.value, provEl.value));
        alCambiarDistrito();
    });
    provEl.addEventListener('change', () => {
        llenarSelect(distEl, distritosDe(depEl.value, provEl.value));
        alCambiarDistrito();
    });
    distEl.addEventListener('change', alCambiarDistrito);

    const colorModal = () => (zonaEditando ? zonaEditando.color : colorDeZona({ id: siguienteIdAprox() }));
    const siguienteIdAprox = () => zonas.reduce((m, z) => Math.max(m, parseInt(z.id, 10) || 0), 0) + 1;

    function actualizarBotonGuardar() {
        btnGuardar.disabled = !(nombreEl.value.trim().length > 0 && (!perimetro.hay || perimetro.valido));
    }
    el('zona_residuos').addEventListener('input', () => { el('err_zona_residuos').textContent = ''; });
    el('zona_descripcion').addEventListener('input', () => { el('err_zona_descripcion').textContent = ''; });
    nombreEl.addEventListener('input', () => {
        el('err_zona_nombre').textContent = '';
        nombreEl.classList.remove('is-invalid');
        actualizarBotonGuardar();
    });

    function mostrarEstado(tipo, icono, html) {
        const e = el('zonaPerimetroEstado');
        e.className = 'zona-estado zona-estado-' + tipo;
        e.innerHTML = '<i class="fa-solid ' + icono + '"></i><span>' + html + '</span>';
    }

    // ---------- Distrito seleccionado: centrar el mapa y limitar la búsqueda ----------
    let distritoViewport = null;      // límites aproximados del distrito elegido (Geocoding)
    const cacheDistritos = {};

    function textoDistrito() {
        return [distEl, provEl, depEl].map((s) => (s.selectedOptions[0] ? s.selectedOptions[0].textContent : '')).join(', ') + ', Perú';
    }

    async function limitesDelDistrito() {
        const id = distEl.value;
        if (!id) return null;
        if (cacheDistritos[id] === undefined) {
            try {
                const r = await new Geocoder().geocode({ address: textoDistrito(), region: 'PE' });
                const g = r.results && r.results[0] ? r.results[0].geometry : null;
                cacheDistritos[id] = g && g.viewport ? g.viewport : null;
            } catch (err) {
                cacheDistritos[id] = null;
            }
        }
        return cacheDistritos[id];
    }

    async function prepararDistrito(ajustarVista) {
        if (!Geocoder || !mapaModal) return;
        const id = distEl.value;
        const limites = await limitesDelDistrito();
        if (id !== distEl.value) return;          // el usuario eligió otro distrito mientras tanto
        distritoViewport = limites;
        sugerencias = [];
        if (limites && ajustarVista) mapaModal.fitBounds(limites);
    }

    function alCambiarDistrito() {
        el('err_zona_distrito').textContent = '';
        if (modalEl.classList.contains('active') && mapaModal) prepararDistrito(true);
    }

    // ---------- Imán a zonas vecinas ----------
    // Distancia aproximada en metros entre dos puntos cercanos (plano local).
    function aMetros(lat0) {
        return { kx: 111320 * Math.cos(lat0 * Math.PI / 180), ky: 110574 };
    }
    function puntoEnSegmento(p, a, b, k) {
        const ax = (a[0] - p[0]) * k.kx, ay = (a[1] - p[1]) * k.ky;
        const bx = (b[0] - p[0]) * k.kx, by = (b[1] - p[1]) * k.ky;
        const dx = bx - ax, dy = by - ay;
        const l2 = dx * dx + dy * dy;
        let t = l2 === 0 ? 0 : -(ax * dx + ay * dy) / l2;
        t = Math.max(0, Math.min(1, t));
        const cx = ax + t * dx, cy = ay + t * dy;
        return { dist: Math.sqrt(cx * cx + cy * cy), punto: [a[0] + t * (b[0] - a[0]), a[1] + t * (b[1] - a[1])] };
    }

    // Después de dibujar o editar: pega los vértices a menos de AJUSTE_BORDE_M de una zona vecina.
    function ajustarAVecinas(geom) {
        if (!vecinos.length) return geom;
        const anillo = geom.coordinates[0].slice(0, -1);
        const k = aMetros(anillo[0][1]);

        const nuevo = anillo.map((p) => {
            let mejor = null, dMejor = AJUSTE_BORDE_M;
            // 1) vértice vecino más cercano
            vecinos.forEach((r) => {
                for (let i = 0; i < r.length - 1; i++) {
                    const d = Math.hypot((r[i][0] - p[0]) * k.kx, (r[i][1] - p[1]) * k.ky);
                    if (d < dMejor) { dMejor = d; mejor = r[i]; }
                }
            });
            if (mejor) return mejor;
            // 2) punto más cercano de un borde vecino
            vecinos.forEach((r) => {
                for (let i = 0; i < r.length - 1; i++) {
                    const s = puntoEnSegmento(p, r[i], r[i + 1], k);
                    if (s.dist < dMejor) { dMejor = s.dist; mejor = s.punto; }
                }
            });
            return mejor || p;
        });

        const candidato = { type: 'Polygon', coordinates: [nuevo.concat([nuevo[0]])] };
        try {
            if (turf.kinks(feature(candidato)).features.length > 0) return geom;   // el ajuste empeoró el trazado: se deja como estaba
        } catch (e) { return geom; }
        return candidato;
    }

    // Imán mientras se dibuja (Terra Draw lo llama en cada movimiento del mouse).
    function imanAVecinas(evento, contexto) {
        if (!vecinos.length) return undefined;
        const px = evento.containerX, py = evento.containerY;
        let mejor = null, dMejor = Infinity;
        const proyectar = (c) => contexto.project(c[0], c[1]);

        vecinos.forEach((r) => {
            for (let i = 0; i < r.length - 1; i++) {
                if (Math.abs(r[i][0] - evento.lng) > 0.02 || Math.abs(r[i][1] - evento.lat) > 0.02) continue;
                const a = proyectar(r[i]);
                const dv = Math.hypot(a.x - px, a.y - py);
                if (dv < PIXELES_VERTICE && dv < dMejor) { dMejor = dv; mejor = r[i]; }
            }
        });
        if (mejor) return mejor;

        dMejor = PIXELES_BORDE;
        vecinos.forEach((r) => {
            for (let i = 0; i < r.length - 1; i++) {
                if (Math.abs(r[i][0] - evento.lng) > 0.02 || Math.abs(r[i][1] - evento.lat) > 0.02) continue;
                const a = proyectar(r[i]), b = proyectar(r[i + 1]);
                const dx = b.x - a.x, dy = b.y - a.y;
                const l2 = dx * dx + dy * dy;
                let t = l2 === 0 ? 0 : ((px - a.x) * dx + (py - a.y) * dy) / l2;
                t = Math.max(0, Math.min(1, t));
                const d = Math.hypot(a.x + t * dx - px, a.y + t * dy - py);
                if (d < dMejor) {
                    dMejor = d;
                    mejor = [r[i][0] + t * (r[i + 1][0] - r[i][0]), r[i][1] + t * (r[i + 1][1] - r[i][1])];
                }
            }
        });
        return mejor || undefined;
    }

    // ---------- Mapa del modal y Terra Draw ----------
    let iniciandoMapa = null;

    // Terra Draw busca elementos internos del mapa de Google al iniciarse, así que solo se crea
    // cuando el mapa ya terminó de construirse (evento "idle") y su capa de eventos existe.
    function inicializarMapaModal() {
        if (!iniciandoMapa) iniciandoMapa = prepararMapaModal();
        return iniciandoMapa;
    }

    async function prepararMapaModal() {
        mapaModal = new Mapa(el('mapaModalZona'), opcionesMapa());

        await new Promise((resolver) => {
            google.maps.event.addListenerOnce(mapaModal, 'idle', resolver);
            setTimeout(resolver, 5000);
        });
        for (let i = 0; i < 40; i++) {
            if (mapaModal.getDiv().querySelector('div[style*="z-index: 3;"]')) break;
            await esperar(100);
        }

        const TD = window.terraDraw;
        const adaptador = new window.terraDrawGoogleMapsAdapter.TerraDrawGoogleMapsAdapter({ lib: google.maps, map: mapaModal, coordinatePrecision: 9 });
        const color = () => colorModal();
        const colorPerimetro = (f) => (f.properties && f.properties.invalido ? '#dc2626' : colorModal());
        const sinCruces = (f) => TD.ValidateNotSelfIntersecting(f);

        draw = new TD.TerraDraw({
            adapter: adaptador,
            modes: [
                new TD.TerraDrawPolygonMode({
                    snapping: { toCoordinate: true, toLine: true, toCustom: imanAVecinas },
                    validation: (f, ctx) => ((ctx.updateType === 'finish' || ctx.updateType === 'commit') ? sinCruces(f) : { valid: true }),
                    styles: { fillColor: color, fillOpacity: 0.3, outlineColor: color, outlineWidth: 3, closingPointColor: '#F6D998', closingPointOutlineColor: '#2E3B23', snappingPointColor: '#F6D998', snappingPointOutlineColor: '#2E3B23' }
                }),
                new TD.TerraDrawRectangleMode({
                    styles: { fillColor: color, fillOpacity: 0.3, outlineColor: color, outlineWidth: 3 }
                }),
                new TD.TerraDrawSelectMode({
                    flags: {
                        polygon: {
                            feature: {
                                draggable: true,
                                coordinates: { midpoints: true, draggable: true, deletable: true, validation: (f) => sinCruces(f) }
                            }
                        }
                    },
                    styles: {
                        selectedPolygonColor: colorPerimetro, selectedPolygonFillOpacity: 0.3, selectedPolygonOutlineColor: colorPerimetro, selectedPolygonOutlineWidth: 3,
                        selectionPointColor: '#F6D998', selectionPointOutlineColor: '#2E3B23', selectionPointWidth: 6, selectionPointOutlineWidth: 2,
                        midPointColor: '#ffffff', midPointOutlineColor: '#2E3B23', midPointWidth: 4
                    }
                })
            ]
        });

        drawListo = new Promise((resolver) => {
            let resuelto = false;
            const fin = () => { if (!resuelto) { resuelto = true; resolver(); } };
            draw.on('ready', fin);
            setTimeout(fin, 3000);
        });
        draw.start();

        draw.on('finish', (id, contexto) => {
            if (contexto && contexto.action === 'draw') {
                // Recién dibujado: se normaliza como polígono único (el rectángulo también) y se ajusta a las zonas vecinas.
                setTimeout(() => {
                    const f = draw.getSnapshotFeature(id);
                    if (!f) return;
                    adoptarGeometria(f.geometry, false);
                    setModo('static');
                    programarValidacion();
                }, 0);
            } else {
                programarValidacion();
            }
        });
        draw.on('change', (ids, tipo, contexto) => {
            if (contexto && contexto.origin === 'api') return;
            programarValidacion();
        });

        // El buscador y las herramientas no deben mover el mapa al hacer clic
        ['zonaMapSearch'].forEach((id) => {
            const e = el(id);
            ['click', 'dblclick', 'mousedown', 'wheel', 'touchstart', 'pointerdown'].forEach((ev) => e.addEventListener(ev, (x) => x.stopPropagation()));
        });
        document.querySelectorAll('.zona-map-tools').forEach((e) => {
            ['click', 'dblclick', 'mousedown', 'pointerdown'].forEach((ev) => e.addEventListener(ev, (x) => x.stopPropagation()));
        });
    }

    function obtenerPerimetro() {
        if (!draw) return null;
        const lista = draw.getSnapshot().filter((f) => f.geometry.type === 'Polygon' && !(f.properties && f.properties.currentlyDrawing));
        return lista.length ? lista[0] : null;
    }

    // Reemplaza lo que haya en el mapa por una única geometría de perímetro.
    function adoptarGeometria(geom, sinAjuste) {
        const g = sinAjuste ? geom : ajustarAVecinas(geom);
        const ids = draw.getSnapshot().filter((f) => f.geometry.type === 'Polygon').map((f) => f.id);
        if (ids.length) draw.removeFeatures(ids);
        draw.addFeatures([{ type: 'Feature', geometry: g, properties: { mode: 'polygon' } }]);
        const nuevo = obtenerPerimetro();
        perimId = nuevo ? nuevo.id : null;
    }

    function setModo(modo) {
        if (!draw) return;
        try { draw.setMode(modo); } catch (e) { return; }
        el('btnDibujarPoligono').classList.toggle('is-active', modo === 'polygon');
        el('btnDibujarRectangulo').classList.toggle('is-active', modo === 'rectangle');
        const editando = modo === 'select';
        const be = el('btnEditarVertices');
        be.classList.toggle('is-active', editando);
        be.querySelector('span').textContent = editando ? 'Terminar edición' : 'Editar vértices';
    }

    function programarValidacion() {
        tablaError = null;          // un cambio hecho en el mapa manda sobre la lista
        clearTimeout(validarTimer);
        validarTimer = setTimeout(validarPerimetro, 120);
    }

    function resaltarConflictos(lista) {
        Object.keys(otrasZonas).forEach((id) => {
            const z = zonas.find((x) => mismo(x.id, id));
            if (!z) return;
            const conflicto = lista.some((c) => mismo(c.id, id));
            const g = otrasZonas[id];
            if (conflicto) g.poly.setOptions({ strokeColor: '#dc2626', strokeWeight: 3, strokeOpacity: 1, fillColor: '#dc2626', fillOpacity: 0.2 });
            else pintarGrafico(g, z, { color: z.color, weight: 2, opacity: 0.6, fillOpacity: 0.1 });
        });
    }

    function marcarInvalido(invalido) {
        if (!draw || perimId === null) return;
        const f = draw.getSnapshotFeature(perimId);
        if (!f || !!f.properties.invalido === invalido) return;
        draw.updateFeatureProperties(perimId, { invalido: invalido });
    }

    function validarPerimetro() {
        const badge = el('zonaAreaBadge');
        const campo = el('zona_area');

        resaltarConflictos([]);
        const f = obtenerPerimetro();

        // La lista de coordenadas tiene datos incompletos o inválidos: no se puede guardar hasta corregirlos
        if (tablaError) {
            perimetro = { hay: true, valido: false, geometry: null };
            mostrarEstado('error', 'fa-triangle-exclamation', esc(tablaError));
            if (!f) { badge.textContent = 'Área: —'; campo.value = ''; }
            actualizarBotonGuardar();
            return;
        }

        if (!f) {
            perimId = null;
            perimetro = { hay: false, valido: true, geometry: null };
            badge.textContent = 'Área: —';
            campo.value = '';
            volcarTabla(null);
            mostrarEstado('info', 'fa-circle-info', 'Sin perímetro. Dibújelo en el mapa, escriba sus coordenadas o guarde la zona y asígnelo después.');
            actualizarBotonGuardar();
            return;
        }

        perimId = f.id;
        const geom = { type: 'Polygon', coordinates: f.geometry.coordinates };
        volcarTabla(geom);
        const m2 = turf.area(feature(geom));
        badge.textContent = 'Área: ' + (m2 / 1e6).toFixed(3) + ' km²';
        campo.value = (m2 / 1e6).toFixed(3) + ' km²';

        const fallo = (texto, conflictos) => {
            perimetro = { hay: true, valido: false, geometry: geom };
            marcarInvalido(true);
            if (conflictos) resaltarConflictos(conflictos);
            mostrarEstado('error', 'fa-triangle-exclamation', texto);
            actualizarBotonGuardar();
        };

        // 1) No puede cruzarse consigo mismo
        let cruces = 0;
        try { cruces = turf.kinks(feature(geom)).features.length; } catch (e) { cruces = 0; }
        if (cruces > 0) return fallo('El trazado se cruza consigo mismo. Corrija los vértices.');

        // 2) Tamaño mínimo
        if (m2 < AREA_MINIMA_M2) return fallo('El perímetro es demasiado pequeño (mínimo ' + AREA_MINIMA_M2 + ' m²).');

        // 3) No puede solaparse con otras zonas (compartir borde sí está permitido)
        const conflictos = [];
        zonas.forEach((z) => {
            if (!z.perimetro) return;
            if (zonaEditando && mismo(z.id, zonaEditando.id)) return;
            try {
                const inter = turf.intersect(feature(geom), feature(z.perimetro));
                if (inter && turf.area(inter) > UMBRAL_SOLAPE_M2) conflictos.push(z);
            } catch (e) { /* geometría no comparable: se omite, el servidor la revisa */ }
        });
        if (conflictos.length) {
            return fallo('El perímetro se solapa con: ' + conflictos.map((z) => esc(z.nombre) + ' (' + esc(z.codigo) + ')').join(', ') + '. Ajuste el trazado.', conflictos);
        }

        perimetro = { hay: true, valido: true, geometry: geom };
        marcarInvalido(false);
        mostrarEstado('ok', 'fa-circle-check', 'Perímetro válido: no se solapa con otras zonas.');
        actualizarBotonGuardar();
    }

    function cargarOtrasZonas() {
        Object.keys(otrasZonas).forEach((k) => { quitarGrafico(otrasZonas[k]); delete otrasZonas[k]; });
        vecinos = [];

        zonas.forEach((z) => {
            if (!z.perimetro) return;
            if (zonaEditando && mismo(z.id, zonaEditando.id)) return;
            const g = crearGrafico(z, mapaModal, true);
            g.etiqueta.content.style.pointerEvents = 'none';
            pintarGrafico(g, z, { color: z.color, weight: 2, opacity: 0.6, fillOpacity: 0.1 });
            otrasZonas[z.id] = g;
            vecinos.push(z.perimetro.coordinates[0]);
        });
    }

    function cargarPerimetroInicial() {
        const ids = draw.getSnapshot().map((f) => f.id);
        if (ids.length) draw.removeFeatures(ids);
        perimId = null;

        if (zonaEditando && zonaEditando.perimetro) {
            adoptarGeometria(zonaEditando.perimetro, true);
            ajustarA(mapaModal, [zonaEditando.perimetro], 60);
        } else {
            const geoms = zonas.filter((z) => z.perimetro).map((z) => z.perimetro);
            if (geoms.length) ajustarA(mapaModal, geoms, 60);
            else { mapaModal.setCenter(CENTRO); mapaModal.setZoom(ZOOM); }
        }
    }

    async function abrirModalZona(zona, iniciarDibujo) {
        if (!googleListo) { Swal.fire({ icon: 'info', title: 'Mapa no disponible', text: 'El mapa de Google no está disponible, por eso no se puede dibujar el perímetro. Revise la configuración de la clave.' }); return; }

        zonaEditando = zona || null;

        el('modalZonaTitle').textContent = zona ? 'Editar Zona' : 'Nueva Zona';
        el('zona_codigo').value = zona ? zona.codigo : 'Se asigna al guardar';
        nombreEl.value = zona ? zona.nombre : '';
        nombreEl.classList.remove('is-invalid');
        el('err_zona_nombre').textContent = '';
        el('err_zona_distrito').textContent = '';
        el('zona_descripcion').value = zona && zona.descripcion ? zona.descripcion : '';
        el('zona_residuos').value = zona && zona.residuos_promedio_kg !== null && zona.residuos_promedio_kg !== undefined ? String(zona.residuos_promedio_kg) : '';
        el('err_zona_descripcion').textContent = '';
        el('err_zona_residuos').textContent = '';
        tablaError = null;
        distritoViewport = null;
        sugerencias = [];
        coordsListaEl.innerHTML = '';
        coordsErrorEl.textContent = '';
        cargarUbigeo(zona ? zona.departamento_id : null, zona ? zona.provincia_id : null, zona ? zona.distrito_id : null);
        estadoSelEl.value = zona ? zona.estado : 'Activa';
        el('zonaBuscarDireccion').value = '';
        el('zonaBuscarResultados').classList.remove('is-open');
        dialogEl.classList.remove('zona-modal-expandido');
        el('btnAmpliarMapa').querySelector('span').textContent = 'Ampliar mapa';
        el('btnAmpliarMapa').querySelector('i').className = 'fa-solid fa-expand';

        modalEl.classList.add('active');
        btnGuardar.disabled = true;

        await esperar(150);
        try {
            await inicializarMapaModal();
            await drawListo;
        } catch (err) {
            console.error(err);
            Swal.fire({ icon: 'error', title: 'No se pudo iniciar el mapa de dibujo', text: 'Recargue la página e intente nuevamente.' });
            return;
        }
        google.maps.event.trigger(mapaModal, 'resize');

        cargarOtrasZonas();
        cargarPerimetroInicial();
        setModo('static');
        validarPerimetro();

        // Límites del distrito: centra el mapa (si aún no hay perímetro) y limita el buscador
        prepararDistrito(!zona || !zona.perimetro);

        // Sin perímetro (zona nueva o por asignar): se deja lista la herramienta de polígono
        if (!zona || !zona.perimetro || iniciarDibujo) setModo('polygon');
    }

    function cerrarModalZona() {
        modalEl.classList.remove('active');
        if (draw) { try { draw.setMode('static'); } catch (e) { /* sin efecto */ } }
        if (marcadorBusqueda) { marcadorBusqueda.map = null; marcadorBusqueda = null; }
        zonaEditando = null;
    }

    // ---------- Herramientas sobre el mapa ----------
    el('btnDibujarPoligono').addEventListener('click', () => {
        if (!draw) return;
        setModo(draw.getMode() === 'polygon' ? 'static' : 'polygon');
    });
    el('btnDibujarRectangulo').addEventListener('click', () => {
        if (!draw) return;
        setModo(draw.getMode() === 'rectangle' ? 'static' : 'rectangle');
    });

    el('btnEditarVertices').addEventListener('click', () => {
        if (!draw) return;
        if (!obtenerPerimetro()) { toast('info', 'Primero dibuje el perímetro en el mapa.'); return; }

        if (draw.getMode() === 'select') {
            // Terminar edición: se ajusta a los bordes vecinos y se valida
            const f = obtenerPerimetro();
            if (perimId !== null) { try { draw.deselectFeature(perimId); } catch (e) { /* ya estaba deseleccionado */ } }
            setModo('static');
            if (f) adoptarGeometria({ type: 'Polygon', coordinates: f.geometry.coordinates }, false);
            programarValidacion();
        } else {
            setModo('select');
            if (perimId !== null) draw.selectFeature(perimId);
        }
    });

    el('btnBorrarPerimetro').addEventListener('click', () => limpiarPerimetro());

    el('btnAmpliarMapa').addEventListener('click', function () {
        const expandido = dialogEl.classList.toggle('zona-modal-expandido');
        this.querySelector('span').textContent = expandido ? 'Mostrar datos' : 'Ampliar mapa';
        this.querySelector('i').className = expandido ? 'fa-solid fa-compress' : 'fa-solid fa-expand';
        setTimeout(() => google.maps.event.trigger(mapaModal, 'resize'), 200);
    });

    // ---------- Lista de coordenadas del perímetro ----------
    // La lista y el mapa se mantienen sincronizados: lo que se dibuja o arrastra en el mapa se vuelca
    // en la lista, y lo que se escribe, pega o borra en la lista se redibuja en el mapa.
    const LAT_MIN = -19, LAT_MAX = 1, LNG_MIN = -82, LNG_MAX = -68;   // territorio peruano (igual que el servidor)
    const coordsListaEl = el('zonaCoordsLista');
    const coordsErrorEl = el('zonaCoordsError');
    let tablaError = null;        // mensaje mientras la lista tenga datos incompletos o inválidos

    const fmtCoord = (n) => String(Math.round(n * 1e7) / 1e7);
    const latOk = (v) => Number.isFinite(v) && v >= LAT_MIN && v <= LAT_MAX;
    const lngOk = (v) => Number.isFinite(v) && v >= LNG_MIN && v <= LNG_MAX;
    function parseCoord(txt) {
        let t = String(txt).trim();
        if (!t) return NaN;
        if (t.indexOf('.') < 0) t = t.replace(',', '.');
        return /^[+-]?\d+(\.\d+)?$/.test(t) ? parseFloat(t) : NaN;
    }

    function crearFila(lat, lng) {
        const fila = div('zona-coord-fila');
        const campo = (clave, rotulo, valor) => {
            const i = document.createElement('input');
            i.type = 'text';
            i.inputMode = 'decimal';
            i.placeholder = rotulo;
            i.setAttribute('aria-label', rotulo);
            i.setAttribute('data-c', clave);
            i.autocomplete = 'off';
            i.value = valor;
            return i;
        };
        const quitar = document.createElement('button');
        quitar.type = 'button';
        quitar.className = 'zona-coord-quitar';
        quitar.title = 'Quitar coordenada';
        quitar.setAttribute('aria-label', 'Quitar coordenada');
        quitar.innerHTML = '<i class="fa-solid fa-trash-can"></i>';
        fila.append(div('zona-coord-n'), campo('lat', 'Latitud', lat), campo('lng', 'Longitud', lng), quitar);
        return fila;
    }
    function numerarFilas() {
        Array.from(coordsListaEl.children).forEach((f, i) => { f.firstChild.textContent = String(i + 1); });
    }
    function leerFilas() {
        return Array.from(coordsListaEl.children).map((fila) => {
            const a = fila.querySelector('[data-c="lat"]');
            const b = fila.querySelector('[data-c="lng"]');
            return { fila: fila, a: a, b: b, lat: parseCoord(a.value), lng: parseCoord(b.value), vacia: !a.value.trim() && !b.value.trim() };
        });
    }
    function llenarFilas(pares) {
        coordsListaEl.innerHTML = '';
        pares.forEach((p) => coordsListaEl.appendChild(crearFila(p[0], p[1])));
        numerarFilas();
    }

    // Mapa -> lista (no se toca mientras el usuario escribe dentro de la lista)
    function volcarTabla(geom) {
        if (coordsListaEl.contains(document.activeElement)) return;
        const pares = geom ? geom.coordinates[0].slice(0, -1).map(([lng, lat]) => [fmtCoord(lat), fmtCoord(lng)]) : [];
        const actuales = leerFilas().map((r) => [r.a.value.trim(), r.b.value.trim()]);
        if (JSON.stringify(pares) === JSON.stringify(actuales)) return;
        llenarFilas(pares);
        coordsErrorEl.textContent = '';
    }

    function quitarPoligono() {
        if (!draw) return;
        setModo('static');
        const ids = draw.getSnapshot().map((f) => f.id);
        if (ids.length) draw.removeFeatures(ids);
        perimId = null;
    }

    // Lista -> mapa
    function aplicarTabla() {
        if (!draw) return;
        if (draw.getMode() !== 'static') setModo('static');
        const filas = leerFilas();
        let malas = 0, pendientes = 0, conDatos = 0;
        const validas = [];

        filas.forEach((r) => {
            r.a.classList.remove('is-invalid');
            r.b.classList.remove('is-invalid');
            if (r.vacia) return;
            conDatos++;
            if (!r.a.value.trim() || !r.b.value.trim()) { pendientes++; return; }
            const okLat = latOk(r.lat), okLng = lngOk(r.lng);
            if (!okLat) r.a.classList.add('is-invalid');
            if (!okLng) r.b.classList.add('is-invalid');
            if (okLat && okLng) validas.push([r.lng, r.lat]); else malas++;
        });

        if (conDatos === 0) {                       // lista vacía: se quita el perímetro
            tablaError = null;
            coordsErrorEl.textContent = '';
            quitarPoligono();
            validarPerimetro();
            return;
        }

        if (malas) tablaError = 'Hay coordenadas no válidas (en rojo). La latitud debe estar entre ' + LAT_MIN + ' y ' + LAT_MAX + ' y la longitud entre ' + LNG_MIN + ' y ' + LNG_MAX + '. Compruebe que no estén invertidas.';
        else if (pendientes) tablaError = 'Complete la latitud y la longitud de cada fila.';
        else if (validas.length < 3) tablaError = 'Se necesitan al menos 3 coordenadas (hay ' + validas.length + ').';
        else tablaError = null;

        if (!tablaError) {
            // Sin puntos consecutivos repetidos ni punto final igual al inicial
            const anillo = validas.filter((p, i) => i === 0 || p[0] !== validas[i - 1][0] || p[1] !== validas[i - 1][1]);
            const n = anillo.length;
            if (n > 1 && anillo[0][0] === anillo[n - 1][0] && anillo[0][1] === anillo[n - 1][1]) anillo.pop();

            if (anillo.length < 3) {
                tablaError = 'Se necesitan al menos 3 coordenadas distintas.';
            } else {
                adoptarGeometria({ type: 'Polygon', coordinates: [anillo.concat([anillo[0]])] }, true);
                if (!obtenerPerimetro()) tablaError = 'Las coordenadas no forman un polígono válido. Revise que no se repitan ni se crucen las líneas.';
            }
        } else if (validas.length < 3) {
            quitarPoligono();                       // con menos de 3 puntos válidos no hay polígono que mostrar
        }

        coordsErrorEl.textContent = tablaError || '';
        validarPerimetro();
    }

    function limpiarPerimetro() {
        if (!draw) return;
        quitarPoligono();
        tablaError = null;
        coordsListaEl.innerHTML = '';
        coordsErrorEl.textContent = '';
        programarValidacion();
    }

    coordsListaEl.addEventListener('change', (e) => { if (e.target.matches('input')) aplicarTabla(); });
    coordsListaEl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); e.target.blur(); }
    });
    coordsListaEl.addEventListener('click', (e) => {
        const quitar = e.target.closest('.zona-coord-quitar');
        if (!quitar) return;
        quitar.closest('.zona-coord-fila').remove();
        numerarFilas();
        aplicarTabla();
    });

    el('btnAgregarCoord').addEventListener('click', () => {
        const fila = crearFila('', '');
        coordsListaEl.appendChild(fila);
        numerarFilas();
        coordsListaEl.scrollTop = coordsListaEl.scrollHeight;
        fila.querySelector('input').focus();
    });

    el('btnLimpiarCoords').addEventListener('click', limpiarPerimetro);

    el('btnPegarCoords').addEventListener('click', async () => {
        const r = await Swal.fire({
            title: 'Pegar coordenadas',
            html: '<p style="font-size:0.85rem;margin:0 0 0.5rem;text-align:left">Una coordenada por línea: <b>latitud, longitud</b> (por ejemplo <code>-6.7714, -79.8409</code>). Use punto como separador decimal.</p>',
            input: 'textarea',
            inputAttributes: { rows: 8, 'aria-label': 'Coordenadas' },
            inputPlaceholder: '-6.7714, -79.8409\n-6.7720, -79.8350\n-6.7780, -79.8380',
            showCancelButton: true,
            confirmButtonText: 'Cargar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#6B8F47',
            inputValidator: (v) => (v.trim() ? undefined : 'Pegue al menos una coordenada.')
        });
        if (!r.isConfirmed) return;

        const pares = [], malas = [];
        r.value.split(/\r?\n/).map((l) => l.trim()).filter(Boolean).forEach((linea, i) => {
            const t = linea.replace(/[()\[\]]/g, '').split(/\s*[;,\t]\s*|\s+/).filter(Boolean);
            if (t.length === 2) pares.push([t[0], t[1]]); else malas.push(i + 1);
        });
        if (malas.length) {
            Swal.fire({ icon: 'warning', title: 'Formato no reconocido', text: 'Revise la(s) línea(s) ' + malas.slice(0, 8).join(', ') + ': cada una debe tener una latitud y una longitud.' });
            return;
        }

        llenarFilas(pares);
        aplicarTabla();
        if (perimetro.geometry && mapaModal) ajustarA(mapaModal, [perimetro.geometry], 60);
    });

    // ---------- Buscador de direcciones (Google Places, con autocompletado) ----------
    let sugerencias = [];
    let tokenBusqueda = null;
    let busquedaTimer = null;

    async function pedirSugerencias() {
        const q = el('zonaBuscarDireccion').value.trim();
        const resultados = el('zonaBuscarResultados');
        if (q.length < 3) { resultados.classList.remove('is-open'); sugerencias = []; return; }

        if (!tokenBusqueda) tokenBusqueda = new AutocompleteSessionToken();
        resultados.classList.add('is-open');
        resultados.innerHTML = '<div class="zona-busqueda-item is-info">Buscando...</div>';

        try {
            const peticion = { input: q, sessionToken: tokenBusqueda, includedRegionCodes: ['pe'], language: 'es', region: 'pe' };
            if (distritoViewport) {
                peticion.locationRestriction = distritoViewport;      // solo resultados dentro del distrito elegido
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
            await lugar.fetchFields({ fields: ['location', 'viewport', 'displayName'] });
            tokenBusqueda = null;   // la sesión termina al elegir un lugar

            if (lugar.viewport && lugar.viewport.getNorthEast) mapaModal.fitBounds(lugar.viewport);
            else { mapaModal.setCenter(lugar.location); mapaModal.setZoom(17); }
            if (mapaModal.getZoom() > 18) mapaModal.setZoom(18);

            if (marcadorBusqueda) marcadorBusqueda.map = null;
            const pin = div('zona-pin');
            pin.style.backgroundColor = '#F6D998';
            pin.style.borderColor = '#2E3B23';
            marcadorBusqueda = new AdvancedMarkerElement({ map: mapaModal, position: lugar.location, content: pin, zIndex: 30 });
        } catch (err) {
            toast('error', 'No se pudo ubicar ese lugar.');
        }
        el('zonaBuscarResultados').classList.remove('is-open');
    }

    el('zonaBuscarDireccion').addEventListener('input', () => {
        clearTimeout(busquedaTimer);
        busquedaTimer = setTimeout(pedirSugerencias, 280);
    });
    el('zonaBuscarDireccion').addEventListener('keydown', async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        clearTimeout(busquedaTimer);
        if (!sugerencias.length) await pedirSugerencias();
        irASugerencia(0);
    });
    el('btnBuscarDireccion').addEventListener('click', async () => {
        clearTimeout(busquedaTimer);
        if (!sugerencias.length) await pedirSugerencias();
        irASugerencia(0);
    });
    el('zonaBuscarResultados').addEventListener('click', (e) => {
        const item = e.target.closest('button[data-i]');
        if (item) irASugerencia(parseInt(item.getAttribute('data-i'), 10));
    });

    // ---------- Apertura, cierre y envío ----------
    el('btnNuevaZona').addEventListener('click', () => abrirModalZona(null, false));
    el('btnCerrarZona').addEventListener('click', cerrarModalZona);
    el('btnCancelarZona').addEventListener('click', cerrarModalZona);
    modalEl.addEventListener('click', (e) => { if (e.target === modalEl) cerrarModalZona(); });
    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || !modalEl.classList.contains('active')) return;
        // Escape primero cancela lo que se esté dibujando; el modal se cierra cuando no hay nada en curso
        if (draw && draw.getMode() !== 'static') { setModo('static'); return; }
        cerrarModalZona();
    });

    el('formZona').addEventListener('submit', (e) => {
        e.preventDefault();

        if (!nombreEl.value.trim()) {
            nombreEl.classList.add('is-invalid');
            el('err_zona_nombre').textContent = 'El nombre de la zona es obligatorio.';
            return;
        }
        if (perimetro.hay && !perimetro.valido) return;
        if (!distEl.value) { el('err_zona_distrito').textContent = 'Seleccione el distrito de la zona.'; return; }

        const residuosTxt = el('zona_residuos').value.trim().replace(',', '.');
        if (residuosTxt !== '' && !/^\d{1,8}(\.\d{1,2})?$/.test(residuosTxt)) {
            el('err_zona_residuos').textContent = 'Ingrese un número válido, con hasta 2 decimales (ej. 150.50).';
            return;
        }

        ultimoUbigeo = [depEl.value, provEl.value, distEl.value];
        guardarZona({
            nombre: nombreEl.value.trim(),
            descripcion: el('zona_descripcion').value.trim() || null,
            residuos_promedio_kg: residuosTxt === '' ? null : parseFloat(residuosTxt),
            distrito_id: parseInt(distEl.value, 10),
            estado: estadoSelEl.value,
            perimetro: perimetro.hay ? perimetro.geometry : null
        });
    });

    // ======================================================================
    // Arranque
    // ======================================================================
    async function arrancar() {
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

        mapa = new Mapa(el('mapaZonas'), opcionesMapa());
        googleListo = true;
        mapa.addListener('click', deseleccionar);

        dibujarZonas();
        ajustarVistaGeneral();
    }

    arrancar();
})();
</script>
@endpush