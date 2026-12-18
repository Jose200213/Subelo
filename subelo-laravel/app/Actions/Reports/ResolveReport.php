<?php

namespace App\Actions\Reports;

use App\Actions\Sanctions\ApplySanction;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ContentRemoved;
use App\Notifications\ReportResolved;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ResolveReport
{
    public function __construct(private ApplySanction $applySanction) {}

    /**
     * Acepta o rechaza un reporte. Si se acepta con $deleteContent, borra
     * también el post o comentario (respetando PostPolicy/CommentPolicy), y
     * con $sanction (['user', 'type', 'reason', 'days']) sanciona al autor.
     * La autorización para resolver (ReportPolicy::resolve) va en el componente.
     *
     * Devuelve false si otro moderador lo resolvió antes: en ese caso no se
     * hace nada (ni se avisa, ni se sanciona, ni se registra en auditoría).
     */
    public function handle(Report $report, User $resolver, bool $accept, bool $deleteContent = false, ?array $sanction = null): bool
    {
        $content = $report->reportable;
        $deleteContent = $accept && $deleteContent && $content !== null;

        // Antes de tocar nada: si no puede borrar/retirar el contenido, no se resuelve a medias
        if ($deleteContent) {
            $habilidad = $content instanceof Message ? 'retire' : 'delete';
            Gate::forUser($resolver)->authorize($habilidad, $content);
        }

        return DB::transaction(function () use ($report, $resolver, $accept, $deleteContent, $content, $sanction) {
            // Bloquea la fila: si dos moderadores resuelven a la vez, el segundo
            // espera aquí y luego ve que ya no está pendiente
            $locked = Report::whereKey($report->id)->lockForUpdate()->first();

            if (! $locked || $locked->status !== 'PENDING') {
                return false;
            }

            $contentType = match ($locked->reportable_type) {
                'POST' => 'post',
                'COMMENT' => 'comment',
                'MESSAGE' => 'message',
                default => 'content',
            };
            // En auditoría nunca se guarda el texto de un mensaje privado
            $etiqueta = match (true) {
                $content instanceof Post => $content->title,
                $content instanceof Comment => 'Comentario en post #'.$content->post_id,
                $content instanceof Message => 'Mensaje en conversación #'.$content->conversation_id,
                default => 'Reporte #'.$locked->id,
            };

            $locked->forceFill([
                'status' => $accept ? 'ACCEPTED' : 'REJECTED',
                'resolved_by' => $resolver->id,
                'resolved_at' => now(),
            ])->save();

            $locked->reporter?->notify(new ReportResolved($locked, $deleteContent));

            if ($accept && $sanction !== null) {
                // La sanción queda detallada en la misma fila de auditoría del reporte (sin duplicar)
                $this->applySanction->handle(
                    $resolver,
                    $sanction['user'],
                    $sanction['type'],
                    $sanction['reason'],
                    $sanction['days'],
                    registrarAuditoria: false,
                );
            }

            // En posts/comentarios se borra el contenido (y sus reportes); en mensajes se retira
            // conservando la fila para que la burbuja muestre «Mensaje retirado por moderación»
            if ($deleteContent) {
                if ($content->user && $content->user_id !== $resolver->id) {
                    $content->user->notify(new ContentRemoved($content, byReport: true));
                }

                if ($content instanceof Message) {
                    $content->forceFill([
                        'deleted_at' => now(),
                        'deleted_by' => $resolver->id,
                    ])->save();
                } else {
                    $content->delete();
                }
            }

            $metadata = ['content_type' => $contentType];
            if ($accept) {
                $metadata['deleted'] = $deleteContent;
                $metadata['sanctioned'] = $sanction !== null;
                if ($sanction !== null) {
                    $metadata['sanction_type'] = $sanction['type'];
                    $metadata['days'] = $sanction['type'] === 'SUSPENSION' ? $sanction['days'] : null;
                    $metadata['reason'] = $sanction['reason'];
                    $metadata['target_username'] = $sanction['user']->username;
                }
            }

            Auditoria::registrar(
                $resolver,
                $accept ? AuditLog::REPORT_ACCEPTED : AuditLog::REPORT_REJECTED,
                $locked,
                $etiqueta,
                $metadata,
            );

            return true;
        });
    }
}
