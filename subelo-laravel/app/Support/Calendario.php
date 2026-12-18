<?php

namespace App\Support;

use App\Models\Post;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Convocatoria como evento de calendario (.ics, RFC 5545), para «Añadir al calendario».
 *
 * - Líneas terminadas en CRLF y plegadas a 75 octetos (la continuación empieza con un espacio),
 *   sin partir nunca un carácter UTF-8 de varios bytes.
 * - Texto escapado: barra invertida, punto y coma, coma y saltos de línea.
 * - Horas en UTC (sufijo Z): match_at se guarda en Europe/Madrid y aquí se convierte; así ningún
 *   calendario tiene que conocer la zona.
 * - UID estable por post (post_id@dominio): volver a importarlo actualiza el evento, no lo duplica.
 */
final class Calendario
{
    private const CRLF = "\r\n";

    private const MAX_OCTETOS = 75;

    public static function evento(Post $post, ?CarbonInterface $ahora = null): string
    {
        $inicio = $post->match_at->copy()->utc();
        $fin = $inicio->copy()->addHours(Post::MATCH_HOURS);
        $url = route('post.show', $post->post_id);

        $plazas = $post->slots ? "{$post->slots} plazas. " : '';

        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Subelo//Convocatorias//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$post->post_id.'@'.self::dominio(),
            'DTSTAMP:'.self::fechaUtc(($ahora ?? now())->copy()->utc()),
            'DTSTART:'.self::fechaUtc($inicio),
            'DTEND:'.self::fechaUtc($fin),
            'SUMMARY:'.self::texto($post->title),
            ...($post->location ? ['LOCATION:'.self::texto($post->location)] : []),
            'DESCRIPTION:'.self::texto("Convocatoria en Súbelo. {$plazas}Apúntate o mira quién va:\n{$url}"),
            'URL:'.$url,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode('', array_map(fn (string $linea) => self::plegar($linea).self::CRLF, $lineas));
    }

    // Nombre del archivo descargado: «convocatoria-<título>.ics», solo ASCII
    public static function nombreArchivo(Post $post): string
    {
        $slug = Str::limit(Str::slug($post->title), 60, '') ?: (string) $post->post_id;

        return 'convocatoria-'.rtrim($slug, '-').'.ics';
    }

    /**
     * Enlace para añadir la convocatoria a Google Calendar con los mismos datos, UTC y duración
     * que el .ics (todos los parámetros codificados con urlencode).
     */
    public static function enlaceGoogle(Post $post): string
    {
        $inicio = $post->match_at->copy()->utc();
        $fin = $inicio->copy()->addHours(Post::MATCH_HOURS);
        $url = route('post.show', $post->post_id);
        $plazas = $post->slots ? "{$post->slots} plazas. " : '';
        $detalles = "Convocatoria en Súbelo. {$plazas}Apúntate o mira quién va:\n{$url}";

        $parametros = [
            'action' => 'TEMPLATE',
            'text' => $post->title,
            'dates' => self::fechaUtc($inicio).'/'.self::fechaUtc($fin),
            'location' => (string) ($post->location ?? ''),
            'details' => $detalles,
        ];

        $consulta = [];
        foreach ($parametros as $clave => $valor) {
            if ($valor === '') {
                continue;
            }
            $consulta[] = $clave.'='.urlencode($valor);
        }

        return 'https://calendar.google.com/calendar/render?'.implode('&', $consulta);
    }

    /**
     * Escapa un valor TEXT (RFC 5545 §3.3.11). La barra invertida va primero para no escapar
     * dos veces las que añaden los demás; los saltos (CRLF, CR o LF) pasan a «\n».
     */
    public static function texto(string $valor): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\r", "\n"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'],
            $valor,
        );
    }

    /**
     * Pliega una línea a 75 octetos (RFC 5545 §3.1): la primera lleva hasta 75 y cada continuación
     * empieza con un espacio y lleva hasta 74 más. Corta entre caracteres, nunca dentro de uno.
     */
    public static function plegar(string $linea): string
    {
        if (strlen($linea) <= self::MAX_OCTETOS) {
            return $linea;
        }

        $trozos = [];
        $actual = '';
        $limite = self::MAX_OCTETOS;

        foreach (mb_str_split($linea, 1, 'UTF-8') as $caracter) {
            if (strlen($actual) + strlen($caracter) > $limite) {
                $trozos[] = $actual;
                $actual = '';
                $limite = self::MAX_OCTETOS - 1;
            }
            $actual .= $caracter;
        }
        $trozos[] = $actual;

        return implode(self::CRLF.' ', $trozos);
    }

    private static function fechaUtc(CarbonInterface $fecha): string
    {
        return $fecha->format('Ymd\THis\Z');
    }

    private static function dominio(): string
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'subelo.local';
    }
}
