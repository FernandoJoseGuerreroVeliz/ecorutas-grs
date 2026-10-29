@extends('layouts.app')

@section('title', 'Historial de Cambios - EcoRutas')

@section('content')
    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
        <h1 style="font-size: 1.5rem; font-weight: 700; color: var(--text-primary, #0f172a); margin: 0;">
            Historial de Cambios de Programación
        </h1>
    </div>

    <div class="app-card" style="padding: 1.25rem;">
        <div class="table-responsive">
            <table id="cambiosTable" class="display responsive nowrap" style="width: 100%;">
                <thead>
                    <tr>
                        <th>FECHA PROGRAMADA</th>
                        <th>ZONA</th>
                        <th>TIPO</th>
                        <th>VALOR ANTERIOR</th>
                        <th>VALOR NUEVO</th>
                        <th>MOTIVO</th>
                        <th>USUARIO</th>
                        <th>REGISTRADO EL</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            $('#cambiosTable').DataTable({
                processing: true,
                serverSide: true,
                ajax: "{{ route('cambios.data') }}",
                order: [[7, 'desc']],
                columns: [
                    { data: 'fecha_programada', name: 'detalle.fecha', className: 'text-center' },
                    { data: 'zona_nombre', name: 'detalle.zona.nombre' },
                    { data: 'tipo', name: 'tipo', className: 'text-center' },
                    { data: 'valor_anterior', name: 'valor_anterior' },
                    { data: 'valor_nuevo', name: 'valor_nuevo' },
                    { data: 'motivo', name: 'motivo' },
                    { data: 'usuario_nombre', name: 'user.name' },
                    { data: 'fecha_registro', name: 'created_at', className: 'text-center' }
                ],
                language: {
                    url: "https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json"
                }
            });
        });
    </script>
@endpush
