<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostConfirmationPolicy
{
    // «Yo estuve allí» (confirmar o quitarlo): con sesión, sin estar suspendido ni baneado,
    // nunca en una crónica propia (el autor ya estuvo: lo que vale es que lo digan otros) y solo
    // en crónicas: un debate o un «Faltan jugadores» no cuentan un partido que se pueda confirmar
    public function create(User $user, Post $post): bool
    {
        return $user->canParticipate()
            && $post->user_id !== $user->id
            && $post->kind === Post::DEFAULT_KIND;
    }
}
