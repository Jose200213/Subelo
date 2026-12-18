<?php

namespace App\Notifications;

use App\Models\Appeal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso a quien puede resolverla de que hay una apelación nueva en la cola
class NewAppeal extends Notification
{
    use Queueable;

    // Solo datos simples (no el modelo): la notificación no depende de que la apelación siga existiendo
    protected int $appealId;

    protected string $username;

    public function __construct(Appeal $appeal)
    {
        $this->appealId = $appeal->id;
        $this->username = $appeal->user->username;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Solo si la apelación sigue pendiente
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Appeal::whereKey($this->appealId)->pending()->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        $panel = $notifiable->isAdmin() ? 'admin-panel' : 'moderation-panel';

        return [
            'kind' => 'appeal',
            'appeal_id' => $this->appealId,
            'url' => route($panel).'#apelaciones',
            'message' => "{$this->username} ha apelado su suspensión.",
        ];
    }
}
