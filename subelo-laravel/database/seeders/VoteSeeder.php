<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Database\Seeder;

class VoteSeeder extends Seeder
{
    /**
     * Votos repartidos de forma determinista (siempre los mismos) para que la
     * portada tenga posts más y menos votados. Nadie se vota a sí mismo.
     * Idempotente: respeta la clave única (usuario, tipo, elemento).
     */
    public function run(): void
    {
        // Solo votan las cuentas del seeder y solo en su propio contenido
        $votantes = User::whereIn('email', UserSeeder::SEEDED_EMAILS)->orderBy('id')->get();
        $ids = $votantes->pluck('id');

        foreach (Post::whereIn('user_id', $ids)->orderBy('post_id')->get() as $i => $post) {
            foreach ($votantes as $j => $votante) {
                // Unos posts reciben casi todos los votos y otros casi ninguno
                if ($votante->id !== $post->user_id && ($i * 3 + $j) % 4 !== 0 && ($i + $j) % 5 !== 0) {
                    $this->votar($votante, 'POST', $post->post_id, $post->creation_date);
                }
            }
        }

        foreach (Comment::whereIn('user_id', $ids)->orderBy('comment_id')->get() as $i => $comment) {
            foreach ($votantes as $j => $votante) {
                if ($votante->id !== $comment->user_id && ($i + $j) % 3 === 0) {
                    $this->votar($votante, 'COMMENT', $comment->comment_id, $comment->creation_date);
                }
            }
        }
    }

    private function votar(User $votante, string $type, int $objectId, $fecha): void
    {
        Vote::firstOrCreate(
            ['user_id' => $votante->id, 'type' => $type, 'object_id' => $objectId],
            ['value' => 1, 'vote_date' => $fecha->copy()->addHours(5)->min(now())],
        );
    }
}
