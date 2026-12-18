<?php

namespace Tests;

use Illuminate\Support\Facades\DB;

// Cuenta las consultas SQL que lanza un trozo de código (para detectar N+1)
trait CuentaConsultas
{
    /**
     * Devuelve cuántas consultas se ejecutan dentro de $accion.
     */
    protected function contarConsultas(callable $accion): int
    {
        $consultas = 0;
        $escucha = true;

        DB::listen(function () use (&$consultas, &$escucha) {
            if ($escucha) {
                $consultas++;
            }
        });

        $accion();
        $escucha = false;

        return $consultas;
    }

    /**
     * Comprueba que $accion lanza las mismas consultas antes y después de
     * ejecutar $crecer (que añade más posts, comentarios o usuarios).
     */
    protected function assertConsultasNoCrecen(callable $accion, callable $crecer, ?int $maximo = null): void
    {
        // Pasada de calentamiento: la primera petición rellena cachés de la propia
        // petición (por ejemplo once() en las sanciones del usuario) y contaría de más
        $accion();

        $antes = $this->contarConsultas($accion);
        $crecer();
        $despues = $this->contarConsultas($accion);

        $this->assertSame($antes, $despues, "Las consultas crecen con los datos: {$antes} → {$despues} (posible N+1).");

        if ($maximo !== null) {
            $this->assertLessThanOrEqual($maximo, $despues, "Demasiadas consultas: {$despues} (máximo {$maximo}).");
        }
    }
}
