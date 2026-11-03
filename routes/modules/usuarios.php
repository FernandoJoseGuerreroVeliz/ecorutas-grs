<?php

use App\Http\Controllers\Usuarios\UsuarioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MÓDULO: GESTIÓN DE USUARIOS (Menú Lateral: "Gestión de usuarios")
|--------------------------------------------------------------------------
*/

Route::prefix('usuarios')->name('usuarios.')->group(function () {
    Route::get('/', [UsuarioController::class, 'index'])->name('index');
    Route::get('/data', [UsuarioController::class, 'datatable'])->name('data');
    Route::post('/', [UsuarioController::class, 'store'])->name('store');

    // Mini-CRUD de Tipos de Usuario y Permisos por Tipo
    Route::post('/tipos', [UsuarioController::class, 'storeTipo'])->name('tipos.store');
    Route::get('/tipos/{tipo}/permisos', [UsuarioController::class, 'permisosTipo'])->name('tipos.permisos');
    Route::put('/tipos/{tipo}/permisos', [UsuarioController::class, 'updatePermisosTipo'])->name('tipos.permisos.update');
    Route::put('/tipos/{tipo}', [UsuarioController::class, 'updateTipo'])->name('tipos.update');
    Route::delete('/tipos/{tipo}', [UsuarioController::class, 'destroyTipo'])->name('tipos.destroy');

    // Configuración de Permisos de Usuario
    Route::get('/{usuario}/permisos', [UsuarioController::class, 'permisos'])->name('permisos');
    Route::put('/{usuario}/permisos', [UsuarioController::class, 'updatePermisos'])->name('permisos.update');

    // Actualizar y Eliminar Usuario
    Route::match(['put', 'patch', 'post'], '/{usuario}', [UsuarioController::class, 'update'])->name('update');
    Route::delete('/{usuario}', [UsuarioController::class, 'destroy'])->name('destroy');
});

