<?php

namespace App\Actions\Jetstream;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        // La web no puede quedarse sin administradores
        if ($user->isLastAdmin()) {
            throw ValidationException::withMessages([
                'password' => 'Eres el único administrador: asigna el rol ADMIN a otro usuario antes de eliminar tu cuenta.',
            ]);
        }

        $user->deleteProfilePhoto();
        $user->tokens->each->delete();
        $user->delete();
    }
}
