<?php

namespace App\Livewire;

use App\Actions\Mentions\NotifyMentions;
use App\Livewire\Concerns\ManagesPollForm;
use App\Livewire\Forms\PollForm;
use App\Livewire\Forms\PostForm;
use App\Models\Category;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Province;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

// Página /post/{post}/edit: el autor edita su post con el mismo editor Markdown
#[Layout('layouts.app')]
#[Title('Editar post')]
class EditPost extends Component
{
    use AuthorizesRequests;
    use ManagesPollForm;

    public PostForm $form;

    // Encuesta del post: añadirla, cambiarla o quitarla (con votos, solo adelantar el cierre)
    public PollForm $poll;

    public function mount(Post $post)
    {
        // Solo su autor y sin estar suspendido (PostPolicy::update)
        $this->authorize('update', $post);

        $this->form->setPost($post);
        $this->poll->setPoll($post->poll()->with('options')->first());
    }

    public function save(NotifyMentions $notifyMentions)
    {
        $this->authorize('update', $this->form->post);

        DB::transaction(function () {
            // Orden fijo padre → hijo (post y luego encuesta) y antes de validar: nadie se
            // apunta, confirma ni vota entre las comprobaciones y el guardado, y se evita un
            // bloqueo cruzado con operaciones que bloquean primero el post
            $this->form->lock();
            $post = $this->form->post;
            $this->poll->lock($post);

            $this->validateTogether(fn () => $this->form->validate(), fn () => $this->poll->validateForSave());

            $this->form->update();
            $post = $this->form->post;

            if ($this->poll->touchesDatabase()) {
                $this->poll->current()
                    ? $this->authorize('update', [$this->poll->current(), $post])
                    : $this->authorize('create', [Poll::class, $post]);
                $this->poll->persist($post);
            }
        });

        $post = $this->form->post;

        // Solo avisa a quien se menciona por primera vez en este post
        $notifyMentions->handle($post, Auth::user());

        session()->flash('flash.banner', 'Post actualizado.');
        session()->flash('flash.bannerStyle', 'success');

        return redirect()->route('post.show', $post->post_id);
    }

    public function render()
    {
        return view('livewire.edit-post', [
            'categories' => Category::ordenadas()->get(),
            'provincias' => Province::opciones(),
        ]);
    }
}
