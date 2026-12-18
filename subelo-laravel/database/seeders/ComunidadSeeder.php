<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PostFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Comunidad generada para que la web parezca real: cuentas con actividad muy
 * distinta, crónicas en las 5 categorías repartidas en las últimas semanas y
 * votos, comentarios y guardados en proporción (con votos en los últimos 7 días
 * para que haya MVP de la semana).
 *
 * - Reproducible: Faker es_ES con semilla fija; los datos son siempre los mismos
 *   (las fechas se cuentan hacia atrás desde el momento de sembrar).
 * - Idempotente: se siembra una sola vez, en una transacción. Si ya existen las
 *   cuentas de su dominio no hace nada, así que no duplica ni rehace lo que se
 *   haya borrado o moderado desde la web.
 * - Solo vota, comenta y guarda con las cuentas que crea (también en los posts de
 *   demo de PostSeeder). No envía notificaciones.
 */
class ComunidadSeeder extends Seeder
{
    public const SEMILLA = 2026;

    public const USUARIOS = 50;

    public const POSTS = 145;

    // Dominio de los emails generados: nombre.apellido@DOMINIO
    public const DOMINIO = 'aficion.test';

    // Días hacia atrás en los que se reparten los posts
    public const DIAS = 56;

    // ¿Votan y comentan también los posts de demo de PostSeeder?
    protected const CON_DEMO = true;

    // Posts que se generan e insertan de una vez (con sus votos y comentarios)
    private const LOTE = 500;

    // Lo mismo que permite el registro (UsernameValidationRules: max:30)
    private const USERNAME_MAX = 30;

    // Tipos de cuenta: [proporción acumulada, peso para publicar, peso para votar y comentar]
    private const PERFILES = [
        'muy_activa' => [0.12, 12, 10],
        'activa' => [0.40, 5, 5],
        'ocasional' => [0.76, 1.5, 2],
        'casi_nada' => [0.88, 0, 0.5],
        'nueva' => [1.00, 0, 0.3],
    ];

    private CarbonImmutable $ahora;

    /** @var list<array{id: int, registro: CarbonImmutable, deporte: string}> */
    private array $usuarios = [];

    /** @var array<int, CarbonImmutable> fecha de registro por id */
    private array $registros = [];

    /** @var array{0: list<float>, 1: list<int>} acumulados e índices para publicar */
    private array $autores;

    /** @var array{0: list<float>, 1: list<int>} acumulados e índices para votar y comentar */
    private array $participantes;

    /** @var array<string, int> */
    private array $categorias;

    /** @var array<string, int> comentarios ya usados en ComunidadSeeder para evitar repeticiones en demo */
    private array $comentariosUsados = [];

    public function run(): void
    {
        if (User::where('email', 'like', '%@'.static::DOMINIO)->exists()) {
            $this->command?->line('  La comunidad de '.static::DOMINIO.' ya estaba sembrada: no se toca.');

            return;
        }

        // Solo los deportes para los que PostFactory sabe escribir crónicas (los cinco de siempre).
        // Pádel, running y «otros deportes» tienen sus crónicas escritas a mano en CanteraSeeder.
        $this->categorias = Category::whereIn('name', PostFactory::DEPORTES)->orderBy('category_id')->pluck('category_id', 'name')->all();
        if (count($this->categorias) === 0) {
            return;
        }

        $this->ahora = CarbonImmutable::now()->startOfMinute();
        // Un Generator de Faker ya descartado vuelve a sortear la semilla (mt_srand) al destruirse; si el
        // recolector lo pilla a mitad de la siembra, los datos dejan de ser reproducibles. Se limpia antes.
        gc_collect_cycles();
        fake()->seed(static::SEMILLA);

        try {
            DB::transaction(function () {
                $this->crearUsuarios();
                $this->crearPosts();

                if (static::CON_DEMO) {
                    $this->participarEnLaDemo();
                }
            });
        } finally {
            // Que lo que venga después vuelva a ser aleatorio
            fake()->seed();
        }
    }

    private function crearUsuarios(): void
    {
        $reservados = array_flip(DB::table('users')->pluck('username')->all());
        $password = Hash::make(UserSeeder::DEMO_PASSWORD);
        $filas = [];
        $planes = [];

        for ($i = 0; $i < static::USUARIOS; $i++) {
            $nombre = fake()->firstName().' '.fake()->lastName();
            $extra = fake()->boolean(35)
                ? '_'.fake()->randomElement(['futbol', 'basket', 'tenis', 'voley', 'balonmano', 'fan', '10', '23', '7', '92'])
                : '';
            $base = $this->recortar(Str::slug($nombre, '_'), $extra);

            // Si ya existe, se le añade un contador recortando la base: nunca pasa del máximo
            $username = $base;
            for ($n = 2; isset($reservados[$username]); $n++) {
                $username = $this->recortar($base, '_'.$n);
            }
            $reservados[$username] = true;

            $perfil = $this->perfil($i / static::USUARIOS);
            $registro = $perfil === 'nueva'
                ? $this->ahora->subDays(fake()->numberBetween(1, 10))->subMinutes(fake()->numberBetween(0, 1439))
                : $this->ahora->subDays(static::DIAS + fake()->numberBetween(5, 150));

            $email = str_replace('_', '.', $username).'@'.static::DOMINIO;

            // Deporte favorito por turnos, para que las 5 categorías queden parejas
            $deportes = array_keys($this->categorias);
            $planes[] = ['email' => $email, 'perfil' => $perfil, 'registro' => $registro, 'deporte' => $deportes[$i % count($deportes)]];
            $filas[] = [
                'name' => $nombre,
                'username' => $username,
                'email' => $email,
                'role' => 'USER',
                'password' => $password,
                'registration_date' => $registro,
                'email_verified_at' => $registro,
                'created_at' => $registro,
                'updated_at' => $registro,
            ];
        }

        foreach (array_chunk($filas, 200) as $lote) {
            DB::table('users')->insert($lote);
        }

        $ids = User::whereIn('email', array_column($planes, 'email'))->pluck('id', 'email');

        $pesosAutor = [];
        $pesosParticipa = [];
        foreach ($planes as $plan) {
            $this->usuarios[] = ['id' => $ids[$plan['email']], 'registro' => $plan['registro'], 'deporte' => $plan['deporte']];
            $this->registros[$ids[$plan['email']]] = $plan['registro'];
            $pesosAutor[] = self::PERFILES[$plan['perfil']][1];
            $pesosParticipa[] = self::PERFILES[$plan['perfil']][2];
        }

        $this->autores = $this->acumulados($pesosAutor);
        $this->participantes = $this->acumulados($pesosParticipa);
    }

    // Recorta la base para que con el sufijo no pase de USERNAME_MAX (sin dejar «_» colgando)
    private function recortar(string $base, string $sufijo): string
    {
        return rtrim(substr($base, 0, self::USERNAME_MAX - strlen($sufijo)), '_').$sufijo;
    }

    private function perfil(float $posicion): string
    {
        foreach (self::PERFILES as $perfil => [$hasta]) {
            if ($posicion < $hasta) {
                return $perfil;
            }
        }

        return 'nueva';
    }

    private function crearPosts(): void
    {
        for ($hechos = 0; $hechos < static::POSTS; $hechos += self::LOTE) {
            $cuantos = min(self::LOTE, static::POSTS - $hechos);
            $posts = [];
            $titulos = [];

            for ($p = 0; $p < $cuantos; $p++) {
                $autor = $this->usuarios[$this->elegir($this->autores)];
                $deporte = fake()->boolean(70) ? $autor['deporte'] : fake()->randomElement(array_keys($this->categorias));
                $fecha = $this->ahora->subMinutes(fake()->numberBetween(30, static::DIAS * 1440));

                // Sin títulos repetidos dentro del lote
                $intentos = 0;
                do {
                    $post = Post::factory()->deporte($deporte, $fecha)->raw([
                        'user_id' => $autor['id'],
                        'category_id' => $this->categorias[$deporte],
                        'creation_date' => $fecha,
                    ]);
                } while (isset($titulos[$post['title']]) && ++$intentos < 5);
                $titulos[$post['title']] = true;

                $posts[] = $post;
            }

            // Del más antiguo al más reciente, como si se hubieran publicado en orden
            usort($posts, fn ($a, $b) => $a['creation_date'] <=> $b['creation_date']);

            $ids = $this->insertarConIds('posts', 'post_id', $posts, 200);
            $this->participar(array_map(
                fn ($post, $id) => ['id' => $id, 'autor' => $post['user_id'], 'fecha' => $post['creation_date']],
                $posts, $ids,
            ));
        }
    }

    // Las cuentas generadas también votan y comentan los posts de demo
    private function participarEnLaDemo(): void
    {
        $demo = Post::whereIn('user_id', User::whereIn('email', UserSeeder::SEEDED_EMAILS)->select('id'))
            ->orderBy('post_id')
            ->get(['post_id', 'user_id', 'creation_date']);

        $this->participar($demo->map(fn (Post $post) => [
            'id' => $post->post_id,
            'autor' => $post->user_id,
            'fecha' => CarbonImmutable::instance($post->creation_date),
        ])->all(), [3, 12]);
    }

    /**
     * Votos, comentarios (con sus votos) y guardados de unos posts.
     *
     * @param  list<array{id: int, autor: int, fecha: CarbonImmutable}>  $posts
     * @param  array{0: int, 1: int}|null  $rangoVotos  Votos fijos por post (si no, la distribución normal)
     */
    private function participar(array $posts, ?array $rangoVotos = null): void
    {
        $votos = [];
        $guardados = [];
        $comentarios = [];

        foreach ($posts as $post) {
            $cuantos = $rangoVotos ? fake()->numberBetween(...$rangoVotos) : $this->votosDeUnPost();

            foreach ($this->votantes($cuantos, $post['autor'], $post['fecha']) as [$userId, $fecha]) {
                $votos[] = ['user_id' => $userId, 'type' => 'POST', 'object_id' => $post['id'], 'value' => 1, 'vote_date' => $fecha];

                if (fake()->boolean(10)) {
                    $guardados[] = ['user_id' => $userId, 'post_id' => $post['id'], 'created_at' => $fecha, 'updated_at' => $fecha];
                }
            }

            $textos = [];
            $cuantosComentarios = min(12, fake()->numberBetween(0, $rangoVotos ? 2 : 3) + intdiv($cuantos, 4));
            for ($c = 0; $c < $cuantosComentarios; $c++) {
                // A veces contesta el propio autor (solo si es una cuenta generada: las de demo no comentan aquí)
                $autor = fake()->boolean(12) && isset($this->registros[$post['autor']])
                    ? $post['autor']
                    : $this->usuarios[$this->elegir($this->participantes)]['id'];
                $fecha = $this->despuesDe($post['fecha'], 3);
                $texto = Comment::factory()->raw(['post_id' => $post['id'], 'user_id' => $autor])['content'];

                // En la demo (no en CargaSeeder), evita repetir el mismo comentario una y otra vez
                if (static::CON_DEMO) {
                    $claveTexto = mb_strtolower(trim($texto));
                    $limiteTexto = mb_strlen($claveTexto) >= 30 ? 1 : 2;
                    if (($this->comentariosUsados[$claveTexto] ?? 0) >= $limiteTexto) {
                        continue;
                    }
                }

                if (! $this->puedeEn($autor, $fecha) || isset($textos[$autor.'|'.$texto])) {
                    continue;
                }
                if (static::CON_DEMO) {
                    $claveTexto = mb_strtolower(trim($texto));
                    $this->comentariosUsados[$claveTexto] = ($this->comentariosUsados[$claveTexto] ?? 0) + 1;
                }
                $textos[$autor.'|'.$texto] = true;
                $comentarios[] = ['post_id' => $post['id'], 'user_id' => $autor, 'content' => $texto, 'creation_date' => $fecha];
            }
        }

        usort($comentarios, fn ($a, $b) => $a['creation_date'] <=> $b['creation_date']);
        $ids = $this->insertarConIds('comments', 'comment_id', $comentarios, 200);

        foreach ($comentarios as $i => $comentario) {
            $r = fake()->numberBetween(1, 100);
            $cuantos = match (true) {
                $r <= 45 => 0,
                $r <= 75 => 1,
                $r <= 90 => 2,
                default => fake()->numberBetween(3, 5),
            };

            foreach ($this->votantes($cuantos, $comentario['user_id'], $comentario['creation_date']) as [$userId, $fecha]) {
                $votos[] = ['user_id' => $userId, 'type' => 'COMMENT', 'object_id' => $ids[$i], 'value' => 1, 'vote_date' => $fecha];
            }
        }

        foreach (array_chunk($votos, 500) as $lote) {
            DB::table('votes')->insertOrIgnore($lote);
        }
        foreach (array_chunk($guardados, 500) as $lote) {
            DB::table('bookmarks')->insertOrIgnore($lote);
        }
    }

    // La mayoría de posts con 2-8 votos, algunos con 9-15 y muy pocos con 18-25
    private function votosDeUnPost(): int
    {
        $r = fake()->numberBetween(1, 100);

        return match (true) {
            $r <= 7 => fake()->numberBetween(0, 1),
            $r <= 80 => fake()->numberBetween(2, 8),
            $r <= 96 => fake()->numberBetween(9, 15),
            default => fake()->numberBetween(18, 25),
        };
    }

    /**
     * Hasta $cuantos votantes distintos (nunca el autor), cada uno con la fecha de su voto.
     *
     * @return list<array{0: int, 1: CarbonImmutable}>
     */
    private function votantes(int $cuantos, int $autor, CarbonImmutable $desde): array
    {
        $elegidos = [];

        for ($intentos = 0; count($elegidos) < $cuantos && $intentos < $cuantos * 6; $intentos++) {
            $userId = $this->usuarios[$this->elegir($this->participantes)]['id'];
            $fecha = $this->despuesDe($desde, 5);

            if ($userId !== $autor && ! isset($elegidos[$userId]) && $this->puedeEn($userId, $fecha)) {
                $elegidos[$userId] = [$userId, $fecha];
            }
        }

        return array_values($elegidos);
    }

    // Una cuenta generada no participa antes de registrarse (las de demo, siempre)
    private function puedeEn(int $userId, CarbonImmutable $fecha): bool
    {
        return ! isset($this->registros[$userId]) || $this->registros[$userId] <= $fecha;
    }

    // Un momento entre $desde y $dias después (casi siempre al principio), nunca en el futuro
    private function despuesDe(CarbonImmutable $desde, int $dias): CarbonImmutable
    {
        $margen = max(0, min($dias * 86400, $this->ahora->getTimestamp() - $desde->getTimestamp()));
        $u = fake()->numberBetween(0, 1000) / 1000;

        return $desde->addSeconds((int) ($margen * $u * $u))->min($this->ahora);
    }

    /**
     * @param  list<float>  $pesos
     * @return array{0: list<float>, 1: list<int>}
     */
    private function acumulados(array $pesos): array
    {
        $acumulados = [];
        $indices = [];
        $total = 0.0;

        foreach ($pesos as $i => $peso) {
            if ($peso > 0) {
                $total += $peso;
                $acumulados[] = $total;
                $indices[] = $i;
            }
        }

        return [$acumulados, $indices];
    }

    // Índice de $this->usuarios elegido al azar según los pesos (búsqueda binaria)
    private function elegir(array $tabla): int
    {
        [$acumulados, $indices] = $tabla;
        $objetivo = fake()->randomFloat(6, 0, end($acumulados));
        $bajo = 0;
        $alto = count($acumulados) - 1;

        while ($bajo < $alto) {
            $medio = intdiv($bajo + $alto, 2);
            $acumulados[$medio] < $objetivo ? $bajo = $medio + 1 : $alto = $medio;
        }

        return $indices[$bajo];
    }

    /**
     * Inserta las filas en orden y devuelve sus ids en ese mismo orden. Se siembra
     * dentro de una transacción y sin nadie más escribiendo, así que los ids nuevos
     * son los mayores que el máximo de antes.
     *
     * @return list<int>
     */
    private function insertarConIds(string $tabla, string $clave, array $filas, int $porLote): array
    {
        $antes = (int) DB::table($tabla)->max($clave);

        foreach (array_chunk($filas, $porLote) as $lote) {
            DB::table($tabla)->insert($lote);
        }

        $ids = DB::table($tabla)->where($clave, '>', $antes)->orderBy($clave)->pluck($clave)->all();

        if (count($ids) !== count($filas)) {
            throw new \RuntimeException("No se pudieron emparejar los ids nuevos de {$tabla}.");
        }

        return $ids;
    }
}
