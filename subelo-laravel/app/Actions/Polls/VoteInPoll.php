<?php

namespace App\Actions\Polls;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Votar en una encuesta, cambiar el voto o quitarlo. Un voto por persona (clave única encuesta +
 * usuario): votar otra opción actualiza la fila y quitarlo borra solo la suya. Todo dentro de una
 * transacción con la fila de la encuesta bloqueada (SELECT … FOR UPDATE), igual que la edición de
 * PollForm: nadie vota ni quita su voto entre que el autor comprueba que no hay votos y cambia las
 * opciones, ni justo después de cerrarse.
 *
 * Autoriza con PollPolicy::vote (además del componente).
 */
class VoteInPoll
{
    /**
     * @return array{voted: bool, changed: bool, closed: bool}
     */
    public function handle(Poll $poll, int $optionId, User $voter): array
    {
        Gate::forUser($voter)->authorize('vote', $poll);

        return DB::transaction(function () use ($poll, $optionId, $voter) {
            $bloqueada = Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail();

            // Se cerró mientras tanto (o la pestaña estaba abierta desde antes del cierre)
            if ($bloqueada->isClosed()) {
                return ['voted' => false, 'changed' => false, 'closed' => true];
            }

            // La opción tiene que ser de esta encuesta (no de otra con un id parecido)
            $opcion = PollOption::where('poll_id', $bloqueada->id)->whereKey($optionId)->firstOrFail();

            $voto = PollVote::firstOrNew(['poll_id' => $bloqueada->id, 'user_id' => $voter->id]);
            $cambia = $voto->exists && $voto->poll_option_id !== $opcion->id;

            if ($voto->exists && ! $cambia) {
                return ['voted' => true, 'changed' => false, 'closed' => false];
            }

            $voto->poll_option_id = $opcion->id;
            $voto->save();

            return ['voted' => true, 'changed' => $cambia, 'closed' => false];
        });
    }

    /**
     * Quitar el voto propio mientras la encuesta esté abierta. Idempotente: si el usuario no había
     * votado, no falla ni toca votos de otras personas.
     *
     * @return array{removed: bool, closed: bool}
     */
    public function remove(Poll $poll, User $voter): array
    {
        Gate::forUser($voter)->authorize('vote', $poll);

        return DB::transaction(function () use ($poll, $voter) {
            $bloqueada = Poll::whereKey($poll->id)->lockForUpdate()->firstOrFail();

            if ($bloqueada->isClosed()) {
                return ['removed' => false, 'closed' => true];
            }

            $borrados = PollVote::where('poll_id', $bloqueada->id)
                ->where('user_id', $voter->id)
                ->delete();

            return ['removed' => $borrados > 0, 'closed' => false];
        });
    }
}
