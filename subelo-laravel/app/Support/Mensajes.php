<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reglas comunes, límites antispam y contador de conversaciones no leídas.
 */
final class Mensajes
{
    // Límites contra el spam (RateLimiter de Laravel, por usuario)
    public const MAX_MENSAJES_POR_MINUTO = 20;

    public const VENTANA_MENSAJES_SEGUNDOS = 60;

    public const MAX_CONVERSACIONES_POR_DIA = 15;

    public const VENTANA_CONVERSACIONES_SEGUNDOS = 86400;

    public static function claveLimiteEnvio(int $userId): string
    {
        return "mensajes:envio:{$userId}";
    }

    public static function claveLimiteConversaciones(int $userId): string
    {
        return "mensajes:nuevas:{$userId}";
    }

    /**
     * Número de conversaciones con mensajes sin leer de otras personas, en UNA sola consulta.
     *
     * Incluye tanto conversaciones 1 a 1 ('direct') como chats de convocatorias ('signup')
     * en los que el lector participa en vivo (es el autor del post o sigue apuntado en post_signups).
     *
     * En chats de convocatoria donde el lector aún no ha entrado (sin fila en conversation_user):
     * - si es el autor, cuentan los mensajes de otros desde la creación del post;
     * - si es apuntado, cuentan solo los mensajes posteriores a su inscripción (post_signups.created_at).
     */
    public static function noLeidasDe(User $user): int
    {
        $userId = (int) $user->id;

        return (int) DB::table('conversations as c')
            ->leftJoin('conversation_user as cu', function ($join) use ($userId) {
                $join->on('cu.conversation_id', '=', 'c.id')
                    ->where('cu.user_id', '=', $userId);
            })
            ->leftJoin('posts as p', function ($join) {
                $join->on('p.post_id', '=', 'c.post_id')
                    ->where('c.kind', '=', Conversation::KIND_SIGNUP);
            })
            ->leftJoin('post_signups as ps', function ($join) use ($userId) {
                $join->on('ps.post_id', '=', 'c.post_id')
                    ->where('ps.user_id', '=', $userId)
                    ->where('c.kind', '=', Conversation::KIND_SIGNUP);
            })
            ->whereNotNull('c.last_message_at')
            ->where(function ($q) use ($userId) {
                $q->where(function ($direct) {
                    $direct->where('c.kind', Conversation::KIND_DIRECT)
                        ->whereNotNull('cu.user_id');
                })->orWhere(function ($signup) use ($userId) {
                    $signup->where('c.kind', Conversation::KIND_SIGNUP)
                        ->where(function ($participa) use ($userId) {
                            $participa->where('p.user_id', $userId)
                                ->orWhereNotNull('ps.user_id');
                        });
                });
            })
            ->whereExists(function ($sub) use ($userId) {
                $sub->select(DB::raw(1))
                    ->from('messages as m')
                    ->whereColumn('m.conversation_id', 'c.id')
                    ->where('m.user_id', '!=', $userId)
                    ->whereNull('m.deleted_at')
                    ->where(function ($sinLeer) use ($userId) {
                        $sinLeer->where(function ($conLectura) {
                            $conLectura->whereNotNull('cu.last_read_at')
                                ->whereColumn('m.created_at', '>', 'cu.last_read_at');
                        })->orWhere(function ($directSinAbrir) {
                            $directSinAbrir->whereNull('cu.last_read_at')
                                ->where('c.kind', Conversation::KIND_DIRECT);
                        })->orWhere(function ($signupSinAbrir) use ($userId) {
                            $signupSinAbrir->whereNull('cu.last_read_at')
                                ->where('c.kind', Conversation::KIND_SIGNUP)
                                ->where(function ($desde) use ($userId) {
                                    $desde->where('p.user_id', $userId)
                                        ->orWhereColumn('m.created_at', '>=', 'ps.created_at');
                                });
                        });
                    });
            })
            ->count();
    }

    /**
     * Lista de conversaciones del lector en UNA sola consulta (sin N+1):
     * incluye el último mensaje, los datos del interlocutor (en 'direct') o del post (en 'signup')
     * y el contador de mensajes sin leer de cada conversación.
     *
     * @return Collection<int, array{
     *     id: int,
     *     kind: string,
     *     post_id: ?int,
     *     titulo: string,
     *     avatar_user: ?User,
     *     otro_baneado: bool,
     *     ultimo_texto: string,
     *     ultimo_en: ?Carbon,
     *     no_leidos: int
     * }>
     */
    public static function listaPara(User $user): Collection
    {
        $userId = (int) $user->id;

        $ultimoPorConv = DB::table('messages')
            ->select('conversation_id')
            ->selectRaw('MAX(id) AS max_id')
            ->groupBy('conversation_id');

        $filas = DB::table('conversations as c')
            ->leftJoin('conversation_user as cu', function ($join) use ($userId) {
                $join->on('cu.conversation_id', '=', 'c.id')
                    ->where('cu.user_id', '=', $userId);
            })
            ->leftJoin('conversation_user as cu_otro', function ($join) use ($userId) {
                $join->on('cu_otro.conversation_id', '=', 'c.id')
                    ->where('cu_otro.user_id', '!=', $userId)
                    ->where('c.kind', '=', Conversation::KIND_DIRECT);
            })
            ->leftJoin('users as otro', 'otro.id', '=', 'cu_otro.user_id')
            ->leftJoin('posts as p', function ($join) {
                $join->on('p.post_id', '=', 'c.post_id')
                    ->where('c.kind', '=', Conversation::KIND_SIGNUP);
            })
            ->leftJoin('post_signups as ps', function ($join) use ($userId) {
                $join->on('ps.post_id', '=', 'c.post_id')
                    ->where('ps.user_id', '=', $userId)
                    ->where('c.kind', '=', Conversation::KIND_SIGNUP);
            })
            ->leftJoinSub($ultimoPorConv, 'ult', 'ult.conversation_id', '=', 'c.id')
            ->leftJoin('messages as lm', 'lm.id', '=', 'ult.max_id')
            ->leftJoin('users as lm_autor', 'lm_autor.id', '=', 'lm.user_id')
            ->where(function ($q) use ($userId) {
                $q->where(function ($direct) {
                    $direct->where('c.kind', Conversation::KIND_DIRECT)
                        ->whereNotNull('cu.user_id');
                })->orWhere(function ($signup) use ($userId) {
                    $signup->where('c.kind', Conversation::KIND_SIGNUP)
                        ->where(function ($participa) use ($userId) {
                            $participa->where('p.user_id', $userId)
                                ->orWhereNotNull('ps.user_id');
                        });
                });
            })
            ->select([
                'c.id',
                'c.kind',
                'c.post_id',
                'c.last_message_at',
                'c.created_at',
                'otro.id as otro_id',
                'otro.username as otro_username',
                'otro.profile_photo_path as otro_photo_path',
                'p.title as post_title',
                'lm.body as last_body',
                'lm.user_id as last_user_id',
                'lm.deleted_at as last_deleted_at',
                'lm.deleted_by as last_deleted_by',
                'lm.created_at as last_created_at',
                'lm_autor.username as last_author_username',
            ])
            ->selectSub(
                DB::table('messages as m')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('m.conversation_id', 'c.id')
                    ->where('m.user_id', '!=', $userId)
                    ->whereNull('m.deleted_at')
                    ->where(function ($sinLeer) use ($userId) {
                        $sinLeer->where(function ($conLectura) {
                            $conLectura->whereNotNull('cu.last_read_at')
                                ->whereColumn('m.created_at', '>', 'cu.last_read_at');
                        })->orWhere(function ($directSinAbrir) {
                            $directSinAbrir->whereNull('cu.last_read_at')
                                ->where('c.kind', Conversation::KIND_DIRECT);
                        })->orWhere(function ($signupSinAbrir) use ($userId) {
                            $signupSinAbrir->whereNull('cu.last_read_at')
                                ->where('c.kind', Conversation::KIND_SIGNUP)
                                ->where(function ($desde) use ($userId) {
                                    $desde->where('p.user_id', $userId)
                                        ->orWhereColumn('m.created_at', '>=', 'ps.created_at');
                                });
                        });
                    }),
                'unread_count'
            )
            ->selectSub(
                DB::table('sanctions as s')
                    ->selectRaw('COUNT(*)')
                    ->whereColumn('s.user_id', 'otro.id')
                    ->where('s.sanction_type', 'BAN')
                    ->whereNull('s.revoked_at')
                    ->where(function ($vigente) {
                        $vigente->whereNull('s.expires_at')
                            ->orWhere('s.expires_at', '>', now());
                    }),
                'otro_ban_count'
            )
            ->orderByRaw('COALESCE(c.last_message_at, c.created_at) DESC')
            ->orderByDesc('c.id')
            ->get();

        return $filas->map(function ($fila) use ($userId): array {
            $esDirecta = $fila->kind === Conversation::KIND_DIRECT;
            $avatarUser = null;

            if ($esDirecta && $fila->otro_id !== null) {
                $avatarUser = new User;
                $avatarUser->forceFill([
                    'id' => (int) $fila->otro_id,
                    'username' => (string) $fila->otro_username,
                    'profile_photo_path' => $fila->otro_photo_path,
                ]);
                $avatarUser->exists = true;
            }

            $otroBaneado = $esDirecta && (int) $fila->otro_ban_count > 0;
            $titulo = $esDirecta
                ? ($otroBaneado ? 'Cuenta no disponible' : (string) ($fila->otro_username ?? 'Usuario'))
                : (string) ($fila->post_title ?? 'Chat del equipo');

            $ultimoTexto = self::resumenUltimoMensaje(
                body: $fila->last_body,
                userId: $fila->last_user_id !== null ? (int) $fila->last_user_id : null,
                deletedAt: $fila->last_deleted_at,
                deletedBy: $fila->last_deleted_by !== null ? (int) $fila->last_deleted_by : null,
                authorUsername: $fila->last_author_username,
                viewerId: $userId,
                esGrupo: ! $esDirecta,
            );

            $ultimoEn = $fila->last_created_at
                ? Carbon::parse($fila->last_created_at)
                : ($fila->last_message_at ? Carbon::parse($fila->last_message_at) : null);

            return [
                'id' => (int) $fila->id,
                'kind' => (string) $fila->kind,
                'post_id' => $fila->post_id !== null ? (int) $fila->post_id : null,
                'titulo' => $titulo,
                'avatar_user' => $avatarUser,
                'otro_baneado' => $otroBaneado,
                'ultimo_texto' => $ultimoTexto,
                'ultimo_en' => $ultimoEn,
                'no_leidos' => (int) $fila->unread_count,
            ];
        });
    }

    /**
     * Etiqueta de día para agrupar burbujas en la conversación («Hoy», «Ayer» o fecha corta).
     */
    public static function etiquetaDia(Carbon $fecha): string
    {
        $hoy = now()->startOfDay();
        $dia = $fecha->copy()->startOfDay();

        if ($dia->equalTo($hoy)) {
            return 'Hoy';
        }

        if ($dia->equalTo($hoy->copy()->subDay())) {
            return 'Ayer';
        }

        return $fecha->year === $hoy->year
            ? $fecha->translatedFormat('j \d\e F')
            : $fecha->translatedFormat('j \d\e F \d\e Y');
    }

    private static function resumenUltimoMensaje(
        ?string $body,
        ?int $userId,
        ?string $deletedAt,
        ?int $deletedBy,
        ?string $authorUsername,
        int $viewerId,
        bool $esGrupo,
    ): string {
        if ($userId === null) {
            return 'Sin mensajes todavía';
        }

        if ($deletedAt !== null) {
            $retirado = $deletedBy === null || $deletedBy !== $userId;

            return $retirado ? 'Mensaje retirado por moderación' : 'Mensaje eliminado';
        }

        $plano = preg_replace('/\s+/u', ' ', trim((string) $body)) ?? '';

        if ($userId === $viewerId) {
            return 'Tú: '.$plano;
        }

        if ($esGrupo && $authorUsername) {
            return "{$authorUsername}: {$plano}";
        }

        return $plano;
    }
}
