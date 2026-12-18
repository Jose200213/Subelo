<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

class MessagePolicy
{
    /**
     * Borrar un mensaje propio: siempre que siga participando en la conversación
     * y el mensaje no esté ya borrado/retirado (también suspendido, como borrar lo propio;
     * nunca un baneado ni un mensaje ajeno).
     */
    public function delete(User $user, Message $message): bool
    {
        if ($user->isBanned() || $message->isDeleted()) {
            return false;
        }

        if ((int) $message->user_id !== (int) $user->id) {
            return false;
        }

        return $message->conversation !== null
            && $message->conversation->hasParticipant($user);
    }

    /**
     * Retirar un mensaje al aceptar un reporte en la cola de moderación:
     * admin cualquiera; moderador solo si el autor es USER; siempre con canParticipate()
     * y sobre un mensaje aún visible. No otorga permiso para abrir la conversación.
     */
    public function retire(User $user, Message $message): bool
    {
        if ($message->isDeleted() || ! $user->canParticipate()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isModerator() && $message->user?->role === 'USER';
    }
}
