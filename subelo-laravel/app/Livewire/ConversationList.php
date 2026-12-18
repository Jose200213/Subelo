<?php

namespace App\Livewire;

use App\Support\Mensajes;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

// Lista de conversaciones del lector (una sola consulta en Mensajes::listaPara).
class ConversationList extends Component
{
    #[Locked]
    public ?int $activeConversationId = null;

    public function mount(?int $activeConversationId = null): void
    {
        $this->activeConversationId = $activeConversationId;
    }

    #[On('messages-read')]
    #[On('message-sent')]
    public function refreshList(): void
    {
        // El propio ciclo de Livewire vuelve a ejecutar render()
    }

    public function render()
    {
        $viewer = Auth::user();

        if (! $viewer || $viewer->isBanned()) {
            abort(403);
        }

        return view('livewire.conversation-list', [
            'conversaciones' => Mensajes::listaPara($viewer),
        ]);
    }
}
