@extends('layouts.app')

@section('title', 'Reportes de Trabajadores - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO INCIDENCIAS EN CAMPO</span>
            </div>
            <h1 class="banner-title">Reportes de Trabajadores</h1>
            <p class="banner-subtitle">Registro en tiempo real de incidencias, obstáculos en ruta y averías mecánicas</p>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success" style="background: #DCFCE7; color: #166534; padding: 12px 16px; border-radius: 8px; margin-bottom: 1rem; border: 1px solid #86EFAC;">
            {{ session('success') }}
        </div>
    @endif

    <div class="app-card">
        <div class="card-header-styled space-between" style="flex-wrap: wrap; gap: 12px;">
            <div class="header-info-group">
                <div class="card-icon-amber">⚠️</div>
                <div>
                    <h2 class="card-title-text">Incidencias Reportadas en Ruta</h2>
                    <p class="card-subtitle-text">Eventos registrados desde la app móvil por conductores y cuadrillas</p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 8px;">
                <span class="attendance-count-badge">{{ $reportes->total() }} Registros</span>
            </div>
        </div>

        <div class="attendance-list">
            @forelse ($reportes as $reporte)
                @php
                    $vehiculoPlaca = $reporte->programacionDetalle?->vehiculo?->placa ?? null;
                    $rutaCodigo = $reporte->ruta?->codigo ?? null;
                    $autor = $reporte->autor_nombre ?? ($reporte->personal ? ($reporte->personal->nombres . ' ' . $reporte->personal->apellidos) : 'Personal en Ruta');
                    $estadoColor = match($reporte->estado) {
                        'atendida' => 'background: #DCFCE7; color: #166534; border: 1px solid #86EFAC;',
                        'descartada' => 'background: #F3F4F6; color: #6B7280; border: 1px solid #E5E7EB;',
                        default => 'background: #FEF3C7; color: #92400E; border: 1px solid #FCD34D;',
                    };
                @endphp
                <div class="attendance-item" style="align-items: flex-start; padding: 16px; border-bottom: 1px solid var(--border-color, #E5E7EB);">
                    <div class="attendance-user-info" style="flex: 1;">
                        <div class="user-circle-avatar" style="border-radius: 8px; background: #FEF3C7; font-size: 1.25rem;">
                            @if(str_contains(strtolower($reporte->tipo), 'bloquead') || str_contains(strtolower($reporte->tipo), 'obra'))
                                🚧
                            @elseif(str_contains(strtolower($reporte->tipo), 'avería') || str_contains(strtolower($reporte->tipo), 'mecánic'))
                                🚛
                            @elseif(str_contains(strtolower($reporte->tipo), 'contenedor'))
                                🗑️
                            @else
                                ⚠️
                            @endif
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <strong style="font-size: 1rem; color: var(--text-titles, #1E293B);">{{ $reporte->tipo }}</strong>
                                @if($vehiculoPlaca)
                                    <span style="font-size: 0.8rem; background: #F1F5F9; padding: 2px 8px; border-radius: 4px; color: #475569; font-weight: 600;">
                                        Vehículo: {{ $vehiculoPlaca }}
                                    </span>
                                @endif
                                @if($rutaCodigo)
                                    <span style="font-size: 0.8rem; background: #E0E7FF; padding: 2px 8px; border-radius: 4px; color: #3730A3; font-weight: 600;">
                                        Ruta: {{ $rutaCodigo }}
                                    </span>
                                @endif
                            </div>

                            <p style="margin: 6px 0 8px; font-size: 0.92rem; color: var(--text-body, #334155); line-height: 1.45;">
                                {{ $reporte->descripcion }}
                            </p>

                            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; font-size: 0.82rem; color: var(--text-subtitles, #64748B);">
                                <span>👤 <strong>{{ $autor }}</strong></span>
                                <span>🕒 {{ $reporte->created_at ? $reporte->created_at->format('d/m/Y - h:i A') : '—' }}</span>
                                @if($reporte->lat && $reporte->lng)
                                    <a href="https://www.google.com/maps?q={{ $reporte->lat }},{{ $reporte->lng }}" target="_blank" rel="noopener" style="color: #0284C7; text-decoration: none; font-weight: 600;">
                                        📍 GPS: {{ number_format($reporte->lat, 4) }}, {{ number_format($reporte->lng, 4) }} ↗
                                    </a>
                                @endif
                            </div>

                            @if($reporte->foto_url)
                                <div style="margin-top: 10px;">
                                    <a href="{{ $reporte->foto_url }}" target="_blank" rel="noopener">
                                        <img src="{{ $reporte->foto_url }}" alt="Foto de incidencia" onerror="this.onerror=null;this.closest('div').style.display='none';" style="height: 90px; width: auto; border-radius: 8px; border: 1px solid #CBD5E1; object-fit: cover;" />
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px; min-width: 130px;">
                        <span style="font-size: 0.78rem; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; {{ $estadoColor }}">
                            {{ str_replace('_', ' ', $reporte->estado) }}
                        </span>

                        <form action="{{ route('reportes.trabajadores.estado', $reporte->id) }}" method="POST" style="margin: 0;">
                            @csrf
                            @method('PATCH')
                            <select name="estado" onchange="this.form.submit()" style="font-size: 0.8rem; padding: 3px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: white; cursor: pointer;">
                                <option value="en_revision" {{ $reporte->estado === 'en_revision' ? 'selected' : '' }}>En Revisión</option>
                                <option value="atendida" {{ $reporte->estado === 'atendida' ? 'selected' : '' }}>Atendida</option>
                                <option value="descartada" {{ $reporte->estado === 'descartada' ? 'selected' : '' }}>Descartar</option>
                            </select>
                        </form>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 48px 16px; color: var(--text-subtitles, #64748B);">
                    <div style="font-size: 2.5rem; margin-bottom: 8px;">📋</div>
                    <h3 style="font-size: 1.1rem; color: var(--text-titles, #1E293B); margin-bottom: 4px;">No hay incidencias reportadas aún</h3>
                    <p style="font-size: 0.9rem;">Las incidencias u observaciones registradas por los trabajadores desde la app móvil aparecerán aquí en tiempo real.</p>
                </div>
            @endforelse
        </div>

        @if($reportes->hasPages())
            <div style="padding: 16px; border-top: 1px solid #E5E7EB;">
                {{ $reportes->links() }}
            </div>
        @endif
    </div>
@endsection
