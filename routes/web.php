<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Rutas públicas / solo para invitados
Route::middleware('guest')->group(function () {
    Route::get('/', function () {
        return view('login.login');
    });

    Route::get('/login', function () {
        return view('login.login');
    })->name('login');

    Route::post('/login', [AuthController::class, 'login']);

    Route::get('/register', function () {
        return view('login.register');
    })->name('register');

    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
});

// Rutas protegidas que requieren autenticación
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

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
