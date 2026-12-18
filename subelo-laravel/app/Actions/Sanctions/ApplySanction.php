<?php

namespace App\Actions\Sanctions;

use App\Models\AuditLog;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\UserSanctioned;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;

class ApplySanction
{
    /**
     * Registra la sanción y avisa al usuario. La autorización
     * (SanctionPolicy::create) y la validación (SanctionForm) van antes.
     *
     * Con $registrarAuditoria a false no anota otra fila en auditoría (lo usa
     * ResolveReport cuando la sanción forma parte de aceptar un reporte).
     */
    public function handle(
        User $moderator,
        User $target,
        string $type,
        string $reason,
        ?int $days = null,
        bool $registrarAuditoria = true,
    ): Sanction {
        $sanction = DB::transaction(function () use ($moderator, $target, $type, $reason, $days, $registrarAuditoria): Sanction {
            $sanction = Sanction::create([
                'user_id' => $target->id,
                'moderator_id' => $moderator->id,
                'sanction_type' => $type,
                'reason' => $reason,
                'expires_at' => $type === 'SUSPENSION' ? now()->addDays($days) : null,
            ]);

            if ($registrarAuditoria) {
                Auditoria::registrar($moderator, AuditLog::SANCTION_APPLIED, $sanction, $target->username, [
                    'sanction_type' => $type,
                    'days' => $type === 'SUSPENSION' ? $days : null,
                    'reason' => $reason,
                ]);
            }

            return $sanction;
        });

        $target->notify(new UserSanctioned($sanction));

        // Un baneo cierra en el acto todas sus sesiones abiertas
        if ($type === 'BAN' && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $target->id)->delete();
        }

        return $sanction;
    }
}
