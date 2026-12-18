<?php

namespace App\Livewire;

use App\Actions\Asistente\OpinarReporte;
use App\Actions\Asistente\OpinionNoDisponible;
use App\Actions\Reports\ResolveReport;
use App\Livewire\Forms\SanctionForm;
use App\Models\Message;
use App\Models\Report;
use App\Models\Sanction;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\Cupo;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Attributes\Locked;
use Livewire\Component;

// Cola de reportes pendientes (panel de moderación y de administración)
class ReportQueue extends Component
{
    use AuthorizesRequests;
    use InteractsWithBanner;

    // Modal "Aceptar" abierto y reporte seleccionado (Locked: solo lo cambia openAccept() en servidor)
    public $accepting = false;

    #[Locked]
    public $selectedReportId = null;

    public $deleteContent = false;

    // Sancionar además al autor del contenido (bloque de sanciones)
    public $sanctionAuthor = false;

    public SanctionForm $sanctionForm;

    // Contexto acotado (mensaje reportado + 2 anteriores) desplegado en la cola para un reporte de mensaje
    #[Locked]
    public ?int $contextoReportId = null;

    // Opiniones orientativas del «Árbitro IA» por id de reporte (solo en memoria, nunca resuelve)
    #[Locked]
    public array $opiniones = [];

    #[Locked]
    public array $erroresOpinion = [];

    public function mount()
    {
        $this->authorize('viewAny', Report::class);
    }

    public function pedirOpinion(int $reportId, OpinarReporte $opinar): void
    {
        unset($this->opiniones[$reportId], $this->erroresOpinion[$reportId]);

        $report = $this->findAuthorized($reportId);

        try {
            $opinion = $opinar->handle(Auth::user(), $report);
        } catch (OpinionNoDisponible $e) {
            $this->erroresOpinion[$reportId] = $e->getMessage();

            return;
        }

        $this->opiniones[$reportId] = $opinion->toArray();
    }

    public function cerrarOpinion(int $reportId): void
    {
        unset($this->opiniones[$reportId], $this->erroresOpinion[$reportId]);
    }

    public function verContextoMensaje(int $reportId): void
    {
        if ($this->contextoReportId === $reportId) {
            $this->contextoReportId = null;

            return;
        }

        $report = $this->findAuthorized($reportId);

        if ($report->reportable instanceof Message) {
            $this->contextoReportId = $report->id;
        }
    }

    public function cerrarContextoMensaje(): void
    {
        $this->contextoReportId = null;
    }

    public function reject(int $reportId, ResolveReport $resolveReport)
    {
        $report = $this->findAuthorized($reportId);

        $resolved = $resolveReport->handle($report, Auth::user(), accept: false);
        unset($this->opiniones[$reportId], $this->erroresOpinion[$reportId]);
        if ($this->contextoReportId === $reportId) {
            $this->contextoReportId = null;
        }

        $resolved
            ? $this->banner('Reporte rechazado.')
            : $this->dangerBanner('Otro moderador ya había resuelto este reporte.');
    }

    public function openAccept(int $reportId)
    {
        $report = $this->findAuthorized($reportId);

        $this->selectedReportId = $reportId;
        $this->deleteContent = false;
        $this->sanctionAuthor = false;
        $this->sanctionForm->reset();
        $this->sanctionForm->reason = $report->reason;
        $this->resetErrorBag();
        $this->accepting = true;
    }

    public function accept(ResolveReport $resolveReport)
    {
        $report = $this->findAuthorized((int) $this->selectedReportId);
        $author = $report->contentAuthor();

        // La sanción se autoriza y valida antes de resolver: o todo o nada
        if ($this->sanctionAuthor) {
            abort_if($author === null, 404);
            $this->authorize('create', [Sanction::class, $author]);
            $this->sanctionForm->reason = trim((string) $this->sanctionForm->reason);
            $this->sanctionForm->validate();
        }

        // La sanción se aplica dentro de la misma transacción que resuelve el reporte
        $sanction = $this->sanctionAuthor ? [
            'user' => $author,
            'type' => $this->sanctionForm->type,
            'reason' => $this->sanctionForm->reason,
            'days' => $this->sanctionForm->daysForType(),
        ] : null;

        $resolved = $resolveReport->handle($report, Auth::user(), accept: true, deleteContent: (bool) $this->deleteContent, sanction: $sanction);
        unset($this->opiniones[$report->id], $this->erroresOpinion[$report->id]);
        if ($this->contextoReportId === $report->id) {
            $this->contextoReportId = null;
        }

        $this->reset('accepting', 'selectedReportId', 'deleteContent', 'sanctionAuthor');
        $this->sanctionForm->reset();

        $resolved
            ? $this->banner('Reporte aceptado.')
            : $this->dangerBanner('Otro moderador ya había resuelto este reporte.');
    }

    // El id llega del navegador: se vuelve a autorizar siempre en el servidor
    private function findAuthorized(int $reportId): Report
    {
        $report = Report::with('reportable.user')->findOrFail($reportId);
        $this->authorize('resolve', $report);

        return $report;
    }

    public function render()
    {
        $reports = Report::pending()
            ->visibleFor(Auth::user())
            ->with(['reporter', 'reportable.user'])
            ->latest()
            ->get();

        $selected = $reports->firstWhere('id', $this->selectedReportId);
        $reporteConContexto = $reports->firstWhere('id', $this->contextoReportId);

        // Solo se consulta el contexto (máx. 3 mensajes, 1 consulta) cuando se abre el detalle o el modal de un mensaje
        $contextoMensajes = $reporteConContexto && $reporteConContexto->reportable instanceof Message
            ? $reporteConContexto->contextoMensaje()
            : collect();

        $contextoModal = $selected && $selected->reportable instanceof Message
            ? ($reporteConContexto && $reporteConContexto->id === $selected->id ? $contextoMensajes : $selected->contextoMensaje())
            : collect();

        $arbitroActivo = Ayudante::activo();
        $cupo = $arbitroActivo ? app(Cupo::class) : null;
        $usosIaRestantes = $cupo ? $cupo->restantes(Auth::user()) : 0;
        $iaParada = $cupo !== null && ($usosIaRestantes === 0 || $cupo->parado());

        return view('livewire.report-queue', [
            'reports' => $reports,
            'selected' => $selected,
            'contextoMensajes' => $contextoMensajes,
            'contextoModal' => $contextoModal,
            'arbitroActivo' => $arbitroActivo,
            'arbitroFalso' => Ayudante::modoFalso(),
            'usosIaRestantes' => $usosIaRestantes,
            'iaParada' => $iaParada,
        ]);
    }
}
