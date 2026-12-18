<?php

namespace App\Support;

use App\Models\Comment;
use App\Models\Conversation;
use App\Models\Report;
use App\Models\Vote;
use App\Notifications\PlayerSignedUp;
use Illuminate\Support\Facades\DB;

/**
 * Borra lo que cuelga de unos posts y comentarios y que la base de datos no borra
 * en cascada: votos, reportes y menciones (son polimórficos), guardados, encuestas y avisos (guardan los
 * ids dentro del JSON de `data`). Lo usan los eventos `deleting` de Post, Comment y User.
 *
 * Siempre el mismo número de consultas, se borre un comentario o un usuario con cien
 * posts, y UNA sola pasada por la tabla de avisos: buscar dentro del JSON no usa
 * índices, así que recorrerla una vez por post o comentario no escala.
 */
final class Limpieza
{
    /**
     * @param  iterable<int>  $postIds  Posts que se van a borrar (sus comentarios se buscan aquí)
     * @param  iterable<int>  $commentIds  Comentarios sueltos que se van a borrar, en otros posts (con sus respuestas)
     * @param  int|null  $votante  Usuario que se borra: también los avisos que otros recibieron por sus votos
     *                             y por apuntarse a sus convocatorias
     * @param  iterable<int>  $reportIds  Otros reportes que se van con lo borrado (los que hizo el usuario)
     * @param  iterable<int>  $appealIds  Apelaciones que se van con lo borrado (por sus avisos)
     */
    public static function contenido(
        iterable $postIds,
        iterable $commentIds = [],
        ?int $votante = null,
        iterable $reportIds = [],
        iterable $appealIds = [],
    ): void {
        $postIds = self::ids($postIds);
        $sueltos = self::conSusRespuestas(self::ids($commentIds));
        $deLosPosts = $postIds ? self::ids(Comment::whereIn('post_id', $postIds)->pluck('comment_id')) : [];
        $comentarios = array_values(array_unique([...$sueltos, ...$deLosPosts]));

        if ($postIds) {
            Vote::where('type', 'POST')->whereIn('object_id', $postIds)->delete();
            DB::table('bookmarks')->whereIn('post_id', $postIds)->delete();
            // También las borra la cascada de la BD; aquí, como los guardados, por si acaso
            DB::table('post_confirmations')->whereIn('post_id', $postIds)->delete();
            DB::table('post_signups')->whereIn('post_id', $postIds)->delete();

            // Encuestas de esos posts, con sus votos y opciones: tres consultas sea cual sea su número
            // (la cascada de la BD también lo haría; aquí, en bloque y explícito, como lo demás)
            $encuestas = DB::table('polls')->select('id')->whereIn('post_id', $postIds);
            DB::table('poll_votes')->whereIn('poll_id', $encuestas)->delete();
            DB::table('poll_options')->whereIn('poll_id', $encuestas)->delete();
            DB::table('polls')->whereIn('post_id', $postIds)->delete();

            // Chats de convocatoria ('signup') de esos posts: en bloque (incluidos reportes sobre sus mensajes)
            $chatsConvocatoria = self::ids(
                DB::table('conversations')
                    ->where('kind', Conversation::KIND_SIGNUP)
                    ->whereIn('post_id', $postIds)
                    ->pluck('id')
            );

            if ($chatsConvocatoria) {
                $mensajesConvocatoria = self::ids(
                    DB::table('messages')->whereIn('conversation_id', $chatsConvocatoria)->pluck('id')
                );
                self::limpiarReportesDeMensajes($mensajesConvocatoria);
                DB::table('messages')->whereIn('conversation_id', $chatsConvocatoria)->delete();
                DB::table('conversation_user')->whereIn('conversation_id', $chatsConvocatoria)->delete();
                DB::table('conversations')->whereIn('id', $chatsConvocatoria)->delete();
            }

            // Mensajes directos que citaban estos posts conservan su texto, solo pierden el enlace de contexto
            DB::table('messages')->whereIn('post_id', $postIds)->update(['post_id' => null]);
        }

        // Quien se borra se lleva sus votos en encuestas ajenas (los recuentos se calculan al leer)
        if ($votante !== null) {
            DB::table('poll_votes')->where('user_id', $votante)->delete();
            // Sus trofeos de temporada (el podio queda con el hueco; no se recalcula)
            DB::table('season_results')->where('user_id', $votante)->delete();
        }

        if ($comentarios) {
            Vote::where('type', 'COMMENT')->whereIn('object_id', $comentarios)->delete();
        }

        // Menciones @usuario de ese contenido (polimórficas, como los votos): una sola consulta
        if ($postIds || $comentarios) {
            DB::table('mentions')->where(function ($menciones) use ($postIds, $comentarios) {
                if ($postIds) {
                    $menciones->orWhere(fn ($q) => $q->where('mentionable_type', 'POST')->whereIn('mentionable_id', $postIds));
                }
                if ($comentarios) {
                    $menciones->orWhere(fn ($q) => $q->where('mentionable_type', 'COMMENT')->whereIn('mentionable_id', $comentarios));
                }
            })->delete();
        }

        // Reportes sobre ese contenido. Sus avisos llevan el post del contenido
        // reportado, así que solo hay que buscar por report_id los de comentarios
        // sueltos y los que se pasen
        $sobreElContenido = ($postIds || $comentarios)
            ? Report::query()->where(function ($reportes) use ($postIds, $comentarios) {
                if ($postIds) {
                    $reportes->orWhere(fn ($q) => $q->where('reportable_type', 'POST')->whereIn('reportable_id', $postIds));
                }
                if ($comentarios) {
                    $reportes->orWhere(fn ($q) => $q->where('reportable_type', 'COMMENT')->whereIn('reportable_id', $comentarios));
                }
            })->get(['id', 'reportable_type', 'reportable_id'])
            : collect();

        $reportIds = self::ids($reportIds);
        $avisosDeReportes = [
            ...$reportIds,
            ...$sobreElContenido
                ->filter(fn (Report $r) => $r->reportable_type === 'COMMENT' && in_array((int) $r->reportable_id, $sueltos, true))
                ->pluck('id')->all(),
        ];

        self::avisos($postIds, $sueltos, $votante, $avisosDeReportes, self::ids($appealIds));

        $todos = array_unique([...$reportIds, ...$sobreElContenido->pluck('id')->all()]);
        if ($todos) {
            Report::whereIn('id', $todos)->delete();
        }
    }

    /**
     * Limpia en bloque la mensajería y bloqueos de un usuario que se elimina:
     * conversaciones 1 a 1 en las que participaba, sus mensajes (incluidos los de chats de
     * convocatoria), sus filas en `conversation_user` y sus bloqueos en ambos sentidos.
     */
    public static function mensajesDeUsuario(int $userId): void
    {
        $directas = self::ids(
            DB::table('conversations')
                ->join('conversation_user', 'conversation_user.conversation_id', '=', 'conversations.id')
                ->where('conversations.kind', Conversation::KIND_DIRECT)
                ->where('conversation_user.user_id', $userId)
                ->pluck('conversations.id')
        );

        $mensajesABorrar = self::ids(
            DB::table('messages')
                ->where(function ($q) use ($userId, $directas) {
                    $q->where('user_id', $userId);
                    if ($directas) {
                        $q->orWhereIn('conversation_id', $directas);
                    }
                })
                ->pluck('id')
        );

        self::limpiarReportesDeMensajes($mensajesABorrar);

        if ($mensajesABorrar) {
            DB::table('messages')->whereIn('id', $mensajesABorrar)->delete();
        }

        DB::table('messages')->where('deleted_by', $userId)->update(['deleted_by' => null]);

        DB::table('conversation_user')
            ->where(function ($q) use ($userId, $directas) {
                $q->where('user_id', $userId);
                if ($directas) {
                    $q->orWhereIn('conversation_id', $directas);
                }
            })
            ->delete();

        if ($directas) {
            DB::table('conversations')->whereIn('id', $directas)->delete();
        }

        DB::table('user_blocks')
            ->where('blocker_id', $userId)
            ->orWhere('blocked_id', $userId)
            ->delete();
    }

    /**
     * Borra en bloque los reportes polimórficos (y sus avisos) que apuntaban a mensajes eliminados.
     *
     * @param  list<int>  $messageIds
     */
    private static function limpiarReportesDeMensajes(array $messageIds): void
    {
        if (! $messageIds) {
            return;
        }

        $reportIds = self::ids(
            Report::where('reportable_type', 'MESSAGE')
                ->whereIn('reportable_id', $messageIds)
                ->pluck('id')
        );

        if (! $reportIds) {
            return;
        }

        self::avisos([], [], null, $reportIds, []);
        Report::whereIn('id', $reportIds)->delete();
    }

    /**
     * Una sola consulta: todos los avisos que apuntan a algo de lo borrado. Los de
     * un post y de sus comentarios (comentado, votado, reportado) llevan `post_id`,
     * así que el resto de claves solo se miran si hacen falta: cada condición más es
     * otra lectura del JSON en cada fila.
     */
    private static function avisos(array $postIds, array $sueltos, ?int $votante, array $reportIds, array $appealIds): void
    {
        // Sin nada que buscar no se lanza: un where vacío borraría todos los avisos
        if (! $postIds && ! $sueltos && $votante === null && ! $reportIds && ! $appealIds) {
            return;
        }

        DB::table('notifications')
            ->where(function ($avisos) use ($postIds, $sueltos, $votante, $reportIds, $appealIds) {
                if ($postIds) {
                    $avisos->orWhereIn('data->post_id', $postIds);
                }
                if ($sueltos) {
                    // Comentado (comment_id) y votado (type + object_id)
                    $avisos->orWhereIn('data->comment_id', $sueltos)
                        ->orWhere(fn ($q) => $q->where('data->type', 'COMMENT')->whereIn('data->object_id', $sueltos));
                }
                if ($votante !== null) {
                    $avisos->orWhere('data->voter_id', $votante)
                        ->orWhere(fn ($q) => $q->where('type', PlayerSignedUp::class)->where('data->user_id', $votante));
                }
                if ($reportIds) {
                    $avisos->orWhereIn('data->report_id', $reportIds);
                }
                if ($appealIds) {
                    $avisos->orWhereIn('data->appeal_id', $appealIds);
                }
            })
            ->delete();
    }

    /**
     * Los comentarios y todas sus respuestas: la BD las borra en cascada (comments.parent_id), sin
     * eventos, así que lo que cuelga de ellas también hay que limpiarlo aquí. Va nivel a nivel,
     * una consulta por nivel: como mucho Comment::MAX_DEPTH - 1.
     *
     * @param  list<int>  $ids
     * @return list<int>
     */
    private static function conSusRespuestas(array $ids): array
    {
        $todos = $ids;
        $nivel = $ids;

        for ($i = 1; $i < Comment::MAX_DEPTH && $nivel; $i++) {
            $nivel = self::ids(Comment::whereIn('parent_id', $nivel)->pluck('comment_id'));
            $todos = [...$todos, ...$nivel];
        }

        return array_values(array_unique($todos));
    }

    /**
     * @return list<int>
     */
    private static function ids(iterable $ids): array
    {
        return collect($ids)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }
}
