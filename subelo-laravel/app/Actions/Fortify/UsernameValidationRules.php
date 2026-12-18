<?php

namespace App\Actions\Fortify;

use Illuminate\Validation\Rule;

trait UsernameValidationRules
{
    /**
     * Reglas del nombre de usuario: 3-30 caracteres, solo letras, números,
     * guiones y guiones bajos (sin espacios ni @), y único.
     */
    protected function usernameRules(?int $ignoreUserId = null): array
    {
        return [
            'required',
            'string',
            'min:3',
            'max:30',
            'alpha_dash:ascii',
            Rule::unique('users', 'username')->ignore($ignoreUserId),
        ];
    }

    protected function usernameMessages(): array
    {
        return [
            'username.alpha_dash' => 'El nombre de usuario solo puede contener letras, números, guiones y guiones bajos (sin espacios ni @).',
        ];
    }
}
