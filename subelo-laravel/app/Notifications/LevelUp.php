<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Has subido de nivel (Reputacion::NIVELES) con un voto recibido. Solo subidas. Lleva el post
// del voto (post_id) para que Limpieza la borre con él, como el resto de avisos de contenido.
class LevelUp extends Notification
{
    use Queueable;

    /**
     * @param  array{slug: string, nombre: string, minimo: int, icono: string}  $nivel
     */
    public function __construct(protected array $nivel, protected int $puntos, protected ?int $postId = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'kind' => 'level-up',
            'level' => $this->nivel['slug'],
            'level_name' => $this->nivel['nombre'],
            'level_icon' => $this->nivel['icono'],
            'points' => $this->puntos,
            'post_id' => $this->postId,
            // Enlace propio: el post del voto o, si no lo hay, la reputación del perfil
            'url' => $this->postId
                ? route('post.show', $this->postId)
                : route('users.show', $notifiable->username).'#reputacion',
            'message' => "¡Subes a {$this->nivel['nombre']}! Ya tienes {$this->puntos} puntos de reputación.",
        ];
    }
}
