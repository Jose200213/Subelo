<?php

namespace App\Actions\Sanctions;

use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\AppealResolved;
use App\Notifications\SanctionLifted;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;

class RevokeSanction
{
    /**
     * Levanta una sanción antes de tiempo. No se borra: queda en el historial
     * como "Levantada" con quién y cuándo. Autorización: SanctionPolicy::revoke
     * (panel, solo admins) o AppealPolicy::resolve (al aceptar una apelación).
     *
     * Si la sanción tenía una apelación pendiente, se cierra como ACEPTADA: lo que
     * pedía (que se levantara) ya está hecho, y así no queda en la cola para que
     * alguien la rechace después. El usuario recibe UN solo aviso: el de la
     * apelación, que ya cuenta que se ha levantado la suspensión.
     *
     * Con $notify a false no se avisa y con $registrarAuditoria a false no se
     * duplica la fila en auditoría (los usa ResolveAppeal).
     */
    public function handle(Sanction $sanction, User $admin, bool $notify = true, bool $registrarAuditoria = true): void
    {
        [$levantada, $appeal] = DB::transaction(function () use ($sanction, $admin, $registrarAuditoria): array {
            // Primero la apelación (el mismo orden de bloqueo que ResolveAppeal)
            $appeal = Appeal::where('sanction_id', $sanction->id)->pending()->lockForUpdate()->first();
            $locked = Sanction::whereKey($sanction->id)->lockForUpdate()->first();

            if (! $locked || $locked->revoked_at !== null) {
                return [false, null];
            }

            $ahora = now();

            $sanction->forceFill([
                'revoked_at' => $ahora,
                'revoked_by' => $admin->id,
            ])->save();

            $appeal?->forceFill([
                'status' => 'ACCEPTED',
                'resolved_by' => $admin->id,
                'resolution_note' => Appeal::NOTE_LIFTED,
                'resolved_at' => $ahora,
            ])->save();

            if ($registrarAuditoria) {
                Auditoria::registrar($admin, AuditLog::SANCTION_REVOKED, $sanction, $sanction->user?->username, [
                    'sanction_type' => $sanction->sanction_type,
                    'closed_appeal' => $appeal !== null,
                ]);
            }

            return [true, $appeal];
        });

        if (! $levantada || ! $notify) {
            return;
        }

        $appeal?->setRelation('sanction', $sanction);

        $sanction->user?->notify($appeal ? new AppealResolved($appeal) : new SanctionLifted($sanction));
    }
}
