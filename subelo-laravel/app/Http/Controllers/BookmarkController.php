<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Support\Facades\Auth;

// «Guardados» (/guardados): los posts que ha guardado el usuario. La ruta exige sesión.
// Guardar y quitar viven en el componente Livewire BookmarkButton.
class BookmarkController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Los últimos guardados, primero. forCards trae todo lo que pinta cada fila (sin N+1)
        $posts = Post::query()
            ->select('posts.*')
            ->join('bookmarks', 'bookmarks.post_id', '=', 'posts.post_id')
            ->where('bookmarks.user_id', $user->id)
            ->forCards($user)
            ->orderByDesc('bookmarks.created_at')
            ->orderByDesc('bookmarks.id')
            ->paginate(10);

        return view('posts.saved', compact('posts'));
    }
}
