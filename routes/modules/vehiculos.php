<?php

use App\Http\Controllers\Vehiculos\ColorController;
use App\Http\Controllers\Vehiculos\MarcaController;
use App\Http\Controllers\Vehiculos\ModeloController;
use App\Http\Controllers\Vehiculos\TipoVehiculoController;
use App\Http\Controllers\Vehiculos\VehiculoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: VEHÍCULOS (Menú Lateral: "Vehículos")
|--------------------------------------------------------------------------
*/

Route::prefix('vehiculos')->name('vehiculos.')->group(function () {
    Route::get('/', [VehiculoController::class, 'index'])->name('index');
    Route::get('/data', [VehiculoController::class, 'datatable'])->name('data');
    Route::post('/', [VehiculoController::class, 'store'])->name('store');
    Route::get('/catalogos', [VehiculoController::class, 'catalogos'])->name('catalogos');

    // Endpoints Yajra DataTables para Catálogos
    Route::get('/catalogos/marcas/data', [MarcaController::class, 'datatable'])->name('marcas.data');
    Route::get('/catalogos/modelos/data', [ModeloController::class, 'datatable'])->name('modelos.data');
    Route::get('/catalogos/colores/data', [ColorController::class, 'datatable'])->name('colores.data');
    Route::get('/catalogos/tipos/data', [TipoVehiculoController::class, 'datatable'])->name('tipos.data');

    // Catálogos Base (Marcas, Modelos, Colores y Tipos de Vehículo)
    Route::post('/catalogos/marcas', [MarcaController::class, 'store'])->name('marcas.store');
    Route::put('/catalogos/marcas/{marca}', [MarcaController::class, 'update'])->name('marcas.update');
    Route::delete('/catalogos/marcas/{marca}', [MarcaController::class, 'destroy'])->name('marcas.destroy');

    Route::post('/catalogos/modelos', [ModeloController::class, 'store'])->name('modelos.store');
    Route::put('/catalogos/modelos/{modelo}', [ModeloController::class, 'update'])->name('modelos.update');
    Route::delete('/catalogos/modelos/{modelo}', [ModeloController::class, 'destroy'])->name('modelos.destroy');

    Route::post('/catalogos/colores', [ColorController::class, 'store'])->name('colores.store');
    Route::put('/catalogos/colores/{color}', [ColorController::class, 'update'])->name('colores.update');
    Route::delete('/catalogos/colores/{color}', [ColorController::class, 'destroy'])->name('colores.destroy');

    Route::post('/catalogos/tipos', [TipoVehiculoController::class, 'store'])->name('tipos.store');
    Route::put('/catalogos/tipos/{tipo}', [TipoVehiculoController::class, 'update'])->name('tipos.update');
    Route::delete('/catalogos/tipos/{tipo}', [TipoVehiculoController::class, 'destroy'])->name('tipos.destroy');

    // Gestión individual de imágenes de vehículos (1:N)
    Route::delete('/{vehiculo}/imagenes/{imagen}', [VehiculoController::class, 'destroyImagen'])->name('imagenes.destroy');
    Route::patch('/{vehiculo}/imagenes/{imagen}/principal', [VehiculoController::class, 'setPrincipalImagen'])->name('imagenes.principal');

    Route::get('/{vehiculo}', [VehiculoController::class, 'show'])->name('show');
    Route::match(['put', 'patch'], '/{vehiculo}', [VehiculoController::class, 'update'])->name('update');
    Route::delete('/{vehiculo}', [VehiculoController::class, 'destroy'])->name('destroy');
    Route::patch('/{vehiculo}/estado', [VehiculoController::class, 'cambiarEstado'])->name('cambiarEstado');
});
