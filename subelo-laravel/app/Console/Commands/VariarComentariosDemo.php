<?php

namespace App\Console\Commands;

use App\Support\Demo\VariadorComentarios;
use Illuminate\Console\Command;

/**
 * Elimina comentarios artificiales o repetidos en cuentas de demo sin tocar
 * cuentas reales; si alguno tiene respuestas o reportes, lo sustituye por una
 * frase completa y natural. Idempotente.
 */
class VariarComentariosDemo extends Command
{
    protected $signature = 'demo:variar';

    protected $description = 'Limpia comentarios repetidos o artificiales en cuentas de demo sin tocar cuentas reales';

    public function handle(): int
    {
        $res = VariadorComentarios::ejecutar();

        if ($res['eliminados'] === 0 && $res['sustituidos'] === 0) {
            $this->info("Sin repeticiones ni comentarios artificiales ({$res['revisados']} comentarios de demo revisados).");

            return self::SUCCESS;
        }

        $this->info(
            "Limpieza completada: {$res['eliminados']} eliminados y {$res['sustituidos']} sustituidos "
            ."(sobre {$res['revisados']} comentarios de demo)."
        );

        return self::SUCCESS;
    }
}
