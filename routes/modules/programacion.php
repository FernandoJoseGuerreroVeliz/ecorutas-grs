<?php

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

    // Turnos Operativos (Mañana, Tarde, Noche)
    Route::get('/turnos', [ProgramacionController::class, 'turnos'])->name('turnos');

    // Despacho / Iniciar Recorrido del Día
    Route::get('/iniciar-recorrido', [ProgramacionController::class, 'iniciarRecorrido'])->name('iniciar');
});
