<?php

use Illuminate\Support\Facades\Route;

// Redirección de la raíz según estado de autenticación
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Rutas protegidas que requieren autenticación
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Módulos del Sistema (Estructurados según el menú del Layout)
    |--------------------------------------------------------------------------
    | Cada módulo gestiona sus propias rutas y controladores independientes.
    */
    require __DIR__.'/modules/vehiculos.php';
    require __DIR__.'/modules/personal.php';
    require __DIR__.'/modules/zonas-rutas.php';
    require __DIR__.'/modules/programacion.php';
    require __DIR__.'/modules/reportes.php';
});
