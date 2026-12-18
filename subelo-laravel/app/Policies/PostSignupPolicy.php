<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostSignupPolicy
{
    // Apuntarse: con sesión y sin sanción en vigor, nunca el autor y solo a un post
    // «Faltan jugadores» con plazas cuyo partido no se haya jugado ya. Que queden plazas libres
    // lo comprueba SignUpForPost, con el post bloqueado (si no, dos personas podrían llevarse la
    // última a la vez); la fecha la vuelve a mirar allí, con la fila bloqueada
    public function create(User $user, Post $post): bool
    {
        return $user->canParticipate()
            && $user->id !== $post->user_id
            && $post->acceptsSignups()
            && ! $post->isPlayed();
    }

    // Bajarse es quitar algo propio: siempre se puede (también suspendido)
    public function delete(User $user, Post $post): bool
    {
        return true;
    }
}
