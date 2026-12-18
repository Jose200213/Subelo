<?php

namespace Tests;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;

// Ayudas para crear posts, comentarios y votos en los tests
trait CreaContenido
{
    protected function postDe(User $autor, array $datos = []): Post
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        return Post::create($datos + [
            'title' => 'Post de prueba',
            'content' => 'Contenido',
            'category_id' => $categoria->category_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);
    }

    protected function comentarioDe(User $autor, Post $post): Comment
    {
        return Comment::create([
            'content' => 'Comentario',
            'post_id' => $post->post_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);
    }

    protected function votoDe(User $votante, Post|Comment $item): Vote
    {
        $esPost = $item instanceof Post;

        return Vote::create([
            'user_id' => $votante->id,
            'type' => $esPost ? 'POST' : 'COMMENT',
            'object_id' => $esPost ? $item->post_id : $item->comment_id,
            'value' => 1,
            'vote_date' => now(),
        ]);
    }
}
