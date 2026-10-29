<?php

namespace App\Http\Controllers\Cambios;

use App\Http\Controllers\Controller;
use App\Models\ProgramacionDetalleCambio;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

class CambioHistorialController extends Controller
{
    public function index(): View
    {
        return view('cambios.index');
    }

    public function datatable(): JsonResponse
    {
        $query = ProgramacionDetalleCambio::with([
            'detalle.zona',
            'user',
        ])->select('programacion_detalle_cambios.*');

        return DataTables::of($query)
            ->addColumn('fecha_programada', function (ProgramacionDetalleCambio $cambio) {
                return $cambio->detalle && $cambio->detalle->fecha
                    ? $cambio->detalle->fecha->format('d/m/Y')
                    : '—';
            })
            ->addColumn('zona_nombre', function (ProgramacionDetalleCambio $cambio) {
                return $cambio->detalle && $cambio->detalle->zona
                    ? e($cambio->detalle->zona->nombre)
                    : '—';
            })
            ->addColumn('usuario_nombre', function (ProgramacionDetalleCambio $cambio) {
                return $cambio->user ? e($cambio->user->name) : 'Sistema';
            })
            ->addColumn('fecha_registro', function (ProgramacionDetalleCambio $cambio) {
                return $cambio->created_at ? $cambio->created_at->format('d/m/Y H:i') : '—';
            })
            ->rawColumns(['tipo'])
            ->make(true);
    }
}
