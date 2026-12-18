<?php

namespace App\Livewire;

use App\Actions\Messages\StartConversation;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón «Enviar mensaje» en el perfil público y junto al autor en un post.
// No consulta la base de datos al montarse; la autorización real ocurre en el servidor al pulsar.
class StartConversationButton extends Component
{
    #[Locked]
    public int $targetUserId;

    #[Locked]
    public string $targetUsername;

    #[Locked]
    public ?int $postId = null;

    #[Locked]
    public string $variant = 'profile';

    public ?string $errorNotice = null;

    public function mount(
        int $targetUserId,
        string $targetUsername,
        ?int $postId = null,
        string $variant = 'profile',
    ): void {
        $this->targetUserId = $targetUserId;
        $this->targetUsername = $targetUsername;
        $this->postId = $postId;
        $this->variant = $variant;
    }

    public function start(StartConversation $accion)
    {
        $this->errorNotice = null;

        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $viewer = Auth::user();
        $target = User::findOrFail($this->targetUserId);

        if (! Gate::forUser($viewer)->allows('start', [Conversation::class, $target])) {
            $this->errorNotice = ! $viewer->canParticipate()
                ? 'No puedes enviar mensajes mientras tu cuenta esté suspendida.'
                : 'No puedes enviar mensajes a esta persona.';

            return null;
        }

        $contextPost = $this->postId !== null ? Post::find($this->postId) : null;

        try {
            $conversation = $accion->handle($viewer, $target, $contextPost);
        } catch (ValidationException $e) {
            $this->errorNotice = collect($e->errors())->flatten()->first()
                ?? 'No se ha podido abrir la conversación ahora.';

            return null;
        }

        $parametros = ['conversation' => $conversation->id];
        if ($contextPost !== null) {
            $parametros['post'] = $contextPost->post_id;
        }

        return redirect()->route('messages.show', $parametros);
    }

    public function render()
    {
        return view('livewire.start-conversation-button');
    }
}
