<?php

namespace App\Console\Commands;

use App\Actions\Seasons\CloseSeason;
use App\Models\Season;
use App\Support\Temporada;
use Illuminate\Console\Command;

/**
 * Cierra las temporadas terminadas: la del mes anterior y cualquier otra que ya tenga fila y haya
 * acabado sin cerrarse. Programado a diario (routes/console.php): el día 1 cierra el mes que acaba de
 * terminar y el resto de días no hace nada; si un día no se ejecuta, lo hace el siguiente.
 * Re-ejecutarlo no repite nada (CloseSeason es idempotente).
 *
 * No recupera todos los meses desde el primer voto: en una base con historia, la primera ejecución
 * repartiría trofeos de meses muy antiguos.
 */
class CerrarTemporadas extends Command
{
    protected $signature = 'temporadas:cerrar';

    protected $description = 'Cierra las temporadas terminadas, guarda su podio y avisa a los ganadores';

    public function handle(CloseSeason $cerrar): int
    {
        $pendientes = Season::whereNull('closed_at')
            ->where('ends_at', '<=', now())
            ->get()
            ->map(fn (Season $season) => $season->temporada())
            ->push(Temporada::actual()->anterior())
            ->unique(fn (Temporada $temporada) => $temporada->slug())
            ->sortBy(fn (Temporada $temporada) => $temporada->slug());

        foreach ($pendientes as $temporada) {
            $resultado = $cerrar->handle($temporada);

            if (! $resultado['closed']) {
                $this->line("{$temporada->nombreCompleto()}: ya estaba cerrada.");

                continue;
            }

            $podio = $resultado['season']->results->map(fn ($r) => "{$r->position}.º {$r->user->username} ({$r->points})");
            $this->info("{$temporada->nombreCompleto()}: cerrada. ".($podio->isEmpty() ? 'Sin votos: sin podio.' : 'Podio: '.$podio->implode(', ')));
        }

        return self::SUCCESS;
    }
}
