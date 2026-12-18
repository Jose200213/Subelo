<?php

namespace Database\Seeders;

use App\Notifications\PostVoted;
use Illuminate\Support\Facades\DB;

/**
 * Prueba de carga: la misma comunidad que ComunidadSeeder pero a lo grande
 * (~2.000 cuentas, ~20.000 posts y votos, comentarios y guardados en proporción,
 * repartidos en 6 meses) más un aviso de voto por cada voto a uno de sus posts.
 *
 * NO se ejecuta con `db:seed`: solo a mano, en una base de pruebas (MariaDB):
 *   php artisan db:seed --class=CargaSeeder
 * Tarda menos de un minuto. Como ComunidadSeeder, se siembra una sola vez.
 *
 * Cómo limpiarlo:
 *  - En una base aparte (lo recomendado): DROP DATABASE subelo_carga;
 *  - En la misma base, primero los avisos (no tienen clave foránea) y luego las cuentas
 *    (sus posts, comentarios, votos y guardados se van en cascada; solo votan y
 *    comentan entre ellas):
 *      DELETE FROM notifications WHERE notifiable_type = 'App\\Models\\User'
 *        AND notifiable_id IN (SELECT id FROM users WHERE email LIKE '%@carga.test');
 *      DELETE FROM users WHERE email LIKE '%@carga.test';
 */
class CargaSeeder extends ComunidadSeeder
{
    public const SEMILLA = 4242;

    public const USUARIOS = 2000;

    public const POSTS = 20000;

    public const DOMINIO = 'carga.test';

    public const DIAS = 180;

    protected const CON_DEMO = false;

    public function run(): void
    {
        $yaEstaba = DB::table('users')->where('email', 'like', '%@'.static::DOMINIO)->exists();
        $ultimoPost = (int) DB::table('posts')->max('post_id');

        parent::run();

        if (! $yaEstaba && DB::getDriverName() !== 'sqlite') {
            $this->avisos($ultimoPost);
        }
    }

    // Un aviso «ha votado tu post» por cada voto a un post creado aquí (el 80 % ya leídos).
    // Solo los posts nuevos (id mayor que el último de antes) de las cuentas de la carga.
    private function avisos(int $ultimoPost): void
    {
        DB::statement(<<<'SQL'
            INSERT INTO notifications (id, type, notifiable_type, notifiable_id, data, read_at, created_at, updated_at)
            SELECT UUID(), ?, ?, posts.user_id,
                JSON_OBJECT('type', 'POST', 'object_id', votes.object_id, 'post_id', votes.object_id,
                    'vote_id', votes.vote_id, 'voter_id', votes.user_id,
                    'message', CONCAT(voters.username, ' ha votado tu post.')),
                IF(MOD(votes.vote_id, 5) = 0, NULL, votes.vote_date), votes.vote_date, votes.vote_date
            FROM votes
            JOIN posts ON posts.post_id = votes.object_id AND votes.type = 'POST'
            JOIN users AS authors ON authors.id = posts.user_id
            JOIN users AS voters ON voters.id = votes.user_id
            WHERE posts.post_id > ? AND authors.email LIKE ?
            SQL, [PostVoted::class, 'App\\Models\\User', $ultimoPost, '%@'.static::DOMINIO]);
    }
}
