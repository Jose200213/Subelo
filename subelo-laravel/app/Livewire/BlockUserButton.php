<?php

namespace App\Livewire;

use App\Actions\Messages\BlockUser;
use App\Actions\Messages\UnblockUser;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón «Bloquear / Desbloquear» en el perfil público. Recibe el estado inicial precargado
// desde PublicProfileController (0 consultas al montarse); al pulsar autoriza en el servidor.
class BlockUserButton extends Component
{
    #[Locked]
    public int $targetUserId;

    #[Locked]
    public string $targetUsername;

    public bool $blocked = false;

    public function mount(int $targetUserId, string $targetUsername, bool $blocked = false): void
    {
        $this->targetUserId = $targetUserId;
        $this->targetUsername = $targetUsername;
        $this->blocked = $blocked;
    }

    public function toggle(BlockUser $bloquear, UnblockUser $desbloquear): void
    {
        if (! Auth::check()) {
            $this->redirectRoute('login');

            return;
        }

        $viewer = Auth::user();
        $target = User::findOrFail($this->targetUserId);

        if ($this->blocked) {
            $desbloquear->handle($viewer, $target);
            $this->blocked = false;
        } else {
            $bloquear->handle($viewer, $target);
            $this->blocked = true;
        }
    }

    public function render()
    {
        return view('livewire.block-user-button');
    }
}
