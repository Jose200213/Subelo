<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Alguien ha respondido a tu comentario. Va al autor del comentario al que se respondió de verdad
// (en el último nivel la respuesta se guarda al lado, pero el aviso es para él). Lleva post_id y
// comment_id (la respuesta): Limpieza la borra con el post o con la respuesta.
class CommentReplied extends Notification
{
    use Queueable;

    // Solo datos simples (no los modelos)
    protected int $postId;

    protected int $commentId;

    protected int $repliedId;

    protected string $authorUsername;

    public function __construct(Comment $reply, Comment $replied, User $author)
    {
        $this->postId = $reply->post_id;
        $this->commentId = $reply->comment_id;
        $this->repliedId = $replied->comment_id;
        $this->authorUsername = $author->username;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // No avisar de una respuesta que ya se ha borrado
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Comment::whereKey($this->commentId)->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'reply',
            'post_id' => $this->postId,
            'comment_id' => $this->commentId,
            'replied_id' => $this->repliedId,
            'url' => route('post.show', $this->postId).'#comentario-'.$this->commentId,
            'message' => "{$this->authorUsername} ha respondido a tu comentario.",
        ];
    }
}
