<?php

namespace App\Livewire;

use App\Support\Mensajes;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

// Icono «Mensajes» de la cabecera con insignia de conversaciones sin leer.
// En la carga inicial aprovecha el recuento del view composer (sin consulta repetida);
// en cada sondeo (10 s solo con la pestaña visible) hace UNA sola consulta y no guarda modelos.
class UnreadMessagesBadge extends Component
{
    public int $unreadCount = 0;

    private bool $fromMount = false;

    public function mount(int $initialCount = 0): void
    {
        $this->unreadCount = $initialCount;
        $this->fromMount = true;
    }

    #[On('messages-read')]
    #[On('message-sent')]
    public function refreshCount(): void
    {
        $this->fromMount = false;
    }

    public function render()
    {
        if (! $this->fromMount && Auth::check()) {
            $this->unreadCount = Mensajes::noLeidasDe(Auth::user());
        }

        return view('livewire.unread-messages-badge');
    }
}
