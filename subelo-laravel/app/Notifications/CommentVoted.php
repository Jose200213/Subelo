<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Vote;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class CommentVoted extends Notification
{
    use NotificaVotoUnaVez;
    use Queueable;

    // Post al que pertenece el comentario (para enlazar la notificación)
    protected int $postId;

    public function __construct(Vote $vote)
    {
        $this->guardarVoto($vote);
        $this->postId = Comment::whereKey($this->objectId)->value('post_id') ?? 0;
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->datosVoto($this->postId, "{$this->voterUsername} ha votado tu comentario.");
    }
}
