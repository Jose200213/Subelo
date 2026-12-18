<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * «Resumen de la jornada»: la portada de los últimos Post::MVP_DAYS días móviles (los mismos
 * que el MVP). Tres piezas:
 *
 * - La crónica de la semana: el MVP (Post::mvpOfWeek, más votos ajenos en esos días).
 * - El debate: el post con más comentarios escritos en esos días (si puede, otro que el MVP).
 * - La figura: quien más votos ha recibido en esos días (posts y comentarios; sin baneados).
 *
 * En el MVP y la figura solo cuentan los votos de otras personas: el autovoto no.
 *
 * Cinco consultas en total (MVP, debate, figura y autor + deporte de los dos posts juntos). Solo
 * se calcula al abrir el resumen: el Inicio no paga nada.
 */
final class ResumenJornada
{
    public function __construct(
        public readonly ?Post $mvp,
        public readonly ?Post $debate,
        public readonly ?User $figura,
        public readonly Carbon $desde,
        public readonly Carbon $hasta,
    ) {}

    public static function calcular(?User $viewer = null): self
    {
        $hasta = now();
        $desde = $hasta->copy()->subDays(Post::MVP_DAYS);

        $mvp = Post::mvpOfWeek($viewer);
        $debate = self::debate($desde, $mvp?->post_id);
        $figura = self::figura($desde);

        // Autor y deporte de las dos crónicas en las mismas dos consultas
        Collection::make(array_filter([$mvp, $debate]))->load(['user', 'category']);

        return new self($mvp, $debate, $figura, $desde, $hasta);
    }

    public function vacio(): bool
    {
        return $this->mvp === null && $this->debate === null && $this->figura === null;
    }

    // El post con más comentarios en la ventana (a igualdad, el del comentario más reciente)
    private static function debate(Carbon $desde, ?int $sinPost): ?Post
    {
        $charla = DB::table('comments')
            ->where('creation_date', '>=', $desde)
            ->when($sinPost, fn ($comentarios) => $comentarios->where('post_id', '!=', $sinPost))
            ->groupBy('post_id')
            ->select('post_id')
            ->selectRaw('COUNT(*) as week_comments, MAX(creation_date) as last_comment_at')
            ->orderByDesc('week_comments')
            ->orderByDesc('last_comment_at')
            ->orderByDesc('post_id')
            ->limit(1);

        return Post::query()
            ->joinSub($charla, 'charla', 'charla.post_id', '=', 'posts.post_id')
            ->select('posts.*', 'charla.week_comments')
            ->first();
    }

    // Quien más votos recibió en la ventana: votos de otras personas a sus posts y a sus
    // comentarios (el autovoto no cuenta, como en la reputación)
    private static function figura(Carbon $desde): ?User
    {
        $aPosts = DB::table('votes')
            ->join('posts', 'posts.post_id', '=', 'votes.object_id')
            ->where('votes.type', 'POST')
            ->whereColumn('votes.user_id', '!=', 'posts.user_id')
            ->where('votes.vote_date', '>=', $desde)
            ->select('posts.user_id');

        $aComentarios = DB::table('votes')
            ->join('comments', 'comments.comment_id', '=', 'votes.object_id')
            ->where('votes.type', 'COMMENT')
            ->whereColumn('votes.user_id', '!=', 'comments.user_id')
            ->where('votes.vote_date', '>=', $desde)
            ->select('comments.user_id');

        $semana = DB::query()
            ->fromSub($aPosts->unionAll($aComentarios), 'recibidos')
            ->selectRaw('user_id, COUNT(*) as week_points')
            ->groupBy('user_id');

        return User::query()
            ->joinSub($semana, 'semana', 'semana.user_id', '=', 'users.id')
            // Como en el ranking: una cuenta baneada no sale en portada
            ->whereDoesntHave('sanctions', fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'))
            ->orderByDesc('semana.week_points')
            ->orderBy('users.id')
            ->first(['users.*', 'semana.week_points']);
    }
}
