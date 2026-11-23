<?php

use App\Http\Controllers\Reportes\ReporteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: COMENTARIOS Y REPORTES (Menú Lateral: "Comentarios y Reportes")
|--------------------------------------------------------------------------
| Rutas para gestión de reclamos ciudadanos e incidencias de trabajadores.
|
| Controlador: App\Http\Controllers\Reportes\ReporteController
| Vistas: resources/views/reportes/
*/

Route::prefix('reportes')->name('reportes.')->group(function () {
    // Comentarios y Solicitudes de Ciudadanos
    Route::get('/ciudadanos', [ReporteController::class, 'ciudadanos'])->name('ciudadanos');
    Route::patch('/ciudadanos/{publicacion}/estado', [ReporteController::class, 'actualizarEstadoComentario'])->name('ciudadanos.estado');

    // Reportes de Incidencias de Trabajadores en Ruta
    Route::get('/trabajadores', [ReporteController::class, 'trabajadores'])->name('trabajadores');
    Route::patch('/trabajadores/{incidencia}/estado', [ReporteController::class, 'actualizarEstadoIncidencia'])->name('trabajadores.estado');
});
