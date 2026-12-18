<?php

namespace App\Notifications;

use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Alguien se apunta a tu post «Faltan jugadores». Lleva post_id y user_id (quien se apunta):
// Limpieza la borra con el post o con ese usuario. Como los votos, avisa solo la primera vez:
// bajarse y volver a apuntarse no repite el aviso.
class PlayerSignedUp extends Notification
{
    use Queueable;

    protected int $postId;

    protected string $postTitle;

    protected int $playerId;

    protected string $username;

    public function __construct(Post $post, User $player, protected int $count, protected int $slots)
    {
        $this->postId = $post->post_id;
        $this->postTitle = Str::limit($post->title, 60);
        $this->playerId = $player->id;
        $this->username = $player->username;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        $yaAvisado = $notifiable->notifications()
            ->where('type', static::class)
            ->where('data->post_id', $this->postId)
            ->where('data->user_id', $this->playerId)
            ->exists();

        return ! $yaAvisado && Post::whereKey($this->postId)->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'signup',
            'post_id' => $this->postId,
            'user_id' => $this->playerId,
            'message' => "{$this->username} se apunta a «{$this->postTitle}» ({$this->count} de {$this->slots} plazas).",
        ];
    }
}
