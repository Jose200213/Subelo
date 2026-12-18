<?php

namespace App\Console\Commands;

use App\Support\PartidosDemo;
use Illuminate\Console\Command;

/**
 * Lleva a la semana siguiente las convocatorias de demo que ya se han jugado (ver PartidosDemo).
 * Programado a diario en routes/console.php; re-ejecutarlo no cambia nada si no hay pasadas.
 */
class RenovarPartidosDemo extends Command
{
    protected $signature = 'demo:partidos';

    protected $description = 'Pasa a la semana siguiente las convocatorias de demo ya jugadas';

    public function handle(): int
    {
        $movidas = PartidosDemo::renovar();
        $refrescadas = PartidosDemo::renovarPublicaciones();

        $this->info($movidas ? "Convocatorias de demo movidas: {$movidas}." : 'No había convocatorias de demo jugadas.');
        if ($refrescadas > 0) {
            $this->info("Publicaciones de demo renovadas para el mapa: {$refrescadas}.");
        }

        return self::SUCCESS;
    }
}
