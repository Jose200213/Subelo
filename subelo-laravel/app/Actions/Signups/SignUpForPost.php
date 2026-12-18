<?php

namespace App\Actions\Signups;

use App\Models\Post;
use App\Models\PostSignup;
use App\Models\User;
use App\Notifications\PlayerSignedUp;
use App\Notifications\TeamComplete;
use Illuminate\Support\Facades\DB;

/**
 * Apuntarse y bajarse de un post «Faltan jugadores». Operaciones explícitas e idempotentes;
 * la autorización (PostSignupPolicy) va antes, en el componente.
 *
 * Plazas limitadas: apuntarse bloquea la fila del post (SELECT ... FOR UPDATE) mientras cuenta y
 * guarda, así que dos personas a la vez no pueden llevarse la última plaza. La clave única
 * (post, usuario) impide además apuntarse dos veces.
 */
class SignUpForPost
{
    /**
     * @return array{joined: bool, count: int, full: bool, rejected: bool, played: bool}
     */
    public function join(Post $post, User $player): array
    {
        $resultado = DB::transaction(function () use ($post, $player) {
            $bloqueado = Post::whereKey($post->post_id)->lockForUpdate()->firstOrFail();
            $slots = (int) $bloqueado->slots;
            $count = PostSignup::where('post_id', $post->post_id)->count();

            // Ya estaba apuntado (doble clic u otra pestaña): nada que hacer
            if (PostSignup::where('post_id', $post->post_id)->where('user_id', $player->id)->exists()) {
                return ['joined' => true, 'count' => $count, 'nuevo' => false, 'rejected' => false, 'slots' => $slots];
            }

            // El partido ya se jugó: no entra nadie más (bajarse sigue pudiendo hacerse)
            if ($bloqueado->isPlayed()) {
                return ['joined' => false, 'count' => $count, 'nuevo' => false, 'rejected' => true, 'played' => true, 'slots' => $slots];
            }

            // Sin plazas libres (o ya no es «Faltan jugadores»): no se apunta
            if (! $bloqueado->acceptsSignups() || $count >= $slots) {
                return ['joined' => false, 'count' => $count, 'nuevo' => false, 'rejected' => true, 'slots' => $slots];
            }

            PostSignup::create(['post_id' => $post->post_id, 'user_id' => $player->id]);

            return ['joined' => true, 'count' => $count + 1, 'nuevo' => true, 'rejected' => false, 'slots' => $slots];
        });

        $full = $resultado['slots'] > 0 && $resultado['count'] >= $resultado['slots'];

        // Avisos al autor, fuera de la transacción: quién se apunta y, si con esta plaza se
        // completa, que ya tiene equipo (solo quien ocupa la última plaza lo provoca)
        if ($resultado['nuevo'] && $post->user) {
            $post->user->notify(new PlayerSignedUp($post, $player, $resultado['count'], $resultado['slots']));

            if ($full) {
                $post->user->notify(new TeamComplete($post, $resultado['slots']));
            }
        }

        return [
            'joined' => $resultado['joined'],
            'count' => $resultado['count'],
            'full' => $full,
            'rejected' => $resultado['rejected'],
            'played' => $resultado['played'] ?? false,
        ];
    }

    /**
     * @return array{joined: bool, count: int, full: bool, rejected: bool}
     */
    public function leave(Post $post, User $player): array
    {
        PostSignup::where('post_id', $post->post_id)->where('user_id', $player->id)->delete();

        $count = PostSignup::where('post_id', $post->post_id)->count();
        $slots = (int) $post->slots;

        return ['joined' => false, 'count' => $count, 'full' => $slots > 0 && $count >= $slots, 'rejected' => false];
    }
}
