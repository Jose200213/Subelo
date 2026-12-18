<?php

namespace App\Notifications;

use App\Models\Vote;

/**
 * Lógica común de PostVoted y CommentVoted.
 *
 * Guarda solo datos simples (no el modelo Vote). Las notificaciones se envían
 * en el acto (sin cola): no hace falta queue:listen para que lleguen.
 */
trait NotificaVotoUnaVez
{
    protected int $voteId;

    protected string $voteType;

    protected int $objectId;

    protected int $voterId;

    protected string $voterUsername;

    protected function guardarVoto(Vote $vote): void
    {
        $this->voteId = $vote->vote_id;
        $this->voteType = strtoupper($vote->type);
        $this->objectId = $vote->object_id;
        $this->voterId = $vote->user_id;
        $this->voterUsername = $vote->user->username;
    }

    /**
     * Se ejecuta justo antes de guardar la notificación: solo se envía si el
     * voto sigue existiendo y es la primera vez que este
     * usuario vota este elemento (votar, quitar y volver a votar no es spam).
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $sigueVotado = Vote::where('user_id', $this->voterId)
            ->where('type', $this->voteType)
            ->where('object_id', $this->objectId)
            ->exists();

        $yaAvisado = $notifiable->notifications()
            ->where('type', static::class)
            ->where('data->voter_id', $this->voterId)
            ->where('data->object_id', $this->objectId)
            ->exists();

        return $sigueVotado && ! $yaAvisado;
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    protected function datosVoto(int $postId, string $mensaje): array
    {
        return [
            'type' => $this->voteType,
            'object_id' => $this->objectId,
            'post_id' => $postId,
            'vote_id' => $this->voteId,
            'voter_id' => $this->voterId,
            'message' => $mensaje,
        ];
    }
}
