<?php

namespace App\Support;

use Illuminate\Support\Str;
use Parsedown;

/**
 * Markdown de los posts. Extiende Parsedown (siempre en modo seguro) para:
 *  - marcar los enlaces de usuarios con rel="nofollow noopener ugc";
 *  - cargar las imágenes de forma diferida;
 *  - bajar un nivel los títulos (# pasa a <h2>), porque el <h1> de la página es el título del post;
 *  - sacar un extracto de texto plano y la imagen de portada para las tarjetas;
 *  - enlazar las menciones @usuario (App\Support\Menciones) si se le pasan los usuarios
 *    que existen: nunca dentro de bloques o trozos de código ni dentro de otro enlace.
 */
class Markdown extends Parsedown
{
    // rel de cualquier enlace escrito por un usuario
    private const LINK_REL = 'nofollow noopener ugc';

    // Ritmo de lectura en pantalla para el «N min de lectura» del post
    public const PALABRAS_POR_MINUTO = 200;

    // Usuarios mencionados que existen ([minúsculas => username]) y las menciones que cuentan en este texto
    private array $menciones = [];

    private array $mencionesValidas = [];

    /**
     * @param  array<string, string>  $menciones  Usuarios que existen, de Menciones::resolver(). Sin ellos
     *                                            (extractos, portada) no se enlaza nada ni se consulta nada.
     */
    public static function toHtml(?string $text, array $menciones = []): string
    {
        $parser = (new static)->setSafeMode(true);

        if ($menciones !== []) {
            $parser->menciones = $menciones;
            $parser->mencionesValidas = array_map('mb_strtolower', Menciones::extraer($text));
            $parser->InlineTypes['@'][] = 'Mention';
            $parser->inlineMarkerList .= '@';
        }

        return self::normalizarJerarquiaTitulos($parser->text((string) $text));
    }

    /**
     * Si el post empieza por ## o ### sin haber usado #, sube sus títulos para
     * que el mayor del cuerpo sea <h2> y no salte de <h1> a <h3> en el detalle.
     */
    private static function normalizarJerarquiaTitulos(string $html): string
    {
        if (! preg_match_all('/<h([2-6])\b/i', $html, $matches)) {
            return $html;
        }

        $min = min(array_map('intval', $matches[1]));
        if ($min <= 2) {
            return $html;
        }

        $desfase = $min - 2;

        return (string) preg_replace_callback(
            '/<(\/?)h([2-6])\b/i',
            fn (array $m) => '<'.$m[1].'h'.max(2, (int) $m[2] - $desfase),
            $html,
        );
    }

    /**
     * Texto plano del principio del post, cortado por palabras ("Leer más" en la portada).
     * Con $separarTitulos = true separa subtítulos (h1-h6) y saltos sin puntuación final
     * para que nunca se peguen al texto siguiente (p. ej. en el cromo «Su mejor post»).
     */
    public static function excerpt(?string $text, int $limit = 280, bool $separarTitulos = false): string
    {
        $html = static::toHtml($text);

        if ($separarTitulos) {
            // Cada subtítulo que no termine ya en puntuación cierra con «: »;
            // los bloques y saltos <br> sin puntuación final se separan con « · ».
            $html = preg_replace_callback('/<h[1-6]\b[^>]*>(.*?)<\/h[1-6]>/is', function (array $match): string {
                $titulo = trim(html_entity_decode(strip_tags($match[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($titulo === '') {
                    return '';
                }
                $cierre = preg_match('/[:.!?…]$/u', $titulo) ? '' : ':';

                return "\n{$titulo}{$cierre} ";
            }, $html);
            $html = preg_replace('/<\/(p|li|blockquote|td|th|tr|pre)>|<br\s*\/?>/i', "\n", $html);
            $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $lineas = array_values(array_filter(
                array_map(fn (string $l) => trim(preg_replace('/\s+/u', ' ', $l)), explode("\n", $plain)),
                fn (string $l) => $l !== '',
            ));
            $plain = '';
            foreach ($lineas as $linea) {
                if ($plain === '') {
                    $plain = $linea;
                } elseif (preg_match('/[.!?…:]$/u', $plain)) {
                    $plain .= ' '.$linea;
                } else {
                    $plain .= ' · '.$linea;
                }
            }
        } else {
            // Un espacio entre bloques para que no se peguen las palabras al quitar las etiquetas
            $html = preg_replace('/<\/(p|h[1-6]|li|blockquote|td|th|tr|pre)>|<br\s*\/?>/i', '$0 ', $html);
            $plain = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $plain = trim(preg_replace('/\s+/u', ' ', $plain));
        }

        if (mb_strlen($plain) <= $limit) {
            return $plain;
        }

        // Corta en el último espacio antes del límite para no partir una palabra
        $cut = mb_substr($plain, 0, $limit);
        $lastSpace = mb_strrpos($cut, ' ');

        return rtrim($lastSpace ? mb_substr($cut, 0, $lastSpace) : $cut, ' ,;:.-·').'…';
    }

    /**
     * Minutos de lectura del post (mínimo 1): palabras del texto ya sin Markdown
     * entre PALABRAS_POR_MINUTO, redondeando hacia arriba.
     */
    public static function readingMinutes(?string $text): int
    {
        $plain = html_entity_decode(strip_tags(static::toHtml($text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $words = preg_match_all('/[\p{L}\p{N}]+/u', $plain);

        return max(1, (int) ceil($words / self::PALABRAS_POR_MINUTO));
    }

    /**
     * URL de la primera imagen del post (solo http/https), o null si no trae ninguna.
     */
    public static function coverImage(?string $text): ?string
    {
        if (! preg_match('/!\[[^\]]*\]\(\s*<?(https?:\/\/[^\s)>]+)/i', (string) $text, $match)) {
            return null;
        }

        return Str::limit($match[1], 2000, '');
    }

    protected function inlineLink($Excerpt)
    {
        $link = $this->withRel(parent::inlineLink($Excerpt));

        // Dentro del texto de un enlace no se enlaza ninguna mención (serían enlaces anidados)
        if ($link !== null) {
            $link['element']['nonNestables'][] = 'Mention';
        }

        return $link;
    }

    /**
     * @usuario → enlace a su perfil, solo si es una de las menciones que cuentan y el usuario existe.
     * Parsedown no pasa por aquí dentro del código (bloques y `trozos`): se quedan como están.
     */
    protected function inlineMention($Excerpt)
    {
        // Lo que va justo antes de la «@» en el texto que queda por leer: si es parte de una palabra,
        // de un correo o de una ruta, no es una mención (ana@correo.com, /@algo)
        $antes = strlen($Excerpt['context']) - strlen($Excerpt['text']);
        if ($antes > 0 && preg_match('/[A-Za-z0-9_\-.\/@]/', $Excerpt['context'][$antes - 1])) {
            return null;
        }

        if (! preg_match('/^@([A-Za-z0-9_\-]{3,30})(?![A-Za-z0-9_\-])/', $Excerpt['text'], $coincidencia)) {
            return null;
        }

        $clave = mb_strtolower($coincidencia[1]);
        $url = in_array($clave, $this->mencionesValidas, true) ? Menciones::enlace($coincidencia[1], $this->menciones) : null;

        if ($url === null) {
            return null;
        }

        return [
            'extent' => strlen($coincidencia[0]),
            'element' => [
                'name' => 'a',
                'text' => '@'.$this->menciones[$clave],
                'attributes' => ['href' => $url, 'class' => 'mention'],
            ],
        ];
    }

    protected function inlineUrl($Excerpt)
    {
        return $this->withRel(parent::inlineUrl($Excerpt));
    }

    protected function inlineUrlTag($Excerpt)
    {
        return $this->withRel(parent::inlineUrlTag($Excerpt));
    }

    protected function inlineImage($Excerpt)
    {
        $image = parent::inlineImage($Excerpt);

        if ($image !== null) {
            // parent::inlineImage copia los atributos del enlace: el rel no pinta nada en un <img>
            unset($image['element']['attributes']['rel']);
            $image['element']['attributes']['loading'] = 'lazy';
            $image['element']['attributes']['decoding'] = 'async';
        }

        return $image;
    }

    protected function blockHeader($Line)
    {
        return $this->demoteHeading(parent::blockHeader($Line));
    }

    protected function blockSetextHeader($Line, ?array $Block = null)
    {
        return $this->demoteHeading(parent::blockSetextHeader($Line, $Block));
    }

    private function withRel(?array $link): ?array
    {
        if ($link !== null && ($link['element']['name'] ?? null) === 'a') {
            $link['element']['attributes']['rel'] = self::LINK_REL;
        }

        return $link;
    }

    // h1 → h2, h2 → h3… (h6 se queda en h6)
    private function demoteHeading(?array $block): ?array
    {
        $name = $block['element']['name'] ?? '';

        if (preg_match('/^h([1-6])$/', $name, $match)) {
            $block['element']['name'] = 'h'.min(6, (int) $match[1] + 1);
        }

        return $block;
    }
}
