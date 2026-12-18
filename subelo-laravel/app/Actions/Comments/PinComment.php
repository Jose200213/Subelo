<?php

namespace App\Actions\Comments;

use App\Models\Comment;
use App\Models\Post;
use Illuminate\Support\Facades\DB;

/**
 * Destacar (fijar) un comentario en su post, o quitarlo. Un post tiene como mucho uno: al fijar
 * se quita el anterior en la misma transacción, con la fila del post bloqueada, así que dos
 * peticiones a la vez no dejan dos destacados. La autorización (CommentPolicy::pin) va antes.
 * No da puntos: el destacado no toca votos ni reputación.
 */
class PinComment
{
    public function pin(Comment $comment): void
    {
        DB::transaction(function () use ($comment) {
            Post::whereKey($comment->post_id)->lockForUpdate()->first();

            Comment::where('post_id', $comment->post_id)
                ->whereNotNull('pinned_at')
                ->whereKeyNot($comment->comment_id)
                ->update(['pinned_at' => null]);

            Comment::whereKey($comment->comment_id)->update(['pinned_at' => now()]);
        });
    }

    public function unpin(Comment $comment): void
    {
        Comment::whereKey($comment->comment_id)->update(['pinned_at' => null]);
    }
}
