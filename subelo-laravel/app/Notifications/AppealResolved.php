<?php

namespace App\Notifications;

use App\Models\Appeal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso al usuario que apeló: su apelación se ha aceptado o rechazado.
// El texto depende de cómo está la suspensión en ese momento, para no decir
// «sigue hasta» una fecha pasada ni «se ha levantado» algo que ya había terminado.
class AppealResolved extends Notification
{
    use Queueable;

    // Datos simples (no el modelo)
    protected bool $accepted;

    protected ?string $note;

    // 'lifted' (se levantó), 'active' (sigue en vigor) o 'ended' (ya había terminado sola)
    protected string $suspension;

    protected ?string $expiresAt;

    public function __construct(Appeal $appeal)
    {
        $sanction = $appeal->sanction;

        $this->accepted = $appeal->status === 'ACCEPTED';
        $this->note = $appeal->resolution_note;
        $this->expiresAt = $sanction?->expires_at?->format('d/m/Y H:i');
        $this->suspension = match (true) {
            $sanction?->revoked_at !== null => 'lifted',
            (bool) $sanction?->isActive() => 'active',
            default => 'ended',
        };
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $message = match (true) {
            $this->accepted && $this->suspension === 'ended' => 'Tu apelación ha sido aceptada. Tu suspensión ya había terminado: puedes participar con normalidad.',
            $this->accepted => 'Tu apelación ha sido aceptada: se ha levantado tu suspensión y ya puedes volver a participar.',
            $this->suspension === 'active' => 'Tu apelación ha sido revisada y rechazada: la suspensión sigue hasta el '.$this->expiresAt.'.',
            $this->suspension === 'lifted' => 'Tu apelación ha sido revisada y rechazada, pero tu suspensión ya está levantada: puedes participar con normalidad.',
            default => 'Tu apelación ha sido revisada y rechazada. Tu suspensión ya terminó: puedes participar con normalidad.',
        };

        if ($this->note !== null) {
            $message .= " Nota del equipo: «{$this->note}»";
        }

        return [
            'kind' => 'appeal-resolved',
            'accepted' => $this->accepted,
            'url' => route('notifications.index'),
            'message' => $message,
        ];
    }
}
