<?php

namespace Database\Seeders\Liga;

use App\Models\Conversation;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Siembra la actividad social de la Liga Nacional: votos de temporada actual,
 * seguidores, encuestas y conversaciones directas y de convocatoria.
 */
class LigaActividad
{
    public const ENCUESTAS_PLANTILLAS = [
        ['¿Qué prefieres en liga amateur de fútbol 7?', ['Liga privada con árbitro', 'Liga municipal', 'Alquilar pista con grupo fijo']],
        ['En pádel amateur a 90 minutos, ¿qué regla usáis?', ['Punto de oro siempre', 'Ventajas de toda la vida', 'Estrella (una ventaja y luego oro)']],
        ['¿Con cuánta antelación pedís avisar si alguien falla?', ['24 horas antes', '12 horas antes', 'Bote mensual y sin dramas']],
        ['¿Cascos en carreras populares?', ['Permitidos los de conducción ósea', 'Prohibidos por seguridad', 'Que cada uno decida']],
    ];

    /**
     * @param  list<array{id: int, username: string, provincia: string, province_id: int, tier: string}>  $usuarios
     * @param  list<array<string, mixed>>  $postsCreados
     * @param  list<array{id: int, user_id: int, created: CarbonImmutable, caliente: bool}>  $comentariosCreados
     */
    public function sembrar(
        array $usuarios,
        array $postsCreados,
        array $comentariosCreados,
        CarbonImmutable $inicioTemporada,
        CarbonImmutable $ahora,
    ): void {
        $this->sembrarVotos($usuarios, $postsCreados, $comentariosCreados, $inicioTemporada, $ahora);
        $this->sembrarSeguidores($usuarios, $ahora);
        $this->sembrarEncuestas($usuarios, $postsCreados, $ahora);
        $this->sembrarConversaciones($usuarios, $postsCreados, $ahora);
    }

    /**
     * @param  list<array{id: int, username: string}>  $usuarios
     * @param  list<array<string, mixed>>  $postsCreados
     * @param  list<array{id: int, user_id: int, created: CarbonImmutable, caliente: bool}>  $comentariosCreados
     */
    private function sembrarVotos(
        array $usuarios,
        array $postsCreados,
        array $comentariosCreados,
        CarbonImmutable $inicioTemporada,
        CarbonImmutable $ahora,
    ): void {
        $totalUsuarios = count($usuarios);
        $votosBatch = [];
        $inicioVotoMin = $inicioTemporada->addHours(2);

        foreach ($postsCreados as $i => $post) {
            $base = match (true) {
                $post['debate_caliente'] !== null => 11 + ($i % 7),
                $i % 17 === 0 => 16,
                $i % 7 === 0 => 10,
                $i % 3 === 0 => 6,
                default => 3,
            };
            $votados = 0;
            $cursor = ($i * 11 + 3) % $totalUsuarios;
            $visto = [];

            while ($votados < $base && count($visto) < $totalUsuarios) {
                $votanteId = $usuarios[$cursor % $totalUsuarios]['id'];
                $cursor++;
                if ($votanteId === $post['user_id'] || isset($visto[$votanteId])) {
                    continue;
                }
                $visto[$votanteId] = true;

                $desde = $post['created']->greaterThan($inicioVotoMin) ? $post['created'] : $inicioVotoMin;
                $margenMin = max(5, (int) $desde->diffInMinutes($ahora) - 5);
                $fechaVoto = $desde->addMinutes(($i * 37 + $votados * 53) % $margenMin);
                if ($fechaVoto->greaterThan($ahora)) {
                    $fechaVoto = $ahora->subMinutes(2);
                }

                $votosBatch[] = [
                    'user_id' => $votanteId,
                    'object_id' => $post['id'],
                    'type' => 'POST',
                    'value' => 1,
                    'vote_date' => $fechaVoto,
                ];
                $votados++;
            }
        }

        // Más votos en los debates calientes para que la ordenación «Mejores» tenga variedad
        foreach ($comentariosCreados as $i => $com) {
            if ($i % 2 !== 0 && ! $com['caliente']) {
                continue;
            }
            $cuantos = $com['caliente'] ? ($i % 4 === 0 ? 4 : ($i % 2 === 0 ? 2 : 1)) : ($i % 6 === 0 ? 3 : 1);
            $vistoCom = [];
            for ($v = 0; $v < $cuantos; $v++) {
                $votanteId = $usuarios[($i * 5 + $v * 3 + 7) % $totalUsuarios]['id'];
                if ($votanteId === $com['user_id'] || isset($vistoCom[$votanteId])) {
                    $votanteId = $usuarios[($i * 5 + $v * 3 + 11) % $totalUsuarios]['id'];
                }
                if ($votanteId === $com['user_id'] || isset($vistoCom[$votanteId])) {
                    continue;
                }
                $vistoCom[$votanteId] = true;
                $desde = $com['created']->greaterThan($inicioVotoMin) ? $com['created'] : $inicioVotoMin;
                $fechaVoto = $desde->addMinutes(10 + $v * 15);
                if ($fechaVoto->greaterThan($ahora)) {
                    $fechaVoto = $ahora->subMinutes(1);
                }
                $votosBatch[] = [
                    'user_id' => $votanteId,
                    'object_id' => $com['id'],
                    'type' => 'COMMENT',
                    'value' => 1,
                    'vote_date' => $fechaVoto,
                ];
            }
        }

        foreach (array_chunk($votosBatch, 500) as $lote) {
            DB::table('votes')->insertOrIgnore($lote);
        }
    }

    /** @param list<array{id: int, username: string}> $usuarios */
    private function sembrarSeguidores(array $usuarios, CarbonImmutable $ahora): void
    {
        $totalUsuarios = count($usuarios);
        $followsBatch = [];
        foreach ($usuarios as $i => $u) {
            for ($f = 1; $f <= 2; $f++) {
                $seguido = $usuarios[($i + $f * 5) % $totalUsuarios]['id'];
                if ($seguido === $u['id']) {
                    continue;
                }
                $followsBatch[] = [
                    'follower_id' => $u['id'],
                    'followed_id' => $seguido,
                    'created_at' => $ahora->subDays(1 + ($i % 15)),
                ];
            }
        }
        foreach (array_chunk($followsBatch, 500) as $lote) {
            DB::table('follows')->insertOrIgnore($lote);
        }
    }

    /**
     * @param  list<array{id: int, username: string}>  $usuarios
     * @param  list<array<string, mixed>>  $postsCreados
     */
    private function sembrarEncuestas(array $usuarios, array $postsCreados, CarbonImmutable $ahora): void
    {
        $totalUsuarios = count($usuarios);
        $debates = array_values(array_filter($postsCreados, fn (array $p) => $p['kind'] === 'debate'));

        foreach (self::ENCUESTAS_PLANTILLAS as $idx => [, $opciones]) {
            $debate = $debates[$idx] ?? null;
            if (! $debate) {
                break;
            }
            $pollId = DB::table('polls')->insertGetId([
                'post_id' => $debate['id'],
                'closes_at' => $ahora->addDays(14 + $idx * 3),
                'created_at' => $debate['created'],
                'updated_at' => $debate['created'],
            ]);

            $opcionIds = [];
            foreach ($opciones as $pos => $textoOpcion) {
                $opcionIds[] = DB::table('poll_options')->insertGetId([
                    'poll_id' => $pollId,
                    'text' => $textoOpcion,
                    'position' => $pos,
                ]);
            }

            $pollVotos = [];
            for ($v = 0; $v < 11; $v++) {
                $votante = $usuarios[($idx * 13 + $v * 3) % $totalUsuarios]['id'];
                $pollVotos[] = [
                    'poll_id' => $pollId,
                    'poll_option_id' => $opcionIds[($v + $idx) % count($opcionIds)],
                    'user_id' => $votante,
                    'created_at' => $ahora->subHours(6 + $v),
                ];
            }
            DB::table('poll_votes')->insertOrIgnore($pollVotos);
        }
    }

    /**
     * @param  list<array{id: int, username: string}>  $usuarios
     * @param  list<array<string, mixed>>  $postsCreados
     */
    private function sembrarConversaciones(array $usuarios, array $postsCreados, CarbonImmutable $ahora): void
    {
        $charlasDirectas = [
            ['¡Buenas! ¿Seguís quedando los jueves en la misma pista?', 'Sí, mismo sitio y misma hora. Si te cuadra apúntate y te avisamos por el chat del equipo.'],
            ['Oye, vi tu crónica del finde. ¿Aceptáis un amistoso para la semana que viene?', '¡Claro! Pasadme qué tardes podéis y miramos pista libre.'],
            ['¿Al final os sobró alguna plaza para el domingo por la mañana?', 'Nos queda justo una libre ahora mismo, si te apuntas entras directo.'],
        ];

        for ($d = 0; $d < 3; $d++) {
            $a = $usuarios[$d * 4]['id'];
            $b = $usuarios[$d * 4 + 1]['id'];
            $pairKey = Conversation::pairKey($a, $b);
            $fecha = $ahora->subHours(12 + $d * 5);
            $convId = DB::table('conversations')->insertGetId([
                'kind' => Conversation::KIND_DIRECT,
                'post_id' => null,
                'pair_key' => $pairKey,
                'last_message_at' => $fecha->addMinutes(15),
                'created_at' => $fecha,
                'updated_at' => $fecha->addMinutes(15),
            ]);
            DB::table('conversation_user')->insert([
                ['conversation_id' => $convId, 'user_id' => $a, 'last_read_at' => $fecha->addMinutes(20), 'created_at' => $fecha, 'updated_at' => $fecha],
                ['conversation_id' => $convId, 'user_id' => $b, 'last_read_at' => $fecha->addMinutes(20), 'created_at' => $fecha, 'updated_at' => $fecha],
            ]);
            DB::table('messages')->insert([
                ['conversation_id' => $convId, 'user_id' => $a, 'body' => $charlasDirectas[$d][0], 'post_id' => null, 'created_at' => $fecha, 'updated_at' => $fecha],
                ['conversation_id' => $convId, 'user_id' => $b, 'body' => $charlasDirectas[$d][1], 'post_id' => null, 'created_at' => $fecha->addMinutes(15), 'updated_at' => $fecha->addMinutes(15)],
            ]);
        }

        $convocatorias = array_values(array_filter($postsCreados, fn (array $p) => $p['kind'] === Post::KIND_SIGNUPS));
        $charlasGrupo = [
            ['¡Hola equipo! Llevo balón y petos, nos vemos en la entrada 10 min antes.', 'Perfecto, allí estaré puntual con camiseta oscura por si acaso.'],
            ['Confirmada pista 3. Si alguien viene en coche que sepa que hoy suele costar aparcar.', 'Gracias por avisar, salgo un cuarto de hora antes.'],
            ['¿Todos en pie para hoy? Si llovizna seguimos adelante igual.', 'Por mi parte confirmado 100%, llevo agua de sobra.'],
        ];

        for ($g = 0; $g < 3; $g++) {
            $convPost = $convocatorias[$g] ?? null;
            if (! $convPost) {
                break;
            }
            $fecha = $ahora->subHours(6 + $g * 4);
            $convId = DB::table('conversations')->insertGetId([
                'kind' => Conversation::KIND_SIGNUP,
                'post_id' => $convPost['id'],
                'pair_key' => null,
                'last_message_at' => $fecha->addMinutes(12),
                'created_at' => $fecha,
                'updated_at' => $fecha->addMinutes(12),
            ]);
            DB::table('conversation_user')->insert([
                'conversation_id' => $convId,
                'user_id' => $convPost['user_id'],
                'last_read_at' => $fecha->addMinutes(15),
                'created_at' => $fecha,
                'updated_at' => $fecha,
            ]);
            $apuntado = DB::table('post_signups')->where('post_id', $convPost['id'])->value('user_id');
            $msgs = [
                ['conversation_id' => $convId, 'user_id' => $convPost['user_id'], 'body' => $charlasGrupo[$g][0], 'post_id' => null, 'created_at' => $fecha, 'updated_at' => $fecha],
            ];
            if ($apuntado) {
                $msgs[] = ['conversation_id' => $convId, 'user_id' => $apuntado, 'body' => $charlasGrupo[$g][1], 'post_id' => null, 'created_at' => $fecha->addMinutes(12), 'updated_at' => $fecha->addMinutes(12)];
            }
            DB::table('messages')->insert($msgs);
        }
    }
}
