<?php

namespace App\Livewire;

use App\Actions\Appeals\ResolveAppeal;
use App\Models\Appeal;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Cola de apelaciones pendientes (panel de moderación y de administración)
class AppealQueue extends Component
{
    use AuthorizesRequests;
    use InteractsWithBanner;

    // Modal de resolución abierto, apelación seleccionada y decisión elegida
    public $resolving = false;

    // Locked: solo los cambia open() en el servidor, nunca el navegador
    #[Locked]
    public $selectedAppealId = null;

    #[Locked]
    public $accepting = false;

    // Nota opcional para el usuario
    public $note = '';

    protected function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:'.Appeal::NOTE_MAX],
        ];
    }

    protected function messages(): array
    {
        return [
            'note.max' => 'La nota puede tener como máximo '.Appeal::NOTE_MAX.' caracteres.',
        ];
    }

    public function mount()
    {
        $this->authorize('viewAny', Appeal::class);
    }

    public function open(int $appealId, bool $accept)
    {
        $this->findAuthorized($appealId);

        $this->selectedAppealId = $appealId;
        $this->accepting = $accept;
        $this->note = '';
        $this->resetErrorBag();
        $this->resolving = true;
    }

    public function resolve(ResolveAppeal $resolveAppeal)
    {
        $appeal = $this->findAuthorized((int) $this->selectedAppealId);

        $this->note = trim((string) $this->note);
        $this->validate();

        $accept = (bool) $this->accepting;
        $resolved = $resolveAppeal->handle($appeal, Auth::user(), $accept, $this->note);

        $this->reset('resolving', 'selectedAppealId', 'accepting', 'note');

        if (! $resolved) {
            return $this->dangerBanner('Otra persona del equipo ya había resuelto esta apelación.');
        }

        $this->banner($accept ? 'Apelación aceptada: suspensión levantada.' : 'Apelación rechazada.');
    }

    // El id llega del navegador: se vuelve a autorizar siempre en el servidor
    private function findAuthorized(int $appealId): Appeal
    {
        $appeal = Appeal::with(['sanction', 'user'])->findOrFail($appealId);
        $this->authorize('resolve', $appeal);

        return $appeal;
    }

    public function render()
    {
        // Todo lo que pinta la tabla y lo que mira la policy llega ya cargado (sin N+1)
        $appeals = Appeal::pending()
            ->visibleFor(Auth::user())
            ->with(['user', 'sanction.moderator'])
            ->oldest()
            ->get();

        $selected = $appeals->firstWhere('id', $this->selectedAppealId);

        return view('livewire.appeal-queue', compact('appeals', 'selected'));
    }
}
