<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    // Comentar: cualquier usuario con sesión que no esté suspendido ni baneado
    public function create(User $user): bool
    {
        return $user->canParticipate();
    }

    // Editar: solo su autor (ni moderadores ni admins) y sin estar suspendido
    public function update(User $user, Comment $comment): bool
    {
        return $user->id === $comment->user_id && $user->canParticipate();
    }

    /**
     * Puede borrar un comentario: su autor, un ADMIN, o un MODERATOR si el autor es USER.
     */
    public function delete(User $user, Comment $comment): bool
    {
        // Lo propio se puede borrar siempre, aunque esté suspendido
        if ($user->id === $comment->user_id) {
            return true;
        }

        // Moderar contenido ajeno exige no estar suspendido ni baneado
        if (! $user->canParticipate()) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isModerator() && $comment->user?->role === 'USER');
    }

    /**
     * Destacar (o quitar el destacado de) un comentario: solo el autor del post en el que está,
     * sin sanción en vigor, y solo de primer nivel (el destacado sube arriba del todo; una
     * respuesta se lee en su hilo). Necesita la relación `post` (en el detalle se la pone el
     * controlador, sin consultar).
     */
    public function pin(User $user, Comment $comment): bool
    {
        return $comment->parent_id === null
            && $comment->post !== null
            && $user->id === $comment->post->user_id
            && $user->canParticipate();
    }
}
