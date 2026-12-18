<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Solo un ADMIN puede borrar usuarios desde el panel, nunca a sí mismo
     * ni al último ADMIN que quede.
     */
    public function delete(User $user, User $target): bool
    {
        return $user->isAdmin()
            && $user->id !== $target->id
            && ! $target->isLastAdmin();
    }

    /**
     * Solo un ADMIN puede cambiar roles, nunca el suyo propio (evita quedarse
     * sin acceso al panel) ni quitar el rol al último ADMIN.
     */
    public function updateRole(User $user, User $target): bool
    {
        return $user->isAdmin()
            && $user->id !== $target->id
            && ! $target->isLastAdmin();
    }
}
