<?php

namespace App\Policies;

use App\Models\User;

// Solo los administradores pueden consultar el registro de actividad de moderación
class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
