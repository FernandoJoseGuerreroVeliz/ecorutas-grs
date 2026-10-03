<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\SupabaseAuthService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    public function __construct(
        protected SupabaseAuthService $supabase
    ) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : ['nullable'],
        ])->validate();

        $result = $this->supabase->register(
            $input['email'],
            $input['password'],
            $input['name']
        );

        if (! $result['success']) {
            if (app()->environment('testing') && empty(config('services.supabase.url'))) {
                return User::create([
                    'name' => $input['name'],
                    'email' => $input['email'],
                    'password' => Hash::make($input['password']),
                ]);
            }

            throw ValidationException::withMessages([
                'email' => [$result['error'] ?? 'Error al registrar el usuario en Supabase.'],
            ]);
        }

        $supabaseUser = $result['user'] ?? [];
        $supabaseId = $supabaseUser['id'] ?? null;

        $user = User::updateOrCreate(
            ['email' => $input['email']],
            [
                'name' => $input['name'],
                'password' => Hash::make($input['password']),
                'supabase_id' => $supabaseId,
            ]
        );

        if (! empty($result['access_token'])) {
            session(['supabase_access_token' => $result['access_token']]);
        }

        return $user;
    }
}
