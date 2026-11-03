<?php

use App\Http\Controllers\Personal\AsistenciaController;
use App\Http\Controllers\Personal\ContratoController;
use App\Http\Controllers\Personal\PersonalController;
use App\Http\Controllers\Personal\TipoPersonalController;
use App\Http\Controllers\Personal\VacacionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: PERSONAL (Menú Lateral: "Personal")
|--------------------------------------------------------------------------
| Rutas para gestión de tipos de personal, personal, contratos y asistencias.
*/

Route::prefix('personal')->name('personal.')->group(function () {
    // 1. Tipos de Personal
    Route::get('/tipos', [TipoPersonalController::class, 'index'])->name('tipos.index');
    Route::get('/tipos/data', [TipoPersonalController::class, 'datatable'])->name('tipos.data');
    Route::post('/tipos', [TipoPersonalController::class, 'store'])->name('tipos.store');
    Route::put('/tipos/{tipo}', [TipoPersonalController::class, 'update'])->name('tipos.update');
    Route::delete('/tipos/{tipo}', [TipoPersonalController::class, 'destroy'])->name('tipos.destroy');

    // 2. Personal (Directorio)
    Route::get('/', [PersonalController::class, 'index'])->name('index');
    Route::get('/data', [PersonalController::class, 'datatable'])->name('data');
    Route::post('/', [PersonalController::class, 'store'])->name('store');
    Route::get('/{personal}', [PersonalController::class, 'show'])->name('show');
    Route::put('/{personal}', [PersonalController::class, 'update'])->name('update');
    Route::delete('/{personal}', [PersonalController::class, 'destroy'])->name('destroy');

    // 3. Contratos
    Route::get('/contratos/index', [ContratoController::class, 'index'])->name('contratos.index');
    Route::get('/contratos/data', [ContratoController::class, 'datatable'])->name('contratos.data');
    Route::post('/contratos', [ContratoController::class, 'store'])->name('contratos.store');
    Route::put('/contratos/{contrato}', [ContratoController::class, 'update'])->name('contratos.update');
    Route::patch('/contratos/{contrato}/toggle', [ContratoController::class, 'toggleEstado'])->name('contratos.toggle');
    Route::delete('/contratos/{contrato}', [ContratoController::class, 'destroy'])->name('contratos.destroy');

    // 4. Asistencias
    Route::get('/asistencias/index', [AsistenciaController::class, 'index'])->name('asistencias');
    Route::get('/asistencias/marcacion', [AsistenciaController::class, 'vistaMarcacion'])->name('asistencias.marcacion.vista');
    Route::get('/asistencias/data', [AsistenciaController::class, 'datatable'])->name('asistencias.data');
    Route::post('/asistencias', [AsistenciaController::class, 'store'])->name('asistencias.store');
    Route::put('/asistencias/{asistencia}', [AsistenciaController::class, 'update'])->name('asistencias.update');
    Route::delete('/asistencias/{asistencia}', [AsistenciaController::class, 'destroy'])->name('asistencias.destroy');
    Route::post('/asistencias/marcacion-rapida', [AsistenciaController::class, 'marcacionRapida'])->name('asistencias.marcacion_rapida');
    Route::post('/asistencias/marcacion', [AsistenciaController::class, 'marcacionRapida'])->name('asistencias.marcacion');
    Route::get('/asistencias/registros-dia/{personal}', [AsistenciaController::class, 'registrosDia'])->name('asistencias.registros_dia');

    // 5. Vacaciones
    Route::get('/vacaciones/index', [VacacionController::class, 'index'])->name('vacaciones.index');
    Route::get('/vacaciones/data', [VacacionController::class, 'datatable'])->name('vacaciones.data');
    Route::post('/vacaciones', [VacacionController::class, 'store'])->name('vacaciones.store');
    Route::put('/vacaciones/{vacacion}', [VacacionController::class, 'update'])->name('vacaciones.update');
    Route::patch('/vacaciones/{vacacion}/aprobar', [VacacionController::class, 'aprobar'])->name('vacaciones.aprobar');
    Route::patch('/vacaciones/{vacacion}/rechazar', [VacacionController::class, 'rechazar'])->name('vacaciones.rechazar');
    Route::delete('/vacaciones/{vacacion}', [VacacionController::class, 'destroy'])->name('vacaciones.destroy');
});

