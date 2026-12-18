<?php

namespace App\Notifications;

use App\Models\Sanction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso al usuario sancionado con el tipo, el motivo y, si la hay, la fecha de fin
class UserSanctioned extends Notification
{
    use Queueable;

    protected string $type;

    protected string $reason;

    protected ?string $expiresAt;

    public function __construct(Sanction $sanction)
    {
        $this->type = $sanction->sanction_type;
        $this->reason = $sanction->reason;
        $this->expiresAt = $sanction->expires_at?->format('d/m/Y H:i');
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = match ($this->type) {
            'WARNING' => "Has recibido un aviso de moderación: {$this->reason}",
            'SUSPENSION' => "Tu cuenta está suspendida hasta el {$this->expiresAt}: {$this->reason}",
            default => "Tu cuenta ha sido baneada: {$this->reason}",
        };

        return [
            'kind' => 'sanction',
            'sanction_type' => $this->type,
            'url' => route('notifications.index'),
            'message' => $message,
        ];
    }
}
