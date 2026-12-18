<?php

namespace App\Actions\Reports;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class SubmitReport
{
    /**
     * Crea el reporte y avisa a quien puede gestionarlo. La autorización
     * (ReportPolicy::create) se comprueba antes, en el componente.
     *
     * Si ya hay un reporte PENDING de este usuario sobre lo mismo (por ejemplo,
     * dos clics casi a la vez que pasaron la policy), devuelve ese y no avisa otra vez.
     */
    public function handle(User $reporter, Post|Comment|Message $content, string $reason): Report
    {
        [$report, $created] = DB::transaction(function () use ($reporter, $content, $reason) {
            // Bloquea la fila del contenido: los reportes simultáneos sobre lo
            // mismo se atienden de uno en uno
            $content->newQuery()->whereKey($content->getKey())->lockForUpdate()->first();

            $existing = $content->reports()
                ->pending()
                ->where('reporter_id', $reporter->id)
                ->first();

            if ($existing) {
                return [$existing, false];
            }

            return [Report::create([
                'reporter_id' => $reporter->id,
                'reportable_type' => $content->getMorphClass(),
                'reportable_id' => $content->getKey(),
                'reason' => $reason,
            ]), true];
        });

        if ($created) {
            Notification::send($this->recipients($content, $reporter), new NewReport($report));
        }

        return $report;
    }

    /**
     * Admins siempre; moderadores solo si el autor es USER (si no, no podrían
     * resolverlo). Nunca se avisa a quien reporta.
     */
    private function recipients(Post|Comment|Message $content, User $reporter)
    {
        $roles = $content->user?->role === 'USER' ? ['ADMIN', 'MODERATOR'] : ['ADMIN'];

        return User::whereIn('role', $roles)->whereKeyNot($reporter->id)->get();
    }
}
