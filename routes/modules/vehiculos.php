<?php

use App\Http\Controllers\Vehiculos\VehiculoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: VEHÍCULOS (Menú Lateral: "Vehículos")
|--------------------------------------------------------------------------
| Aquí se registran todas las rutas asociadas a camiones compactadores y
| catálogos de vehículos.
|
| Controlador: App\Http\Controllers\Vehiculos\VehiculoController
| Vistas: resources/views/vehiculos/
*/

Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
    // Listado y Registro de Vehículos
    Route::get('/', [VehiculoController::class, 'index'])->name('index');

    // Catálogos Base (Marcas, Modelos, Tipos)
    Route::get('/catalogos', [VehiculoController::class, 'catalogos'])->name('catalogos');
});
