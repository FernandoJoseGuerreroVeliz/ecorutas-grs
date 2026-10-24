<?php

namespace App\Providers;

use App\Services\SupabaseAuthService;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Event::listen(Logout::class, function (Logout $event) {
            $accessToken = session('supabase_access_token');
            if ($accessToken) {
                try {
                    app(SupabaseAuthService::class)->logout($accessToken);
                } catch (\Throwable $e) {
                    Log::warning('Error en logout de Supabase: '.$e->getMessage());
                }
            }
        });
    }
}
