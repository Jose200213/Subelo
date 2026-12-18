<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\SeasonResult;
use App\Models\User;
use App\Support\Actividad;
use App\Support\Chapitas;
use App\Support\Reputacion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

// Perfil público /u/{username}: visible también para visitantes, sin datos privados
class PublicProfileController extends Controller
{
    public function show(string $username)
    {
        $viewer = Auth::user();

        // El usuario y, en la misma consulta (subconsultas), sus seguidores, a cuántos sigue, si
        // quien mira ya le sigue, los votos que ha dado, los contadores de reputación y su deporte
        // favorito (chapita «Cronista»): todo sale en una sola consulta sin añadir viajes a BD
        $user = User::where('username', $username)
            ->select('users.*')
            ->addSelect(Chapitas::columnas())
            ->withCount([
                'followers',
                'following',
                'followers as viewer_follows' => fn ($seguidores) => $seguidores->where('follower_id', $viewer?->id ?? 0),
                // Votos que ha dado (cifra de la carta)
                'votes as votes_given',
                // Contadores para Reputacion::de(): evitamos el loadCount extra
                'posts',
                'posts as convocatorias_count' => fn ($posts) => $posts->where('kind', Post::KIND_SIGNUPS),
                'comments',
                'sanctions as sanciones_count' => fn ($sanciones) => $sanciones->whereNull('revoked_at'),
                'sanctions as is_banned_count' => fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'),
                'blockedByUsers as viewer_has_blocked' => fn ($bloqueos) => $bloqueos->where('blocker_id', $viewer?->id ?? 0),
            ])
            ->firstOrFail();

        $posts = $user->posts()
            ->forCards(Auth::user())
            ->orderByDesc('creation_date')
            ->paginate(10);

        // Puntos, nivel y medallas: aquí solo lanza la consulta agregada de puntos (los conteos
        // ya vinieron en el withCount inicial del usuario)
        $reputacion = Reputacion::de($user, recargar: false);

        // Si quien mira puede empezar a seguirle (mismas reglas que FollowPolicy::create,
        // aprovechando is_banned_count ya cargado para no duplicar la consulta de sanciones;
        // al pulsar el botón, FollowButton vuelve a autorizar con FollowPolicy en el servidor)
        $targetIsBanned = (int) $user->is_banned_count > 0;
        $canFollow = $viewer !== null && $viewer->id !== $user->id && ! $targetIsBanned && $viewer->canParticipate();

        // Mapa de actividad: dos consultas agregadas (posts y comentarios por día). Las chapitas
        // salen de él y de las columnas de arriba, sin consultas propias
        $actividad = Actividad::de($user);

        // Trofeos de temporada: UNA consulta (sus puestos unidos a su temporada), tenga los que tenga
        $trofeos = SeasonResult::query()
            ->join('seasons', 'seasons.id', '=', 'season_results.season_id')
            ->where('season_results.user_id', $user->id)
            ->orderByDesc('seasons.year')
            ->orderByDesc('seasons.month')
            ->orderBy('season_results.position')
            ->get(['season_results.position', 'season_results.points', 'seasons.year', 'seasons.month']);

        // «Su mejor post»: la publicación del usuario con más votos de otras personas (el autovoto
        // no cuenta). A igualdad, la más reciente. Una sola consulta y solo si tiene alguna publicación.
        $mejorPost = $user->posts_count > 0
            ? Post::query()
                ->join('categories', 'categories.category_id', '=', 'posts.category_id')
                ->join('votes', function ($join) {
                    $join->on('votes.object_id', '=', 'posts.post_id')
                        ->where('votes.type', '=', 'POST')
                        ->whereColumn('votes.user_id', '!=', 'posts.user_id');
                })
                ->where('posts.user_id', $user->id)
                ->groupBy('posts.post_id', 'posts.title', 'posts.content', 'posts.creation_date', 'posts.kind', 'categories.name')
                ->orderByRaw('COUNT(*) desc')
                ->orderByDesc('posts.creation_date')
                ->orderByDesc('posts.post_id')
                ->first([
                    'posts.post_id',
                    'posts.title',
                    'posts.content',
                    'posts.creation_date',
                    'posts.kind',
                    'categories.name as category_name',
                    DB::raw('COUNT(*) as external_votes'),
                ])
            : null;

        return view('users.show', [
            // Su provincia (de la lista en caché: sin consultas) y «De tu provincia» si es la de quien mira
            'provincia' => $user->provincia()?->name,
            'deTuProvincia' => $viewer !== null && $viewer->id !== $user->id && $user->province_id && (int) $viewer->province_id === (int) $user->province_id,
            'trofeos' => $trofeos,
            'mejorPost' => $mejorPost,
            'user' => $user,
            'posts' => $posts,
            'postsCount' => $posts->total(),
            'votesReceived' => $reputacion->puntos,
            'reputacion' => $reputacion,
            'canFollow' => $canFollow,
            'targetIsBanned' => $targetIsBanned,
            'viewerHasBlocked' => (int) $user->viewer_has_blocked > 0,
            'actividad' => $actividad,
            'chapitas' => Chapitas::de($user, $actividad),
        ]);
    }
}
