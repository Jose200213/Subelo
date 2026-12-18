<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Models\UserBlock;

class ConversationPolicy
{
    /**
     * Iniciar una conversación 1 a 1 con otra persona:
     * sin sanción en vigor, nunca consigo mismo, nunca con una cuenta baneada
     * y sin bloqueo en ninguno de los dos sentidos.
     */
    public function start(User $user, User $target): bool
    {
        return $user->canParticipate()
            && (int) $user->id !== (int) $target->id
            && ! $target->isBanned()
            && ! UserBlock::existsBetween((int) $user->id, (int) $target->id);
    }

    /**
     * Ver una conversación: solo sus participantes (los suspendidos pueden leer;
     * los baneados no; admins y moderadores ajenos tampoco: en rutas se devuelve 404).
     */
    public function view(User $user, Conversation $conversation): bool
    {
        if ($user->isBanned()) {
            return false;
        }

        return $conversation->hasParticipant($user);
    }

    /**
     * Enviar mensajes en una conversación: ser participante, poder participar
     * (sin suspensión ni baneo) y, en 1 a 1, sin bloqueos en ningún sentido ni interlocutor baneado.
     */
    public function send(User $user, Conversation $conversation): bool
    {
        if (! $this->view($user, $conversation) || ! $user->canParticipate()) {
            return false;
        }

        if ($conversation->isDirect()) {
            $otro = $conversation->otherParticipant($user);

            if ($otro === null || $otro->isBanned()) {
                return false;
            }

            if (UserBlock::existsBetween((int) $user->id, (int) $otro->id)) {
                return false;
            }
        }

        return true;
    }
}
