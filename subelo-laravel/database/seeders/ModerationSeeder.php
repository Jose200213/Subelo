<?php

namespace Database\Seeders;

use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ModerationSeeder extends Seeder
{
    /**
     * Moderación de demo, para que los paneles no salgan vacíos:
     * - 2 reportes pendientes (uno sobre un post y otro sobre un comentario).
     * - pablo_voley suspendido por el admin, con una apelación pendiente: se ve en la
     *   cola de apelaciones (la pueden resolver lucia_ferrer y admin) y en su aviso.
     * - irene_balonmano con una suspensión de hace semanas que el admin ya levantó.
     *
     * Y un historial de sanciones variado (historial()):
     * - 3 reportes pendientes más: uno sobre un comentario de pablo_voley previo a su
     *   suspensión, otro sobre un comentario de ana_tenis y otro sobre un post de la
     *   moderadora lucia_ferrer (ese solo lo ve y lo resuelve el admin).
     * - Un reporte aceptado con aviso (WARNING) a marcos_basket y otro rechazado.
     * - Una suspensión antigua y ya terminada de pablo_voley con su apelación rechazada,
     *   la apelación aceptada de la suspensión levantada de irene y un baneo a marcos que
     *   el admin levantó a las dos horas (la cuenta se confundió con una de spam).
     *
     * Solo con las cuentas de UserSeeder. Idempotente: cada cosa se busca por sus datos
     * fijos y solo se crea si no está, así que no duplica ni deshace lo que se haya
     * resuelto desde la web. El historial se siembra una sola vez (su marca es el baneo
     * levantado, y las sanciones nunca se borran): si luego se borra desde la web algo de lo
     * reportado, no se vuelve a reportar otra cosa. Como los demás seeders, no envía avisos.
     */
    public function run(): void
    {
        $users = User::whereIn('email', UserSeeder::SEEDED_EMAILS)->get()->keyBy('username');
        $admin = $users['admin'] ?? null;
        $lucia = $users['lucia_ferrer'] ?? null;
        $marcos = $users['marcos_basket'] ?? null;
        $ana = $users['ana_tenis'] ?? null;
        $pablo = $users['pablo_voley'] ?? null;
        $irene = $users['irene_balonmano'] ?? null;

        if (! $admin || ! $lucia || ! $marcos || ! $ana || ! $pablo || ! $irene) {
            return;
        }

        // Con la marca puesta, la moderación de demo ya se sembró entera: los reportes no se
        // vuelven a crear (si se borró lo reportado, no se reporta otra cosa en su lugar).
        // Las sanciones se buscan por sus datos fijos y nunca se borran, así que no hace falta.
        $yaSembrado = Sanction::where('user_id', $marcos->id)->where('reason', self::MARCA_HISTORIAL)->exists();

        if (! $yaSembrado) {
            $this->reportes($ana, $marcos, $irene);
        }
        $this->suspensionConApelacion($pablo, $admin);
        $this->sancionLevantada($irene, $lucia, $admin);
        if (! $yaSembrado) {
            $this->historial($admin, $lucia, $marcos, $ana, $pablo, $irene);
        }

        $this->auditoria($admin, $lucia, $marcos, $ana, $pablo, $irene);
    }

    // Motivo del baneo levantado: es también la marca de que la moderación de demo ya se sembró
    public const MARCA_HISTORIAL = 'Cuenta confundida con una de spam por el nombre: revisado y levantado.';

    /**
     * Más vida en los paneles y en los historiales (se siembra una sola vez, en una transacción).
     */
    private function historial(User $admin, User $lucia, User $marcos, User $ana, User $pablo, User $irene): void
    {
        DB::transaction(function () use ($admin, $lucia, $marcos, $ana, $pablo, $irene) {
            $this->reportesPendientes($admin, $marcos, $ana, $pablo, $irene, $lucia);
            $this->reportesResueltos($admin, $lucia, $marcos, $ana, $pablo, $irene);
            $this->suspensionTerminadaConApelacion($pablo, $lucia, $admin);
            $this->apelacionAceptada($irene, $admin);

            // Baneo por error, levantado a las dos horas (y marca de este historial)
            $desde = now()->subDays(25)->setTime(19, 10);
            $this->crearUnaVez(Sanction::class,
                ['user_id' => $marcos->id, 'sanction_type' => 'BAN', 'reason' => self::MARCA_HISTORIAL],
                ['moderator_id' => $admin->id, 'revoked_at' => $desde->copy()->addHours(2), 'revoked_by' => $admin->id],
                $desde,
            );
        });
    }

    // Comentario o post de $autor que todavía no tenga un reporte de $reportador
    private function contenidoDe(User $autor, string $tipo, User $reportador, ?User $fueraDelPostDe = null): Post|Comment|null
    {
        $query = $tipo === 'POST' ? Post::query() : Comment::query();
        $clave = $tipo === 'POST' ? 'post_id' : 'comment_id';

        return $query->where('user_id', $autor->id)
            ->when($fueraDelPostDe, fn ($q) => $q->whereHas('post', fn ($p) => $p->where('user_id', '!=', $fueraDelPostDe->id)))
            ->whereNotIn($clave, Report::where('reportable_type', $tipo)->where('reporter_id', $reportador->id)->select('reportable_id'))
            ->orderBy($clave)
            ->first();
    }

    private function reportar(User $reportador, Post|Comment|null $contenido, string $motivo, $cuando, array $resolucion = []): ?Report
    {
        if (! $contenido) {
            return null;
        }

        return $this->crearUnaVez(Report::class,
            ['reporter_id' => $reportador->id, 'reportable_type' => $contenido->getMorphClass(), 'reportable_id' => $contenido->getKey()],
            // La resolución (si la hay) manda sobre el estado pendiente por defecto
            $resolucion + ['reason' => $motivo, 'status' => 'PENDING'],
            $cuando,
        );
    }

    private function reportesPendientes(User $admin, User $marcos, User $ana, User $pablo, User $irene, User $lucia): void
    {
        // Antes de su suspensión de ayer: encaja con el motivo de la sanción
        $this->reportar($ana, $this->contenidoDe($pablo, 'COMMENT', $ana, fueraDelPostDe: $ana),
            'Vuelve a pegar el enlace de inscripción del torneo, ya van tres posts.', now()->subHours(30));

        $this->reportar($irene, $this->contenidoDe($ana, 'COMMENT', $irene, fueraDelPostDe: $irene),
            'Se ríe del resultado de un equipo infantil, no creo que sea el sitio.', now()->subHours(9));

        // Contenido de una moderadora: solo lo ve y lo resuelve el admin
        $this->reportar($marcos, $this->contenidoDe($lucia, 'POST', $marcos),
            'La convocatoria tiene mal el horario y nadie lo corrige: la gente va a ir a las 10.', now()->subHours(3));
    }

    private function reportesResueltos(User $admin, User $lucia, User $marcos, User $ana, User $pablo, User $irene): void
    {
        // Aceptado por la moderadora con un aviso al autor (el comentario se queda)
        $reportado = now()->subDays(12)->setTime(21, 40);
        $resuelto = $reportado->copy()->addHours(14);
        $this->reportar($ana, $this->contenidoDe($marcos, 'COMMENT', $ana, fueraDelPostDe: $ana),
            'Llama «ciego» al árbitro, que es un chaval de 16 años.', $reportado,
            ['status' => 'ACCEPTED', 'resolved_by' => $lucia->id, 'resolved_at' => $resuelto]);
        $this->crearUnaVez(Sanction::class,
            ['user_id' => $marcos->id, 'sanction_type' => 'WARNING', 'reason' => 'Faltar al respeto al árbitro en un comentario.'],
            ['moderator_id' => $lucia->id],
            $resuelto,
        );

        // Rechazado por el admin: no incumple nada
        $reportado = now()->subDays(6)->setTime(18, 5);
        $this->reportar($pablo, $this->contenidoDe($irene, 'POST', $pablo),
            'El resultado que pone no es el que yo recuerdo.', $reportado,
            ['status' => 'REJECTED', 'resolved_by' => $admin->id, 'resolved_at' => $reportado->copy()->addHours(20)]);
    }

    // Suspensión de 3 días de hace dos semanas y media, ya terminada, con su apelación rechazada
    private function suspensionTerminadaConApelacion(User $pablo, User $lucia, User $admin): void
    {
        $desde = now()->subDays(18)->setTime(12, 30);

        $sancion = $this->crearUnaVez(Sanction::class,
            ['user_id' => $pablo->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Publicar el mismo anuncio en varios posts de otros deportes.'],
            ['moderator_id' => $lucia->id, 'expires_at' => $desde->copy()->addDays(3)],
            $desde,
        );

        // La resuelve el admin: quien impuso la sanción no puede resolver su apelación
        $this->crearUnaVez(Appeal::class,
            ['sanction_id' => $sancion->id],
            [
                'user_id' => $pablo->id,
                'message' => 'Solo quería que la gente se enterase del torneo, no pensé que fuera spam.',
                'status' => 'REJECTED',
                'resolved_by' => $admin->id,
                'resolution_note' => 'Era el mismo anuncio en posts de fútbol y baloncesto. Para eso está el tablón del polideportivo.',
                'resolved_at' => $desde->copy()->addDay(),
            ],
            $desde->copy()->addHours(3),
        );
    }

    // La suspensión levantada de irene llevaba una apelación: al levantarla se cerró como aceptada
    private function apelacionAceptada(User $irene, User $admin): void
    {
        $sancion = Sanction::where('user_id', $irene->id)
            ->where('sanction_type', 'SUSPENSION')
            ->whereNotNull('revoked_at')
            ->orderBy('id')
            ->first();

        if (! $sancion) {
            return;
        }

        $this->crearUnaVez(Appeal::class,
            ['sanction_id' => $sancion->id],
            [
                'user_id' => $irene->id,
                'message' => 'Me pasé con el tono y ya le pedí perdón a Pedro en el mismo hilo. No volverá a pasar.',
                'status' => 'ACCEPTED',
                'resolved_by' => $sancion->revoked_by ?? $admin->id,
                'resolution_note' => Appeal::NOTE_LIFTED,
                'resolved_at' => $sancion->revoked_at,
            ],
            $sancion->created_at->copy()->addHours(5),
        );
    }

    // ana_tenis reporta un post de marcos_basket; marcos_basket, un comentario de irene_balonmano
    private function reportes(User $ana, User $marcos, User $irene): void
    {
        $post = Post::where('user_id', $marcos->id)->orderBy('post_id')->first();
        $comentario = Comment::where('user_id', $irene->id)
            ->whereHas('post', fn ($q) => $q->where('user_id', '!=', $marcos->id))
            ->orderBy('comment_id')
            ->first();

        if ($post) {
            $this->crearUnaVez(Report::class,
                ['reporter_id' => $ana->id, 'reportable_type' => 'POST', 'reportable_id' => $post->post_id],
                ['reason' => 'Parece publicidad de una academia más que una crónica del partido.', 'status' => 'PENDING'],
                now()->subHours(5),
            );
        }

        if ($comentario) {
            $this->crearUnaVez(Report::class,
                ['reporter_id' => $marcos->id, 'reportable_type' => 'COMMENT', 'reportable_id' => $comentario->comment_id],
                ['reason' => 'El comentario se pasa de tono con otro vecino.', 'status' => 'PENDING'],
                now()->subHours(2),
            );
        }
    }

    // Suspensión de 7 días que empezó ayer y su apelación de hace unas horas
    private function suspensionConApelacion(User $pablo, User $admin): void
    {
        $desde = now()->subDay();

        $sancion = $this->crearUnaVez(Sanction::class,
            ['user_id' => $pablo->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Repetir el mismo enlace en los comentarios de varios posts.'],
            ['moderator_id' => $admin->id, 'expires_at' => $desde->copy()->addDays(7)],
            $desde,
        );

        $this->crearUnaVez(Appeal::class,
            ['sanction_id' => $sancion->id],
            [
                'user_id' => $pablo->id,
                'message' => 'Era el enlace de inscripción al torneo de vóley playa, no spam. Lo dejé en los posts de voleibol porque es donde podía interesar.',
            ],
            $desde->copy()->addHours(4),
        );
    }

    // Suspensión de 3 días de hace tres semanas que el admin levantó al día siguiente
    private function sancionLevantada(User $irene, User $lucia, User $admin): void
    {
        $desde = now()->subDays(21);

        $sancion = $this->crearUnaVez(Sanction::class,
            ['user_id' => $irene->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Contestar con malos modos a otro usuario en un comentario.'],
            ['moderator_id' => $lucia->id, 'expires_at' => $desde->copy()->addDays(3)],
            $desde,
        );

        if ($sancion->wasRecentlyCreated) {
            $sancion->forceFill(['revoked_at' => $desde->copy()->addDay(), 'revoked_by' => $admin->id])->save();
        }
    }

    /**
     * Entradas de ejemplo en el registro de auditoría coherentes con el historial de demo.
     * Idempotente: si ya existe alguna fila en audit_logs, no añade nada.
     */
    private function auditoria(User $admin, User $lucia, User $marcos, User $ana, User $pablo, User $irene): void
    {
        if (AuditLog::exists()) {
            return;
        }

        $entradas = [
            [
                'actor' => $admin,
                'action' => AuditLog::ROLE_CHANGED,
                'subject_type' => AuditLog::SUBJECT_USER,
                'subject_id' => $lucia->id,
                'subject_label' => $lucia->username,
                'metadata' => ['from' => 'USER', 'to' => 'MODERATOR'],
                'created_at' => now()->subDays(30)->setTime(11, 15),
            ],
            [
                'actor' => $admin,
                'action' => AuditLog::SANCTION_APPLIED,
                'subject_type' => AuditLog::SUBJECT_SANCTION,
                'subject_id' => null,
                'subject_label' => $marcos->username,
                'metadata' => ['sanction_type' => 'BAN', 'reason' => self::MARCA_HISTORIAL],
                'created_at' => now()->subDays(25)->setTime(19, 10),
            ],
            [
                'actor' => $admin,
                'action' => AuditLog::SANCTION_REVOKED,
                'subject_type' => AuditLog::SUBJECT_SANCTION,
                'subject_id' => null,
                'subject_label' => $marcos->username,
                'metadata' => ['sanction_type' => 'BAN', 'closed_appeal' => false],
                'created_at' => now()->subDays(25)->setTime(21, 10),
            ],
            [
                'actor' => $lucia,
                'action' => AuditLog::SANCTION_APPLIED,
                'subject_type' => AuditLog::SUBJECT_SANCTION,
                'subject_id' => null,
                'subject_label' => $irene->username,
                'metadata' => ['sanction_type' => 'SUSPENSION', 'days' => 3, 'reason' => 'Contestar con malos modos a otro usuario en un comentario.'],
                'created_at' => now()->subDays(21)->setTime(16, 20),
            ],
            [
                'actor' => $admin,
                'action' => AuditLog::APPEAL_ACCEPTED,
                'subject_type' => AuditLog::SUBJECT_APPEAL,
                'subject_id' => null,
                'subject_label' => $irene->username,
                'metadata' => ['sanction_type' => 'SUSPENSION', 'lifted' => true],
                'created_at' => now()->subDays(20)->setTime(16, 20),
            ],
            [
                'actor' => $admin,
                'action' => AuditLog::APPEAL_REJECTED,
                'subject_type' => AuditLog::SUBJECT_APPEAL,
                'subject_id' => null,
                'subject_label' => $pablo->username,
                'metadata' => ['sanction_type' => 'SUSPENSION', 'lifted' => false],
                'created_at' => now()->subDays(17)->setTime(12, 30),
            ],
            [
                'actor' => $lucia,
                'action' => AuditLog::REPORT_ACCEPTED,
                'subject_type' => AuditLog::SUBJECT_REPORT,
                'subject_id' => null,
                'subject_label' => 'Comentario de '.$marcos->username,
                'metadata' => [
                    'content_type' => 'comment',
                    'deleted' => false,
                    'sanctioned' => true,
                    'sanction_type' => 'WARNING',
                    'reason' => 'Faltar al respeto al árbitro en un comentario.',
                    'target_username' => $marcos->username,
                ],
                'created_at' => now()->subDays(11)->setTime(11, 40),
            ],
            [
                'actor' => $admin,
                'action' => AuditLog::REPORT_REJECTED,
                'subject_type' => AuditLog::SUBJECT_REPORT,
                'subject_id' => null,
                'subject_label' => 'Post de '.$irene->username,
                'metadata' => ['content_type' => 'post'],
                'created_at' => now()->subDays(5)->setTime(14, 5),
            ],
        ];

        foreach ($entradas as $fila) {
            $log = new AuditLog;
            $log->forceFill([
                'actor_id' => $fila['actor']->id,
                'actor_name' => $fila['actor']->username,
                'action' => $fila['action'],
                'subject_type' => $fila['subject_type'],
                'subject_id' => $fila['subject_id'],
                'subject_label' => $fila['subject_label'],
                'metadata' => $fila['metadata'],
                'created_at' => $fila['created_at'],
            ])->save();
        }
    }

    /**
     * Busca por $clave y, si no existe, lo crea con $datos y con la fecha $cuando
     * (created_at/updated_at no son asignables en masa, por eso va aparte).
     *
     * @template T of Model
     *
     * @param  class-string<T>  $modelo
     * @return T
     */
    private function crearUnaVez(string $modelo, array $clave, array $datos, $cuando): Model
    {
        $registro = $modelo::where($clave)->first();

        if ($registro) {
            return $registro;
        }

        $registro = new $modelo;
        $registro->forceFill($clave + $datos + ['created_at' => $cuando, 'updated_at' => $cuando])->save();
        $registro->wasRecentlyCreated = true;

        return $registro;
    }
}
