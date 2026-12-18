<?php

namespace App\Notifications;

use App\Models\Vote;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PostVoted extends Notification
{
    use NotificaVotoUnaVez;
    use Queueable;

    public function __construct(Vote $vote)
    {
        $this->guardarVoto($vote);
    }

    public function toDatabase(object $notifiable): array
    {
        return $this->datosVoto($this->objectId, "{$this->voterUsername} ha votado tu post.");
    }
}
