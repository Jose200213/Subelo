<?php

namespace App\Livewire;

use App\Actions\Reputation\NotifyLevelUp;
use App\Models\Post;
use App\Models\Vote;
use App\Notifications\CommentVoted;
use App\Notifications\PostVoted;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class VoteButton extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public $item;

    // 'POST' o 'COMMENT', igual que el enum de la tabla votes
    #[Locked]
    public $type;

    public $hasVoted = false;

    // Votos que se muestran: llegan precargados y se ajustan al votar, sin recontar
    public $votesCount = 0;

    // Forma del marcador: 'tile' (tarjetas), 'inline' (comentarios) o 'wide' (detalle del post)
    #[Locked]
    public $variant = 'tile';

    /**
     * Las listas pasan $hasVoted y $count ya calculados (Post::forCards), así el
     * botón no lanza ninguna consulta por tarjeta. Si no llegan, se consultan aquí.
     */
    public function mount($item, $hasVoted = null, $count = null, $variant = 'tile')
    {
        $this->item = $item;
        $this->variant = in_array($variant, ['tile', 'inline', 'wide'], true) ? $variant : 'tile';
        $this->type = $item instanceof Post ? 'POST' : 'COMMENT';

        $this->votesCount = $count ?? $item->votes()->count();

        if ($hasVoted === null) {
            $this->checkIfVoted();
        } else {
            $this->hasVoted = (bool) $hasVoted;
        }
    }

    public function voteItem()
    {
        // Un visitante sin sesión no puede votar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        // Un usuario suspendido o baneado no puede votar (VotePolicy)
        $this->authorize('create', Vote::class);

        $objectId = $this->getObjectId();

        $existingVote = Vote::where('user_id', Auth::id())
            ->where('type', $this->type)
            ->where('object_id', $objectId)
            ->first();

        if ($existingVote) {
            $existingVote->delete();
            $this->markVoted(false);

            return;
        }

        try {
            $vote = Vote::create([
                'user_id' => Auth::id(),
                'type' => $this->type,
                'object_id' => $objectId,
                'value' => 1,
                'vote_date' => Carbon::now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            // Doble clic u otra pestaña ya guardó este voto: el resultado es el mismo
            $this->markVoted(true);

            return;
        }
        $this->markVoted(true);

        // Avisar al autor (la propia notificación evita avisos repetidos)
        $author = $this->item->user;
        if ($author && $author->id !== Auth::id()) {
            $author->notify($this->type === 'POST' ? new PostVoted($vote) : new CommentVoted($vote));
        }

        // ¿Con este voto sube de nivel? (una consulta). El autovoto no da puntos: ni se pregunta
        if ($author && $author->id !== Auth::id()) {
            app(NotifyLevelUp::class)->handle($author, (int) $this->item->post_id);
        }
    }

    // Cambia el estado y ajusta el contador solo si el estado cambia de verdad
    private function markVoted(bool $voted): void
    {
        if ($voted !== $this->hasVoted) {
            $this->votesCount = max(0, $this->votesCount + ($voted ? 1 : -1));

            // El navegador anima la cifra: sube al votar, baja al quitar el voto
            $this->dispatch('vote-changed', up: $voted);
        }

        $this->hasVoted = $voted;
    }

    private function checkIfVoted()
    {
        $this->hasVoted = Auth::check() && Vote::where('user_id', Auth::id())
            ->where('type', $this->type)
            ->where('object_id', $this->getObjectId())
            ->exists();
    }

    private function getObjectId()
    {
        return $this->type === 'POST'
            ? $this->item->post_id
            : $this->item->comment_id;
    }

    public function render()
    {
        return view('livewire.vote-button');
    }
}
