<?php

namespace App\Policies;

use App\Models\User;

class UserBlockPolicy
{
    // Bloquear a otra persona: cualquier cuenta no baneada (también suspendida: es protección personal)
    public function create(User $user, User $target): bool
    {
        return ! $user->isBanned() && (int) $user->id !== (int) $target->id;
    }

    // Desbloquear: mismo criterio
    public function delete(User $user, User $target): bool
    {
        return ! $user->isBanned() && (int) $user->id !== (int) $target->id;
    }
}
