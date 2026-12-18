<?php

namespace App\Actions\Messages;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use App\Support\Mensajes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Envía un mensaje en texto plano dentro de una conversación.
 *
 * Quien no participa recibe 404 (no se revela que la conversación existe).
 * Quien participa pero no puede escribir (suspendido, bloqueado o interlocutor baneado) recibe 403.
 */
class SendMessage
{
    public function handle(User $sender, Conversation $conversation, string $body, ?Post $contextPost = null): Message
    {
        if (! Gate::forUser($sender)->allows('view', $conversation)) {
            abort(404);
        }

        Gate::forUser($sender)->authorize('send', $conversation);

        $limpio = trim(str_replace(["\r\n", "\r"], "\n", $body));

        Validator::make(
            ['body' => $limpio],
            ['body' => ['required', 'string', 'max:'.Message::MAX_LENGTH]],
            [
                'body.required' => 'Escribe un mensaje antes de enviarlo.',
                'body.max' => 'El mensaje no puede superar los '.Message::MAX_LENGTH.' caracteres.',
            ],
        )->validate();

        $claveLimite = Mensajes::claveLimiteEnvio((int) $sender->id);

        if (RateLimiter::tooManyAttempts($claveLimite, Mensajes::MAX_MENSAJES_POR_MINUTO)) {
            throw ValidationException::withMessages([
                'body' => 'Has enviado demasiados mensajes seguidos. Espera un momento antes de volver a escribir.',
            ]);
        }

        $message = DB::transaction(function () use ($sender, $conversation, $limpio, $contextPost): Message {
            $ahora = now();

            $mensaje = Message::create([
                'conversation_id' => $conversation->id,
                'user_id' => $sender->id,
                'body' => $limpio,
                // El post de contexto solo aplica en 1 a 1; en 'signup' el post ya es el de la propia conversación
                'post_id' => $conversation->isDirect() ? $contextPost?->post_id : null,
            ]);

            $conversation->forceFill(['last_message_at' => $ahora])->save();

            // Marca la conversación como leída para el autor (y crea su fila en chats de convocatoria)
            $actualizadas = DB::table('conversation_user')
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $sender->id)
                ->update(['last_read_at' => $ahora, 'updated_at' => $ahora]);

            if ($actualizadas === 0) {
                DB::table('conversation_user')->insertOrIgnore([
                    'conversation_id' => $conversation->id,
                    'user_id' => $sender->id,
                    'last_read_at' => $ahora,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
            }

            return $mensaje;
        });

        RateLimiter::hit($claveLimite, Mensajes::VENTANA_MENSAJES_SEGUNDOS);

        return $message;
    }
}
