<?php

namespace App\Actions\Seasons;

use App\Models\Season;
use App\Models\SeasonResult;
use App\Notifications\SeasonTrophy;
use App\Support\Temporada;
use App\Support\Temporadas;
use Illuminate\Support\Facades\DB;

/**
 * Cierra una temporada terminada: crea su fila si hace falta, guarda los tres primeros (o los que
 * haya con puntos; un mes sin votos queda cerrado sin podio) y avisa a cada ganador con UN
 * SeasonTrophy.
 *
 * Idempotente: todo va en una transacción con la fila de la temporada bloqueada y solo actúa si no
 * estaba cerrada. Los avisos son solo de base de datos y se guardan en la misma transacción: o se
 * cierra con sus avisos, o no se cierra (y la siguiente ejecución lo vuelve a intentar).
 */
class CloseSeason
{
    /**
     * @return array{season: ?Season, closed: bool} closed = la ha cerrado esta llamada
     */
    public function handle(Temporada $temporada, bool $avisar = true): array
    {
        // La temporada en curso (o una futura) no se cierra
        if (! $temporada->haTerminado()) {
            return ['season' => null, 'closed' => false];
        }

        return DB::transaction(function () use ($temporada, $avisar) {
            $fila = Season::createOrFirst(
                ['year' => $temporada->año, 'month' => $temporada->mes],
                [
                    'name' => $temporada->nombre(),
                    'starts_at' => $temporada->inicio(),
                    'ends_at' => $temporada->fin(),
                ],
            );
            $season = Season::whereKey($fila->id)->lockForUpdate()->firstOrFail();

            if ($season->closed_at !== null) {
                return ['season' => $season, 'closed' => false];
            }

            // Ranking de la temporada: sin baneados ni usuarios sin puntos (Temporadas::ranking)
            $podio = Temporadas::ranking($temporada, 3);

            foreach ($podio->values() as $i => $ganador) {
                SeasonResult::create([
                    'season_id' => $season->id,
                    'user_id' => $ganador->id,
                    'position' => $i + 1,
                    'points' => $ganador->puntos,
                ]);
            }

            $season->forceFill(['closed_at' => now()])->save();

            if ($avisar) {
                foreach ($podio->values() as $i => $ganador) {
                    // El ranking ya deja fuera a los baneados; se vuelve a mirar por si acaso
                    if (! $ganador->isBanned()) {
                        $ganador->notify(new SeasonTrophy($season, $i + 1, $ganador->puntos));
                    }
                }
            }

            return ['season' => $season->load('results.user'), 'closed' => true];
        });
    }
}
