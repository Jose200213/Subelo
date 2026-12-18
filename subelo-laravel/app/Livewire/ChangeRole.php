<?php

namespace App\Livewire;

use App\Actions\Users\ChangeUserRole;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ChangeRole extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public $user;

    protected $allowedRoles = ['ADMIN', 'MODERATOR', 'USER'];

    // Recibir el usuario como parámetro en el mount
    public function mount(User $user)
    {
        $this->user = $user;
    }

    // Método para actualizar el rol
    public function updateRole($newRole, ChangeUserRole $changeUserRole)
    {
        // Solo ADMIN, nunca su propio rol ni el del último ADMIN (UserPolicy)
        $this->authorize('updateRole', $this->user);

        // Validar que el rol sea válido
        if (! in_array($newRole, $this->allowedRoles, true)) {
            $this->addError('role', 'El rol seleccionado no es válido');

            return;
        }

        // Guarda el cambio y anota en auditoría (si el rol es igual, no hace nada)
        $changeUserRole->handle(Auth::user(), $this->user, $newRole);
        $this->user->refresh();

        session()->flash('message', 'Rol actualizado.');
    }

    public function render()
    {
        return view('livewire.change-role');
    }
}
