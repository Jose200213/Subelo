<?php

namespace App\Livewire;

use App\Actions\Sanctions\ApplySanction;
use App\Livewire\Concerns\RemembersPage;
use App\Livewire\Forms\SanctionForm;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón "Sancionar" + modal (tabla de usuarios de los paneles)
class SanctionUser extends Component
{
    use AuthorizesRequests;
    use RemembersPage;

    #[Locked]
    public $userId;

    // Solo para el título del modal: lo pasa la tabla y así no se consulta por fila
    #[Locked]
    public $username;

    public $sanctioning = false;

    public SanctionForm $form;

    public function mount($userId, $username = null)
    {
        $this->userId = $userId;
        $this->username = $username ?? User::find($userId)?->username;
        $this->rememberPage();
    }

    public function sanction(ApplySanction $applySanction)
    {
        $target = User::findOrFail($this->userId);

        // MOD solo a USER; ADMIN a cualquiera salvo a sí mismo y al último admin
        $this->authorize('create', [Sanction::class, $target]);

        $this->form->reason = trim((string) $this->form->reason);
        $this->form->validate();

        $applySanction->handle(Auth::user(), $target, $this->form->type, $this->form->reason, $this->form->daysForType());

        return $this->backToPage("Sanción aplicada a {$target->username}.");
    }

    public function render()
    {
        return view('livewire.sanction-user');
    }
}
