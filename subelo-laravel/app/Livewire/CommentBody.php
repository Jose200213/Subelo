<?php

namespace App\Livewire;

use App\Actions\Mentions\NotifyMentions;
use App\Livewire\Forms\CommentForm;
use App\Support\Menciones;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Texto de un comentario con edición en línea para su autor
class CommentBody extends Component
{
    use AuthorizesRequests;
    use InteractsWithBanner;

    #[Locked]
    public $comment;

    public $editing = false;

    // Usuarios mencionados que existen ([minúsculas => username]): llegan resueltos de la página
    // del post para todos sus comentarios a la vez (Menciones::resolver, una consulta).
    #[Locked]
    public array $menciones = [];

    public CommentForm $form;

    public function mount($comment, array $menciones = [])
    {
        $this->comment = $comment;
        $this->menciones = $menciones;
    }

    public function startEditing()
    {
        // Solo su autor y sin estar suspendido (CommentPolicy::update)
        $this->authorize('update', $this->comment);

        $this->form->content = $this->comment->content;
        $this->resetErrorBag();
        $this->editing = true;
    }

    public function cancel()
    {
        $this->editing = false;
        $this->resetErrorBag();
    }

    public function save(NotifyMentions $notifyMentions)
    {
        $this->authorize('update', $this->comment);

        $this->form->validateTrimmed();

        $this->comment->forceFill([
            'content' => $this->form->content,
            'edited_at' => now(),
        ])->save();

        // Solo avisa a quien se menciona por primera vez; y el texto nuevo se pinta con sus enlaces
        $notifyMentions->handle($this->comment, Auth::user());
        $this->menciones = Menciones::resolver([$this->comment->content]);

        $this->editing = false;
        $this->banner('Comentario actualizado.');
    }

    public function render()
    {
        return view('livewire.comment-body');
    }
}
