<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\ContentRemoved;
use App\Support\Auditoria;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesUsers;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DeleteItem extends Component
{
    use AuthorizesRequests;

    public $deleting = false;

    // Bloqueadas: el cliente no puede cambiarlas, solo se fijan en mount()
    #[Locked]
    public $type;

    #[Locked]
    public $postId;

    #[Locked]
    public $userId;

    #[Locked]
    public $commentId;

    // Página a la que volver tras borrar un post (se decide en el servidor)
    #[Locked]
    public $redirectTo;

    // Nombre que se muestra en la confirmación al borrar un usuario
    #[Locked]
    public $label;

    // Respuestas que se borran con el comentario (la vista ya las tiene contadas: Comment::hilos)
    #[Locked]
    public int $replies = 0;

    // Aspecto del botón: 'icon' (discreto, en tablas), 'menu' (opción del menú «⋯») o 'text'
    #[Locked]
    public $variant = 'icon';

    public function mount($type, $postId = null, $commentId = null, $userId = null, $redirectTo = null, $label = null, $variant = 'icon', int $replies = 0)
    {
        $this->replies = max(0, $replies);
        $this->variant = in_array($variant, ['icon', 'menu', 'text'], true) ? $variant : 'icon';
        // Las tablas de los paneles pasan el username; si no llega, se busca aquí (nunca en la vista)
        $this->label = $label ?? ($type === 'user' ? User::find($userId)?->username : null);
        $this->type = $type;
        $this->postId = $postId;
        $this->commentId = $commentId;
        $this->userId = $userId;
        $this->redirectTo = $redirectTo ?? $this->paginaDeVuelta();
    }

    /**
     * Si el botón se pinta en "Mis posts" o en un panel, se vuelve ahí (con su
     * página de paginación). En cualquier otro sitio, a la portada.
     */
    private function paginaDeVuelta(): string
    {
        $volverAqui = ['posts.mine', 'admin-panel', 'moderation-panel'];

        return request()->routeIs(...$volverAqui) ? url()->full() : route('homepage');
    }

    public function deleteItem()
    {
        return match ($this->type) {
            'post' => $this->deletePost(),
            'comment' => $this->deleteComment(),
            'user' => $this->deleteUser(),
            default => abort(400),
        };
    }

    public function deletePost()
    {
        $post = Post::find($this->postId);

        if (! $post) {
            return $this->alreadyDeleted('El post ya no existe.', route('homepage'));
        }

        // Autor, ADMIN, o MODERATOR si el autor es USER (PostPolicy)
        $this->authorize('delete', $post);

        $this->avisarAlAutor($post);
        DB::transaction(function () use ($post): void {
            $post->delete();
            $this->registrarBorrado($post);
        });
        $this->flashBanner('Post eliminado.');

        return redirect($this->redirectTo);
    }

    public function deleteComment()
    {
        $comment = Comment::find($this->commentId);

        if (! $comment) {
            return $this->alreadyDeleted('El comentario ya no existe.', route('homepage'));
        }

        // Autor, ADMIN, o MODERATOR si el autor es USER (CommentPolicy)
        $this->authorize('delete', $comment);

        $postId = $comment->post_id;
        $this->avisarAlAutor($comment);
        DB::transaction(function () use ($comment): void {
            $comment->delete();
            $this->registrarBorrado($comment);
        });
        $this->flashBanner('Comentario eliminado.');

        return redirect()->route('post.show', $postId);
    }

    public function deleteUser()
    {
        $user = User::find($this->userId);

        if (! $user) {
            return $this->alreadyDeleted('El usuario ya no existe.', route('admin-panel'));
        }

        // Solo ADMIN, nunca a sí mismo ni al último ADMIN (UserPolicy)
        $this->authorize('delete', $user);

        // Acción de Jetstream: borra también la foto de perfil y los tokens
        DB::transaction(function () use ($user): void {
            app(DeletesUsers::class)->delete($user);
            $this->registrarBorrado($user);
        });
        $this->flashBanner('Cuenta eliminada.');

        return redirect()->route('admin-panel');
    }

    // Único punto de auditoría de borrados: solo cuentas y contenido ajeno (nunca el propio)
    private function registrarBorrado(Post|Comment|User $item): void
    {
        $actor = Auth::user();

        if ($item instanceof User) {
            Auditoria::registrar($actor, AuditLog::USER_DELETED, $item, $item->username, [
                'role' => $item->role,
            ]);

            return;
        }

        if ($item->user_id === $actor->id) {
            return;
        }

        $etiqueta = $item instanceof Post
            ? $item->title
            : 'Comentario en post #'.$item->post_id;

        Auditoria::registrar($actor, AuditLog::CONTENT_DELETED, $item, $etiqueta, [
            'content_type' => $item instanceof Post ? 'post' : 'comment',
            'author_username' => $item->user?->username,
        ]);
    }

    // Si quien borra es un moderador o admin (no el autor), el autor recibe un aviso
    private function avisarAlAutor(Post|Comment $content): void
    {
        if ($content->user && $content->user_id !== Auth::id()) {
            $content->user->notify(new ContentRemoved($content));
        }
    }

    private function flashBanner(string $message, string $style = 'success'): void
    {
        session()->flash('flash.banner', $message);
        session()->flash('flash.bannerStyle', $style);
    }

    // Si otro usuario ya lo borró, avisamos en lugar de dar un error 500
    private function alreadyDeleted(string $message, string $url)
    {
        $this->flashBanner($message, 'danger');

        return redirect($url);
    }

    public function render()
    {
        return view('livewire.delete-item');
    }
}
