<?php

namespace App\Actions\Messages;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Marca una conversación como leída para el usuario actualizando su `last_read_at`.
 * En chats de convocatoria crea la fila de `conversation_user` al abrirla por primera vez.
 */
class MarkConversationRead
{
    public function handle(User $user, Conversation $conversation, bool $autorizar = true): void
    {
        if ($autorizar && ! Gate::forUser($user)->allows('view', $conversation)) {
            abort(404);
        }

        $ahora = now();
        $leidoHasta = $conversation->last_message_at !== null && $conversation->last_message_at->gt($ahora)
            ? $conversation->last_message_at
            : $ahora;

        $actualizadas = DB::table('conversation_user')
            ->where('conversation_id', $conversation->id)
            ->where('user_id', $user->id)
            ->update(['last_read_at' => $leidoHasta, 'updated_at' => $ahora]);

        if ($actualizadas === 0) {
            DB::table('conversation_user')->insertOrIgnore([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'last_read_at' => $leidoHasta,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
}
