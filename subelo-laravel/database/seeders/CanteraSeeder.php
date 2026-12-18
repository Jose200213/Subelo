<?php

namespace Database\Seeders;

use App\Actions\Seasons\CloseSeason;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\Menciones;
use App\Support\Temporada;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * «La cantera»: datos de demo de comunidad (pádel, running, otros deportes, convocatorias y hilos). Doce cuentas nuevas y sus posts
 * de pádel, running y otros deportes (más una convocatoria de fútbol), escritos a mano en
 * database/seeders/data/cantera.php, con:
 *
 * - Tipos «Qué buscas» repartidos (crónicas, debates, faltan jugadores, busco rival).
 * - Convocatorias con plazas medio llenas y una completa, con día, hora y lugar (fechas relativas al
 *   momento de sembrar: tres por jugar y una ya jugada).
 * - @menciones en posts y comentarios (filas en `mentions`, sin avisos).
 * - Crónicas «Resultado verificado» (3 o más «Yo estuve allí») y otras con 1-2 confirmaciones.
 * - Hilos de respuestas (hasta el tercer nivel) en algunas crónicas y debates.
 * - Encuestas en los cuatro tipos (crónica, tres debates, dos convocatorias y un busco rival):
 *   abiertas con votos, una cerrada y una sin votos.
 * - Las dos temporadas anteriores cerradas con su podio real (sin avisos).
 * - Comentarios destacados por el autor, seguidores entre la cantera y dos cuentas de demo
 *   (marcos y ana) que siguen a gente de la cantera, para que «Siguiendo» tenga vida.
 * - Votos de la cantera repartidos en las fechas (algunos en los últimos 7 días).
 *
 * Como el resto: idempotente (si ya existen las cuentas de su dominio, solo añade las respuestas
 * de ejemplo que falten; así no duplica ni rehace lo que se borre o modere desde la web), en una transacción, reproducible
 * (Faker con semilla fija), sin notificaciones y votando y comentando solo con sus cuentas.
 */
class CanteraSeeder extends Seeder
{
    public const DOMINIO = 'cantera.test';

    public const SEMILLA = 2027;

    // Cuentas que se registraron hace poco (chapita «Recién llegado»)
    private const RECIEN_LLEGADAS = ['lucia_brazada', 'hugo_sentadilla'];

    private CarbonImmutable $ahora;

    /** @var array<string, int> username => id de la cantera */
    private array $cantera = [];

    public function run(): void
    {
        $datos = require __DIR__.'/data/cantera.php';
        $this->ahora = CarbonImmutable::now();
        $yaSembrada = User::where('email', 'like', '%@'.self::DOMINIO)->exists();

        // Un Generator de Faker ya descartado vuelve a sortear la semilla (mt_srand) al destruirse; si el
        // recolector lo pilla a mitad de la siembra, los datos dejan de ser reproducibles. Se limpia antes.
        gc_collect_cycles();
        fake()->seed(self::SEMILLA);

        try {
            DB::transaction(function () use ($datos, $yaSembrada) {
                // Ya sembrada: solo se añaden las respuestas de ejemplo que falten (las bases
                // sembradas antes de los hilos no las tienen); lo demás no se toca
                if ($yaSembrada) {
                    $this->completarRespuestas($datos['posts']);
                    $this->completarPartidos($datos['posts']);
                    $this->completarEncuestas($datos['posts']);

                    return;
                }

                $this->crearCuentas($datos['usuarios'], $datos['posts']);
                $this->crearPosts($datos['posts']);
                $this->crearSeguidores($datos['seguidores_demo']);
            });
        } finally {
            // Que lo que venga después vuelva a ser aleatorio
            fake()->seed();
        }

        $this->cerrarTemporadasPasadas();
    }

    /**
     * Temporadas de demo: cierra las dos anteriores a la actual con la misma acción que el comando
     * temporadas:cerrar, pero sin avisos. El podio es el real de esos meses (en la base sembrada,
     * cuentas de la comunidad: la cantera es pequeña para ganar un mes). Idempotente: una temporada
     * ya cerrada no se toca, así que en una base sembrada antes solo añade lo que falte.
     */
    private function cerrarTemporadasPasadas(): void
    {
        $anterior = Temporada::actual()->anterior();

        foreach ([$anterior->anterior(), $anterior] as $temporada) {
            app(CloseSeason::class)->handle($temporada, avisar: false);
        }
    }

    public static function cuentas(): int
    {
        return count((require __DIR__.'/data/cantera.php')['usuarios']);
    }

    public static function posts(): int
    {
        return count((require __DIR__.'/data/cantera.php')['posts']);
    }

    private function crearCuentas(array $usuarios, array $posts): void
    {
        $password = Hash::make(UserSeeder::DEMO_PASSWORD);
        $reservados = array_flip(DB::table('users')->pluck('username')->all());

        // Nadie publica antes de registrarse: el alta va antes de su post más antiguo
        $primerPost = [];
        foreach ($posts as $post) {
            $primerPost[$post['autor']] = max($primerPost[$post['autor']] ?? 0, $post['dias']);
        }

        foreach ($usuarios as [$username, $nombre]) {
            if (isset($reservados[$username])) {
                continue;
            }

            $dias = in_array($username, self::RECIEN_LLEGADAS, true)
                ? ($primerPost[$username] ?? 0) + 1
                : ($primerPost[$username] ?? 0) + fake()->numberBetween(20, 160);
            $alta = $this->ahora->subDays($dias)->subMinutes(fake()->numberBetween(0, 600));

            $this->cantera[$username] = DB::table('users')->insertGetId([
                'name' => $nombre,
                'username' => $username,
                'email' => str_replace('_', '.', $username).'@'.self::DOMINIO,
                'role' => 'USER',
                'password' => $password,
                'registration_date' => $alta,
                'email_verified_at' => $alta,
                'created_at' => $alta,
                'updated_at' => $alta,
            ]);
        }
    }

    private function crearPosts(array $posts): void
    {
        $categorias = [];
        foreach (array_unique(array_column($posts, 'deporte')) as $deporte) {
            $categorias[$deporte] = Category::firstOrCreate(['name' => $deporte])->category_id;
        }

        foreach ($posts as $datos) {
            $autor = $this->cantera[$datos['autor']] ?? null;
            if ($autor === null) {
                continue;
            }

            $fecha = $this->ahora->subDays($datos['dias'])->subMinutes(fake()->numberBetween(30, 600));
            $confirman = $datos['kind'] === Post::DEFAULT_KIND ? ($datos['confirman'] ?? 0) : 0;

            $postId = DB::table('posts')->insertGetId([
                'title' => $datos['titulo'],
                'content' => $datos['texto'],
                'category_id' => $categorias[$datos['deporte']],
                'user_id' => $autor,
                'creation_date' => $fecha,
                'kind' => $datos['kind'],
                'slots' => $datos['kind'] === Post::KIND_SIGNUPS ? $datos['plazas'] : null,
                ...$this->partido($datos),
                'verified_at' => $confirman >= Post::CONFIRMATIONS_TO_VERIFY ? $fecha->addHours(fake()->numberBetween(3, 20)) : null,
            ], 'post_id');

            $this->mencionar('POST', $postId, $datos['texto'], $autor, $fecha);
            $comentarios = $this->comentar($postId, $fecha, $datos['comentarios'], $datos['destacado'] ?? null);
            $this->votar($postId, $autor, $fecha, $comentarios);
            $this->confirmar($postId, $autor, $confirman, $fecha);

            if ($datos['kind'] === Post::KIND_SIGNUPS) {
                $this->apuntar($postId, $autor, min($datos['apuntados'] ?? 0, $datos['plazas']), $fecha);
            }

            if (isset($datos['encuesta'])) {
                $this->encuesta($postId, $autor, $datos['encuesta'], $fecha);
            }
        }
    }

    /**
     * Comentarios de un post, con sus respuestas: la entrada con 'responde' => posición cuelga del
     * comentario que está en esa posición de la lista.
     *
     * @return array<int, int> comment_id => id del autor
     */
    private function comentar(int $postId, CarbonImmutable $fecha, array $comentarios, ?int $destacado): array
    {
        $creados = [];
        $porPosicion = [];
        $cuando = $fecha;

        foreach (array_values($comentarios) as $i => $comentario) {
            [$username, $texto] = $comentario;
            $autor = $this->cantera[$username] ?? null;
            if ($autor === null) {
                continue;
            }

            $cuando = $this->despues($cuando, 20, 900);
            $commentId = $this->insertarComentario($postId, $autor, $texto, $cuando, [
                'parent_id' => isset($comentario['responde']) ? ($porPosicion[$comentario['responde']] ?? null) : null,
                'pinned_at' => $destacado === $i ? $this->despues($cuando, 5, 120) : null,
            ]);

            $porPosicion[$i] = $commentId;
            $creados[$commentId] = $autor;
        }

        return $creados;
    }

    /**
     * Respuestas de ejemplo que falten en una base ya sembrada (sin votos ni avisos). Busca cada
     * post por título y autor, y cada comentario por autor y texto: lo que ya está no se repite,
     * y lo que se borró desde la web (el post o el comentario respondido) no se rehace.
     */
    private function completarRespuestas(array $posts): void
    {
        $this->cantera = DB::table('users')->where('email', 'like', '%@'.self::DOMINIO)->pluck('id', 'username')->all();

        foreach ($posts as $datos) {
            $comentarios = array_values($datos['comentarios']);
            if (! array_filter($comentarios, fn ($comentario) => isset($comentario['responde']))) {
                continue;
            }

            $postId = DB::table('posts')
                ->where('title', $datos['titulo'])
                ->where('user_id', $this->cantera[$datos['autor']] ?? 0)
                ->value('post_id');
            if ($postId === null) {
                continue;
            }

            $porPosicion = [];
            foreach ($comentarios as $i => $comentario) {
                [$username, $texto] = $comentario;
                $autor = $this->cantera[$username] ?? null;
                if ($autor === null) {
                    continue;
                }

                $existente = DB::table('comments')->where('post_id', $postId)
                    ->where('user_id', $autor)->where('content', $texto)
                    ->first(['comment_id', 'creation_date']);
                $padre = isset($comentario['responde']) ? ($porPosicion[$comentario['responde']] ?? null) : null;

                if ($existente !== null) {
                    $porPosicion[$i] = $existente;
                } elseif ($padre !== null) {
                    $cuando = $this->despues(CarbonImmutable::parse($padre->creation_date), 20, 600);
                    $porPosicion[$i] = (object) [
                        'comment_id' => $this->insertarComentario($postId, $autor, $texto, $cuando, ['parent_id' => $padre->comment_id]),
                        'creation_date' => $cuando,
                    ];
                }
            }
        }
    }

    /**
     * Cuándo y dónde se juega una convocatoria de la demo: el próximo `dia` de la semana a esa hora
     * o, si lleva `hace_dias`, una fecha ya pasada. Sin `partido` (o en otro tipo), vacío.
     *
     * @return array{match_at: ?CarbonImmutable, location: ?string}
     */
    private function partido(array $datos): array
    {
        $partido = $datos['partido'] ?? null;
        if ($datos['kind'] !== Post::KIND_SIGNUPS || $partido === null) {
            return ['match_at' => null, 'location' => null];
        }

        [$hora, $minuto] = array_map('intval', explode(':', $partido['hora']));
        $dia = isset($partido['hace_dias'])
            ? $this->ahora->subDays($partido['hace_dias'])
            : $this->ahora->next($partido['dia']);

        return ['match_at' => $dia->setTime($hora, $minuto), 'location' => $partido['lugar']];
    }

    /**
     * Base sembrada antes del calendario: da fecha y lugar a las convocatorias de la cantera que no
     * los tengan (por título y autor). Las que ya tienen fecha, o se borraron, no se tocan.
     */
    private function completarPartidos(array $posts): void
    {
        foreach ($posts as $datos) {
            $partido = $this->partido($datos);
            if ($partido['match_at'] === null) {
                continue;
            }

            DB::table('posts')
                ->where('title', $datos['titulo'])
                ->where('user_id', $this->cantera[$datos['autor']] ?? 0)
                ->where('kind', Post::KIND_SIGNUPS)
                ->whereNull('match_at')
                ->update($partido);
        }
    }

    /**
     * Encuesta de un post de la demo con sus votos (sin avisos, que las encuestas no tienen). Votan
     * cuentas de la cantera en orden fijo, sin pedir números a Faker: así no cambia la secuencia de
     * la semilla para lo que viene después.
     */
    private function encuesta(int $postId, int $autor, array $encuesta, CarbonImmutable $fecha): void
    {
        $cierre = isset($encuesta['cierra']) ? $this->ahora->addDays($encuesta['cierra'])->setTime(21, 0) : null;
        $pollId = DB::table('polls')->insertGetId([
            'post_id' => $postId,
            'closes_at' => $cierre,
            'created_at' => $fecha,
            'updated_at' => $fecha,
        ]);

        $votantes = array_values(array_diff(array_values($this->cantera), [$autor]));
        $siguiente = 0;
        foreach (array_values($encuesta['opciones']) as $i => $texto) {
            $opcionId = DB::table('poll_options')->insertGetId([
                'poll_id' => $pollId,
                'text' => $texto,
                'position' => $i + 1,
            ]);

            for ($n = 0; $n < ($encuesta['votos'][$i] ?? 0) && $siguiente < count($votantes); $n++, $siguiente++) {
                $cuando = $fecha->addMinutes(45 * ($siguiente + 1));
                DB::table('poll_votes')->insert([
                    'poll_id' => $pollId,
                    'poll_option_id' => $opcionId,
                    'user_id' => $votantes[$siguiente],
                    'created_at' => $cuando,
                    'updated_at' => $cuando,
                ]);
            }
        }
    }

    /**
     * Base sembrada antes de las encuestas: las crea en los posts de la cantera que no tengan
     * (por título y autor). Las que ya existen, o los posts borrados, no se tocan.
     */
    private function completarEncuestas(array $posts): void
    {
        foreach ($posts as $datos) {
            if (! isset($datos['encuesta']) || ! ($autor = $this->cantera[$datos['autor']] ?? null)) {
                continue;
            }

            $post = DB::table('posts')->where('title', $datos['titulo'])->where('user_id', $autor)
                ->first(['post_id', 'creation_date']);
            if ($post === null || DB::table('polls')->where('post_id', $post->post_id)->exists()) {
                continue;
            }

            $this->encuesta($post->post_id, $autor, $datos['encuesta'], CarbonImmutable::parse($post->creation_date));
        }
    }

    // Guarda un comentario con sus @menciones (sin avisos) y devuelve su id
    private function insertarComentario(int $postId, int $autor, string $texto, CarbonImmutable $cuando, array $extra = []): int
    {
        $commentId = DB::table('comments')->insertGetId([
            'content' => $texto,
            'post_id' => $postId,
            'user_id' => $autor,
            'creation_date' => $cuando,
            ...$extra,
        ], 'comment_id');

        $this->mencionar('COMMENT', $commentId, $texto, $autor, $cuando);

        return $commentId;
    }

    // @menciones del texto que existen (sin avisos: las filas solo marcan que ya se avisó)
    private function mencionar(string $tipo, int $id, string $texto, int $autor, CarbonImmutable $cuando): void
    {
        $nombres = Menciones::extraer($texto);
        if ($nombres === []) {
            return;
        }

        $filas = DB::table('users')->whereIn('username', $nombres)->where('id', '!=', $autor)->pluck('id')
            ->map(fn ($userId) => [
                'user_id' => $userId,
                'mentionable_type' => $tipo,
                'mentionable_id' => $id,
                'created_at' => $cuando,
            ])->all();

        DB::table('mentions')->insert($filas);
    }

    private function votar(int $postId, int $autor, CarbonImmutable $fecha, array $comentarios): void
    {
        $votos = [];

        foreach ($this->otros($autor, fake()->numberBetween(3, 10)) as $votante) {
            $votos[] = ['user_id' => $votante, 'type' => 'POST', 'object_id' => $postId, 'value' => 1, 'vote_date' => $this->despues($fecha, 30, 7200)];
        }

        foreach ($comentarios as $commentId => $comentarista) {
            foreach ($this->otros($comentarista, fake()->numberBetween(0, 3)) as $votante) {
                $votos[] = ['user_id' => $votante, 'type' => 'COMMENT', 'object_id' => $commentId, 'value' => 1, 'vote_date' => $this->despues($fecha, 60, 4000)];
            }
        }

        DB::table('votes')->insert($votos);
    }

    private function confirmar(int $postId, int $autor, int $cuantos, CarbonImmutable $fecha): void
    {
        $filas = array_map(fn ($userId) => [
            'user_id' => $userId,
            'post_id' => $postId,
            'created_at' => $cuando = $this->despues($fecha, 60, 1200),
            'updated_at' => $cuando,
        ], $this->otros($autor, $cuantos));

        DB::table('post_confirmations')->insert($filas);
    }

    private function apuntar(int $postId, int $autor, int $cuantos, CarbonImmutable $fecha): void
    {
        $filas = array_map(fn ($userId) => [
            'post_id' => $postId,
            'user_id' => $userId,
            'created_at' => $this->despues($fecha, 10, 900),
        ], $this->otros($autor, $cuantos));

        DB::table('post_signups')->insert($filas);
    }

    private function crearSeguidores(array $seguidoresDemo): void
    {
        $filas = [];

        // En la cantera, cada uno sigue a entre 2 y 5 compañeros
        foreach ($this->cantera as $seguidor) {
            foreach ($this->otros($seguidor, fake()->numberBetween(2, 5)) as $seguido) {
                $filas["{$seguidor}-{$seguido}"] = ['follower_id' => $seguidor, 'followed_id' => $seguido];
            }
        }

        // Cuentas de demo de UserSeeder que siguen a gente de la cantera (si existen)
        $demo = DB::table('users')->whereIn('email', array_keys($seguidoresDemo))->pluck('id', 'email');
        foreach ($seguidoresDemo as $email => $usernames) {
            foreach ($usernames as $username) {
                if (isset($demo[$email], $this->cantera[$username])) {
                    $filas["{$demo[$email]}-{$this->cantera[$username]}"] = ['follower_id' => $demo[$email], 'followed_id' => $this->cantera[$username]];
                }
            }
        }

        $cuando = $this->ahora->subDays(fake()->numberBetween(1, 30));
        DB::table('follows')->insert(array_map(fn ($fila) => $fila + ['created_at' => $cuando], array_values($filas)));
    }

    /**
     * $cuantos ids de la cantera distintos de $excepto, al azar (con la semilla fija).
     *
     * @return list<int>
     */
    private function otros(int $excepto, int $cuantos): array
    {
        $candidatos = array_values(array_filter($this->cantera, fn ($id) => $id !== $excepto));
        $cuantos = min($cuantos, count($candidatos));

        return $cuantos === 0 ? [] : fake()->randomElements($candidatos, $cuantos);
    }

    // Un momento entre $minimo y $maximo minutos después de $desde, sin pasar de ahora. Pide
    // siempre dos números al azar (se usen o no): si dependiera del reloj, la secuencia de la
    // semilla cambiaría entre dos siembras y los datos no serían reproducibles
    private function despues(CarbonImmutable $desde, int $minimo, int $maximo): CarbonImmutable
    {
        $minutos = fake()->numberBetween($minimo, $maximo);
        $margen = fake()->numberBetween(1, 30);
        $cuando = $desde->addMinutes($minutos);

        return $cuando->greaterThan($this->ahora) ? $this->ahora->subMinutes($margen) : $cuando;
    }
}
