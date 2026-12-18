<?php

namespace App\Actions\Confirmations;

use App\Models\Post;
use App\Models\PostConfirmation;
use App\Models\User;
use App\Notifications\PostVerified;

class TogglePostConfirmation
{
    /**
     * «Yo estuve allí»: confirma o quita la confirmación de $user en $post. La autorización
     * (PostConfirmationPolicy::create) va antes, en el componente.
     *
     * - createOrFirst sobre la clave única: un doble clic u otra pestaña no duplican.
     * - Al llegar por primera vez a Post::CONFIRMATIONS_TO_VERIFY confirmaciones se marca verified_at y se
     *   avisa al autor. El UPDATE solo afecta a la fila si verified_at sigue vacío: con dos
     *   peticiones a la vez solo avisa una, y quitar y volver a confirmar no avisa de nuevo.
     *
     * @return array{confirmed: bool, count: int, verified: bool}
     */
    public function handle(Post $post, User $user): array
    {
        $existing = PostConfirmation::where('user_id', $user->id)->where('post_id', $post->post_id)->first();

        if ($existing) {
            $existing->delete();
            $confirmed = false;
        } else {
            PostConfirmation::createOrFirst(['user_id' => $user->id, 'post_id' => $post->post_id]);
            $confirmed = true;
        }

        $count = PostConfirmation::where('post_id', $post->post_id)->count();
        $verified = $count >= Post::CONFIRMATIONS_TO_VERIFY;

        if ($verified && $confirmed) {
            $primeraVez = Post::whereKey($post->post_id)->whereNull('verified_at')->update(['verified_at' => now()]) === 1;

            if ($primeraVez && $post->user) {
                $post->user->notify(new PostVerified($post));
            }
        }

        return ['confirmed' => $confirmed, 'count' => $count, 'verified' => $verified];
    }
}
