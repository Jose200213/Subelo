<?php

namespace App\Livewire;

use App\Actions\Appeals\SubmitAppeal;
use App\Models\Appeal;
use App\Models\Sanction;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón «Apelar» + modal con el mensaje, dentro del aviso de suspensión del layout.
// Si ya se apeló, muestra en su lugar el estado de la apelación.
class AppealSanction extends Component
{
    use AuthorizesRequests;
    use InteractsWithBanner;

    #[Locked]
    public $sanctionId;

    public $appealing = false;

    public $message = '';

    protected function rules(): array
    {
        return [
            'message' => ['required', 'string', 'min:'.Appeal::MESSAGE_MIN, 'max:'.Appeal::MESSAGE_MAX],
        ];
    }

    protected function messages(): array
    {
        return [
            'message.required' => 'Explica por qué crees que la suspensión no es justa.',
            'message.min' => 'Cuéntalo con algo más de detalle (mínimo '.Appeal::MESSAGE_MIN.' caracteres).',
            'message.max' => 'El mensaje puede tener como máximo '.Appeal::MESSAGE_MAX.' caracteres.',
        ];
    }

    public function mount(Sanction $sanction)
    {
        // Solo el propio sancionado ve su aviso
        abort_unless(Auth::id() === $sanction->user_id, 403);

        $this->sanctionId = $sanction->id;
    }

    public function submit(SubmitAppeal $submitAppeal)
    {
        $sanction = Sanction::findOrFail($this->sanctionId);

        // Suspensión propia, en vigor y sin apelar todavía (AppealPolicy)
        $this->authorize('create', [Appeal::class, $sanction]);

        $this->message = trim((string) $this->message);
        $this->validate();

        $submitAppeal->handle(Auth::user(), $sanction, $this->message);

        $this->reset('message', 'appealing');
        $this->banner('Apelación enviada: el equipo de moderación la revisará.');
    }

    public function render()
    {
        return view('livewire.appeal-sanction', [
            'appeal' => Appeal::where('sanction_id', $this->sanctionId)
                ->where('user_id', Auth::id())
                ->first(),
        ]);
    }
}
