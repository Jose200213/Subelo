<?php

namespace App\Livewire;

use App\Actions\Confirmations\TogglePostConfirmation;
use App\Models\Post;
use App\Models\PostConfirmation;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón «Yo estuve allí» del detalle de un post. Llega con todo cargado desde Post::forCards()
// (contador y si quien mira ya lo ha confirmado): al montarse no consulta nada.
class ConfirmPresence extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $postId;

    #[Locked]
    public int $authorId;

    // Estado que pinta el botón: solo lo cambia el servidor
    #[Locked]
    public bool $confirmed = false;

    #[Locked]
    public int $count = 0;

    public function mount(int $postId, int $authorId, bool $confirmed = false, int $count = 0): void
    {
        $this->postId = $postId;
        $this->authorId = $authorId;
        $this->confirmed = $confirmed;
        $this->count = $count;
    }

    public function toggle(TogglePostConfirmation $toggle)
    {
        // Un visitante sin sesión no puede confirmar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // El id llega del navegador: el post tiene que existir
        $post = Post::findOrFail($this->postId);

        // Con sesión, sin sanción en vigor y nunca en lo propio (PostConfirmationPolicy)
        $this->authorize('create', [PostConfirmation::class, $post]);

        ['confirmed' => $this->confirmed, 'count' => $this->count, 'verified' => $verified] = $toggle->handle($post, Auth::user());

        // El sello de la cabecera del post se enciende o se apaga sin recargar (Alpine)
        $this->dispatch('post-confirmation-changed', postId: $this->postId, verified: $verified, count: $this->count);
    }

    public function render()
    {
        return view('livewire.confirm-presence', [
            'isAuthor' => Auth::id() === $this->authorId,
        ]);
    }
}
