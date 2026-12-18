<?php

namespace App\Livewire;

use App\Actions\Comments\PinComment;
use App\Livewire\Concerns\ReloadsAtComment;
use App\Models\Comment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

// «Destacar» / «Quitar destacado» en un comentario. Solo lo ve el autor del post (la vista lo
// pinta con @can). Al cambiar, recarga el post para que el destacado suba arriba del todo.
class PinCommentButton extends Component
{
    use AuthorizesRequests;
    use ReloadsAtComment;

    #[Locked]
    public int $commentId;

    #[Locked]
    public bool $pinned = false;

    public function mount(int $commentId, bool $pinned = false): void
    {
        $this->commentId = $commentId;
        $this->pinned = $pinned;
    }

    public function toggle(PinComment $pins)
    {
        $comment = Comment::with('post')->findOrFail($this->commentId);

        // Solo el autor del post, sin sanción en vigor (CommentPolicy::pin)
        $this->authorize('pin', $comment);

        // Se decide con el estado real, no con el del botón (otra pestaña pudo cambiarlo)
        $fijar = $comment->pinned_at === null;
        $fijar ? $pins->pin($comment) : $pins->unpin($comment);

        session()->flash('flash.banner', $fijar ? 'Comentario destacado: ahora sale el primero.' : 'Comentario sin destacar.');
        session()->flash('flash.bannerStyle', 'success');

        // Recarga para que el destacado suba arriba: al destacar, en el comentario; al quitarlo,
        // sin ancla (lo dejaría resaltado con .comment:target)
        $this->reloadAtComment($fijar ? $comment->comment_id : null);
    }

    public function render()
    {
        return view('livewire.pin-comment-button');
    }
}
