<?php

namespace App\Policies;

use App\Models\User;

class FollowPolicy
{
    // Seguir: con sesión y sin sanción en vigor (como votar), nunca a uno mismo y nunca a una
    // cuenta baneada (como en el ranking, no se le da visibilidad)
    public function create(User $user, User $target): bool
    {
        return $user->canParticipate()
            && $user->id !== $target->id
            && ! $target->isBanned();
    }

    // Dejar de seguir es quitar algo propio: siempre se puede (también suspendido, o si la
    // cuenta seguida ha sido baneada después), como borrar lo propio
    public function delete(User $user, User $target): bool
    {
        return true;
    }
}
