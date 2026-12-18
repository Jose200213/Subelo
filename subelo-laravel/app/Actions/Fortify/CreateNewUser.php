<?php

namespace App\Actions\Fortify;

use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Jetstream\Jetstream;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;
    use UsernameValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => $this->usernameRules(),
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => $this->passwordRules(),
            // Opcional: se puede elegir después en los ajustes
            'province_id' => ['nullable', Rule::in(array_keys(Province::opciones()))],
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature() ? ['accepted', 'required'] : '',
        ], [...$this->usernameMessages(), 'province_id.in' => 'Elige una provincia de la lista.'])->validate();

        // 'role' no es asignable en masa: se fija aquí explícitamente
        return User::forceCreate([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'role' => 'USER',
            'province_id' => filled($input['province_id'] ?? null) ? (int) $input['province_id'] : null,
            'registration_date' => now(),
        ]);
    }
}
