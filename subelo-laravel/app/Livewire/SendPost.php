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
use Livewire\Component;

class SendPost extends Component
{
    use AuthorizesRequests;
    use ManagesPollForm;

    public $sendingPost = false;

    public PostForm $form;

    // «Añadir encuesta» (opcional)
    public PollForm $poll;

    // Un post es, por defecto, de la provincia de quien lo publica (si la ha elegido). «Publicar en X»
    // del mapa llega con ?publicar={tipo}&provincia={slug}: abre el formulario con ese tipo y esa
    // provincia (solo si puede publicar; el tipo, de Post::KINDS; la provincia, de la lista)
    public function mount(): void
    {
        $this->form->province_id = (string) (Auth::user()?->province_id ?? '');

        $tipo = (string) request()->query('publicar');
        $tipo = $tipo === 'convocatoria' ? Post::KIND_SIGNUPS : $tipo;   // enlaces antiguos del mapa
        if (isset(Post::KINDS[$tipo]) && Auth::user()?->can('create', Post::class)) {
            $this->sendingPost = true;
            $this->form->kind = $tipo;
            if ($provincia = Province::deSlug(request()->query('provincia'))) {
                $this->form->province_id = (string) $provincia->id;
            }
        }
    }

    public function render()
    {
        return view('livewire.send-post')->with([
            'categories' => Category::ordenadas()->get(),
            'provincias' => Province::opciones(),
        ]);
    }

    public function sendPost(NotifyMentions $notifyMentions)
    {
        // Un visitante sin sesión no puede publicar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Un usuario suspendido o baneado no puede publicar (PostPolicy)
        $this->authorize('create', Post::class);

        // Post y encuesta se validan juntos (todos los errores a la vez) y se guardan juntos
        $this->validateTogether(fn () => $this->form->validate(), fn () => $this->poll->validateForSave());

        $post = DB::transaction(function () {
            $post = $this->form->store();

            if ($this->poll->enabled) {
                // Solo el autor del post y sin sanción (PollPolicy)
                $this->authorize('create', [Poll::class, $post]);
                $this->poll->persist($post);
            }

            return $post;
        });

        // Avisa a los @usuarios mencionados (una vez por usuario y post)
        $notifyMentions->handle($post, Auth::user());

        $aviso = $post->kind === Post::DEFAULT_KIND
            ? 'Crónica publicada. A por los votos.'
            : 'Post publicado. A por los votos.';
        session()->flash('flash.banner', $aviso);
        session()->flash('flash.bannerStyle', 'success');

        return redirect()->route('homepage');
    }
}
