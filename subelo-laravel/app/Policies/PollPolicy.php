<?php

namespace App\Policies;

use App\Models\Poll;
use App\Models\Post;
use App\Models\User;

class PollPolicy
{
    // Añadir una encuesta a un post: solo su autor y sin sanción en vigor
    public function create(User $user, Post $post): bool
    {
        return $user->id === $post->user_id && $user->canParticipate();
    }

    // Cambiarla o quitarla: lo mismo (qué se puede cambiar con votos lo decide PollForm)
    public function update(User $user, Poll $poll, Post $post): bool
    {
        return $poll->post_id === $post->post_id && $this->create($user, $post);
    }

    // Votar (o cambiar el voto): con sesión, sin sanción y mientras esté abierta. El autor
    // también puede votar la suya. VoteInPoll vuelve a mirar el cierre con la fila bloqueada
    public function vote(User $user, Poll $poll): bool
    {
        return $user->canParticipate() && ! $poll->isClosed();
    }
}
