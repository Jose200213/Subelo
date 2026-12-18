<?php

namespace App\Livewire;

use App\Actions\Sanctions\RevokeSanction;
use App\Livewire\Concerns\RemembersPage;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Historial de sanciones de un usuario (moderadores y admins) con "Levantar" para admins
class UserSanctions extends Component
{
    use AuthorizesRequests;
    use RemembersPage;

    #[Locked]
    public $userId;

    #[Locked]
    public $username;

    // Número de sanciones que se ve en el botón (el historial se carga al abrir el modal)
    #[Locked]
    public $sanctionsCount = 0;

    public $showing = false;

    // Aspecto del botón: 'icon' (tablas) u 'on-dark' (cabecera verde del perfil público)
    #[Locked]
    public $variant = 'icon';

    /**
     * Las tablas de los paneles pasan el usuario ($target) y su número de sanciones
     * ($count) ya cargados: así montar el botón no consulta nada por fila.
     */
    public function mount($userId, $target = null, $count = null, $variant = 'icon')
    {
        $this->userId = $userId;
        $this->variant = $variant === 'on-dark' ? 'on-dark' : 'icon';
        $target = $target instanceof User ? $target : $this->target();

        // Admin: cualquiera; moderador: solo usuarios USER (SanctionPolicy::viewHistory)
        $this->authorize('viewHistory', [Sanction::class, $target]);

        $this->username = $target->username;
        $this->sanctionsCount = $count ?? Sanction::where('user_id', $this->userId)->count();
        $this->rememberPage();
    }

    public function revoke(int $sanctionId, RevokeSanction $revokeSanction)
    {
        // Solo sanciones de este usuario; el id llega del navegador
        $this->authorize('viewHistory', [Sanction::class, $this->target()]);
        $sanction = Sanction::where('user_id', $this->userId)->findOrFail($sanctionId);
        $this->authorize('revoke', $sanction);

        $revokeSanction->handle($sanction, Auth::user());

        return $this->backToPage('Sanción levantada.');
    }

    private function target(): User
    {
        return User::findOrFail($this->userId);
    }

    public function render()
    {
        // Con el modal cerrado no se consulta nada; al abrirlo se vuelve a autorizar
        $sanctions = collect();

        if ($this->showing) {
            $this->authorize('viewHistory', [Sanction::class, $this->target()]);

            $sanctions = Sanction::where('user_id', $this->userId)
                ->with(['moderator', 'revoker', 'appeal.resolver'])
                ->latest('id')
                ->get();
        }

        return view('livewire.user-sanctions', ['sanctions' => $sanctions]);
    }
}
