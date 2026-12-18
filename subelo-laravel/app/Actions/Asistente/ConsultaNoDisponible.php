<?php

namespace App\Actions\Asistente;

use App\Models\User;
use App\Support\Asistente\Cupo;
use RuntimeException;

/**
 * «Pregunta a Súbelo» no ha podido responder. El mensaje va directo a la persona que consulta
 * (claro y sin detalles técnicos) y el motivo permite a la interfaz elegir el estado adecuado.
 */
class ConsultaNoDisponible extends RuntimeException
{
    public const INACTIVO = 'inactivo';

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
        return new self(self::INACTIVO, '«Pregunta a Súbelo» no está disponible ahora mismo.');
    }

    public static function limiteUsuario(?User $user = null): self
    {
        $n = $user ? Cupo::limitePara($user) : Cupo::limiteUsuario();

        return new self(
            self::LIMITE_USUARIO,
            'Ya has usado las funciones de IA '.$n.' '.($n === 1 ? 'vez' : 'veces').' hoy. Mañana tendrás más usos; mientras, puedes usar el buscador del foro.',
        );
    }

    public static function limiteGlobal(): self
    {
        return new self(self::LIMITE_GLOBAL, 'Las funciones de IA han llegado a su límite de hoy; prueba mañana o usa el buscador del foro.');
    }

    public static function agotado(): self
    {
        return new self(self::AGOTADO, 'El servicio de IA ha llegado a su límite temporal; inténtalo dentro de un rato.');
    }

    public static function fallo(): self
    {
        return new self(self::FALLO, 'No se ha podido consultar ahora mismo; inténtalo de nuevo en unos momentos.');
    }

    public static function respuesta(): self
    {
        return new self(self::RESPUESTA, 'No ha salido una respuesta válida esta vez. Prueba a formular tu pregunta de otra manera.');
    }

    /**
     * ¿Conviene desactivar el botón hasta que pase el límite o el enfriamiento?
     */
    public function bloquea(): bool
    {
        return in_array($this->motivo, [self::INACTIVO, self::LIMITE_USUARIO, self::LIMITE_GLOBAL, self::AGOTADO], true);
    }
}
