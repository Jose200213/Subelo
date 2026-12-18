<?php

namespace App\Support\Asistente;

/**
 * Un uso reservado del ayudante: las claves exactas del contador (con su fecha) para poder
 * devolverlo al mismo día en que se reservó.
 */
final class Reserva
{
    public function __construct(
        public readonly string $claveUsuario,
        public readonly string $claveGlobal,
    ) {}
}
