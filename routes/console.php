<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/**
 * Tarea programada nocturna (02:00 AM) para actualizar la caché de trazados Google Routes API.
 * Revisa rutas activas y solo contacta a Google si la caché de 20 días expiró o cambiaron puntos.
 */
Schedule::command('rutas:actualizar-cache')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/rutas_cache_cron.log'));
