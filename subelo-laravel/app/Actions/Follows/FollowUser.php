<?php

namespace App\Actions\Follows;

use App\Models\Follow;
use App\Models\User;
use InvalidArgumentException;

/**
 * Seguir y dejar de seguir. Son operaciones explícitas e idempotentes (no un «alternar»):
 * si el botón de otra pestaña está desfasado, pulsar «Seguir» nunca deja de seguir ni al revés,
 * y cada una pasa por su propia regla de la policy (create / delete), que el componente
 * comprueba antes.
 */
class FollowUser
{
    // createOrFirst sobre la clave única: un doble clic u otra pestaña no duplican la fila
    public function follow(User $follower, User $target): int
    {
        // Defensa extra (la policy ya lo impide): nunca una fila de alguien consigo mismo
        if ($follower->is($target)) {
            throw new InvalidArgumentException('Nadie se sigue a sí mismo.');
        }

        Follow::createOrFirst(['follower_id' => $follower->id, 'followed_id' => $target->id]);

        return $this->followers($target);
    }

    public function unfollow(User $follower, User $target): int
    {
        Follow::where('follower_id', $follower->id)->where('followed_id', $target->id)->delete();

        return $this->followers($target);
    }

    // El contador recién leído: incluye lo que otros hayan hecho mientras tanto
    private function followers(User $target): int
    {
        return Follow::where('followed_id', $target->id)->count();
    }
}
