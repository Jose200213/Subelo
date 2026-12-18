<?php

namespace App\Livewire;

use App\Actions\Comments\PublishComment;
use App\Livewire\Concerns\ReloadsAtComment;
use App\Livewire\Forms\CommentForm;
use App\Models\Comment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Formulario de comentarios del post. Es también el de las respuestas: un único componente por
// página, y el botón «Responder» de cada comentario solo rellena `replyingTo` (desde Alpine).
class SendComment extends Component
{
    use AuthorizesRequests;
    use ReloadsAtComment;

    #[Locked]
    public $post;

    // Comentario al que se responde (null = comentario al post). Lo cambia el navegador: se
    // comprueba en el servidor que sea de este mismo post antes de usarlo.
    public ?int $replyingTo = null;

    public CommentForm $form;

    // Ya publicado: la página se recarga o redirige enseguida. Si antes llega otro envío (Ctrl+Intro
    // dos veces: Livewire lo manda en la misma petición o en cola detrás de la primera, nunca a la
    // vez), trae este estado y no se publica otra vez
    #[Locked]
    public bool $sent = false;

    public function mount($post)
    {
        $this->post = $post;
    }

    public function sendComment(PublishComment $publish)
    {
        if ($this->sent) {
            return;
        }

        // Un visitante sin sesión no puede comentar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Un usuario suspendido o baneado no puede comentar ni responder (CommentPolicy)
        $this->authorize('create', Comment::class);

        $this->form->validateTrimmed();

        try {
            $replied = $this->replyingTo === null ? null
                : Comment::with('user')->where('post_id', $this->post->post_id)->find($this->replyingTo)
                    ?? throw PublishComment::repliedGone();

            $comment = $publish->handle($this->post, Auth::user(), $this->form->content, $replied);
        } catch (ValidationException $e) {
            // Lo que solo sabe PublishComment, bajo el campo: la mención del último nivel pasa del
            // máximo, o el comentario respondido ya no existe (antes o mientras se enviaba)
            $errores = $e->validator->errors();
            if ($errores->has('replied')) {
                $this->replyingTo = null;
            }
            $this->addError('form.content', $errores->first());

            return;
        }
        $this->sent = true;

        session()->flash('flash.banner', $replied ? 'Respuesta publicada.' : 'Comentario publicado. La conversación sigue.');
        session()->flash('flash.bannerStyle', 'success');

        // Recarga la misma página conservando la query (?orden=…) y salta al comentario recién publicado
        $this->reloadAtComment($comment->comment_id);
    }

    public function render()
    {
        return view('livewire.send-comment');
    }
}
