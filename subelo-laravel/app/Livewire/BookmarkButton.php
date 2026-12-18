<?php

namespace App\Livewire;

use App\Models\Bookmark;
use App\Models\Post;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón «Guardar» de un post (filas de la clasificación y página del post)
class BookmarkButton extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public $postId;

    // Título del post, solo para el texto accesible del botón
    #[Locked]
    public $title = '';

    public $bookmarked = false;

    /**
     * Las listas pasan $bookmarked ya calculado (Post::forCards), así el botón
     * no lanza ninguna consulta por fila. Si no llega, se consulta aquí.
     */
    public function mount($postId, $title = '', $bookmarked = null)
    {
        $this->postId = $postId;
        $this->title = (string) $title;
        $this->bookmarked = $bookmarked === null
            ? Auth::check() && Bookmark::where('user_id', Auth::id())->where('post_id', $postId)->exists()
            : (bool) $bookmarked;
    }

    public function toggle()
    {
        // Un visitante sin sesión no puede guardar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Un usuario suspendido o baneado no puede (BookmarkPolicy)
        $this->authorize('create', Bookmark::class);

        $existing = Bookmark::where('user_id', Auth::id())->where('post_id', $this->postId)->first();

        if ($existing) {
            $existing->delete();
            $this->bookmarked = false;
            // El navegador lo confirma con un aviso (y anima el icono al guardar)
            $this->dispatch('bookmark-changed', saved: false);

            return;
        }

        // El id llega del navegador: el post tiene que existir
        $post = Post::findOrFail($this->postId);

        // createOrFirst: un doble clic u otra pestaña no crean un duplicado (clave única)
        Bookmark::createOrFirst(['user_id' => Auth::id(), 'post_id' => $post->post_id]);
        $this->bookmarked = true;
        $this->dispatch('bookmark-changed', saved: true);
    }

    public function render()
    {
        return view('livewire.bookmark-button');
    }
}
