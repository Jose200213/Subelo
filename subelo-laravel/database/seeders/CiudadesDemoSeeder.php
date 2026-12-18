<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use App\Support\PartidosDemo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Provincias de demo (mapa y «Cerca de ti»). La clase y el dominio de sus cuentas conservan el nombre
 * de cuando se elegía ciudad (las cuentas ya sembradas se reconocen por él).
 *
 * - Las cuentas de UserSeeder reciben una provincia fija (marcos, ana y el admin en Madrid: «De tu
 *   provincia» al mirarse entre ellos).
 * - Quince cuentas nuevas (@ciudades.test) repartidas por España, cada una con una convocatoria
 *   futura («Faltan jugadores» con día, hora, lugar y provincia) y algún apuntado.
 * - El resto de cuentas de demo (@subelo.test, @aficion.test, @cantera.test) sin provincia recibe una
 *   fija según su nombre de usuario (siempre la misma: sin azar).
 * - Los posts de demo sin provincia toman la de su autor (como al publicar desde el formulario).
 *
 * Idempotente: solo pone provincia a quien no la tiene y, si ya existen las cuentas de su dominio, no
 * crea nada más. Sin notificaciones. Las fechas son relativas al momento de sembrar; las que ya se
 * han jugado pasan a la semana siguiente con PartidosDemo (aquí y a diario con `demo:partidos`).
 * Necesita ProvinceSeeder antes.
 */
class CiudadesDemoSeeder extends Seeder
{
    public const DOMINIO = 'ciudades.test';

    // Dominios de demo cuyas cuentas sin provincia reciben una (nunca cuentas reales)
    private const DOMINIOS = ['subelo.test', 'aficion.test', 'cantera.test', 'admin.com'];

    // Cuentas de UserSeeder con provincia elegida a mano
    private const CUENTAS = [
        'admin' => 'Madrid',
        'lucia_ferrer' => 'Valencia',
        'marcos_basket' => 'Madrid',
        'ana_tenis' => 'Madrid',
        'pablo_voley' => 'Sevilla',
        'irene_balonmano' => 'Zaragoza',
    ];

    /**
     * Una cuenta y una convocatoria cada una: [usuario, nombre, provincia, deporte, título, texto,
     * plazas, apuntados, días hasta el partido, hora, lugar (con el pueblo o la ciudad)].
     */
    private const CONVOCATORIAS = [
        ['nacho_gijon', 'Nacho Fernández', 'Asturias', 'fútbol', 'Fútbol 7 el jueves: nos faltan tres',
            'Somos un grupo fijo de los jueves y esta semana fallan tres. Nivel tranquilo, se juega para pasarlo bien y nadie se queda sin minutos.', 3, 1, 2, '19:30', 'Campo de fútbol municipal, Gijón'],
        ['uxia_coruna', 'Uxía Romero', 'La Coruña', 'pádel', 'Pádel el sábado por la mañana, faltan dos',
            'Pista reservada una hora y media. Buscamos dos personas de nivel medio para jugar un partido amistoso.', 2, 1, 4, '10:00', 'Pistas de pádel cubiertas, La Coruña'],
        ['aitor_bilbao', 'Aitor Etxeberria', 'Vizcaya', 'baloncesto', 'Pachanga de baloncesto 3 contra 3',
            'Nos juntamos al salir de trabajar. Si llueve, nos movemos al pabellón de al lado, que tiene canasta libre.', 3, 0, 1, '18:00', 'Canchas del parque, Bilbao'],
        ['jordi_bcn', 'Jordi Puig', 'Barcelona', 'voleibol', 'Vóley playa: falta una pareja',
            'Somos dos parejas y queremos montar un pequeño torneo de tres. Trae agua y crema, el resto lo ponemos nosotros.', 2, 1, 3, '17:00', 'Pistas de vóley de la playa, Barcelona'],
        ['carmen_valencia', 'Carmen Llopis', 'Valencia', 'running', 'Rodaje suave de domingo, 10 km',
            'Ritmo de conversación, sobre 6 minutos el kilómetro. Nadie se queda atrás: esperamos en cada cruce.', 8, 3, 5, '08:30', 'Salida en la entrada del parque, Valencia'],
        ['rocio_malaga', 'Rocío Gámez', 'Málaga', 'fútbol', 'Fútbol sala los martes: nos faltan dos',
            'Llevamos dos años jugando los martes. Esta temporada se han ido dos al norte y buscamos relevo fijo.', 2, 0, 6, '21:00', 'Pabellón municipal, Málaga'],
        ['javi_zaragoza', 'Javier Lasierra', 'Zaragoza', 'balonmano', 'Entrenamiento abierto de balonmano mixto',
            'Equipo de liga local que abre el entrenamiento a quien quiera probar. Da igual el nivel: hay sitio para aprender.', 6, 2, 6, '19:00', 'Pabellón del barrio, Zaragoza'],
        ['marta_murcia', 'Marta Sánchez', 'Murcia', 'tenis', 'Dobles de tenis, faltan dos',
            'Tengo pista y una compañera; buscamos otra pareja para un dobles sin prisa, de los que se alargan con charla.', 2, 0, 3, '18:30', 'Club de tenis municipal, Cartagena'],
        ['ines_valladolid', 'Inés Gallego', 'Valladolid', 'pádel', 'Pádel entre semana, nivel iniciación',
            'Empezamos hace poco y buscamos gente de nuestro nivel para no agobiarnos. Se ríe más de lo que se gana.', 2, 1, 2, '20:00', 'Polideportivo municipal, Valladolid'],
        ['pedro_badajoz', 'Pedro Durán', 'Badajoz', 'fútbol', 'Partido de fútbol 11 el fin de semana',
            'Organizamos un once contra once y vamos cortos. Hay árbitro y petos para los dos equipos.', 4, 1, 7, '11:00', 'Campo de césped municipal, Mérida'],
        ['bel_palma', 'Bel Ferrer', 'Islas Baleares', Category::OTROS, 'Ruta en bici de montaña por la sierra',
            'Unos 35 km con subidas cortas. Paramos a mitad de ruta a almorzar. Casco obligatorio.', 5, 2, 9, '09:00', 'Aparcamiento del inicio de la ruta, Sóller'],
        ['dani_laspalmas', 'Daniel Suárez', 'Las Palmas', 'voleibol', 'Vóley mixto en la arena, faltan cuatro',
            'Partido seis contra seis al atardecer. Si nunca has jugado en arena, avisa y te contamos las reglas.', 4, 0, 4, '18:00', 'Pistas de vóley de la playa, Las Canteras'],
        ['sara_santander', 'Sara Cobo', 'Cantabria', 'baloncesto', 'Baloncesto 5 contra 5 en pabellón',
            'Tenemos el pabellón una hora. Faltan tres para hacer dos equipos completos con cambios.', 3, 1, 5, '20:30', 'Pabellón municipal, Santander'],
        ['hector_toledo', 'Héctor Moreno', 'Toledo', 'fútbol', 'Fútbol 7 de veteranos, faltan cinco',
            'Mayores de 35, sin entradas fuertes y con cerveza al final. Se paga la pista a escote.', 5, 2, 3, '20:30', 'Campo de fútbol 7 municipal, Talavera de la Reina'],
        ['maite_pamplona', 'Maite Goñi', 'Navarra', 'running', 'Series en la pista de atletismo',
            'Sesión de series cortas con calentamiento juntos. Cada cual a su ritmo; compartimos el cronómetro.', 6, 1, 5, '07:30', 'Pista de atletismo municipal, Pamplona'],
    ];

    // Convocatorias cuyo título nombra un día: el partido cae en ese día (0 = domingo), no en «dentro de N días»
    public const DIA_DEL_TITULO = [
        'nacho_gijon' => 4,     // jueves
        'uxia_coruna' => 6,     // sábado
        'carmen_valencia' => 0, // domingo
        'rocio_malaga' => 2,    // martes
        'ines_valladolid' => 3, // entre semana
        'pedro_badajoz' => 6,   // fin de semana
    ];

    // Cuentas y convocatorias que crea (una convocatoria por cuenta), para los tests de la demo
    public static function cuentas(): int
    {
        return count(self::CONVOCATORIAS);
    }

    public static function posts(): int
    {
        return count(self::CONVOCATORIAS);
    }

    public function run(): void
    {
        $provincias = Province::pluck('id', 'name');
        if ($provincias->isEmpty()) {
            $this->command?->warn('  No hay provincias: lanza antes ProvinceSeeder.');

            return;
        }

        DB::transaction(function () use ($provincias) {
            foreach (self::CUENTAS as $username => $provincia) {
                User::where('username', $username)->whereNull('province_id')->update(['province_id' => $provincias[$provincia]]);
            }

            if (! User::where('email', 'like', '%@'.self::DOMINIO)->exists()) {
                $this->sembrarConvocatorias($provincias->all());
            }

            $this->repartirResto($provincias->sortKeys()->values()->all());
            $this->provinciaDeLosPosts();
        });

        PartidosDemo::renovar();
    }

    /**
     * @param  array<string, int>  $provincias  nombre => id
     */
    private function sembrarConvocatorias(array $provincias): void
    {
        $ahora = CarbonImmutable::now();
        $password = Hash::make(UserSeeder::DEMO_PASSWORD);
        $reservados = array_flip(DB::table('users')->pluck('username')->all());
        $categorias = [];
        $cuentas = [];

        foreach (self::CONVOCATORIAS as $i => [$username, $nombre, $provincia]) {
            if (isset($reservados[$username])) {
                continue;
            }
            $alta = $ahora->subDays(30 + $i * 7);
            $cuentas[$username] = DB::table('users')->insertGetId([
                'name' => $nombre,
                'username' => $username,
                'email' => str_replace('_', '.', $username).'@'.self::DOMINIO,
                'role' => 'USER',
                'password' => $password,
                'province_id' => $provincias[$provincia],
                'registration_date' => $alta,
                'email_verified_at' => $alta,
                'created_at' => $alta,
                'updated_at' => $alta,
            ]);
        }

        $ids = array_values($cuentas);
        foreach (self::CONVOCATORIAS as $i => [$username, , $provincia, $deporte, $titulo, $texto, $plazas, $apuntados, $dias, $hora, $lugar]) {
            $autor = $cuentas[$username] ?? null;
            if ($autor === null) {
                continue;
            }
            $categorias[$deporte] ??= Category::firstOrCreate(['name' => $deporte])->category_id;
            $publicado = $ahora->subHours(5 + $i * 3);

            $postId = DB::table('posts')->insertGetId([
                'title' => $titulo,
                'content' => $texto,
                'category_id' => $categorias[$deporte],
                'user_id' => $autor,
                'creation_date' => $publicado,
                'kind' => Post::KIND_SIGNUPS,
                'slots' => max(Post::MIN_SLOTS, $plazas),
                'match_at' => (isset(self::DIA_DEL_TITULO[$username]) ? $ahora->next(self::DIA_DEL_TITULO[$username]) : $ahora->addDays($dias))
                    ->setTimeFromTimeString($hora),
                'location' => $lugar,
                'province_id' => $provincias[$provincia],
            ], 'post_id');

            // Se apuntan las cuentas siguientes de la lista (nunca el autor), sin pasar de las plazas
            $posicion = array_search($autor, $ids, true);
            for ($n = 1; $n <= min($apuntados, $plazas); $n++) {
                DB::table('post_signups')->insert([
                    'post_id' => $postId,
                    'user_id' => $ids[($posicion + $n) % count($ids)],
                    'created_at' => $publicado->addMinutes(20 * $n),
                ]);
            }
        }
    }

    /**
     * Cuentas de demo sin provincia: una fija por nombre de usuario (crc32), agrupadas para actualizar
     * en pocas consultas.
     *
     * @param  array<int, int>  $ids  ids de las provincias, en orden de nombre
     */
    private function repartirResto(array $ids): void
    {
        $sinProvincia = $this->cuentasDeDemo()->whereNull('province_id')->pluck('username', 'id');

        $sinProvincia
            ->groupBy(fn (string $username) => $ids[crc32($username) % count($ids)], preserveKeys: true)
            ->each(fn ($usuarios, $provincia) => User::whereIn('id', $usuarios->keys())->update(['province_id' => $provincia]));
    }

    // Posts de demo sin provincia: la de su autor, en una sola consulta (las cuentas reales, ni tocarlas)
    private function provinciaDeLosPosts(): void
    {
        DB::table('posts')
            ->whereNull('province_id')
            ->whereIn('user_id', $this->cuentasDeDemo()->select('id'))
            ->update(['province_id' => DB::table('users')->select('province_id')->whereColumn('users.id', 'posts.user_id')]);
    }

    private function cuentasDeDemo()
    {
        return User::where(function ($q) {
            foreach ([...self::DOMINIOS, self::DOMINIO] as $dominio) {
                $q->orWhere('email', 'like', '%@'.$dominio);
            }
        });
    }
}
