<?php

namespace App\Policies;

use App\Models\Appeal;
use App\Models\Sanction;
use App\Models\User;

class AppealPolicy
{
    /**
     * Apelar: solo una suspensión propia y en vigor (ni caducada ni levantada),
     * y solo una vez por sanción. Los avisos no se apelan y un baneado no
     * puede iniciar sesión, así que tampoco apela.
     */
    public function create(User $user, Sanction $sanction): bool
    {
        return $sanction->user_id === $user->id
            && $sanction->sanction_type === 'SUSPENSION'
            && $sanction->isActive()
            && $user->activeBan() === null
            && ! $sanction->appeal()->exists();
    }

    // Ver una apelación concreta: su autor (el sancionado)
    public function view(User $user, Appeal $appeal): bool
    {
        return $appeal->user_id === $user->id;
    }

    // Ver la cola de apelaciones: moderadores y admins
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isModerator();
    }

    /**
     * Resolver: admin cualquiera y moderador solo las de usuarios USER, siempre
     * que pueda participar. Nadie resuelve la apelación de una sanción que impuso
     * él mismo (imparcialidad), ni la suya propia.
     */
    public function resolve(User $user, Appeal $appeal): bool
    {
        if (! $appeal->isPending() || $appeal->user_id === $user->id || ! $user->canParticipate()) {
            return false;
        }

        $puedePorRol = $user->isAdmin()
            || ($user->isModerator() && $appeal->user?->role === 'USER');

        if (! $puedePorRol) {
            return false;
        }

        if ($appeal->sanction?->moderator_id !== $user->id) {
            return true;
        }

        // Excepción: un admin sí resuelve la de su propia sanción si no queda
        // ningún otro admin activo que pueda hacerlo
        return $user->isAdmin() && ! $this->hayOtroAdminActivo($user);
    }

    // ¿Existe otro admin que pueda participar (sin baneo ni suspensión en vigor)?
    private function hayOtroAdminActivo(User $user): bool
    {
        return User::where('role', 'ADMIN')
            ->whereKeyNot($user->id)
            ->whereDoesntHave('sanctions', fn ($q) => $q->active()->whereIn('sanction_type', ['BAN', 'SUSPENSION']))
            ->exists();
    }
}
