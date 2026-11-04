<?php

namespace App\Actions\Fortify;

use App\Models\TipoUsuario;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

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

        $tipoAdmin = TipoUsuario::whereRaw("UPPER(TRIM(nombre)) = 'ADMINISTRADOR'")->first();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'tipo_usuario_id' => $tipoAdmin?->id,
            'tipo_usuario' => $tipoAdmin?->nombre ?? 'ADMINISTRADOR',
            'estado' => 'Activo',
            'permisos' => is_array($tipoAdmin?->permisos) ? $tipoAdmin->permisos : null,
        ]);
    }
}
