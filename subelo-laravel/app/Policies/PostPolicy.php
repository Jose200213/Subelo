<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    // Publicar: cualquier usuario con sesión que no esté suspendido ni baneado
    public function create(User $user): bool
    {
        return $user->canParticipate();
    }

    // Editar: solo su autor (ni moderadores ni admins) y sin estar suspendido
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id && $user->canParticipate();
    }

    /**
     * Puede borrar un post: su autor, un ADMIN, o un MODERATOR si el autor es USER.
     */
    public function delete(User $user, Post $post): bool
    {
        // Lo propio se puede borrar siempre, aunque esté suspendido
        if ($user->id === $post->user_id) {
            return true;
        }

        // Moderar contenido ajeno exige no estar suspendido ni baneado
        if (! $user->canParticipate()) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isModerator() && $post->user?->role === 'USER');
    }
}
