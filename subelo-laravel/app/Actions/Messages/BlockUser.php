<?php

namespace App\Actions\Messages;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Bloquea a otra cuenta (idempotente). Impide mensajes nuevos en ambos sentidos
 * conservando el historial previo.
 */
class BlockUser
{
    public function handle(User $blocker, User $target): void
    {
        if ($blocker->is($target)) {
            throw new InvalidArgumentException('No puedes bloquearte a ti mismo.');
        }

        Gate::forUser($blocker)->authorize('create', [UserBlock::class, $target]);

        UserBlock::createOrFirst([
            'blocker_id' => $blocker->id,
            'blocked_id' => $target->id,
        ]);
    }
}
