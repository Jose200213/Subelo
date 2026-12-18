<?php

namespace App\Policies;

use App\Models\User;

class BookmarkPolicy
{
    // Guardar o quitar un post de guardados: cualquier usuario con sesión que no
    // esté suspendido ni baneado (igual que votar)
    public function create(User $user): bool
    {
        return $user->canParticipate();
    }
}
