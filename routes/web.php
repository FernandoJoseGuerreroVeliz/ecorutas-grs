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

// Ruta pública para servir imágenes y archivos de storage (incidencias, vehículos, etc.) y auto-restaurar desde BD tras redeploy
Route::get('/storage/{path}', function (string $path) {
    \App\Models\StorageFile::existeORestaurar($path);

    $candidates = [
        storage_path('app/public/'.$path),
        storage_path('app/'.$path),
        storage_path($path),
        public_path('storage/'.$path),
        public_path($path),
    ];

    foreach ($candidates as $cand) {
        if (file_exists($cand) && is_file($cand)) {
            return response()->file($cand);
        }
    }

    if (\Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
        return \Illuminate\Support\Facades\Storage::disk('public')->response($path);
    }

    // Si es un archivo de imagen antiguo eliminado antes de la persistencia en BD, devolver PNG transparente 1x1 (evita errores 404 en consola)
    $transparentPng = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    return response($transparentPng, 200, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
})->where('path', '.*');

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
