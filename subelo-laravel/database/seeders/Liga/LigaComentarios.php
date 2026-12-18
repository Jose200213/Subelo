<?php

namespace Database\Seeders\Liga;

use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Crea comentarios temáticos e hilos de hasta 3 niveles para los posts de la Liga Nacional.
 */
class LigaComentarios
{
    /**
     * @param  list<array<string, mixed>>  $postsCreados
     * @param  list<array{id: int, username: string, provincia: string, province_id: int, tier: string}>  $usuarios
     * @param  array<string, mixed>  $voces
     * @return list<array{id: int, user_id: int, created: CarbonImmutable, caliente: bool}>
     */
    public function sembrar(array $postsCreados, array $usuarios, array $voces, CarbonImmutable $ahora): array
    {
        $totalUsuarios = count($usuarios);
        $comentariosCreados = [];

        $elegirUsuario = static function (int $semilla, int $excluirId) use ($usuarios, $totalUsuarios): array {
            $candidato = $usuarios[$semilla % $totalUsuarios];
            if ($candidato['id'] === $excluirId) {
                $candidato = $usuarios[($semilla + 1) % $totalUsuarios];
            }

            return $candidato;
        };

        $insertar = static function (int $postId, int $userId, ?int $parentId, string $contenido, CarbonImmutable $fecha, bool $caliente) use (&$comentariosCreados, $ahora): array {
            if ($fecha->greaterThan($ahora)) {
                $fecha = $ahora->subMinutes(2);
            }
            $id = DB::table('comments')->insertGetId([
                'post_id' => $postId,
                'user_id' => $userId,
                'parent_id' => $parentId,
                'content' => $contenido,
                'creation_date' => $fecha,
            ], 'comment_id');

            $comentariosCreados[] = ['id' => $id, 'user_id' => $userId, 'created' => $fecha, 'caliente' => $caliente];

            return ['id' => $id, 'fecha' => $fecha];
        };

        foreach ($postsCreados as $i => $post) {
            $vars = $post['vars'];

            // Debates calientes: guion completo de opiniones enfrentadas hasta nivel 3
            if ($post['debate_caliente'] !== null) {
                foreach ($post['debate_caliente']['hilos'] as $hIdx => $hilo) {
                    $u1 = $elegirUsuario($i * 7 + $hIdx * 5 + 3, $post['user_id']);
                    $t1 = $post['created']->addMinutes(28 + $hIdx * 64);
                    $c1 = $insertar($post['id'], $u1['id'], null, LigaPosts::interpolar($hilo['texto'], $vars), $t1, true);

                    foreach ($hilo['respuestas'] as $rIdx => $resp) {
                        $u2 = $rIdx === 0 && $hIdx % 3 === 0
                            ? ['id' => $post['user_id'], 'username' => LigaUsuarios::usernameDe($usuarios, $post['user_id'])]
                            : $elegirUsuario($i * 11 + $hIdx * 9 + $rIdx * 4 + 13, $u1['id']);
                        $t2 = $c1['fecha']->addMinutes(19 + $rIdx * 31);
                        $texto2 = LigaPosts::interpolar($resp['texto'], $vars + ['{parent}' => $u1['username']]);
                        $c2 = $insertar($post['id'], $u2['id'], $c1['id'], $texto2, $t2, true);

                        foreach ($resp['respuestas'] as $n3Idx => $textoN3) {
                            $u3 = $n3Idx === 0 ? $u1 : $elegirUsuario($i * 13 + $hIdx * 7 + $n3Idx * 5 + 29, $u2['id']);
                            $t3 = $c2['fecha']->addMinutes(14 + $n3Idx * 23);
                            $texto3 = LigaPosts::interpolar($textoN3, $vars + ['{parent}' => $u2['username']]);
                            $insertar($post['id'], $u3['id'], $c2['id'], $texto3, $t3, true);
                        }
                    }
                }

                continue;
            }

            // Crónicas: un tercio animadas (con hilos), el resto tranquilas (0-2)
            if ($post['kind'] === 'cronica') {
                $banco = $voces['comentarios_cronica'][$post['deporte']] ?? $voces['comentarios_cronica']['fútbol'];
                $esAnimada = $post['n_tipo'] % 3 === 0;
                $cuantosRaiz = $esAnimada ? (4 + ($post['n_tipo'] % 3)) : ($post['n_tipo'] % 3 === 1 ? 0 : 1 + ($i % 2));

                for ($c = 0; $c < $cuantosRaiz; $c++) {
                    $u1 = $elegirUsuario($i * 5 + $c * 7 + 2, $post['user_id']);
                    $t1 = $post['created']->addMinutes(35 + $c * 52);
                    $texto1 = LigaPosts::interpolar($banco[($i + $c * 3) % count($banco)], $vars);
                    $c1 = $insertar($post['id'], $u1['id'], null, $texto1, $t1, false);

                    if ($esAnimada && $c < 2) {
                        $respAutor = $c === 0
                            ? "@{$u1['username']} ¡muchas gracias! Cuando quieras pásate un día por {$vars['{sitio_c}']} y echas un rato con nosotros."
                            : "@{$u1['username']} tal cual, lo mejor fue el ambiente que se montó al final del partido.";
                        $c2 = $insertar($post['id'], $post['user_id'], $c1['id'], $respAutor, $c1['fecha']->addMinutes(22), false);

                        if ($c === 0) {
                            $u3 = $elegirUsuario($i * 9 + 17, $post['user_id']);
                            $autorUser = LigaUsuarios::usernameDe($usuarios, $post['user_id']);
                            $insertar(
                                $post['id'],
                                $u3['id'],
                                $c2['id'],
                                "@{$autorUser} yo también me apunto si avisáis con un par de días para cuadrar el curro.",
                                $c2['fecha']->addMinutes(17),
                                false,
                            );
                        }
                    }
                }

                continue;
            }

            // Debates locales: 3-5 comentarios con recomendaciones y réplica del autor
            if ($post['kind'] === 'debate') {
                $opiniones = [
                    "Nosotros por {$vars['{prov}']} solemos reservar en {$vars['{sitio_c}']} los martes, que suele haber menos jaleo.",
                    'A mí me funciona mucho mejor el turno de primera hora que el de las 21:00, en invierno se agradece un montón.',
                    'Si vais con bote mensual os quitáis el lío de los pagos sueltos desde el primer mes.',
                    "En {$vars['{ciudad}']} han arreglado varias pistas hace poco, merece la pena echarles un ojo antes de pagar club privado.",
                ];
                $cuantos = 2 + ($i % 2);
                for ($c = 0; $c < $cuantos; $c++) {
                    $u1 = $elegirUsuario($i * 6 + $c * 4 + 5, $post['user_id']);
                    $t1 = $post['created']->addMinutes(40 + $c * 75);
                    $c1 = $insertar($post['id'], $u1['id'], null, $opiniones[($i + $c) % count($opiniones)], $t1, false);

                    if ($c === 0) {
                        $insertar(
                            $post['id'],
                            $post['user_id'],
                            $c1['id'],
                            "@{$u1['username']} ¡mil gracias por el dato! Lo pruebo esta semana y cuento qué tal.",
                            $c1['fecha']->addMinutes(24),
                            false,
                        );
                    }
                }

                continue;
            }

            // Convocatorias y retos: 0-3 comentarios prácticos y respuesta del autor
            $esConvocatoria = $post['kind'] === Post::KIND_SIGNUPS;
            $cuantosRaiz = $i % 4 === 0 ? 0 : ($i % 3 === 0 ? 2 : 1);
            $banco = $esConvocatoria ? $voces['comentarios_convocatoria'] : $voces['comentarios_reto'];
            $respuestas = $esConvocatoria ? $voces['respuestas_autor_convocatoria'] : $voces['respuestas_autor_reto'];

            for ($c = 0; $c < $cuantosRaiz; $c++) {
                $u1 = $elegirUsuario($i * 3 + $c * 5 + 4, $post['user_id']);
                $t1 = $post['created']->addMinutes(30 + $c * 48);
                $texto1 = LigaPosts::interpolar($banco[($i + $c * 2) % count($banco)], $vars);
                $c1 = $insertar($post['id'], $u1['id'], null, $texto1, $t1, false);

                if ($c === 0 && $i % 2 === 0) {
                    $textoResp = LigaPosts::interpolar(
                        $respuestas[$i % count($respuestas)],
                        $vars + ['{parent}' => $u1['username']],
                    );
                    $insertar($post['id'], $post['user_id'], $c1['id'], $textoResp, $c1['fecha']->addMinutes(18), false);
                }
            }
        }

        return $comentariosCreados;
    }
}
