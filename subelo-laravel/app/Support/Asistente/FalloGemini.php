<?php

namespace App\Support\Asistente;

use RuntimeException;

/**
 * Lo que puede salir mal al pedir un borrador a Gemini. El mensaje es interno (para el registro
 * no se usa: solo se registran tipo y estado); lo que ve el usuario lo decide GenerarBorrador.
 */
class FalloGemini extends RuntimeException
{
    // 429: cuota agotada (por minuto o por día)
    public const CUOTA = 'cuota';

    // 5xx, timeout, error de red u otro código inesperado (clave mal puesta, modelo que no existe…)
    public const SERVICIO = 'servicio';

    // 200 pero vacía, bloqueada por seguridad, cortada o mal formada
    public const RESPUESTA = 'respuesta';

    public function __construct(
        public readonly string $tipo,
        public readonly ?int $estado = null,
        // Segundos que Google pide esperar (solo en CUOTA, si los dice)
        public readonly ?int $esperar = null,
    ) {
        parent::__construct('Gemini: '.$tipo.($estado ? ' ('.$estado.')' : ''));
    }
}
