<?php

namespace App\Notifications;

use App\Models\Message;
use App\Models\Report;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

// Aviso a moderadores/admins de que hay un reporte nuevo en la cola
class NewReport extends Notification
{
    use Queueable;

    // Solo datos simples (no el modelo): la notificación no depende de que el reporte siga existiendo
    protected int $reportId;

    protected ?int $postId;

    protected string $reporterUsername;

    protected string $contentLabel;

    public function __construct(Report $report)
    {
        $content = $report->reportable;

        $this->reportId = $report->id;
        // En mensajes privados no asociamos el post de contexto al aviso del reporte
        $this->postId = $content instanceof Message ? null : $content?->post_id;
        $this->reporterUsername = $report->reporter->username;
        $this->contentLabel = $report->contentLabel();
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Solo si el reporte sigue pendiente (dos clics casi a la vez no generan dos avisos)
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return Report::whereKey($this->reportId)->pending()->exists();
    }

    public function toDatabase(object $notifiable): array
    {
        $panel = $notifiable->isAdmin() ? 'admin-panel' : 'moderation-panel';

        return [
            'kind' => 'report',
            'report_id' => $this->reportId,
            'post_id' => $this->postId,
            'url' => route($panel).'#reportes',
            'message' => "{$this->reporterUsername} ha reportado un {$this->contentLabel}.",
        ];
    }
}
