<?php

use App\Http\Controllers\Programacion\FeriadoController;
use App\Http\Controllers\Programacion\GrupoPersonalController;
use App\Http\Controllers\Programacion\ProgramacionController;
use App\Http\Controllers\Programacion\TurnoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: PROGRAMACIÓN (Menú Lateral: "Programación")
|--------------------------------------------------------------------------
| Rutas para asignación de turnos, cuadrillas operativas y despacho de recorridos.
|
| Controlador: App\Http\Controllers\Programacion\ProgramacionController
| Vistas: resources/views/programacion/
*/

Route::prefix('programacion')->name('programacion.')->group(function () {
    // Listado y Registro de Programaciones
    Route::get('/', [ProgramacionController::class, 'index'])->name('index');
    Route::get('/data', [ProgramacionController::class, 'datatable'])->name('data');
    Route::get('/feriados-rango', [ProgramacionController::class, 'feriadosEnRango'])->name('feriados-rango');
    Route::post('/validar', [ProgramacionController::class, 'validar'])->name('validar');
    Route::get('/masiva/validar', fn () => redirect()->route('programacion.index'));
    Route::post('/masiva/validar', [ProgramacionController::class, 'validarMasiva'])->name('masiva.validar');
    Route::get('/masiva', fn () => redirect()->route('programacion.index'));
    Route::post('/masiva', [ProgramacionController::class, 'storeMasiva'])->name('masiva.store');
    Route::post('/', [ProgramacionController::class, 'store'])->name('store');

    // Días programados (detalle, reprogramación y auditoría)
    Route::get('/dias/data', [ProgramacionController::class, 'datatableDias'])->name('dias.data');
    Route::get('/dias/export-excel', [ProgramacionController::class, 'exportExcelDias'])->name('dias.export-excel');
    Route::get('/dias/imprimir', [ProgramacionController::class, 'imprimirDias'])->name('dias.imprimir');
    Route::post('/dias/masiva/validar-cambio', [ProgramacionController::class, 'validarCambioMasivoDias'])->name('dias.masiva.validar-cambio');
    Route::post('/dias/masiva/guardar-cambios', [ProgramacionController::class, 'guardarCambiosMasivoDias'])->name('dias.masiva.guardar-cambios');
    Route::get('/dias/{detalle}', [ProgramacionController::class, 'getDetalle'])->name('dias.detalle');
    Route::post('/dias/{detalle}/validar-cambio', [ProgramacionController::class, 'validarCambioDia'])->name('dias.validar-cambio');
    Route::post('/dias/{detalle}/guardar-cambios', [ProgramacionController::class, 'guardarCambiosDia'])->name('dias.guardar-cambios');
    Route::patch('/dias/{detalle}/estado', [ProgramacionController::class, 'cambiarEstadoDia'])->name('dias.estado');
    Route::get('/dias/{detalle}/recorrido', [ProgramacionController::class, 'recorridoDia'])->name('dias.recorrido');
    Route::get('/dias/{detalle}/monitoreo', [ProgramacionController::class, 'monitoreoDia'])->name('dias.monitoreo');
    Route::patch('/dias/{detalle}/incidencias/{incidencia}/estado', [ProgramacionController::class, 'actualizarEstadoIncidencia'])->name('dias.incidencias.estado');

    // Turnos Operativos (CRUD completo)
    Route::get('/turnos', [TurnoController::class, 'index'])->name('turnos');
    Route::get('/turnos/data', [TurnoController::class, 'datatable'])->name('turnos.data');
    Route::post('/turnos', [TurnoController::class, 'store'])->name('turnos.store');
    Route::get('/turnos/{turno}', [TurnoController::class, 'show'])->name('turnos.show');
    Route::put('/turnos/{turno}', [TurnoController::class, 'update'])->name('turnos.update');
    Route::patch('/turnos/{turno}/toggle', [TurnoController::class, 'toggleEstado'])->name('turnos.toggle');
    Route::delete('/turnos/{turno}', [TurnoController::class, 'destroy'])->name('turnos.destroy');

    // Despacho / Iniciar Recorrido del Día
    Route::get('/iniciar-recorrido', [ProgramacionController::class, 'iniciarRecorrido'])->name('iniciar');

    // Feriados (afectan la programación de rutas)
    Route::get('/feriados', [FeriadoController::class, 'index'])->name('feriados.index');
    Route::get('/feriados/data', [FeriadoController::class, 'datatable'])->name('feriados.data');
    Route::post('/feriados', [FeriadoController::class, 'store'])->name('feriados.store');
    Route::post('/feriados/cargar', [FeriadoController::class, 'cargar'])->name('feriados.cargar');
    Route::put('/feriados/{feriado}', [FeriadoController::class, 'update'])->name('feriados.update');
    Route::patch('/feriados/{feriado}/toggle', [FeriadoController::class, 'toggleEstado'])->name('feriados.toggle');
    Route::delete('/feriados/{feriado}', [FeriadoController::class, 'destroy'])->name('feriados.destroy');

    // Grupos de personal (plantillas de programación)
    Route::get('/grupos-personal', [GrupoPersonalController::class, 'index'])->name('grupos.index');
    Route::get('/grupos-personal/data', [GrupoPersonalController::class, 'datatable'])->name('grupos.data');
    Route::post('/grupos-personal', [GrupoPersonalController::class, 'store'])->name('grupos.store');
    Route::put('/grupos-personal/{grupo}', [GrupoPersonalController::class, 'update'])->name('grupos.update');
    Route::delete('/grupos-personal/{grupo}', [GrupoPersonalController::class, 'destroy'])->name('grupos.destroy');

    // Acciones sobre una programación existente
    Route::get('/{programacion}/detalle', [ProgramacionController::class, 'getDetalleLote'])->name('detalle');
    Route::put('/{programacion}', [ProgramacionController::class, 'update'])->name('update');
    Route::patch('/{programacion}/finalizar', [ProgramacionController::class, 'finalizar'])->name('finalizar');
    Route::get('/{programacion}/historial', [ProgramacionController::class, 'historial'])->name('historial');
    Route::delete('/{programacion}', [ProgramacionController::class, 'destroy'])->name('destroy');
});
