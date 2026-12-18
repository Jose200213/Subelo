<?php

namespace App\Notifications;

use App\Models\Sanction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso al usuario cuando un admin le levanta una sanción antes de tiempo
class SanctionLifted extends Notification
{
    use Queueable;

    // Datos simples (no el modelo)
    protected string $type;

    public function __construct(Sanction $sanction)
    {
        $this->type = $sanction->sanction_type;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = match ($this->type) {
            'WARNING' => 'Un administrador ha retirado un aviso de moderación de tu historial.',
            'SUSPENSION' => 'Un administrador ha levantado tu suspensión: ya puedes volver a participar.',
            default => 'Un administrador ha levantado tu baneo: ya puedes volver a participar.',
        };

        return [
            'kind' => 'sanction-lifted',
            'sanction_type' => $this->type,
            'url' => route('notifications.index'),
            'message' => $message,
        ];
    }
}
