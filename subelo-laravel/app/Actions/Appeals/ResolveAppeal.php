<?php

namespace App\Actions\Appeals;

use App\Actions\Sanctions\RevokeSanction;
use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\AppealResolved;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ResolveAppeal
{
    public function __construct(private RevokeSanction $revokeSanction) {}

    /**
     * Acepta o rechaza una apelación y guarda quién, cuándo y la nota. Aceptarla
     * levanta la suspensión con RevokeSanction (queda en el historial, no se borra);
     * rechazarla la deja como está. Autoriza aquí (AppealPolicy::resolve).
     *
     * Devuelve false si otra persona la resolvió antes: en ese caso no se hace nada.
     */
    public function handle(Appeal $appeal, User $resolver, bool $accept, ?string $note = null): bool
    {
        Gate::forUser($resolver)->authorize('resolve', $appeal);

        return DB::transaction(function () use ($appeal, $resolver, $accept, $note) {
            // Bloquea la fila: si dos personas resuelven a la vez, la segunda
            // espera aquí y luego ve que ya no está pendiente
            $locked = Appeal::whereKey($appeal->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->isPending()) {
                return false;
            }

            $locked->forceFill([
                'status' => $accept ? 'ACCEPTED' : 'REJECTED',
                'resolved_by' => $resolver->id,
                'resolution_note' => filled($note) ? $note : null,
                'resolved_at' => now(),
            ])->save();

            // Si la suspensión ya terminó sola no hay nada que levantar.
            // Sin aviso ni fila extra de auditoría: todo queda en esta decisión.
            $levantada = $accept && $locked->sanction?->isActive();
            if ($levantada) {
                $this->revokeSanction->handle($locked->sanction, $resolver, notify: false, registrarAuditoria: false);
            }

            Auditoria::registrar(
                $resolver,
                $accept ? AuditLog::APPEAL_ACCEPTED : AuditLog::APPEAL_REJECTED,
                $locked,
                $locked->user?->username,
                [
                    'sanction_type' => $locked->sanction?->sanction_type ?? 'SUSPENSION',
                    'lifted' => $levantada,
                ],
            );

            $locked->user?->notify(new AppealResolved($locked));

            return true;
        });
    }
}
