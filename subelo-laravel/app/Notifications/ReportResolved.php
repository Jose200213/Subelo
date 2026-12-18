<?php

namespace App\Notifications;

use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso al usuario que reportó: su reporte se ha aceptado o rechazado
class ReportResolved extends Notification
{
    use Queueable;

    protected bool $accepted;

    protected string $contentLabel;

    protected string $url;

    // Se guarda todo como datos simples porque, si se acepta borrando el
    // contenido, el reporte y el post dejan de existir justo después
    public function __construct(Report $report, bool $contentDeleted = false)
    {
        $this->accepted = $report->status === 'ACCEPTED';
        $this->contentLabel = $report->contentLabel();
        $respaldo = $report->reportable_type === 'MESSAGE' ? route('messages.index') : route('homepage');
        $this->url = $contentDeleted ? $respaldo : ($report->contentUrl() ?? $respaldo);
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $resultado = $this->accepted
            ? 'ha sido aceptado. Gracias por ayudar a cuidar el foro.'
            : 'ha sido revisado y rechazado.';

        return [
            'kind' => 'report-resolved',
            'url' => $this->url,
            'message' => "Tu reporte sobre un {$this->contentLabel} {$resultado}",
        ];
    }
}
