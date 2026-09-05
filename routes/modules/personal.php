<?php

use App\Http\Controllers\Personal\PersonalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: PERSONAL (Menú Lateral: "Personal")
|--------------------------------------------------------------------------
| Rutas para gestión de colaboradores, cuadrillas de recojo y control
| de asistencias/marcaciones.
|
| Controlador: App\Http\Controllers\Personal\PersonalController
| Vistas: resources/views/personal/
*/

Route::prefix('personal')->name('personal.')->group(function () {
    // Directorio de Personal
    Route::get('/', [PersonalController::class, 'index'])->name('index');

    // Control de Asistencias y Marcaciones
    Route::get('/asistencias', [PersonalController::class, 'asistencias'])->name('asistencias');
});
