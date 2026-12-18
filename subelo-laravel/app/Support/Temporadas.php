<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/**
 * Temporadas: el ranking de un mes. Una capa aparte de la reputación: los puntos globales, el nivel
 * y las medallas no cambian. Puntos de temporada = votos de OTRAS personas a sus posts y comentarios
 * con `vote_date` dentro del mes (la misma consulta que Reputacion, con una ventana de fechas: el
 * autovoto tampoco cuenta aquí).
 */
final class Temporadas
{
    public static function actual(): Temporada
    {
        return Temporada::actual();
    }

    /**
     * Puntos de la temporada de varios usuarios en UNA consulta: [id => puntos] (0 si no tiene).
     *
     * @param  iterable<int>  $userIds
     * @return array<int, int>
     */
    public static function puntos(Temporada $temporada, iterable $userIds): array
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $puntos = Reputacion::puntosPorUsuario($ids, $temporada->inicio(), $temporada->fin())->pluck('puntos', 'user_id');

        return $ids->mapWithKeys(fn ($id) => [$id => (int) ($puntos[$id] ?? 0)])->all();
    }

    /**
     * Los $limite primeros de la temporada, de más a menos puntos, con `puntos` (de la temporada) y
     * `puntos_globales` (para su nivel, que no cambia con la temporada). UNA consulta. Sin baneados
     * (sanción BAN activa) ni usuarios sin puntos en el mes; a igualdad, la cuenta más antigua.
     *
     * @return Collection<int, User>
     */
    public static function ranking(Temporada $temporada, int $limite = 10): Collection
    {
        // Primero sacamos solo los $limite primeros de la temporada (acotado al mes); luego se
        // calcula `puntos_globales` únicamente para esos 10 ganadores en la misma consulta SQL,
        // evitando agregar todo el histórico de votos de toda la comunidad.
        $ganadores = User::query()
            ->joinSub(
                Reputacion::puntosPorUsuario(null, $temporada->inicio(), $temporada->fin()),
                'temporada', 'temporada.user_id', '=', 'users.id',
            )
            ->whereDoesntHave('sanctions', fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'))
            ->orderByDesc('temporada.puntos')
            ->orderBy('users.id')
            ->limit($limite)
            ->select(['users.*', 'temporada.puntos']);

        $votosPosts = '(select count(*) from posts inner join votes on votes.object_id = posts.post_id'
            ." where posts.user_id = top_temporada.id and votes.type = 'POST' and votes.user_id != posts.user_id)";
        $votosComentarios = '(select count(*) from comments inner join votes on votes.object_id = comments.comment_id'
            ." where comments.user_id = top_temporada.id and votes.type = 'COMMENT' and votes.user_id != comments.user_id)";

        return User::query()
            ->fromSub($ganadores, 'top_temporada')
            ->select('top_temporada.*')
            ->selectRaw("({$votosPosts} + {$votosComentarios}) as puntos_globales")
            ->orderByDesc('top_temporada.puntos')
            ->orderBy('top_temporada.id')
            ->get()
            ->each(function (User $user) {
                $user->puntos = (int) $user->puntos;
                $user->puntos_globales = (int) $user->puntos_globales;
            });
    }

    /**
     * Días que quedan de la temporada contando hoy: el último día del mes es 1.
     */
    public static function cuentaAtras(?Temporada $temporada = null): int
    {
        $temporada ??= Temporada::actual();
        $hoy = now(Temporada::ZONA)->startOfDay();

        return max(0, (int) $hoy->diffInDays($temporada->fin()->startOfDay(), false));
    }
}
