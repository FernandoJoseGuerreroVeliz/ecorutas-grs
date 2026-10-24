<?php

use App\Http\Controllers\Programacion\FeriadoController;
use App\Http\Controllers\Programacion\GrupoPersonalController;
use App\Http\Controllers\Programacion\ProgramacionController;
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
    Route::post('/validar', [ProgramacionController::class, 'validar'])->name('validar');
    Route::post('/masiva/validar', [ProgramacionController::class, 'validarMasiva'])->name('masiva.validar');
    Route::post('/masiva', [ProgramacionController::class, 'storeMasiva'])->name('masiva.store');
    Route::post('/', [ProgramacionController::class, 'store'])->name('store');

    // Turnos Operativos (Mañana, Tarde, Noche)
    Route::get('/turnos', [ProgramacionController::class, 'turnos'])->name('turnos');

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
    Route::put('/{programacion}', [ProgramacionController::class, 'update'])->name('update');
    Route::patch('/{programacion}/finalizar', [ProgramacionController::class, 'finalizar'])->name('finalizar');
    Route::get('/{programacion}/historial', [ProgramacionController::class, 'historial'])->name('historial');
    Route::delete('/{programacion}', [ProgramacionController::class, 'destroy'])->name('destroy');
});
