<?php

namespace App\Actions\Messages;

use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Support\Facades\Gate;

/**
 * Quita un bloqueo existente (idempotente).
 */
class UnblockUser
{
    public function handle(User $blocker, User $target): void
    {
        Gate::forUser($blocker)->authorize('delete', [UserBlock::class, $target]);

        UserBlock::where('blocker_id', $blocker->id)
            ->where('blocked_id', $target->id)
            ->delete();
    }
}
