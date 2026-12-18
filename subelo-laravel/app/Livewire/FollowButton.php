<?php

namespace App\Livewire;

use App\Actions\Follows\FollowUser;
use App\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// «Seguir / Siguiendo» del perfil público, con los contadores de seguidores y seguidos. Llega
// con todo cargado desde PublicProfileController (un loadCount): al montarse no consulta nada.
class FollowButton extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public int $userId;

    #[Locked]
    public string $username;

    #[Locked]
    public bool $following = false;

    #[Locked]
    public int $followers = 0;

    // A cuántos sigue este usuario (no cambia al pulsar el botón de quien mira)
    #[Locked]
    public int $followingCount = 0;

    // Si quien mira puede empezar a seguirle: lo decide FollowPolicy::create una vez, al cargar
    // el perfil (el servidor lo vuelve a comprobar al pulsar)
    #[Locked]
    public bool $canFollow = false;

    public function mount(User $user, bool $following = false, int $followers = 0, int $followingCount = 0, bool $canFollow = false): void
    {
        $this->userId = $user->id;
        $this->username = $user->username;
        $this->following = $following;
        $this->followers = $followers;
        $this->followingCount = $followingCount;
        $this->canFollow = $canFollow;
    }

    public function toggle(FollowUser $follows)
    {
        // Un visitante sin sesión no puede seguir: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $target = User::findOrFail($this->userId);

        // Lo que pide el botón tal y como lo ve quien pulsa; cada sentido con su regla
        if ($this->following) {
            $this->authorize('delete', [Follow::class, $target]);
            $this->followers = $follows->unfollow(Auth::user(), $target);
            $this->following = false;
        } else {
            // Sin sanción, no a uno mismo ni a un baneado (FollowPolicy)
            $this->authorize('create', [Follow::class, $target]);
            $this->followers = $follows->follow(Auth::user(), $target);
            $this->following = true;
        }

        $this->dispatch('follow-changed', following: $this->following, username: $this->username);
    }

    public function render()
    {
        return view('livewire.follow-button', [
            'isSelf' => Auth::id() === $this->userId,
        ]);
    }
}
