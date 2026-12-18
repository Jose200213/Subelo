<?php

namespace App\Support\Asistente;

use App\Livewire\Forms\PostForm;

/**
 * Lo que devuelve el ayudante: un título sugerido (puede faltar) y el cuerpo en Markdown.
 *
 * Todo lo que llega de Google se trata como texto no fiable: el cuerpo se normaliza y se recorta al
 * máximo de un post; el título se deja en una línea, sin comillas que lo envuelvan, y como mucho en
 * TITULO_MAX caracteres. En el editor entra como texto y se pinta, como todo, con App\Support\Markdown.
 */
final class Borrador
{
    // Título sugerido: corto (el campo admite más, pero un título largo no se lee en las filas)
    public const TITULO_MAX = 80;

    private function __construct(
        public readonly ?string $titulo,
        public readonly string $cuerpo,
    ) {}

    public static function de(?string $titulo, string $cuerpo): self
    {
        return new self(self::limpiarTitulo($titulo), self::limpiarCuerpo($cuerpo));
    }

    /**
     * Respuesta con salida estructurada (JSON con «titulo» y «cuerpo»). Si no es JSON, todo el texto
     * es el cuerpo y no hay título. Si es un objeto JSON pero sin cuerpo, null: no hay nada que
     * insertar (meter el JSON en el editor no le sirve a nadie).
     */
    public static function deJson(string $texto): ?self
    {
        $limpio = trim($texto);

        // Por si lo envuelve en un bloque de código (```json … ```)
        if (preg_match('/^```[a-zA-Z]*\s*\n(.*)\n```$/s', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $datos = json_decode($limpio, true);

        if (! is_array($datos) || array_is_list($datos)) {
            return self::de(null, $texto);
        }

        $cuerpo = is_string($datos['cuerpo'] ?? null) ? $datos['cuerpo'] : '';

        if (trim($cuerpo) === '') {
            return null;
        }

        return self::de(is_string($datos['titulo'] ?? null) ? $datos['titulo'] : null, $cuerpo);
    }

    private static function limpiarCuerpo(string $texto): string
    {
        $texto = trim(str_replace(["\r\n", "\r"], "\n", $texto));

        // Un bloque de código que envuelva el borrador entero se quita (```markdown … ```)
        if (preg_match('/^```[a-zA-Z]*\n(.*)\n```$/s', $texto, $m)) {
            $texto = trim($m[1]);
        }

        return mb_substr($texto, 0, PostForm::MAX_CONTENT);
    }

    private static function limpiarTitulo(?string $titulo): ?string
    {
        if ($titulo === null) {
            return null;
        }

        // Una línea, sin almohadillas de Markdown delante ni comillas que lo envuelvan
        $titulo = trim(preg_replace('/\s+/u', ' ', $titulo));
        $titulo = ltrim($titulo, '# ');
        $titulo = trim(preg_replace('/^["\'«“‘]+|["\'»”’]+$/u', '', $titulo));

        if ($titulo === '') {
            return null;
        }

        return mb_strlen($titulo) > self::TITULO_MAX
            ? rtrim(mb_substr($titulo, 0, self::TITULO_MAX - 1)).'…'
            : $titulo;
    }
}
