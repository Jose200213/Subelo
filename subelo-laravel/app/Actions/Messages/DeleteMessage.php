<?php

namespace App\Actions\Messages;

use App\Models\Message;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Borrado propio de un mensaje: conserva la fila marcando `deleted_at` y `deleted_by`
 * para que la burbuja pase a mostrar «Mensaje eliminado».
 */
class DeleteMessage
{
    public function handle(User $actor, Message $message): Message
    {
        Gate::forUser($actor)->authorize('delete', $message);

        $message->forceFill([
            'deleted_at' => now(),
            'deleted_by' => $actor->id,
        ])->save();

        return $message;
    }
}
