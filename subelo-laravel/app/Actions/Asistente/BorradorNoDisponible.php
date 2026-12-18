<?php

namespace App\Actions\Asistente;

use App\Support\Asistente\Cupo;
use RuntimeException;

/**
 * El ayudante no ha podido dar un borrador. El mensaje es para el usuario (amable y sin
 * detalles técnicos); el motivo, para que la interfaz decida qué estado enseña.
 */
class BorradorNoDisponible extends RuntimeException
{
    // Sin clave (ni modo falso en local)
    public const INACTIVO = 'inactivo';

    // Ha gastado sus usos de hoy
    public const LIMITE_USUARIO = 'limite-usuario';

    // Tope diario de toda la web
    public const LIMITE_GLOBAL = 'limite-global';

    // Google ha respondido 429 (o seguimos en el enfriamiento que dejó)
    public const AGOTADO = 'agotado';

    // 5xx, timeout, red u otro error de Google: se devuelve el uso
    public const FALLO = 'fallo';

    // Respuesta vacía, bloqueada o mal formada: se devuelve el uso
    public const RESPUESTA = 'respuesta';

    public function __construct(public readonly string $motivo, string $mensaje)
    {
        parent::__construct($mensaje);
    }

    public static function inactivo(): self
    {
        return new self(self::INACTIVO, 'El ayudante de crónica no está disponible.');
    }

    public static function limiteUsuario(): self
    {
        $n = Cupo::limiteUsuario();

        return new self(self::LIMITE_USUARIO, 'Ya has usado el ayudante '.$n.' '.($n === 1 ? 'vez' : 'veces')
            .' hoy. Mañana tendrás más; mientras, escribe tú la crónica.');
    }

    public static function limiteGlobal(): self
    {
        return new self(self::LIMITE_GLOBAL, 'El ayudante ha llegado a su límite de hoy; escribe tú la crónica.');
    }

    public static function agotado(): self
    {
        return new self(self::AGOTADO, 'El ayudante ha llegado a su límite por ahora; escribe tú la crónica.');
    }

    public static function fallo(): self
    {
        return new self(self::FALLO, 'No se ha podido generar ahora; inténtalo más tarde.');
    }

    public static function respuesta(): self
    {
        return new self(self::RESPUESTA, 'No ha salido un borrador con esas notas. Prueba a contarlas de otra forma o inténtalo más tarde.');
    }

    /**
     * ¿Deja el botón parado (no tiene sentido volver a intentarlo hoy o en un rato)?
     */
    public function bloquea(): bool
    {
        return in_array($this->motivo, [self::INACTIVO, self::LIMITE_USUARIO, self::LIMITE_GLOBAL, self::AGOTADO], true);
    }
}
