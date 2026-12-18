<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Alguien te ha mencionado (@usuario) en un post o en un comentario. Solo en la campana.
// Lleva post_id (y comment_id si es un comentario): Limpieza lo borra con el contenido.
class UserMentioned extends Notification
{
    use Queueable;

    // Solo datos simples (no los modelos)
    protected int $postId;

    protected ?int $commentId;

    protected string $postTitle;

    protected int $authorId;

    protected string $authorUsername;

    public function __construct(Post|Comment $content, User $author)
    {
        $post = $content instanceof Post ? $content : $content->post;

        $this->postId = $post->post_id;
        $this->commentId = $content instanceof Comment ? $content->comment_id : null;
        $this->postTitle = Str::limit($post->title, 60);
        $this->authorId = $author->id;
        $this->authorUsername = $author->username;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // No avisar de algo que ya se ha borrado
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->commentId !== null
            ? Comment::whereKey($this->commentId)->exists()
            : Post::whereKey($this->postId)->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        $donde = $this->commentId !== null ? "un comentario de «{$this->postTitle}»" : "«{$this->postTitle}»";
        $url = route('post.show', $this->postId).($this->commentId !== null ? '#comentario-'.$this->commentId : '');

        return [
            'kind' => 'mention',
            'post_id' => $this->postId,
            'comment_id' => $this->commentId,
            'author_id' => $this->authorId,
            'url' => $url,
            'message' => "{$this->authorUsername} te ha mencionado en {$donde}.",
        ];
    }
}
