<?php

use App\Http\Controllers\ZonasRutas\ZonaRutaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: ZONAS Y RUTAS (Menú Lateral: "Zonas y Rutas")
|--------------------------------------------------------------------------
| Rutas para gestión de perímetros geográficos de recojo y trazado de rutas.
|
| Controlador: App\Http\Controllers\ZonasRutas\ZonaRutaController
| Vistas: resources/views/zonas-rutas/
*/

Route::prefix('zonas-rutas')->name('zonas.')->group(function () {
    // Zonas y Perímetros
    Route::get('/', [ZonaRutaController::class, 'index'])->name('index');

    // Rutas de Recojo
    Route::get('/rutas', [ZonaRutaController::class, 'rutas'])->name('rutas');
});
