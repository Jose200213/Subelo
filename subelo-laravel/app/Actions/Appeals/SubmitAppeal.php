<?php

namespace App\Actions\Appeals;

use App\Models\Appeal;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\NewAppeal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;

class SubmitAppeal
{
    /**
     * Crea la apelación y avisa a quien puede resolverla. Autoriza aquí
     * (AppealPolicy::create), además de en el componente.
     *
     * Si dos envíos casi a la vez pasan la policy, el segundo devuelve la
     * apelación que ya existe y no avisa otra vez.
     */
    public function handle(User $user, Sanction $sanction, string $message): Appeal
    {
        [$appeal, $created] = DB::transaction(function () use ($user, $sanction, $message) {
            // Bloquea la sanción y trabaja con esa copia: las apelaciones simultáneas
            // se atienden de una en una y ven el estado ya actualizado
            $locked = Sanction::whereKey($sanction->id)->lockForUpdate()->firstOrFail();

            // Doble envío: la apelación ya existe. Solo se devuelve a su dueño
            // (no se autoriza `create`, que la deniega justo por existir)
            if ($existing = $locked->appeal()->first()) {
                Gate::forUser($user)->authorize('view', $existing);

                return [$existing, false];
            }

            Gate::forUser($user)->authorize('create', [Appeal::class, $locked]);

            return [Appeal::create([
                'sanction_id' => $locked->id,
                'user_id' => $user->id,
                'message' => $message,
            ]), true];
        });

        if ($created) {
            Notification::send($this->recipients($appeal), new NewAppeal($appeal));
        }

        return $appeal;
    }

    /**
     * Solo quien puede resolverla (AppealPolicy::resolve): admins y, si apela un
     * USER, moderadores; nunca quien impuso la sanción ni quien no puede participar.
     * El equipo de moderación es pequeño: se filtra con la propia policy para no
     * repetir sus reglas aquí.
     */
    private function recipients(Appeal $appeal)
    {
        $appeal->load(['sanction', 'user']);

        return User::whereIn('role', ['ADMIN', 'MODERATOR'])
            ->get()
            ->filter(fn (User $candidate) => Gate::forUser($candidate)->allows('resolve', $appeal));
    }
}
