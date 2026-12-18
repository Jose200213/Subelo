<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Tu post «Faltan jugadores» ha cubierto todas sus plazas. Lleva post_id: Limpieza la borra con el post.
class TeamComplete extends Notification
{
    use Queueable;

    protected int $postId;

    protected string $postTitle;

    public function __construct(Post $post, protected int $slots)
    {
        $this->postId = $post->post_id;
        $this->postTitle = Str::limit($post->title, 60);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Post::whereKey($this->postId)->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'team-complete',
            'post_id' => $this->postId,
            'message' => "Equipo completo en «{$this->postTitle}»: las {$this->slots} plazas están cubiertas.",
        ];
    }
}
