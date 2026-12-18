<?php

namespace App\Livewire;

use App\Actions\Polls\VoteInPoll;
use App\Models\Poll;
use App\Models\PollVote;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Encuesta en el detalle del post. Llega cargada desde PostController (opciones con su recuento y
 * el voto de quien mira, dos consultas y solo si el post tiene encuesta): al montarse no consulta.
 * Guarda datos sueltos, no modelos.
 *
 * Antes de votar solo se ven las opciones; los porcentajes, a quien ya votó, al autor del post y a
 * todos cuando está cerrada. Los visitantes ven las opciones y van al login al pulsarlas.
 */
class PollCard extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $pollId;

    #[Locked]
    public int $authorId;

    #[Locked]
    public ?string $closesAt = null;

    /** @var list<array{id: int, text: string, votes: int}> */
    #[Locked]
    public array $options = [];

    // Opción que ha votado quien mira (null si no ha votado)
    #[Locked]
    public ?int $myOption = null;

    // Opción marcada en el grupo de radio (aún sin votar)
    public $selected = null;

    // «Cambiar mi voto» (o «Votar» del autor, que ve los resultados de entrada): vuelve a enseñar
    // las opciones mientras esté abierta
    public bool $changing = false;

    public function mount(Poll $poll, int $authorId): void
    {
        $this->pollId = $poll->id;
        $this->authorId = $authorId;
        $this->leer($poll, $poll->viewer_option_id !== null ? (int) $poll->viewer_option_id : null);
    }

    public function vote(VoteInPoll $votar)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $opcion = (int) $this->selected;
        if (! collect($this->options)->contains('id', $opcion)) {
            $this->addError('selected', 'Elige una opción.');

            return;
        }

        $poll = Poll::findOrFail($this->pollId);

        // Cerrada mientras la pestaña estaba abierta: aviso claro y resultados, sin 403
        if ($poll->isClosed()) {
            $this->refrescar($poll);
            $this->dispatch('poll-voted', voted: false, changed: false, closed: true);

            return;
        }

        // Sin sanción y mientras esté abierta (PollPolicy::vote; VoteInPoll también lo comprueba)
        $this->authorize('vote', $poll);

        $resultado = $votar->handle($poll, $opcion, Auth::user());
        $this->refrescar($poll);
        $this->changing = false;

        $this->dispatch('poll-voted', voted: $resultado['voted'], changed: $resultado['changed'], closed: $resultado['closed']);
    }

    public function changeVote(): void
    {
        if (! $this->isClosed() && ($this->myOption !== null || Auth::id() === $this->authorId)) {
            $this->changing = true;
            $this->selected = $this->myOption;
        }
    }

    public function cancelChange(): void
    {
        $this->changing = false;
    }

    public function removeVote(VoteInPoll $votar)
    {
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $poll = Poll::findOrFail($this->pollId);

        // Cerrada mientras la pestaña estaba abierta: aviso claro y resultados, sin 403
        if ($poll->isClosed()) {
            $this->refrescar($poll);
            $this->changing = false;
            $this->dispatch('poll-vote-removed', removed: false, closed: true);

            return;
        }

        // Sin sanción y mientras esté abierta (PollPolicy::vote; VoteInPoll también lo comprueba)
        $this->authorize('vote', $poll);

        $resultado = $votar->remove($poll, Auth::user());
        $this->refrescar($poll);
        $this->changing = false;

        if ($resultado['removed'] || $resultado['closed']) {
            $this->dispatch('poll-vote-removed', removed: $resultado['removed'], closed: $resultado['closed']);
        }
    }

    // Recuentos y voto propio recién leídos (incluye lo que hayan votado otros)
    private function refrescar(Poll $poll): void
    {
        $poll->load(['options' => fn ($opciones) => $opciones->withCount('votes')]);
        $mio = PollVote::where('poll_id', $poll->id)->where('user_id', Auth::id())->value('poll_option_id');

        $this->leer($poll, $mio !== null ? (int) $mio : null);
    }

    private function leer(Poll $poll, ?int $mio): void
    {
        $this->closesAt = $poll->closes_at?->format('Y-m-d H:i:s');
        $this->options = $poll->options->map(fn ($opcion) => [
            'id' => $opcion->id,
            'text' => $opcion->text,
            'votes' => (int) $opcion->votes_count,
        ])->values()->all();
        $this->myOption = $mio;
        $this->selected = $mio;
    }

    private function cierre(): ?CarbonImmutable
    {
        return $this->closesAt ? CarbonImmutable::parse($this->closesAt, config('app.timezone')) : null;
    }

    private function isClosed(): bool
    {
        return $this->cierre() !== null && ! $this->cierre()->isFuture();
    }

    public function render()
    {
        $total = array_sum(array_column($this->options, 'votes'));
        $cerrada = $this->isClosed();
        $esAutor = Auth::id() === $this->authorId;

        // Porcentajes enteros; el mayor recuento (o los empatados) se marca como «en cabeza»
        $maximo = $total > 0 ? max(array_column($this->options, 'votes')) : 0;
        $resultados = array_map(fn (array $opcion) => $opcion + [
            'percent' => $total > 0 ? (int) round($opcion['votes'] * 100 / $total) : 0,
            'leading' => $maximo > 0 && $opcion['votes'] === $maximo,
            'mine' => $opcion['id'] === $this->myOption,
        ], $this->options);

        return view('livewire.poll-card', [
            'resultados' => $resultados,
            'total' => $total,
            'cerrada' => $cerrada,
            'cierre' => $this->cierre(),
            'esAutor' => $esAutor,
            // Opciones para votar: abierta y, o bien está cambiando el voto, o aún no ha votado (el
            // autor ve antes los resultados y vota con «Votar»). Si no, resultados
            'votando' => $votando = ! $cerrada && ($this->changing || ($this->myOption === null && ! $esAutor)),
            'verResultados' => ! $votando,
            // Para la policy sin consultar la encuesta: solo decide el cierre (y la cuenta de quien mira)
            'puedeVotar' => Auth::check() && Gate::allows('vote', (new Poll)->forceFill(['closes_at' => $this->cierre()])),
        ]);
    }
}
