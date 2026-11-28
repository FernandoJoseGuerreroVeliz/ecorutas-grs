<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Días Programados - EcoRutas</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Segoe+UI:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @page {
            size: landscape A4;
            margin: 10mm 12mm 12mm 12mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8fafc;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.4;
            padding: 1.5rem;
        }

        /* Barra de herramientas en pantalla */
        .toolbar {
            max-width: 1200px;
            margin: 0 auto 1.5rem auto;
            background: #ffffff;
            padding: 0.85rem 1.25rem;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            display: flex;
            justify-content: space-between;
            align-items: center;
            border: 1px solid #e2e8f0;
        }

        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.55rem 1.2rem;
            font-size: 12px;
            font-weight: 700;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-print {
            background: #166534;
            color: #ffffff;
        }

        .btn-print:hover {
            background: #14532d;
        }

        .btn-close {
            background: #e2e8f0;
            color: #334155;
        }

        .btn-close:hover {
            background: #cbd5e1;
        }

        /* Contenedor del Reporte */
        .report-sheet {
            max-width: 1200px;
            margin: 0 auto;
            background: #ffffff;
            padding: 2rem 2.2rem;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
        }

        /* Cabecera Oficial */
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            padding-bottom: 1.2rem;
            border-bottom: 2px solid #2d5a27;
            margin-bottom: 1.2rem;
        }

        .header-brand {
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }

        .header-icon {
            width: 48px;
            height: 48px;
            background: #2d5a27;
            color: #ffffff;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .header-title h1 {
            font-size: 16px;
            font-weight: 800;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header-title h2 {
            font-size: 13px;
            font-weight: 600;
            color: #2d5a27;
            margin-top: 2px;
        }

        .header-meta {
            text-align: right;
            font-size: 10.5px;
            color: #64748b;
        }

        .header-meta strong {
            color: #334155;
        }

        /* Resumen de Filtros */
        .filters-summary {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.65rem 1rem;
            display: flex;
            flex-wrap: wrap;
            gap: 1.2rem;
            margin-bottom: 1.2rem;
            font-size: 10.5px;
        }

        .filter-item {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            background: #ffffff;
            padding: 3px 8px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }

        .filter-item span {
            color: #0f172a;
            font-weight: 600;
        }

        /* Tabla de Días */
        table.report-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-bottom: 1.5rem;
        }

        table.report-table th {
            background: #2d5a27;
            color: #ffffff;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            text-align: left;
            border: 1px solid #23471e;
        }

        table.report-table td {
            padding: 6px 6px;
            border: 1px solid #cbd5e1;
            vertical-align: middle;
        }

        table.report-table tbody tr:nth-child(even) {
            background: #f8faf6;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 12px;
            font-weight: 700;
            font-size: 9.5px;
            text-transform: capitalize;
            text-align: center;
        }

        .badge-programado { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
        .badge-en-curso   { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        .badge-finalizado { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .badge-cancelado  { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .placa-pill {
            display: inline-block;
            font-family: monospace;
            font-weight: 700;
            background: #f1f5f9;
            padding: 2px 5px;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            color: #0f172a;
        }

        /* Firmas de Autorización */
        .report-signatures {
            display: flex;
            justify-content: space-around;
            margin-top: 3.5rem;
            page-break-inside: avoid;
        }

        .signature-box {
            text-align: center;
            width: 240px;
            border-top: 1px dashed #64748b;
            padding-top: 0.45rem;
            font-size: 10px;
            color: #475569;
        }

        .signature-box strong {
            display: block;
            color: #1e293b;
            font-size: 11px;
            margin-top: 2px;
        }

        /* Estilos al Imprimir */
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }

            .toolbar {
                display: none !important;
            }

            .report-sheet {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }

            table.report-table th {
                background: #2d5a27 !important;
                color: #ffffff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .badge, .placa-pill {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            table.report-table tbody tr:nth-child(even) {
                background: #f8faf6 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>

    <!-- Barra de acciones en navegador -->
    <div class="toolbar">
        <div>
            <strong style="font-size: 13px; color: #2d5a27;">Vista Previa de Impresión / Guardar como PDF</strong>
            <span style="color: #64748b; font-size: 11.5px; margin-left: 8px;">(Solo tabla de Días Programados en formato horizontal)</span>
        </div>
        <div style="display: flex; gap: 0.6rem;">
            <button type="button" class="btn-action btn-print" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Imprimir / Guardar como PDF
            </button>
            <button type="button" class="btn-action btn-close" onclick="window.close()">
                <i class="fa-solid fa-xmark"></i> Cerrar
            </button>
        </div>
    </div>

    <!-- Hoja de Reporte -->
    <div class="report-sheet">
        <!-- Encabezado -->
        <div class="report-header">
            <div class="header-brand">
                <div class="header-icon">
                    <i class="fa-solid fa-truck-moving"></i>
                </div>
                <div class="header-title">
                    <h1>MUNICIPALIDAD DISTRITAL · GESTIÓN DE RESIDUOS SÓLIDOS</h1>
                    <h2>Reporte Oficial de Días Programados de Recolección</h2>
                </div>
            </div>
            <div class="header-meta">
                <div>Fecha de emisión: <strong>{{ now()->format('d/m/Y H:i:s') }}</strong></div>
                <div>Total de registros: <strong>{{ $dias->count() }}</strong></div>
                <div>Sistema: <strong>EcoRutas Operaciones</strong></div>
            </div>
        </div>

        <!-- Resumen de Filtros -->
        @if(!empty($filtrosAplicados))
            <div class="filters-summary">
                <div style="font-weight: 700; color: #475569; display: flex; align-items: center; gap: 4px;">
                    <i class="fa-solid fa-filter" style="font-size: 10px;"></i> Filtros aplicados:
                </div>
                @foreach($filtrosAplicados as $fa)
                    <div class="filter-item">
                        <span>{{ $fa }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        <!-- Tabla de Datos -->
        <table class="report-table">
            <thead>
                <tr>
                    <th style="width: 25px; text-align: center;">#</th>
                    <th style="width: 75px; text-align: center;">Fecha</th>
                    <th style="width: 65px; text-align: center;">Día</th>
                    <th style="width: 75px; text-align: center;">Estado</th>
                    <th style="width: 100px;">Turno / Horario</th>
                    <th style="width: 110px;">Sector / Zona</th>
                    <th style="width: 90px; text-align: center;">Vehículo</th>
                    <th style="width: 140px;">Conductor</th>
                    <th>Ayudantes de Cuadrilla</th>
                    <th style="width: 80px; text-align: center;">Código</th>
                    <th style="width: 130px;">Observaciones / Cambios</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dias as $index => $d)
                    @php
                        $diaNombre = $diasSemana[$d->fecha->dayOfWeekIso] ?? '';
                        $horario = $mapaTurnos[$d->turno] ?? '—';
                        $ayudantes = $d->ayudantes->map(fn($a) => $a->nombre_completo)->filter()->implode(', ') ?: '—';
                        
                        $cambiosText = '';
                        if ($d->cambios && $d->cambios->isNotEmpty()) {
                            $primer = $d->cambios->first();
                            $motivo = is_string($primer->motivo) ? $primer->motivo : ($primer->motivo->nombre ?? ($primer->motivo_nombre ?? ''));
                            $cambiosText = 'Reprogramado' . ($motivo ? ": {$motivo}" : '') . ($primer->observacion ? " ({$primer->observacion})" : '');
                        } elseif ($d->observaciones) {
                            $cambiosText = $d->observaciones;
                        }

                        $estadoClass = match($d->estado) {
                            'Programado' => 'badge-programado',
                            'En Curso'   => 'badge-en-curso',
                            'Finalizado' => 'badge-finalizado',
                            default      => 'badge-cancelado',
                        };
                    @endphp
                    <tr>
                        <td style="text-align: center; color: #64748b;">{{ $index + 1 }}</td>
                        <td style="text-align: center; font-weight: 600;">{{ $d->fecha ? $d->fecha->format('d/m/Y') : '—' }}</td>
                        <td style="text-align: center;">{{ $diaNombre }}</td>
                        <td style="text-align: center;">
                            <span class="badge {{ $estadoClass }}">{{ $d->estado }}</span>
                        </td>
                        <td>
                            <strong>{{ $d->turno }}</strong><br>
                            <span style="font-size: 9px; color: #64748b;">{{ $horario }}</span>
                        </td>
                        <td style="font-weight: 600;">{{ $d->zona->nombre ?? '—' }}</td>
                        <td style="text-align: center;">
                            <span class="placa-pill">{{ $d->vehiculo->placa ?? '—' }}</span>
                            @if($d->vehiculo?->modelo)
                                <div style="font-size: 8.5px; color: #64748b;">{{ $d->vehiculo->modelo }}</div>
                            @endif
                        </td>
                        <td>
                            <strong style="color: #0f172a;">{{ $d->conductor ? $d->conductor->nombre_completo : 'Sin asignar' }}</strong>
                            @if($d->conductor?->dni)
                                <div style="font-size: 8.5px; color: #64748b;">DNI: {{ $d->conductor->dni }}</div>
                            @endif
                        </td>
                        <td style="font-size: 9.5px; color: #334155;">{{ $ayudantes }}</td>
                        <td style="text-align: center; font-weight: 600; font-family: monospace;">{{ $d->programacion->codigo ?? '—' }}</td>
                        <td style="font-size: 9px; color: #475569;">{{ $cambiosText ?: '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" style="text-align: center; padding: 2rem; color: #64748b;">
                            No se encontraron días programados que coincidan con los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Firmas de Autorización -->
        <div class="report-signatures">
            <div class="signature-box">
                Supervisor de Operaciones y Despacho
                <strong>Área de Limpieza Pública</strong>
            </div>
            <div class="signature-box">
                Coordinador General del Servicio
                <strong>Gerencia de Gestión Ambiental</strong>
            </div>
        </div>
    </div>

    <script>
        // Auto-abrir diálogo de impresión al cargar la ventana
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 600);
        });
    </script>
</body>
</html>
