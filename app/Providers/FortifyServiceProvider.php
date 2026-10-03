<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Models\User;
use App\Services\SupabaseAuthService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Actions\RedirectIfTwoFactorAuthenticatable;
use Laravel\Fortify\Contracts\LogoutResponse;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(LogoutResponse::class, function () {
            return new class implements LogoutResponse
            {
                public function toResponse($request)
                {
                    return redirect()->route('login');
                }
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::createUsersUsing(CreateNewUser::class);
        Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::redirectUserForTwoFactorAuthenticationUsing(RedirectIfTwoFactorAuthenticatable::class);

        // Autenticación personalizada mediante Supabase Auth con fallback para usuarios locales
        Fortify::authenticateUsing(function (Request $request) {
            $email = (string) $request->input(Fortify::username());
            $password = (string) $request->input('password');

            if ($email === '' || $password === '') {
                return null;
            }

            /** @var SupabaseAuthService $supabase */
            $supabase = app(SupabaseAuthService::class);
            $result = $supabase->login($email, $password);

            if ($result['success']) {
                $supabaseUser = $result['user'] ?? [];
                $name = $supabaseUser['user_metadata']['name']
                    ?? (is_array($supabaseUser['raw_user_meta_data'] ?? null) ? $supabaseUser['raw_user_meta_data']['name'] ?? null : null)
                    ?? explode('@', $email)[0];

                $user = User::updateOrCreate(
                    ['supabase_id' => $supabaseUser['id'] ?? null],
                    [
                        'name' => $name,
                        'email' => $supabaseUser['email'] ?? $email,
                        'password' => Hash::make($password),
                    ]
                );

                if (! empty($result['access_token'])) {
                    session(['supabase_access_token' => $result['access_token']]);
                }

                return $user;
            }

            // Fallback para usuarios locales (por ejemplo, creados en factories o tests)
            $localUser = User::where('email', $email)->first();
            if ($localUser && Hash::check($password, $localUser->password)) {
                return $localUser;
            }

            return null;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip()
            );
        });
    }
}
