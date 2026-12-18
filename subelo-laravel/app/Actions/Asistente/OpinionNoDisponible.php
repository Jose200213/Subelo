<?php

namespace App\Actions\Asistente;

use App\Models\User;
use App\Support\Asistente\Cupo;
use RuntimeException;

/**
 * El «Árbitro IA» no ha podido dar una opinión sobre el reporte. Mensaje claro para el
 * moderador (sin detalles técnicos) y motivo para decidir si se bloquea temporalmente.
 */
class OpinionNoDisponible extends RuntimeException
{
    public const INACTIVO = 'inactivo';

    public const SIN_CONTENIDO = 'sin-contenido';

    public const MENSAJE_PRIVADO = 'mensaje-privado';

    public const LIMITE_USUARIO = 'limite-usuario';

    public const LIMITE_GLOBAL = 'limite-global';

    public const AGOTADO = 'agotado';

    public const FALLO = 'fallo';

    public const RESPUESTA = 'respuesta';

    public function __construct(public readonly string $motivo, string $mensaje)
    {
        parent::__construct($mensaje);
    }

    public static function inactivo(): self
    {
        return new self(self::INACTIVO, 'El árbitro IA no está disponible ahora mismo.');
    }

    public static function sinContenido(): self
    {
        return new self(self::SIN_CONTENIDO, 'El contenido reportado ya no existe; revísalo directamente en la cola.');
    }

    // Un mensaje privado nunca sale de la web: quien reportó aceptó que lo vea el equipo de moderación, no un servicio externo
    public static function mensajePrivado(): self
    {
        return new self(self::MENSAJE_PRIVADO, 'Los mensajes privados no se envían a la IA; revísalo tú directamente.');
    }

    public static function limiteUsuario(?User $user = null): self
    {
        $n = $user ? Cupo::limitePara($user) : Cupo::limiteModeracion();

        return new self(
            self::LIMITE_USUARIO,
            'Ya has usado las funciones de IA '.$n.' '.($n === 1 ? 'vez' : 'veces').' hoy. Puedes resolver el reporte directamente.',
        );
    }

    public static function limiteGlobal(): self
    {
        return new self(self::LIMITE_GLOBAL, 'Las funciones de IA han llegado a su límite de hoy; resuelve el reporte a tu criterio.');
    }

    public static function agotado(): self
    {
        return new self(self::AGOTADO, 'El servicio de IA está en pausa temporal por límite de cuota; inténtalo más tarde.');
    }

    public static function fallo(): self
    {
        return new self(self::FALLO, 'No se ha podido obtener la opinión ahora mismo; inténtalo de nuevo o resuélvelo manualmente.');
    }

    public static function respuesta(): self
    {
        return new self(self::RESPUESTA, 'La IA no devolvió una valoración clara esta vez; revisa el contenido directamente.');
    }

    public function bloquea(): bool
    {
        return in_array($this->motivo, [self::INACTIVO, self::LIMITE_USUARIO, self::LIMITE_GLOBAL, self::AGOTADO], true);
    }
}
