<?php

namespace App\Actions\Messages;

use App\Models\Conversation;
use App\Models\Post;
use App\Models\User;
use App\Support\Mensajes;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Abre o reutiliza la conversación 1 a 1 entre dos usuarios.
 *
 * Es idempotente y segura frente a condiciones de carrera gracias al índice único
 * `conversations.pair_key`. Reutilizar una conversación existente no consume el
 * límite diario de conversaciones nuevas.
 */
class StartConversation
{
    public function handle(User $initiator, User $recipient, ?Post $contextPost = null): Conversation
    {
        Gate::forUser($initiator)->authorize('start', [Conversation::class, $recipient]);

        $pairKey = Conversation::pairKey((int) $initiator->id, (int) $recipient->id);
        $claveLimite = Mensajes::claveLimiteConversaciones((int) $initiator->id);
        $creadaAhora = false;

        $conversation = DB::transaction(function () use ($initiator, $recipient, $pairKey, $claveLimite, &$creadaAhora): Conversation {
            $existente = Conversation::where('pair_key', $pairKey)->first();

            if ($existente !== null) {
                $this->asegurarParticipantes($existente, $initiator, $recipient);

                return $existente;
            }

            if (RateLimiter::tooManyAttempts($claveLimite, Mensajes::MAX_CONVERSACIONES_POR_DIA)) {
                throw ValidationException::withMessages([
                    'conversation' => 'Has alcanzado el límite de '.Mensajes::MAX_CONVERSACIONES_POR_DIA.' conversaciones nuevas por hoy. Inténtalo mañana.',
                ]);
            }

            try {
                $nueva = Conversation::create([
                    'kind' => Conversation::KIND_DIRECT,
                    'post_id' => null,
                    'pair_key' => $pairKey,
                    'last_message_at' => null,
                ]);
                $creadaAhora = true;
            } catch (UniqueConstraintViolationException) {
                // Otra petición paralela acaba de crearla con el mismo pair_key: la reutilizamos
                $nueva = Conversation::where('pair_key', $pairKey)->firstOrFail();
            }

            $this->asegurarParticipantes($nueva, $initiator, $recipient);

            return $nueva;
        });

        if ($creadaAhora) {
            RateLimiter::hit($claveLimite, Mensajes::VENTANA_CONVERSACIONES_SEGUNDOS);
        }

        return $conversation;
    }

    private function asegurarParticipantes(Conversation $conversation, User $initiator, User $recipient): void
    {
        $ahora = now();

        DB::table('conversation_user')->insertOrIgnore([
            [
                'conversation_id' => $conversation->id,
                'user_id' => $initiator->id,
                'last_read_at' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'conversation_id' => $conversation->id,
                'user_id' => $recipient->id,
                'last_read_at' => null,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ]);
    }
}
