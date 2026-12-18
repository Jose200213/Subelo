<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\HtmlString;

/**
 * Menciones @usuario en posts y comentarios.
 *
 * Una mención es «@» + un username válido (3-30 letras, cifras, «_» o «-», como en el
 * registro) que no va pegado a una palabra (así «ana@correo.com» no cuenta). De cada
 * texto cuentan solo las MAX primeras distintas, sin distinguir mayúsculas: esas se
 * enlazan (si el usuario existe) y esas se avisan.
 *
 * Para pintar una página se resuelven todas sus menciones (post y comentarios) en UNA
 * consulta con resolver(); sin ninguna «@» candidata, no se consulta nada.
 */
final class Menciones
{
    public const MAX = 5;

    // Sin letra, cifra, «_», «-», «.», «/» ni otra «@» justo antes; sin seguir el nombre después
    public const PATRON = '/(?<![A-Za-z0-9_\-.\/@])@([A-Za-z0-9_\-]{3,30})(?![A-Za-z0-9_\-])/';

    /**
     * Usernames mencionados en el texto, en el orden en que salen, sin repetir y como mucho MAX.
     *
     * @return list<string>
     */
    public static function extraer(?string $texto): array
    {
        if ($texto === null || ! str_contains($texto, '@')) {
            return [];
        }

        preg_match_all(self::PATRON, $texto, $coincidencias);

        $vistos = [];
        foreach ($coincidencias[1] as $nombre) {
            $clave = mb_strtolower($nombre);
            $vistos[$clave] ??= $nombre;
            if (count($vistos) === self::MAX) {
                break;
            }
        }

        return array_values($vistos);
    }

    /**
     * Usernames que existen de entre los mencionados en estos textos: [minúsculas => username].
     * Una consulta para todos los textos (o ninguna si no hay candidatos).
     *
     * @param  iterable<string|null>  $textos
     * @return array<string, string>
     */
    public static function resolver(iterable $textos): array
    {
        $candidatos = [];
        foreach ($textos as $texto) {
            foreach (self::extraer($texto) as $nombre) {
                $candidatos[mb_strtolower($nombre)] = $nombre;
            }
        }

        if ($candidatos === []) {
            return [];
        }

        return User::query()
            ->whereIn('username', array_values($candidatos))
            ->pluck('username')
            ->mapWithKeys(fn (string $username) => [mb_strtolower($username) => $username])
            ->all();
    }

    /**
     * De los usuarios ya resueltos para toda la página, solo los que menciona este texto
     * (lo que necesita cada comentario: así no viaja la lista entera en cada uno).
     *
     * @param  array<string, string>  $conocidos  Lo que devuelve resolver()
     * @return array<string, string>
     */
    public static function de(?string $texto, array $conocidos): array
    {
        return array_intersect_key($conocidos, array_flip(array_map('mb_strtolower', self::extraer($texto))));
    }

    /**
     * ¿Es una mención que se enlaza? (de las MAX primeras del texto y de un usuario que existe)
     *
     * @param  array<string, string>  $conocidos  Lo que devuelve resolver()
     */
    public static function enlace(string $nombre, array $conocidos): ?string
    {
        $username = $conocidos[mb_strtolower($nombre)] ?? null;

        return $username === null ? null : route('users.show', $username);
    }

    /**
     * Texto plano (comentarios) con las menciones enlazadas. Todo el texto se escapa
     * antes de enlazar: lo único que se añade es el <a> de cada mención conocida.
     *
     * @param  array<string, string>  $conocidos  Lo que devuelve resolver()
     */
    public static function enlazarTexto(?string $texto, array $conocidos): HtmlString
    {
        $texto = (string) $texto;
        $validas = array_map('mb_strtolower', self::extraer($texto));

        // Se recorre el texto original y se escapa cada trozo: así el patrón nunca ve entidades HTML
        $html = '';
        $desde = 0;
        preg_match_all(self::PATRON, $texto, $coincidencias, PREG_OFFSET_CAPTURE);

        foreach ($coincidencias[0] as $i => [$completa, $posicion]) {
            $nombre = $coincidencias[1][$i][0];
            $url = in_array(mb_strtolower($nombre), $validas, true) ? self::enlace($nombre, $conocidos) : null;

            if ($url === null) {
                continue;
            }

            $html .= e(substr($texto, $desde, $posicion - $desde));
            $html .= self::etiqueta($url, $conocidos[mb_strtolower($nombre)]);
            $desde = $posicion + strlen($completa);
        }

        return new HtmlString($html.e(substr($texto, $desde)));
    }

    public static function etiqueta(string $url, string $username): string
    {
        return '<a href="'.e($url).'" class="mention">@'.e($username).'</a>';
    }
}
