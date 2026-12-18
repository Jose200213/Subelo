<?php

namespace App\Actions\Mentions;

use App\Models\Comment;
use App\Models\Mention;
use App\Models\Post;
use App\Models\User;
use App\Notifications\UserMentioned;
use App\Support\Menciones;

class NotifyMentions
{
    /**
     * Avisa a los usuarios mencionados en un post o comentario recién guardado (al crearlo o
     * al editarlo). La autorización para guardar va antes, en el componente.
     *
     * - Solo las Menciones::MAX primeras menciones distintas del texto, de usuarios que existen.
     * - Nunca a uno mismo ni a un usuario baneado.
     * - Una sola vez por usuario y contenido: la fila de `mentions` es única, así que editar
     *   (o dos guardados a la vez) no repite el aviso. Quitar la mención no borra la fila:
     *   volver a ponerla tampoco avisa otra vez.
     *
     * - Quien ya recibe otro aviso por este mismo contenido ($yaAvisados: la respuesta a su
     *   comentario, por ejemplo) no recibe además el de la mención; su fila sí se guarda, para
     *   que editar el texto no le avise después.
     *
     * Consultas: una para los usuarios y dos por usuario nuevo (fila y aviso), cinco como mucho.
     *
     * @param  list<int>  $yaAvisados  Ids de usuarios que ya tienen aviso de este contenido
     * @return list<string> Usernames avisados ahora
     */
    public function handle(Post|Comment $content, User $author, array $yaAvisados = []): array
    {
        $nombres = Menciones::extraer($content->content);

        if ($nombres === []) {
            return [];
        }

        $mencionados = User::query()
            ->whereIn('username', $nombres)
            ->whereKeyNot($author->getKey())
            ->whereDoesntHave('sanctions', fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'))
            ->get(['id', 'username']);

        $avisados = [];

        foreach ($mencionados as $usuario) {
            $mencion = Mention::createOrFirst([
                'user_id' => $usuario->id,
                'mentionable_type' => $content->getMorphClass(),
                'mentionable_id' => $content->getKey(),
            ]);

            if ($mencion->wasRecentlyCreated && ! in_array($usuario->id, $yaAvisados, true)) {
                $usuario->notify(new UserMentioned($content, $author));
                $avisados[] = $usuario->username;
            }
        }

        return $avisados;
    }
}
