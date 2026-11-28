<?php

use App\Http\Controllers\ZonasRutas\ZonaController;
use App\Http\Controllers\ZonasRutas\ZonaRutaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: ZONAS Y RUTAS (Menú Lateral: "Zonas y Rutas")
|--------------------------------------------------------------------------
| Rutas para gestión de perímetros geográficos de recojo y trazado de rutas.
|
| Controladores: App\Http\Controllers\ZonasRutas\ZonaController (zonas)
|                App\Http\Controllers\ZonasRutas\ZonaRutaController (rutas)
| Vistas: resources/views/zonas-rutas/
*/

Route::prefix('zonas-rutas')->name('zonas.')->group(function () {
    // Zonas y Perímetros
    Route::get('/', [ZonaController::class, 'index'])->name('index');
    Route::post('/zonas', [ZonaController::class, 'store'])->name('store');
    Route::put('/zonas/{zona}', [ZonaController::class, 'update'])->name('update');
    Route::delete('/zonas/{zona}', [ZonaController::class, 'destroy'])->name('destroy');

    // Rutas de Recojo
    Route::get('/rutas', [ZonaRutaController::class, 'rutas'])->name('rutas');
    Route::post('/rutas', [ZonaRutaController::class, 'store'])->name('rutas.store');
    Route::post('/rutas/{ruta}/regenerar-cache', [ZonaRutaController::class, 'regenerarCache'])->name('rutas.regenerar-cache');
    Route::put('/rutas/{ruta}', [ZonaRutaController::class, 'update'])->name('rutas.update');
    Route::delete('/rutas/{ruta}', [ZonaRutaController::class, 'destroy'])->name('rutas.destroy');
});