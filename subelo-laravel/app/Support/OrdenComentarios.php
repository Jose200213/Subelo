<?php

namespace App\Support;

// Lista cerrada de órdenes válidos para los comentarios de primer nivel de un post.
class OrdenComentarios
{
    public const MEJORES = 'mejores';

    public const RECIENTES = 'recientes';

    public const ANTIGUOS = 'antiguos';

    public const POR_DEFECTO = self::MEJORES;

    /** @var array<string, string> */
    public const OPCIONES = [
        self::MEJORES => 'Mejores',
        self::RECIENTES => 'Recientes',
        self::ANTIGUOS => 'Antiguos',
    ];

    // Devuelve una clave válida de la lista cerrada; cualquier otro valor cae en «mejores»
    public static function normalizar(mixed $valor): string
    {
        return is_string($valor) && array_key_exists($valor, self::OPCIONES)
            ? $valor
            : self::POR_DEFECTO;
    }

    /**
     * @return array<string, string>
     */
    public static function opciones(): array
    {
        return self::OPCIONES;
    }

    public static function etiqueta(string $orden): string
    {
        return self::OPCIONES[self::normalizar($orden)];
    }
}
