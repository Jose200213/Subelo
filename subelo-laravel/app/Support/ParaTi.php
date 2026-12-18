<?php

namespace App\Support;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Afinidad por deporte para la pestaña «Para ti» del Inicio.
 *
 * Simple, explicable y sin cajas negras: suma puntos por deporte a partir de la
 * actividad del propio lector (posts propios × 3, comentarios × 2 y votos positivos
 * a posts ajenos × 1; los autovotos nunca cuentan) en UNA sola consulta agregada.
 */
class ParaTi
{
    public const FEED = 'para-ti';

    /** @var list<string> */
    public const FEEDS_VALIDOS = ['', self::FEED, Cercania::FEED, 'following'];

    // Pesos por interacción del lector
    public const PESO_POST = 3;

    public const PESO_COMENTARIO = 2;

    public const PESO_VOTO = 1;

    // Umbral mínimo para salir del arranque en frío (si tampoco sigue a nadie)
    public const MIN_PUNTOS = 5;

    // Cuántos deportes principales entran en «Para ti»
    public const MAX_DEPORTES = 3;

    /**
     * Valida la pestaña contra la lista cerrada; sin sesión siempre cae en «Todos» ('').
     */
    public static function normalizarFeed(mixed $valor, bool $conSesion): string
    {
        if (! $conSesion || ! is_string($valor)) {
            return '';
        }

        return in_array($valor, self::FEEDS_VALIDOS, true) ? $valor : '';
    }

    /**
     * Devuelve los deportes con mayor afinidad del lector (máx. MAX_DEPORTES, con puntos > 0),
     * ordenados por puntuación descendente y, a igualdad, por menor category_id.
     *
     * @return list<array{category_id: int, nombre: string, puntos: int}>
     */
    public static function deportesDe(User $user): array
    {
        return array_slice(self::puntuacionesPorDeporte($user), 0, self::MAX_DEPORTES);
    }

    /**
     * Resumen completo para renderizar la pestaña «Para ti» en 2 consultas fijas:
     * 1) consulta agregada de afinidad por deporte; 2) existencia de seguidos en follows.
     *
     * @return array{
     *     deportes: list<array{category_id: int, nombre: string, puntos: int}>,
     *     total_puntos: int,
     *     sigue_a_alguien: bool,
     *     arranque_en_frio: bool
     * }
     */
    public static function resumenDe(User $user): array
    {
        $todos = self::puntuacionesPorDeporte($user);
        $totalPuntos = 0;
        foreach ($todos as $fila) {
            $totalPuntos += $fila['puntos'];
        }

        $deportes = array_slice($todos, 0, self::MAX_DEPORTES);
        $sigueAAlguien = Follow::where('follower_id', (int) $user->id)->exists();
        $arranqueEnFrio = $totalPuntos < self::MIN_PUNTOS && ! $sigueAAlguien;

        return [
            'deportes' => $deportes,
            'total_puntos' => $totalPuntos,
            'sigue_a_alguien' => $sigueAAlguien,
            'arranque_en_frio' => $arranqueEnFrio,
        ];
    }

    /**
     * UNA sola consulta agregada (UNION ALL de posts, comentarios y votos positivos a posts ajenos)
     * unida a categories para obtener también el nombre sin consultas extra.
     *
     * @return list<array{category_id: int, nombre: string, puntos: int}>
     */
    private static function puntuacionesPorDeporte(User $user): array
    {
        $userId = (int) $user->id;

        $postsPropios = DB::table('posts')
            ->where('user_id', $userId)
            ->groupBy('category_id')
            ->select('category_id')
            ->selectRaw('COUNT(*) * ? AS puntos', [self::PESO_POST]);

        $comentarios = DB::table('comments')
            ->join('posts', 'posts.post_id', '=', 'comments.post_id')
            ->where('comments.user_id', $userId)
            ->groupBy('posts.category_id')
            ->select('posts.category_id')
            ->selectRaw('COUNT(*) * ? AS puntos', [self::PESO_COMENTARIO]);

        // Solo votos positivos a posts de otras personas (los autovotos no suman afinidad)
        $votos = DB::table('votes')
            ->join('posts', 'posts.post_id', '=', 'votes.object_id')
            ->where('votes.user_id', $userId)
            ->where('votes.type', 'POST')
            ->where('votes.value', '>', 0)
            ->whereColumn('posts.user_id', '!=', 'votes.user_id')
            ->groupBy('posts.category_id')
            ->select('posts.category_id')
            ->selectRaw('COUNT(*) * ? AS puntos', [self::PESO_VOTO]);

        $union = $postsPropios->unionAll($comentarios)->unionAll($votos);

        $filas = DB::query()
            ->fromSub($union, 'afinidad')
            ->join('categories', 'categories.category_id', '=', 'afinidad.category_id')
            ->groupBy('afinidad.category_id', 'categories.name')
            ->select('afinidad.category_id', 'categories.name')
            ->selectRaw('SUM(afinidad.puntos) AS puntos')
            ->havingRaw('SUM(afinidad.puntos) > 0')
            ->orderByDesc('puntos')
            ->orderBy('afinidad.category_id')
            ->get();

        $resultado = [];
        foreach ($filas as $fila) {
            $resultado[] = [
                'category_id' => (int) $fila->category_id,
                'nombre' => (string) $fila->name,
                'puntos' => (int) $fila->puntos,
            ];
        }

        return $resultado;
    }
}
