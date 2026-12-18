<?php

namespace App\Policies;

use App\Models\Sanction;
use App\Models\User;

class SanctionPolicy
{
    /**
     * Sancionar: un MODERATOR solo a usuarios USER; un ADMIN a cualquiera,
     * salvo a sí mismo y al último admin.
     */
    public function create(User $user, User $target): bool
    {
        // Nadie se sanciona a sí mismo, y un moderador o admin suspendido no modera
        if ($user->id === $target->id || ! $user->canParticipate()) {
            return false;
        }

        if ($user->isAdmin()) {
            return ! $target->isLastAdmin();
        }

        return $user->isModerator() && $target->role === 'USER';
    }

    // Ver el historial de sanciones de un usuario: el admin, el de cualquiera;
    // el moderador, solo el de usuarios USER (los mismos que puede sancionar)
    public function viewHistory(User $user, User $target): bool
    {
        return $user->isAdmin()
            || ($user->isModerator() && $target->role === 'USER');
    }

    // Levantar una sanción en vigor antes de tiempo: solo un ADMIN
    public function revoke(User $user, Sanction $sanction): bool
    {
        return $user->isAdmin()
            && $user->canParticipate()
            && $sanction->sanction_type !== 'WARNING'
            && $sanction->isActive();
    }
}
