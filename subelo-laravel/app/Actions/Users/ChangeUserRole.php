<?php

namespace App\Actions\Users;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Auditoria;
use Illuminate\Support\Facades\DB;

// Cambia el rol de un usuario y anota el movimiento en auditoría dentro de la misma transacción
class ChangeUserRole
{
    /**
     * Devuelve false si el usuario ya tenía ese mismo rol (no guarda ni registra nada).
     * La autorización (UserPolicy::updateRole) y la validación del rol van antes.
     */
    public function handle(User $actor, User $target, string $newRole): bool
    {
        return DB::transaction(function () use ($actor, $target, $newRole): bool {
            $locked = User::whereKey($target->id)->lockForUpdate()->first();

            if (! $locked || $locked->role === $newRole) {
                return false;
            }

            $previousRole = $locked->role;

            $locked->forceFill(['role' => $newRole])->save();

            Auditoria::registrar($actor, AuditLog::ROLE_CHANGED, $locked, $locked->username, [
                'from' => $previousRole,
                'to' => $newRole,
            ]);

            return true;
        });
    }
}
