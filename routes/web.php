<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Usuarios\UsuarioController;
use App\Http\Middleware\CheckModulePermission;
use Illuminate\Support\Facades\Route;

// Endpoint ultraligero (sin consultas a BD) para sincronización en tiempo real de permisos
Route::get('/mi-acceso-sync', [UsuarioController::class, 'syncCheck'])->name('usuarios.sync-check');

// Redirección de la raíz según estado de autenticación
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Ruta pública para servir imágenes por defecto o estáticas de storage si no existe symlink
Route::get('/storage/images/{filename}', function (string $filename) {
    $paths = [
        storage_path('app/public/images/'.$filename),
        storage_path('images/'.$filename),
        public_path('images/'.$filename),
    ];

    foreach ($paths as $path) {
        if (file_exists($path)) {
            return response()->file($path);
        }
    }

    abort(404);
})->where('filename', '[A-Za-z0-9_\-\.]+');

// Rutas protegidas que requieren autenticación y validación de permisos por módulo
Route::middleware(['auth', CheckModulePermission::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/detalles/{detalle}', [DashboardController::class, 'getDetalle'])->name('dashboard.detalle');
    Route::post('/dashboard/cambiar-personal/{detalle}', [DashboardController::class, 'cambiarPersonal'])->name('dashboard.cambiar-personal');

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
    require __DIR__.'/modules/cambios.php';
    require __DIR__.'/modules/reportes.php';
    require __DIR__.'/modules/usuarios.php';
});
