<?php

namespace App\Notifications;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso al autor cuando un moderador o admin borra su post o comentario
class ContentRemoved extends Notification
{
    use Queueable;

    protected string $message;

    protected string $url;

    // Se construye ANTES de borrar/retirar: después el contenido ya no existe
    public function __construct(Post|Comment|Message $content, bool $byReport = false)
    {
        $motivo = $byReport ? ' tras revisar un reporte' : '';

        if ($content instanceof Post) {
            $this->message = "El equipo de moderación ha borrado tu post «{$content->title}»{$motivo}.";
            $this->url = route('notifications.index');
        } elseif ($content instanceof Message) {
            $this->message = "El equipo de moderación ha retirado un mensaje tuyo{$motivo}.";
            $this->url = route('notifications.index');
        } else {
            $titulo = $content->post?->title ?? 'un post';
            $this->message = "El equipo de moderación ha borrado tu comentario en «{$titulo}»{$motivo}.";
            $this->url = $content->post ? route('post.show', $content->post_id) : route('notifications.index');
        }
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Sin post_id ni comment_id: así no se borra en cascada con el contenido
    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'content-removed',
            'url' => $this->url,
            'message' => $this->message,
        ];
    }
}
