<?php

namespace App\Actions\Reputation;

use App\Models\User;
use App\Notifications\LevelUp;
use App\Support\Reputacion;

/**
 * Tras un voto recibido: ¿ha cruzado el autor un umbral de Reputacion::NIVELES? Una consulta (sus
 * puntos ya con este voto); los de antes son uno menos, porque cada voto vale un punto. Solo
 * se llama al crear un voto de otra persona (el autovoto no da puntos y VoteButton no llama
 * aquí), así que solo avisa de subidas, nunca de bajadas.
 *
 * Quitar un voto y volver a darlo no repite el aviso: si ya tiene uno de ese nivel, no se
 * manda otro (esa comprobación solo corre en el caso raro de cruzar un umbral).
 */
class NotifyLevelUp
{
    public function handle(User $author, ?int $postId = null): void
    {
        $despues = Reputacion::puntosDe([$author->id])[$author->id];
        $nivel = Reputacion::nivelPara($despues);

        if ($nivel['slug'] === Reputacion::nivelPara($despues - 1)['slug']) {
            return;
        }

        $yaAvisado = $author->notifications()
            ->where('type', LevelUp::class)
            ->where('data->level', $nivel['slug'])
            ->exists();

        if (! $yaAvisado) {
            $author->notify(new LevelUp($nivel, $despues, $postId));
        }
    }
}
