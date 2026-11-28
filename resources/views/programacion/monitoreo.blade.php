@extends('layouts.app')

@section('title', 'Centro de Control · Monitoreo en Vivo - ' . ($detalle->vehiculo->placa ?? 'EcoRutas'))

@push('styles')
<style>
    /* Layout a pantalla completa */
    .monitoreo-wrapper {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        height: calc(100vh - 120px);
        min-height: 640px;
    }

    /* Cabecera superior */
    .monitoreo-header {
        background: #ffffff;
        border-radius: 14px;
        padding: 0.85rem 1.25rem;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .monitoreo-header-left {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .btn-back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.45rem 0.85rem;
        border-radius: 8px;
        background: #f1f5f9;
        color: #475569;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .btn-back-link:hover {
        background: #e2e8f0;
        color: #1e293b;
    }

    .monitoreo-title-block h1 {
        font-size: 1.15rem;
        font-weight: 800;
        color: #166534;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .monitoreo-title-block p {
        font-size: 0.78rem;
        color: #64748b;
        margin: 0.15rem 0 0 0;
    }

    .monitoreo-header-right {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .stat-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.4rem 0.8rem;
        border-radius: 8px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        font-size: 0.76rem;
        color: #334155;
    }

    .stat-pill strong {
        color: #0f172a;
    }

    /* Grid principal: Mapa (65%) vs Panel Lateral (35%) */
    .monitoreo-main {
        display: grid;
        grid-template-columns: minmax(0, 1.7fr) minmax(360px, 1fr);
        gap: 1rem;
        flex: 1;
        min-height: 0;
    }

    @media (max-width: 1024px) {
        .monitoreo-wrapper {
            height: auto;
        }
        .monitoreo-main {
            grid-template-columns: 1fr;
            height: auto;
        }
        .monitoreo-map-container {
            height: 520px;
        }
    }

    /* Contenedor del mapa */
    .monitoreo-map-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }

    .monitoreo-map-container {
        width: 100%;
        height: 100%;
        position: relative;
    }

    #mapMonitoreoGoogle {
        width: 100%;
        height: 100%;
    }

    /* Leyenda flotante sobre el mapa */
    .map-legend-box {
        position: absolute;
        bottom: 16px;
        left: 16px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(4px);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.6rem 0.85rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        font-size: 0.74rem;
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        z-index: 10;
        max-width: 250px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #334155;
        font-weight: 600;
    }

    .legend-line {
        display: inline-block;
        width: 22px;
        height: 4px;
        border-radius: 2px;
    }

    .legend-line-plan {
        background: #2563eb;
        border-top: 1px dashed #ffffff;
    }

    .legend-line-real {
        background: #16a34a;
        height: 5px;
    }

    /* Barra flotante de telemetría inferior del mapa */
    .map-bottom-telemetry {
        position: absolute;
        bottom: 16px;
        right: 16px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(4px);
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        padding: 0.5rem 0.85rem;
        box-shadow: 0 4px 12px rgba(0,0,0,0.12);
        font-size: 0.74rem;
        color: #475569;
        font-weight: 600;
        z-index: 10;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    /* Panel lateral derecho */
    .monitoreo-sidebar-card {
        background: #ffffff;
        border-radius: 14px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }

    /* Pestañas del panel lateral */
    .sidebar-tabs {
        display: flex;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        padding: 0.35rem 0.5rem 0 0.5rem;
        gap: 0.35rem;
    }

    .sidebar-tab-btn {
        flex: 1;
        padding: 0.65rem 0.85rem;
        border: 1px solid transparent;
        border-bottom: none;
        background: transparent;
        color: #64748b;
        font-size: 0.8rem;
        font-weight: 700;
        border-radius: 8px 8px 0 0;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        transition: all 0.15s ease;
    }

    .sidebar-tab-btn.active {
        background: #ffffff;
        color: #166534;
        border-color: #e2e8f0;
        box-shadow: 0 -2px 4px rgba(0,0,0,0.02);
    }

    .tab-badge {
        font-size: 0.68rem;
        padding: 2px 6px;
        border-radius: 10px;
        background: #e2e8f0;
        color: #475569;
        font-weight: 800;
    }

    .sidebar-tab-btn.active .tab-badge {
        background: #dcfce7;
        color: #166534;
    }

    /* Contenido de pestañas */
    .sidebar-tab-content {
        flex: 1;
        overflow-y: auto;
        padding: 1rem;
        display: none;
    }

    .sidebar-tab-content.active {
        display: block;
    }

    /* Banner de Emergencia SOS */
    .sos-emergency-banner {
        background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
        border: 2px solid #ef4444;
        border-radius: 12px;
        padding: 1rem;
        margin-bottom: 1rem;
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15);
        animation: pulseBorder 1.8s infinite;
    }

    @keyframes pulseBorder {
        0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
        50% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0.15); }
    }

    .sos-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .sos-badge-tag {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        background: #dc2626;
        color: #ffffff;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 3px 8px;
        border-radius: 6px;
        letter-spacing: 0.5px;
    }

    /* Tarjeta de Incidencia / Novedad */
    .incidencia-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 0.85rem;
        margin-bottom: 0.85rem;
        box-shadow: 0 1px 4px rgba(0,0,0,0.03);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .incidencia-card:hover {
        box-shadow: 0 4px 10px rgba(0,0,0,0.06);
    }

    .incidencia-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.5rem;
        margin-bottom: 0.4rem;
    }

    .incidencia-type {
        font-size: 0.82rem;
        font-weight: 700;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 0.4rem;
    }

    .incidencia-meta {
        font-size: 0.72rem;
        color: #64748b;
        margin-bottom: 0.45rem;
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }

    .incidencia-desc {
        font-size: 0.78rem;
        color: #334155;
        line-height: 1.4;
        margin-bottom: 0.5rem;
    }

    .incidencia-img-thumb {
        width: 100%;
        max-height: 140px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        cursor: pointer;
        margin-bottom: 0.5rem;
        transition: opacity 0.2s;
    }

    .incidencia-img-thumb:hover {
        opacity: 0.9;
    }

    .incidencia-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        border-top: 1px solid #f1f5f9;
        padding-top: 0.5rem;
        margin-top: 0.4rem;
    }

    .btn-focus-gps {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #15803d;
        padding: 3px 8px;
        border-radius: 6px;
        font-size: 0.72rem;
        font-weight: 700;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
    }

    .btn-focus-gps:hover {
        background: #dcfce7;
    }

    .status-select {
        font-size: 0.72rem;
        padding: 3px 6px;
        border-radius: 6px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        font-weight: 600;
        cursor: pointer;
    }

    /* Pestaña Opción B: Puntos GPS y Telemetría */
    .telemetria-list {
        display: flex;
        flex-direction: column;
        gap: 0.4rem;
    }

    .telemetria-item {
        background: #ffffff;
        border: 1px solid #f1f5f9;
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.74rem;
        cursor: pointer;
        transition: all 0.12s ease;
    }

    .telemetria-item:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        transform: translateX(2px);
    }

    .telemetria-item-left {
        display: flex;
        align-items: center;
        gap: 0.6rem;
    }

    .telemetria-idx {
        font-family: monospace;
        font-weight: 800;
        color: #166534;
        background: #dcfce7;
        width: 26px;
        height: 26px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
    }

    .telemetria-hora {
        font-weight: 700;
        color: #1e293b;
    }

    .telemetria-coords {
        color: #64748b;
        font-family: monospace;
        font-size: 0.7rem;
    }

    .telemetria-vel {
        font-weight: 700;
        color: #0284c7;
        background: #e0f2fe;
        padding: 2px 6px;
        border-radius: 6px;
        font-size: 0.7rem;
    }

    /* Modal Lightbox para fotos */
    .lightbox-modal {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, 0.75);
        z-index: 99999;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
    }

    .lightbox-modal.active {
        display: flex;
    }

    .lightbox-content {
        max-width: 90%;
        max-height: 90vh;
        border-radius: 12px;
        overflow: hidden;
        position: relative;
        box-shadow: 0 10px 25px rgba(0,0,0,0.5);
    }

    .lightbox-content img {
        width: 100%;
        height: auto;
        max-height: 85vh;
        display: block;
    }

    .lightbox-close {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(0,0,0,0.6);
        color: #fff;
        border: none;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }

    .pulse-dot-live {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: #16a34a;
        box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.35);
        display: inline-block;
        animation: pulse 1.5s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.3); opacity: 0.6; }
    }
</style>
@endpush

@section('content')
<div class="monitoreo-wrapper">
    <!-- 1. Cabecera superior interactiva -->
    <div class="monitoreo-header">
        <div class="monitoreo-header-left">
            <a href="{{ route('programacion.index') }}" class="btn-back-link">
                <i class="fa-solid fa-arrow-left"></i> Programaciones
            </a>
            <div class="monitoreo-title-block">
                <h1>
                    <span>Unidad {{ $detalle->vehiculo->placa ?? 'S/P' }}</span>
                    @if ($detalle->estado === 'En Curso')
                        <span style="display:inline-flex;align-items:center;gap:6px;padding:3px 9px;border-radius:6px;font-size:0.75rem;font-weight:800;background:#dcfce7;color:#166534;border:1px solid #86efac;">
                            <span class="pulse-dot-live"></span> EN VIVO
                        </span>
                    @elseif ($detalle->estado === 'Finalizado')
                        <span style="display:inline-block;padding:3px 9px;border-radius:6px;font-size:0.75rem;font-weight:700;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;">
                            FINALIZADO
                        </span>
                    @else
                        <span style="display:inline-block;padding:3px 9px;border-radius:6px;font-size:0.75rem;font-weight:700;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;">
                            {{ $detalle->estado }}
                        </span>
                    @endif
                </h1>
                <p>
                    <strong>{{ $detalle->zona->nombre ?? 'Zona sin asignar' }}</strong> · 
                    Turno {{ $detalle->turno }} ({{ $detalle->fecha->format('d/m/Y') }}) · 
                    Conductor: <strong>{{ $detalle->conductor->nombre_completo ?? 'Sin conductor' }}</strong>
                    @if ($detalle->conductor?->telefono)
                        <a href="tel:{{ $detalle->conductor->telefono }}" style="color:#0284c7;text-decoration:none;margin-left:4px;" title="Llamar al conductor">
                            <i class="fa-solid fa-phone"></i> {{ $detalle->conductor->telefono }}
                        </a>
                    @endif
                </p>
            </div>
        </div>

        <div class="monitoreo-header-right">
            <div class="stat-pill">
                <i class="fa-solid fa-gauge-high" style="color:#0284c7;"></i>
                <span id="headerVelocidad">{{ $detalle->velocidad_kmh ? number_format($detalle->velocidad_kmh, 1) : '0.0' }} km/h</span>
            </div>
            <div class="stat-pill">
                <i class="fa-solid fa-satellite-dish" style="color:#16a34a;"></i>
                <span id="headerLatido">
                    {{ $detalle->ubicacion_actualizada_en ? $detalle->ubicacion_actualizada_en->diffForHumans() : 'Sin transmisión' }}
                </span>
            </div>
            <button type="button" id="btnCentrarCamion" class="btn-back-link" style="background:#e0f2fe;color:#0284c7;border:1px solid #bae6fd;" title="Centrar cámara en el camión">
                <i class="fa-solid fa-crosshairs"></i> Centrar
            </button>
            <button type="button" id="btnRefrescar" class="btn-back-link" title="Refrescar datos ahora">
                <i class="fa-solid fa-rotate-right"></i>
            </button>
        </div>
    </div>

    <!-- 2. Main Grid: Mapa Google a la izquierda, Panel lateral a la derecha -->
    <div class="monitoreo-main">
        <!-- Tarjeta del Mapa -->
        <div class="monitoreo-map-card">
            <div class="monitoreo-map-container">
                <div id="mapMonitoreoGoogle"></div>

                <!-- Leyenda del mapa -->
                <div class="map-legend-box">
                    <div class="legend-item">
                        <span class="legend-line legend-line-plan"></span>
                        <span>Ruta planificada (teórica)</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-line legend-line-real"></span>
                        <span>Recorrido real transmitido</span>
                    </div>
                    <div class="legend-item">
                        <span style="font-size:14px;">🚛</span>
                        <span>Posición actual del camión</span>
                    </div>
                    <div class="legend-item">
                        <span style="font-size:13px;">⚠️</span>
                        <span>Novedad / Incidencia</span>
                    </div>
                    <div class="legend-item">
                        <span style="font-size:13px;">🚨</span>
                        <span>Alerta SOS Crítica</span>
                    </div>
                </div>

                <!-- Barra inferior de telemetría -->
                <div class="map-bottom-telemetry">
                    <span><i class="fa-solid fa-location-dot" style="color:#16a34a;"></i> <strong id="lblTotalPuntos">0</strong> puntos GPS</span>
                    <span><i class="fa-solid fa-clock"></i> Inicio: <span id="lblHoraInicio">{{ $detalle->hora_inicio_recorrido ? \Carbon\Carbon::parse($detalle->hora_inicio_recorrido)->format('h:i A') : '—' }}</span></span>
                    <span>Fin: <span id="lblHoraFin">{{ $detalle->hora_fin_recorrido ? \Carbon\Carbon::parse($detalle->hora_fin_recorrido)->format('h:i A') : '—' }}</span></span>
                </div>
            </div>
        </div>

        <!-- Panel Lateral: Novedades & SOS y Opción B: Puntos GPS -->
        <div class="monitoreo-sidebar-card">
            <!-- Pestañas -->
            <div class="sidebar-tabs">
                <button type="button" class="sidebar-tab-btn active" data-tab="tabNovedades">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Novedades & SOS</span>
                    <span class="tab-badge" id="badgeNovedadesCount">0</span>
                </button>
                <button type="button" class="sidebar-tab-btn" data-tab="tabTelemetria">
                    <i class="fa-solid fa-route"></i>
                    <span>Puntos GPS (Opción B)</span>
                    <span class="tab-badge" id="badgePuntosCount">0</span>
                </button>
            </div>

            <!-- Contenido Pestaña 1: Novedades & SOS -->
            <div id="tabNovedades" class="sidebar-tab-content active">
                <!-- Contenedor del banner SOS si existe alerta activa -->
                <div id="sosBannerContainer" style="display:none;"></div>

                <!-- Lista de novedades reportadas -->
                <div id="novedadesListContainer">
                    <p style="text-align:center;color:#64748b;font-size:0.8rem;padding:2rem 0;">Cargando novedades...</p>
                </div>
            </div>

            <!-- Contenido Pestaña 2: Puntos GPS y Telemetría transmitida -->
            <div id="tabTelemetria" class="sidebar-tab-content">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.75rem;">
                    <span style="font-size:0.78rem;font-weight:700;color:#334155;">Historial de Coordenadas GPS</span>
                    <small style="color:#64748b;font-size:0.72rem;">Clic para enfocar en mapa</small>
                </div>
                <div id="telemetriaListContainer" class="telemetria-list">
                    <p style="text-align:center;color:#64748b;font-size:0.8rem;padding:2rem 0;">Sin coordenadas registradas aún.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Lightbox para visualizar fotos en grande -->
<div id="lightboxModal" class="lightbox-modal">
    <div class="lightbox-content">
        <button type="button" class="lightbox-close" id="btnLightboxClose">&times;</button>
        <img id="lightboxImg" src="" alt="Foto de novedad en ruta">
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
<script>
$(document).ready(function () {
    const detalleId = @json($detalle->id);
    const csrfToken = $('meta[name="csrf-token"]').attr('content');
    let map = null;
    let markerCamion = null;
    let polylinePlanificada = null;
    let polylineReal = null;
    let markersInicioFin = [];
    let markersIncidencias = [];
    let infoWindow = null;
    let pollingTimer = null;
    let cacheDetalle = null;

    // Decodificador de Polyline oficial de Google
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
            poly.push({ lat: lat / 1e5, lng: lng / 1e5 });
        }
        return poly;
    }

    // Inicializar Google Map
    async function initMap() {
        if (map) return;
        const mapEl = document.getElementById('mapMonitoreoGoogle');
        if (!mapEl) return;

        if (!window.google || !window.google.maps) {
            mapEl.innerHTML = `
                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#64748b;gap:10px;padding:20px;text-align:center;">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size:2rem;color:#f59e0b;"></i>
                    <p style="margin:0;font-weight:700;color:#334155;">Google Maps no disponible</p>
                    <small>Verifique la configuración de GOOGLE_MAPS_API_KEY en el servidor.</small>
                </div>
            `;
            return;
        }

        try {
            if (typeof google.maps.importLibrary === 'function') {
                await Promise.all([
                    google.maps.importLibrary('maps'),
                    google.maps.importLibrary('marker')
                ]);
            }

            if (!google.maps.Map) {
                console.error("google.maps.Map no disponible tras importLibrary.");
                return;
            }

            map = new google.maps.Map(mapEl, {
                center: { lat: -6.7714, lng: -79.8409 },
                zoom: 14,
                mapTypeControl: false,
                streetViewControl: false,
                fullscreenControl: false,
                mapId: @json($googleMapId) || undefined
            });

            infoWindow = new google.maps.InfoWindow();
        } catch (err) {
            console.error('Error al inicializar Google Maps:', err);
            mapEl.innerHTML = `
                <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:100%;color:#ef4444;gap:10px;padding:20px;text-align:center;">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size:2rem;"></i>
                    <p style="margin:0;font-weight:700;">Error al cargar Google Maps</p>
                    <small style="color:#64748b;">${err.message || 'Error de conexión con la API de Google Maps'}</small>
                </div>
            `;
        }
    }

    function limpiarCapas() {
        if (polylinePlanificada) { polylinePlanificada.setMap(null); polylinePlanificada = null; }
        if (polylineReal) { polylineReal.setMap(null); polylineReal = null; }
        if (markerCamion) { markerCamion.setMap(null); markerCamion = null; }
        markersInicioFin.forEach(m => m.setMap(null));
        markersInicioFin = [];
        markersIncidencias.forEach(m => m.setMap(null));
        markersIncidencias = [];
        if (infoWindow) infoWindow.close();
    }

    // Cargar datos vía AJAX
    function cargarDatos(esPolling = false) {
        $.ajax({
            url: `/programacion/dias/${detalleId}/recorrido`,
            method: 'GET',
            success: function (resp) {
                if (!resp.success || !resp.detalle) return;
                const d = resp.detalle;
                cacheDetalle = d;

                // 1. Actualizar cabecera
                if (d.ultima_posicion) {
                    const velMostrada = d.es_finalizado ? 0.0 : d.ultima_posicion.velocidad_kmh;
                    $('#headerVelocidad').text(`${velMostrada.toFixed(1)} km/h`);
                    $('#headerLatido').text(d.ultima_posicion.actualizado_en);
                }
                $('#lblTotalPuntos').text(d.total_puntos_recorridos);
                $('#lblHoraInicio').text(d.hora_inicio || '—');
                $('#lblHoraFin').text(d.hora_fin || '—');

                // Si el recorrido ya finalizó, detener el polling automático para mantener fija la última posición del camión
                if (d.es_finalizado && pollingTimer) {
                    clearInterval(pollingTimer);
                    pollingTimer = null;
                }

                // 2. Renderizar Paneles Laterales (Novedades & SOS y Opción B: Puntos GPS)
                renderNovedadesPanel(d);
                renderTelemetriaPanel(d);

                if (!map || !window.google || !window.google.maps || !google.maps.LatLngBounds) return;

                limpiarCapas();
                const bounds = new google.maps.LatLngBounds();
                let hasBounds = false;

                // 2. Ruta planificada (teórica - línea azul punteada)
                if (d.ruta_planificada && d.ruta_planificada.polyline) {
                    const ptsPlan = decodeGooglePolyline(d.ruta_planificada.polyline);
                    if (ptsPlan.length > 0) {
                        polylinePlanificada = new google.maps.Polyline({
                            path: ptsPlan,
                            geodesic: true,
                            strokeColor: '#2563eb',
                            strokeOpacity: 0.7,
                            strokeWeight: 4,
                            map: map
                        });
                        ptsPlan.forEach(pt => { bounds.extend(pt); hasBounds = true; });
                    }
                }

                // 3. Puntos de inicio / fin
                if (d.ruta_planificada && d.ruta_planificada.puntos && d.ruta_planificada.puntos.length > 0) {
                    const primerPunto = d.ruta_planificada.puntos[0];
                    const ultimoPunto = d.ruta_planificada.puntos[d.ruta_planificada.puntos.length - 1];

                    const mInicio = new google.maps.Marker({
                        position: { lat: parseFloat(primerPunto.lat), lng: parseFloat(primerPunto.lng) },
                        map: map,
                        title: 'Inicio de Ruta Planificada',
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 8,
                            fillColor: '#16a34a',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 2
                        }
                    });
                    const mFin = new google.maps.Marker({
                        position: { lat: parseFloat(ultimoPunto.lat), lng: parseFloat(ultimoPunto.lng) },
                        map: map,
                        title: 'Fin de Ruta Planificada',
                        icon: {
                            path: google.maps.SymbolPath.CIRCLE,
                            scale: 8,
                            fillColor: '#dc2626',
                            fillOpacity: 1,
                            strokeColor: '#ffffff',
                            strokeWeight: 2
                        }
                    });
                    markersInicioFin.push(mInicio, mFin);
                    bounds.extend(mInicio.getPosition());
                    bounds.extend(mFin.getPosition());
                    hasBounds = true;
                }

                // 4. Recorrido real transmitido (verde sólido)
                if (d.trazado_real && d.trazado_real.length > 0) {
                    const pathReal = d.trazado_real.map(p => ({ lat: parseFloat(p.lat), lng: parseFloat(p.lng) }));
                    polylineReal = new google.maps.Polyline({
                        path: pathReal,
                        geodesic: true,
                        strokeColor: '#16a34a',
                        strokeOpacity: 0.95,
                        strokeWeight: 5,
                        map: map
                    });
                    pathReal.forEach(pt => { bounds.extend(pt); hasBounds = true; });
                }

                // 5. Marcador del Camioncito de Basura EcoRutas
                if (d.ultima_posicion) {
                    const posCamion = { lat: parseFloat(d.ultima_posicion.lat), lng: parseFloat(d.ultima_posicion.lng) };
                    bounds.extend(posCamion);
                    hasBounds = true;

                    markerCamion = new google.maps.Marker({
                        position: posCamion,
                        map: map,
                        title: `Unidad: ${d.vehiculo?.placa || ''}`,
                        icon: {
                            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                                <svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42">
                                    <circle cx="21" cy="21" r="19" fill="#15803d" stroke="#ffffff" stroke-width="3"/>
                                    <text x="21" y="28" font-size="22" text-anchor="middle">🚛</text>
                                </svg>
                            `),
                            scaledSize: new google.maps.Size(42, 42),
                            anchor: new google.maps.Point(21, 21)
                        }
                    });

                    const infoContent = `
                        <div style="font-family:sans-serif;padding:4px;min-width:180px;">
                            <strong style="font-size:13px;color:#166534;">Unidad ${d.vehiculo?.placa || ''}</strong><br>
                            <span style="font-size:12px;color:#334155;">Conductor: ${d.conductor?.nombre || '—'}</span><br>
                            <span style="font-size:12px;color:#0284c7;">Velocidad: <b>${d.ultima_posicion.velocidad_kmh} km/h</b></span><br>
                            <small style="color:#64748b;">Latido: ${d.ultima_posicion.actualizado_en}</small>
                        </div>
                    `;
                    markerCamion.addListener('click', () => {
                        infoWindow.setContent(infoContent);
                        infoWindow.open(map, markerCamion);
                    });
                }

                // 6. Marcadores de Novedades / SOS en el mapa
                if (d.incidencias && d.incidencias.length > 0) {
                    d.incidencias.forEach(inc => {
                        if (!inc.lat || !inc.lng) return;
                        const esSos = inc.es_critica;
                        const pos = { lat: parseFloat(inc.lat), lng: parseFloat(inc.lng) };

                        const markerInc = new google.maps.Marker({
                            position: pos,
                            map: map,
                            title: inc.tipo,
                            icon: {
                                url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(`
                                    <svg xmlns="http://www.w3.org/2000/svg" width="34" height="34" viewBox="0 0 34 34">
                                        <circle cx="17" cy="17" r="15" fill="${esSos ? '#dc2626' : '#ea580c'}" stroke="#ffffff" stroke-width="2.5"/>
                                        <text x="17" y="22" font-size="16" text-anchor="middle">${esSos ? '🚨' : '⚠️'}</text>
                                    </svg>
                                `),
                                scaledSize: new google.maps.Size(34, 34),
                                anchor: new google.maps.Point(17, 17)
                            }
                        });

                        const incPopup = `
                            <div style="font-family:sans-serif;padding:4px;max-width:220px;">
                                <strong style="font-size:13px;color:${esSos ? '#dc2626' : '#ea580c'};">${inc.tipo}</strong><br>
                                <span style="font-size:12px;color:#1e293b;">${inc.descripcion || ''}</span><br>
                                ${inc.foto_url ? `<img src="${inc.foto_url}" style="width:100%;max-height:100px;object-fit:cover;border-radius:6px;margin:4px 0;" onerror="this.onerror=null;this.style.display='none';">` : ''}
                                <small style="color:#64748b;">${inc.autor_nombre} · ${inc.creado_en}</small>
                            </div>
                        `;
                        markerInc.addListener('click', () => {
                            infoWindow.setContent(incPopup);
                            infoWindow.open(map, markerInc);
                        });

                        markersIncidencias.push(markerInc);
                    });
                }

                // 7. Ajustar cámara si no es polling
                if (!esPolling && hasBounds) {
                    map.fitBounds(bounds, { top: 40, right: 40, bottom: 40, left: 40 });
                }
            }
        });
    }

    let lastIncidenciasHash = '';
    // Renderizar pestaña Novedades & SOS
    function renderNovedadesPanel(d) {
        const incidencias = d.incidencias || [];
        $('#badgeNovedadesCount').text(incidencias.length);

        const currentHash = JSON.stringify(incidencias.map(i => ({ id: i.id, estado: i.estado })));
        if (currentHash === lastIncidenciasHash) {
            return;
        }
        lastIncidenciasHash = currentHash;

        // Banner SOS si hay emergencia activa
        const sosActivo = incidencias.find(i => i.es_critica && !i.resuelta);
        if (sosActivo) {
            $('#sosBannerContainer').html(`
                <div class="sos-emergency-banner">
                    <div class="sos-title-row">
                        <span class="sos-badge-tag"><i class="fa-solid fa-triangle-exclamation"></i> ALERTA SOS ACTIVA</span>
                        <small style="color:#b91c1c;font-weight:700;">${sosActivo.hace_tiempo}</small>
                    </div>
                    <div style="font-size:0.84rem;font-weight:800;color:#991b1b;">
                        ${sosActivo.descripcion || 'Cuadrilla reporta emergencia crítica en ruta.'}
                    </div>
                    <div style="font-size:0.75rem;color:#7f1d1d;">
                        Autor: <strong>${sosActivo.autor_nombre}</strong>
                    </div>
                    <div style="display:flex;gap:0.5rem;margin-top:0.3rem;">
                        ${d.conductor?.telefono ? `<a href="tel:${d.conductor.telefono}" class="btn-focus-gps" style="background:#dc2626;color:#fff;border-color:#b91c1c;"><i class="fa-solid fa-phone"></i> Llamar Conductor</a>` : ''}
                        <button type="button" class="btn-focus-gps btn-cambiar-estado" data-id="${sosActivo.id}" data-estado="atendida" style="background:#ffffff;color:#15803d;border-color:#86efac;">
                            <i class="fa-solid fa-check"></i> Marcar Atendida
                        </button>
                    </div>
                </div>
            `).show();
        } else {
            $('#sosBannerContainer').hide().empty();
        }

        // Listado de incidencias
        if (incidencias.length === 0) {
            $('#novedadesListContainer').html(`
                <div style="text-align:center;padding:2.5rem 1rem;color:#64748b;">
                    <i class="fa-regular fa-circle-check" style="font-size:2.2rem;color:#16a34a;margin-bottom:0.6rem;"></i>
                    <p style="font-size:0.85rem;font-weight:700;color:#334155;margin:0;">Sin novedades reportadas</p>
                    <small>El recorrido se desarrolla de acuerdo con la programación planificada.</small>
                </div>
            `);
            return;
        }

        let html = '';
        incidencias.forEach(inc => {
            const esSos = inc.es_critica;
            const badgeClass = inc.estado === 'atendida' ? 'background:#dcfce7;color:#166534;border:1px solid #86efac;' : (inc.estado === 'descartada' ? 'background:#f1f5f9;color:#64748b;border:1px solid #cbd5e1;' : 'background:#fffbeb;color:#b45309;border:1px solid #fde68a;');
            const badgeLabel = inc.estado === 'atendida' ? 'Atendida' : (inc.estado === 'descartada' ? 'Descartada' : 'En Revisión');

            html += `
                <div class="incidencia-card" id="cardIncidencia_${inc.id}">
                    <div class="incidencia-header">
                        <span class="incidencia-type">
                            ${esSos ? '<span style="color:#dc2626;">🚨</span>' : '<span style="color:#ea580c;">⚠️</span>'}
                            ${inc.tipo}
                        </span>
                        <span style="font-size:0.7rem;font-weight:700;padding:2px 7px;border-radius:6px;${badgeClass}" id="badgeEstado_${inc.id}">
                            ${badgeLabel}
                        </span>
                    </div>
                    <div class="incidencia-meta">
                        <span><i class="fa-solid fa-user"></i> ${inc.autor_nombre}</span>
                        <span><i class="fa-solid fa-clock"></i> ${inc.creado_en} (${inc.hace_tiempo})</span>
                    </div>
                    <div class="incidencia-desc">${inc.descripcion || 'Sin descripción adicional.'}</div>
                    ${inc.foto_url ? `<img src="${inc.foto_url}" class="incidencia-img-thumb" alt="Foto novedad" onerror="this.onerror=null;this.style.display='none';">` : ''}
                    <div class="incidencia-footer">
                        ${inc.lat && inc.lng ? `
                            <button type="button" class="btn-focus-gps btn-centrar-novedad" data-lat="${inc.lat}" data-lng="${inc.lng}">
                                <i class="fa-solid fa-location-crosshairs"></i> Ver en mapa
                            </button>
                        ` : '<span></span>'}
                        <div style="display:flex;align-items:center;gap:0.35rem;">
                            <label style="font-size:0.7rem;color:#64748b;">Estado:</label>
                            <select class="status-select select-cambiar-estado" data-id="${inc.id}">
                                <option value="en_revision" ${inc.estado === 'en_revision' ? 'selected' : ''}>En Revisión</option>
                                <option value="atendida" ${inc.estado === 'atendida' ? 'selected' : ''}>Atendida</option>
                                <option value="descartada" ${inc.estado === 'descartada' ? 'selected' : ''}>Descartada</option>
                            </select>
                        </div>
                    </div>
                </div>
            `;
        });
        $('#novedadesListContainer').html(html);
    }

    let lastTelemetriaCount = -1;
    // Renderizar pestaña Opción B: Puntos GPS y Telemetría
    function renderTelemetriaPanel(d) {
        const puntos = d.trazado_real || [];
        $('#badgePuntosCount').text(puntos.length);

        if (puntos.length === lastTelemetriaCount) {
            return;
        }
        lastTelemetriaCount = puntos.length;

        if (puntos.length === 0) {
            $('#telemetriaListContainer').html(`
                <p style="text-align:center;color:#64748b;font-size:0.8rem;padding:2rem 0;">A la espera de primeras transmisiones GPS del camión.</p>
            `);
            return;
        }

        let html = '';
        // Mostrar los puntos en orden cronológico inverso (los más recientes arriba)
        const reversa = [...puntos].reverse();
        reversa.forEach((p, idx) => {
            const nro = puntos.length - idx;
            html += `
                <div class="telemetria-item btn-centrar-telemetria" data-lat="${p.lat}" data-lng="${p.lng}" data-nro="${nro}" data-vel="${p.velocidad_kmh}">
                    <div class="telemetria-item-left">
                        <div class="telemetria-idx">#${nro}</div>
                        <div>
                            <div class="telemetria-hora">${p.hora || 'Transmisión'}</div>
                            <div class="telemetria-coords">${p.lat.toFixed(5)}, ${p.lng.toFixed(5)}</div>
                        </div>
                    </div>
                    <div class="telemetria-vel">${p.velocidad_kmh.toFixed(1)} km/h</div>
                </div>
            `;
        });
        $('#telemetriaListContainer').html(html);
    }

    // Centrar en un punto GPS al hacer clic
    $(document).on('click', '.btn-centrar-telemetria', function () {
        const lat = parseFloat($(this).data('lat'));
        const lng = parseFloat($(this).data('lng'));
        const nro = $(this).data('nro');
        const vel = $(this).data('vel');

        if (map && !isNaN(lat) && !isNaN(lng)) {
            map.panTo({ lat, lng });
            map.setZoom(17);
            if (infoWindow) {
                infoWindow.setPosition({ lat, lng });
                infoWindow.setContent(`
                    <div style="font-family:sans-serif;padding:3px;font-size:12px;">
                        <strong>Punto GPS #${nro}</strong><br>
                        Velocidad: <b>${vel} km/h</b><br>
                        Coords: ${lat.toFixed(5)}, ${lng.toFixed(5)}
                    </div>
                `);
                infoWindow.open(map);
            }
        }
    });

    // Centrar en novedad en el mapa
    $(document).on('click', '.btn-centrar-novedad', function () {
        const lat = parseFloat($(this).data('lat'));
        const lng = parseFloat($(this).data('lng'));
        if (map && !isNaN(lat) && !isNaN(lng)) {
            map.panTo({ lat, lng });
            map.setZoom(17);
        }
    });

    // Cambiar estado de la novedad vía AJAX desde el panel
    $(document).on('change', '.select-cambiar-estado', function () {
        const incId = $(this).data('id');
        const nuevoEstado = $(this).val();
        cambiarEstadoIncidencia(incId, nuevoEstado);
    });

    $(document).on('click', '.btn-cambiar-estado', function () {
        const incId = $(this).data('id');
        const nuevoEstado = $(this).data('estado');
        cambiarEstadoIncidencia(incId, nuevoEstado);
    });

    function cambiarEstadoIncidencia(incId, nuevoEstado) {
        $.ajax({
            url: `/programacion/dias/${detalleId}/incidencias/${incId}/estado`,
            method: 'PATCH',
            data: {
                _token: csrfToken,
                estado: nuevoEstado
            },
            success: function (res) {
                Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                }).fire({
                    icon: 'success',
                    title: res.message || 'Estado actualizado'
                });
                cargarDatos(true);
            },
            error: function () {
                Swal.fire('Error', 'No se pudo actualizar el estado de la incidencia.', 'error');
            }
        });
    }

    // Lightbox para fotos
    $(document).on('click', '.incidencia-img-thumb', function () {
        const src = $(this).attr('src');
        $('#lightboxImg').attr('src', src);
        $('#lightboxModal').addClass('active');
    });

    $('#btnLightboxClose, #lightboxModal').on('click', function (e) {
        if (e.target === this || e.target.id === 'btnLightboxClose') {
            $('#lightboxModal').removeClass('active');
        }
    });

    // Navegación de pestañas del panel lateral
    $('.sidebar-tab-btn').on('click', function () {
        const targetId = $(this).data('tab');
        $('.sidebar-tab-btn').removeClass('active');
        $('.sidebar-tab-content').removeClass('active');
        $(this).addClass('active');
        $(`#${targetId}`).addClass('active');
    });

    // Botones de acción del mapa
    $('#btnCentrarCamion').on('click', function () {
        if (markerCamion && map) {
            map.panTo(markerCamion.getPosition());
            map.setZoom(16);
            if (infoWindow) {
                infoWindow.open(map, markerCamion);
            }
        }
    });

    $('#btnRefrescar').on('click', function () {
        cargarDatos(false);
    });

    // Inicializar mapa y datos
    initMap().catch(err => {
        console.error("Error al cargar Google Maps:", err);
    }).finally(() => {
        cargarDatos(false);
    });

    // Polling automático cada 4 segundos
    pollingTimer = setInterval(() => {
        cargarDatos(true);
    }, 4000);
});
</script>
@endpush
