<?php

use App\Http\Controllers\Cambios\CambioHistorialController;
use App\Http\Controllers\Cambios\MotivoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: GESTIÓN DE CAMBIOS (Menú Lateral: "Gestión de cambios")
|--------------------------------------------------------------------------
*/

Route::prefix('cambios')->name('cambios.')->group(function () {
    Route::get('/', [CambioHistorialController::class, 'index'])->name('index');
    Route::get('/data', [CambioHistorialController::class, 'datatable'])->name('data');
});

Route::prefix('motivos')->name('motivos.')->group(function () {
    Route::get('/', [MotivoController::class, 'index'])->name('index');
    Route::get('/data', [MotivoController::class, 'datatable'])->name('data');
    Route::post('/', [MotivoController::class, 'store'])->name('store');
    Route::get('/{motivo}', [MotivoController::class, 'show'])->name('show');
    Route::put('/{motivo}', [MotivoController::class, 'update'])->name('update');
    Route::delete('/{motivo}', [MotivoController::class, 'destroy'])->name('destroy');
});
