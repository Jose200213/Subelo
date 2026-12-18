<?php

namespace App\Notifications;

use App\Models\Comment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PostCommented extends Notification
{
    use Queueable;

    // Solo datos simples (no el modelo Comment)
    protected int $commentId;

    protected int $postId;

    protected string $authorUsername;

    public function __construct(Comment $comment)
    {
        $this->commentId = $comment->comment_id;
        $this->postId = $comment->post_id;
        $this->authorUsername = $comment->user->username;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // No avisar de un comentario que ya se ha borrado
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Comment::whereKey($this->commentId)->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'post_id' => $this->postId,
            'comment_id' => $this->commentId,
            'message' => "{$this->authorUsername} ha comentado tu post.",
        ];
    }
}
