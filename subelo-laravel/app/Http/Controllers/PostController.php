<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\PollVote;
use App\Models\Post;
use App\Support\Menciones;
use App\Support\OrdenComentarios;
use App\Support\Reputacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Páginas de posts que no son Livewire: el detalle (público) y "Mis posts".
// Crear, editar y borrar viven en los componentes SendPost, EditPost y DeleteItem.
class PostController extends Controller
{
    /**
     * "Mis posts" (la ruta exige sesión).
     */
    public function myPosts()
    {
        $user = Auth::user();

        $posts = $user->posts()->forCards($user)->orderByDesc('creation_date')->paginate(10);

        return view('posts.mine', compact('posts'));
    }

    /**
     * Muestra un único post (también a visitantes).
     */
    public function show(Request $request, $id)
    {
        $viewer = Auth::user();
        $ordenComentarios = OrdenComentarios::normalizar($request->query('orden'));

        // El post y sus comentarios llegan con autor, votos y estado del lector (sin N+1).
        // `has_poll` se añade solo aquí (las listas ya no muestran chip de encuesta)
        $post = Post::forCards($viewer)
            ->withExists('poll as has_poll')
            ->with([
                'user' => fn ($autor) => $autor->withExists([
                    'sanctions as is_banned_flag' => fn ($s) => $s->active()->where('sanction_type', 'BAN'),
                ]),
                'comments' => fn ($comments) => $comments->with('user')->withViewerState($viewer),
            ])
            ->findOrFail($id);

        // Cada comentario conoce su post sin consultarlo (CommentPolicy::pin lo necesita)
        $post->comments->each->setRelation('post', $post);

        // «Faltan jugadores»: quién ocupa cada plaza (una consulta más, solo en estos posts)
        if ($post->acceptsSignups()) {
            $post->load(['signups' => fn ($signups) => $signups->with('user')->orderBy('id')]);
        }

        // Encuesta: opciones con su recuento y el voto de quien mira (subconsulta). Dos consultas
        // más, solo si el post la tiene (has_poll viene en la consulta del post de arriba)
        if ($post->has_poll) {
            $post->load(['poll' => fn ($encuesta) => $encuesta
                ->addSelect(['viewer_option_id' => PollVote::select('poll_option_id')
                    ->whereColumn('poll_votes.poll_id', 'polls.id')
                    ->where('poll_votes.user_id', $viewer?->id ?? 0)
                    ->limit(1)])
                ->with(['options' => fn ($opciones) => $opciones->withCount('votes')]),
            ]);
        }

        // Un visitante que inicie sesión desde aquí vuelve a este mismo post
        if (Auth::guest()) {
            session()->put('url.intended', url()->current());
        }

        return view('show-post', [
            'post' => $post,
            'ordenComentarios' => $ordenComentarios,
            // Los hilos se montan en memoria con los comentarios ya cargados (sin más consultas)
            'hilos' => Comment::hilos($post->comments, $ordenComentarios),
            // Las @menciones del post y de todos sus comentarios, en una sola consulta (o ninguna)
            'menciones' => Menciones::resolver([$post->content, ...$post->comments->pluck('content')]),
            // Nivel del autor para la insignia junto a su nombre (una consulta agregada)
            'nivelAutor' => Reputacion::nivelPara(Reputacion::puntosDe([$post->user_id])[$post->user_id]),
        ]);
    }
}
