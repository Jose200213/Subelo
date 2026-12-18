<?php

namespace App\Notifications;

use App\Models\Season;
use App\Models\SeasonResult;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Has terminado en el podio de una temporada (oro, plata o bronce). Una por ganador y temporada:
// la envía CloseSeason solo al cerrarla (re-ejecutar el cierre no la repite).
class SeasonTrophy extends Notification
{
    use Queueable;

    public function __construct(protected Season $season, protected int $posicion, protected int $puntos) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $trofeo = SeasonResult::TROFEOS[$this->posicion];
        $temporada = $this->season->temporada();
        $unidad = $this->puntos === 1 ? 'punto' : 'puntos';

        return [
            'kind' => 'season-trophy',
            'season_id' => $this->season->id,
            'position' => $this->posicion,
            'trophy' => $trofeo['slug'],
            'points' => $this->puntos,
            'url' => route('seasons.show', $temporada->slug()),
            'message' => "¡Trofeo de {$trofeo['nombre']}! Terminas {$trofeo['puesto']} en la {$temporada->nombreCompleto()} con {$this->puntos} {$unidad}.",
        ];
    }
}
