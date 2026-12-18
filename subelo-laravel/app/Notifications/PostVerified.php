<?php

namespace App\Notifications;

use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Tu crónica ha llegado a «Resultado verificado». Se envía una sola vez por post
// (lo garantiza posts.verified_at). Lleva post_id: Limpieza la borra con el post.
class PostVerified extends Notification
{
    use Queueable;

    protected int $postId;

    protected string $postTitle;

    public function __construct(Post $post)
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
            'kind' => 'verified',
            'post_id' => $this->postId,
            'message' => "«{$this->postTitle}» ya es Resultado verificado: ".Post::CONFIRMATIONS_TO_VERIFY.' personas confirman que estuvieron allí.',
        ];
    }
}
