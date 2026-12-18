<?php

namespace App\Livewire;

use App\Actions\Reports\SubmitReport;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Botón "Reportar" + modal con el motivo, para un post o un comentario
class ReportItem extends Component
{
    use AuthorizesRequests;
    use InteractsWithBanner;

    // 'post', 'comment' o 'message'
    #[Locked]
    public $type;

    #[Locked]
    public $itemId;

    public $reporting = false;

    public $reason = '';

    // Tras reportar, el botón queda marcado (no se puede repetir mientras esté pendiente)
    public $reported = false;

    protected $rules = [
        'reason' => 'required|string|max:255',
    ];

    protected $messages = [
        'reason.required' => 'Indica el motivo del reporte.',
        'reason.max' => 'El motivo puede tener como máximo 255 caracteres.',
    ];

    // Aspecto del botón: 'icon', 'menu' (opción del menú «⋯»), 'text' o 'msg' (en burbujas de mensaje)
    #[Locked]
    public $variant = 'icon';

    public function mount($type, $itemId, $variant = 'icon', bool $reported = false)
    {
        $this->variant = in_array($variant, ['icon', 'menu', 'text', 'msg'], true) ? $variant : 'icon';
        $this->type = $type;
        $this->itemId = $itemId;
        $this->reported = $reported;
    }

    public function report(SubmitReport $submitReport)
    {
        // Un visitante sin sesión no puede reportar: lo mandamos al login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $content = match ($this->type) {
            'comment' => Comment::findOrFail($this->itemId),
            'message' => Message::with('conversation')->findOrFail($this->itemId),
            default => Post::findOrFail($this->itemId),
        };

        // No es suyo y no tiene ya un reporte pendiente sobre esto (ReportPolicy)
        $this->authorize('create', [Report::class, $content]);

        $this->reason = trim($this->reason);
        $this->validate();

        $submitReport->handle(Auth::user(), $content, $this->reason);

        $this->reset('reason', 'reporting');
        $this->reported = true;
        $this->banner('Gracias: el equipo de moderación revisará tu reporte.');
    }

    public function render()
    {
        return view('livewire.report-item');
    }
}
