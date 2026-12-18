<?php

namespace App\Actions\Messages;

use App\Models\Conversation;
use App\Models\Post;
use App\Models\PostSignup;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Abre (o crea al abrir por primera vez) el chat de grupo de una convocatoria «Faltan jugadores».
 *
 * Participación en vivo: solo el autor del post o alguien actualmente apuntado en `post_signups`
 * (sin copiar listas de miembros y sin pre-crear filas de `conversation_user`). Quien no participa
 * o intenta abrirlo en un post que no admite plazas recibe 404.
 */
class OpenSignupConversation
{
    public function handle(User $user, Post $post): Conversation
    {
        if ($user->isBanned() || ! $post->acceptsSignups()) {
            abort(404);
        }

        $participa = (int) $post->user_id === (int) $user->id
            || PostSignup::where('post_id', $post->post_id)->where('user_id', $user->id)->exists();

        if (! $participa) {
            abort(404);
        }

        return DB::transaction(function () use ($post): Conversation {
            $existente = Conversation::where('kind', Conversation::KIND_SIGNUP)
                ->where('post_id', $post->post_id)
                ->first();

            if ($existente !== null) {
                return $existente;
            }

            try {
                return Conversation::create([
                    'kind' => Conversation::KIND_SIGNUP,
                    'post_id' => $post->post_id,
                    'pair_key' => null,
                    'last_message_at' => null,
                ]);
            } catch (UniqueConstraintViolationException) {
                return Conversation::where('kind', Conversation::KIND_SIGNUP)
                    ->where('post_id', $post->post_id)
                    ->firstOrFail();
            }
        });
    }
}
