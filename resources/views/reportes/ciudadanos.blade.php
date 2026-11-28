@extends('layouts.app')

@section('title', 'Comentarios y Reportes Ciudadanos - EcoRutas')

@section('content')
    <div class="dashboard-banner">
        <div class="banner-content">
            <div class="banner-status-pill">
                <span class="status-dot"></span>
                <span>MÓDULO ATENCIÓN CIUDADANA</span>
            </div>
            <h1 class="banner-title">Comentarios de Ciudadanos</h1>
            <p class="banner-subtitle">Recepción en vivo de solicitudes vecinales, puntos críticos de residuos y avisos comunitarios</p>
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
                <div class="card-icon-amber">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>
                <div>
                    <h2 class="card-title-text">Bandeja de Mensajes Ciudadanos</h2>
                    <p class="card-subtitle-text">Publicaciones y denuncias vecinales emitidas desde la aplicación móvil</p>
                </div>
            </div>
            <span class="attendance-count-badge">{{ $comentarios->total() }} Solicitudes</span>
        </div>

        <div class="attendance-list">
            @forelse ($comentarios as $comentario)
                @php
                    $tagColor = match($comentario->tipo) {
                        'Punto Crítico' => 'background: #FEE2E2; color: #B91C1C; border: 1px solid #FCA5A5;',
                        'Aviso Vecinal' => 'background: #FEF3C7; color: #92400E; border: 1px solid #FCD34D;',
                        'Felicitación' => 'background: #DCFCE7; color: #166534; border: 1px solid #86EFAC;',
                        default => 'background: #E0E7FF; color: #3730A3; border: 1px solid #C7D2FE;',
                    };
                    $estadoColor = match($comentario->estado) {
                        'atendido' => 'background: #DCFCE7; color: #166534; border: 1px solid #86EFAC;',
                        'archivado' => 'background: #F3F4F6; color: #6B7280; border: 1px solid #E5E7EB;',
                        default => 'background: #FEF3C7; color: #92400E; border: 1px solid #FCD34D;',
                    };
                @endphp
                <div class="attendance-item" style="align-items: flex-start; padding: 16px; border-bottom: 1px solid var(--border-color, #E5E7EB);">
                    <div class="attendance-user-info" style="flex: 1;">
                        <div class="user-circle-avatar" style="border-radius: 8px; background: #DCFCE7; color: #166534; font-weight: bold; font-size: 1.1rem;">
                            {{ strtoupper(substr($comentario->autor_nombre ?? 'V', 0, 1)) }}
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                <strong style="font-size: 1rem; color: var(--text-titles, #1E293B);">{{ $comentario->autor_nombre }}</strong>
                                <span style="font-size: 0.78rem; font-weight: 700; padding: 2px 8px; border-radius: 6px; {{ $tagColor }}">
                                    {{ $comentario->tipo }}
                                </span>
                                @if($comentario->zona)
                                    <span style="font-size: 0.8rem; background: #F1F5F9; padding: 2px 8px; border-radius: 4px; color: #475569; font-weight: 600;">
                                        Sector: {{ $comentario->zona->nombre }}
                                    </span>
                                @endif
                            </div>

                            <p style="margin: 6px 0 8px; font-size: 0.92rem; color: var(--text-body, #334155); line-height: 1.45;">
                                {{ $comentario->contenido }}
                            </p>

                            <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; font-size: 0.82rem; color: var(--text-subtitles, #64748B);">
                                <span>🕒 {{ $comentario->created_at ? $comentario->created_at->format('d/m/Y - h:i A') : '—' }}</span>
                                <span>👍 <strong>{{ $comentario->likes_count }}</strong> apoyos de vecinos</span>
                            </div>

                            @if($comentario->foto_url)
                                <div style="margin-top: 10px;">
                                    <a href="{{ $comentario->foto_url }}" target="_blank" rel="noopener">
                                        <img src="{{ $comentario->foto_url }}" alt="Foto vecinal adjunta" onerror="this.onerror=null;this.closest('div').style.display='none';" style="height: 90px; width: auto; border-radius: 8px; border: 1px solid #CBD5E1; object-fit: cover;" />
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 8px; min-width: 130px;">
                        <span style="font-size: 0.78rem; font-weight: 700; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; {{ $estadoColor }}">
                            {{ $comentario->estado }}
                        </span>

                        <form action="{{ route('reportes.ciudadanos.estado', $comentario->id) }}" method="POST" style="margin: 0;">
                            @csrf
                            @method('PATCH')
                            <select name="estado" onchange="this.form.submit()" style="font-size: 0.8rem; padding: 3px 6px; border-radius: 6px; border: 1px solid #CBD5E1; background: white; cursor: pointer;">
                                <option value="activo" {{ $comentario->estado === 'activo' ? 'selected' : '' }}>Activo</option>
                                <option value="atendido" {{ $comentario->estado === 'atendido' ? 'selected' : '' }}>Atendido</option>
                                <option value="archivado" {{ $comentario->estado === 'archivado' ? 'selected' : '' }}>Archivar</option>
                            </select>
                        </form>
                    </div>
                </div>
            @empty
                <div style="text-align: center; padding: 48px 16px; color: var(--text-subtitles, #64748B);">
                    <div style="font-size: 2.5rem; margin-bottom: 8px;">💬</div>
                    <h3 style="font-size: 1.1rem; color: var(--text-titles, #1E293B); margin-bottom: 4px;">No hay mensajes comunitarios pendientes</h3>
                    <p style="font-size: 0.9rem;">Las publicaciones y reportes que los vecinos envíen desde la app aparecerán aquí para su gestión.</p>
                </div>
            @endforelse
        </div>

        @if($comentarios->hasPages())
            <div style="padding: 16px; border-top: 1px solid #E5E7EB;">
                {{ $comentarios->links() }}
            </div>
        @endif
    </div>
@endsection
