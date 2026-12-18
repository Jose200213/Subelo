<?php

namespace App\Policies;

use App\Models\User;

class VotePolicy
{
    // Votar: cualquier usuario con sesión que no esté suspendido ni baneado
    public function create(User $user): bool
    {
        return $user->canParticipate();
    }
}
