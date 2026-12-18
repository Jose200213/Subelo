<?php

namespace Database\Seeders\Liga;

use App\Models\Category;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Crea las publicaciones y los apuntados iniciales de la Liga Nacional.
 */
class LigaPosts
{
    public const POSTS_POR_TIER = [
        'alta' => 8,
        'media' => 4,
        'baja' => 2,
        'calma' => 0,
    ];

    public const DEPORTES = [
        'fútbol', 'baloncesto', 'pádel', 'tenis', 'voleibol', 'balonmano', 'running', Category::OTROS,
    ];

    private const DIAS_SEMANA = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

    /**
     * @param  array<string, array<string, mixed>>  $catalogo
     * @param  array<string, mixed>  $voces
     * @param  Collection<string, int>  $provincias
     * @param  array<string, int>  $categorias
     * @param  list<array{id: int, username: string, provincia: string, province_id: int, tier: string}>  $usuarios
     * @param  array<string, list<int>>  $porProvincia
     * @return list<array<string, mixed>>
     */
    public function sembrar(
        array $catalogo,
        array $voces,
        Collection $provincias,
        array $categorias,
        array $usuarios,
        array $porProvincia,
        CarbonImmutable $ahora,
    ): array {
        $totalUsuarios = count($usuarios);
        $postsCreados = [];
        $signupsBatch = [];
        $idxPost = 0;
        $contadores = [
            Post::KIND_SIGNUPS => 0,
            Post::KIND_RIVAL => 0,
            'cronica' => 0,
            'debate' => 0,
        ];

        $debatesCalientes = $voces['debates_calientes'];

        foreach ($catalogo as $nombreProv => $info) {
            $provinceId = $provincias[$nombreProv] ?? null;
            $cuantosPosts = self::POSTS_POR_TIER[$info['tier']] ?? 0;
            $autoresProv = $porProvincia[$nombreProv] ?? [];
            if (! $provinceId || $cuantosPosts === 0 || $autoresProv === []) {
                continue;
            }

            $tipos = match ($info['tier']) {
                'alta' => [Post::KIND_SIGNUPS, Post::KIND_SIGNUPS, Post::KIND_SIGNUPS, Post::KIND_RIVAL, Post::KIND_RIVAL, 'cronica', 'cronica', 'debate'],
                'media' => [Post::KIND_SIGNUPS, Post::KIND_SIGNUPS, Post::KIND_RIVAL, ($idxPost % 3 === 0 ? 'debate' : 'cronica')],
                default => [($idxPost % 2 === 0 ? Post::KIND_SIGNUPS : Post::KIND_RIVAL), ($idxPost % 4 === 0 ? 'debate' : 'cronica')],
            };

            foreach ($tipos as $j => $tipo) {
                $autorId = $autoresProv[$j % count($autoresProv)];
                $deporte = self::DEPORTES[($idxPost * 3 + $j) % count(self::DEPORTES)];
                $sitio = $info['sitios'][$j % count($info['sitios'])];
                $club = self::adaptarClub($info['clubes'], $deporte, $j, $nombreProv);
                $rival = self::adaptarClub($info['clubes'], $deporte, $j + 1, $nombreProv);
                if ($rival === $club) {
                    $rival = 'Peña Deportiva de '.$nombreProv;
                }

                $nTipo = $contadores[$tipo];
                $contadores[$tipo]++;

                $vars = self::variables($nombreProv, $sitio, $club, $rival, $deporte, $idxPost);
                $debateCaliente = null;
                $provinciaPostId = $provinceId;

                if ($tipo === 'debate' && $nTipo < count($debatesCalientes)) {
                    $debateCaliente = $debatesCalientes[$nTipo];
                    $deporte = $debateCaliente['deporte'];
                    $vars = self::variables($nombreProv, $sitio, $club, $rival, $deporte, $idxPost);
                    $titulo = self::interpolar($debateCaliente['titulo'], $vars);
                    $cuerpo = self::interpolar($debateCaliente['cuerpo'], $vars);
                    $plazas = null;
                    $matchAt = null;
                    $location = null;
                    $publicado = $ahora->subDays(2 + $nTipo * 2)->subHours(3 + ($idxPost % 6));
                    if ($debateCaliente['general']) {
                        $provinciaPostId = null;
                    }
                } else {
                    [$titulo, $cuerpo, $plazas, $matchAt, $location, $publicado] = $this->construirPost(
                        $tipo, $sitio, $vars, $nTipo, $idxPost, $ahora, $voces, count($debatesCalientes),
                    );
                }

                $postId = DB::table('posts')->insertGetId([
                    'title' => $titulo,
                    'content' => $cuerpo,
                    'category_id' => $categorias[$deporte],
                    'user_id' => $autorId,
                    'creation_date' => $publicado,
                    'kind' => $tipo,
                    'slots' => $plazas,
                    'match_at' => $matchAt,
                    'location' => $location,
                    'province_id' => $provinciaPostId,
                ], 'post_id');

                $postsCreados[] = [
                    'id' => $postId,
                    'user_id' => $autorId,
                    'kind' => $tipo,
                    'provincia' => $nombreProv,
                    'province_id' => $provinciaPostId,
                    'created' => $publicado,
                    'deporte' => $deporte,
                    'vars' => $vars,
                    'n_tipo' => $nTipo,
                    'debate_caliente' => $debateCaliente,
                ];

                // Siempre dejamos al menos 1 plaza libre para que la convocatoria salga activa en el mapa
                if ($tipo === Post::KIND_SIGNUPS && $plazas !== null) {
                    $apuntados = max(1, min($plazas - 1, 1 + ($idxPost % 2)));
                    $puestos = 0;
                    $offset = ($idxPost * 5 + 1) % $totalUsuarios;
                    while ($puestos < $apuntados) {
                        $candidato = $usuarios[$offset % $totalUsuarios]['id'];
                        $offset++;
                        if ($candidato === $autorId) {
                            continue;
                        }
                        $signupsBatch[] = [
                            'post_id' => $postId,
                            'user_id' => $candidato,
                            'created_at' => $publicado->addMinutes(25 * ($puestos + 1)),
                        ];
                        $puestos++;
                    }
                }

                $idxPost++;
            }
        }

        foreach (array_chunk($signupsBatch, 500) as $lote) {
            DB::table('post_signups')->insertOrIgnore($lote);
        }

        return $postsCreados;
    }

    /** @param array<string, string> $vars */
    public static function interpolar(string $texto, array $vars): string
    {
        return strtr($texto, $vars);
    }

    /**
     * @param  array<string, string>  $vars
     * @param  array<string, mixed>  $voces
     * @return array{0: string, 1: string, 2: ?int, 3: ?CarbonImmutable, 4: ?string, 5: CarbonImmutable}
     */
    private function construirPost(
        string $tipo,
        string $sitio,
        array $vars,
        int $nTipo,
        int $idx,
        CarbonImmutable $ahora,
        array $voces,
        int $numDebatesCalientes,
    ): array {
        if ($tipo === Post::KIND_SIGNUPS) {
            $plazas = [3, 4, 5, 6][$idx % 4];
            $diasAdelante = 1 + ($idx % 10);
            $publicado = $ahora->subHours(6 + ($idx % 72));
            $matchAt = $ahora->addDays($diasAdelante)->setTimeFromTimeString($vars['{hora}']);
            $vars['{plazas}'] = (string) $plazas;
            $vars['{dia}'] = self::DIAS_SEMANA[$matchAt->dayOfWeekIso - 1];

            $plantilla = $voces['convocatorias'][$nTipo % count($voces['convocatorias'])];

            return [
                self::interpolar($plantilla['titulo'], $vars),
                self::interpolar($plantilla['cuerpo'], $vars),
                $plazas,
                $matchAt,
                $sitio,
                $publicado,
            ];
        }

        if ($tipo === Post::KIND_RIVAL) {
            $publicado = $ahora->subDays(1 + ($idx % 14))->subHours($idx % 8);
            $plantilla = $voces['retos'][$nTipo % count($voces['retos'])];

            return [
                self::interpolar($plantilla['titulo'], $vars),
                self::interpolar($plantilla['cuerpo'], $vars),
                null,
                null,
                null,
                $publicado,
            ];
        }

        if ($tipo === 'debate') {
            $publicado = $ahora->subDays(3 + ($idx % 28))->subHours($idx % 6);
            $plantilla = $voces['debates_locales'][($nTipo - $numDebatesCalientes) % count($voces['debates_locales'])];

            return [
                self::interpolar($plantilla['titulo'], $vars),
                self::interpolar($plantilla['cuerpo'], $vars),
                null,
                null,
                null,
                $publicado,
            ];
        }

        $publicado = $ahora->subDays(2 + ($idx % 38))->subHours($idx % 10);
        $plantilla = $voces['cronicas'][$nTipo % count($voces['cronicas'])];

        return [
            self::interpolar($plantilla['titulo'], $vars),
            self::interpolar($plantilla['cuerpo'], $vars),
            null,
            null,
            null,
            $publicado,
        ];
    }

    /** @return array<string, string> */
    private static function variables(
        string $provincia,
        string $sitio,
        string $club,
        string $rival,
        string $deporte,
        int $idx,
    ): array {
        $partesSitio = explode(',', $sitio);
        $sitioCorto = trim($partesSitio[0]);
        $ciudad = isset($partesSitio[1]) ? trim($partesSitio[1]) : $provincia;
        // Si el nombre corto es genérico («Polideportivo municipal», «Pabellón municipal»…),
        // conservamos la ciudad para que el título sea concreto y único.
        if (preg_match('/^(polideportivo|pabell[oó]n|pistas?|campo|complejo)\s+municipal/i', $sitioCorto)) {
            $sitioCorto = $sitio;
        }
        $nombreDeporte = $deporte === Category::OTROS ? 'ciclismo y montaña' : $deporte;
        $horas = ['18:00', '19:00', '19:30', '20:00', '20:30', '10:00', '11:00'];

        return [
            '{prov}' => $provincia,
            '{sitio}' => $sitio,
            '{sitio_c}' => $sitioCorto,
            '{ciudad}' => $ciudad,
            '{club}' => $club,
            '{rival}' => $rival,
            '{dep}' => $nombreDeporte,
            '{Dep}' => Str::ucfirst($nombreDeporte),
            '{hora}' => $horas[$idx % count($horas)],
            '{dia}' => self::DIAS_SEMANA[$idx % count(self::DIAS_SEMANA)],
            '{plazas}' => (string) [3, 4, 5, 6][$idx % 4],
            '{marc}' => self::marcadorDe($deporte, $idx),
        ];
    }

    private static function marcadorDe(string $deporte, int $idx): string
    {
        return match ($deporte) {
            'fútbol' => ['4-3', '3-2', '2-2', '5-4', '3-1'][$idx % 5],
            'baloncesto' => ['64-59', '71-68', '58-55', '62-60', '74-69'][$idx % 5],
            'pádel' => ['6-4 / 3-6 / 7-6', '7-5 / 6-4', '6-3 / 4-6 / 6-4', '6-2 / 7-6'][$idx % 4],
            'tenis' => ['6-4 / 7-5', '4-6 / 6-3 / 10-8', '7-6 / 6-3', '6-3 / 6-4'][$idx % 4],
            'voleibol' => ['3-2 (15-13)', '3-1', '2-3 (14-16)', '3-0'][$idx % 4],
            'balonmano' => ['24-22', '27-26', '21-21', '25-23'][$idx % 4],
            'running' => ['10k en 47\'30"', '8k a 5:05/km', '12k suaves a 5:30/km', '10k en 49\'15"'][$idx % 4],
            default => ['38 km (+520 m)', '42 km a ritmo medio', '31 km con parada de almuerzo'][$idx % 3],
        };
    }

    /**
     * Elige o adapta un club local al deporte del post para evitar incoherencias
     * (por ejemplo, un post de fútbol nombrando a un club de vóley).
     *
     * @param  list<string>  $clubes
     */
    private static function adaptarClub(array $clubes, string $deporte, int $indice, string $provincia): string
    {
        $marcas = [
            'fútbol' => ['fc', 'fs', 'atlético', 'cd'],
            'baloncesto' => ['basket', 'bc', 'cb'],
            'pádel' => ['pádel', 'padel'],
            'tenis' => ['tenis'],
            'voleibol' => ['vóley', 'voley'],
            'balonmano' => ['balonmano', 'bm'],
            'running' => ['runners', 'running', 'atletismo'],
        ];

        $choca = static function (string $nombre) use ($marcas, $deporte): bool {
            $bajo = mb_strtolower($nombre, 'UTF-8');
            foreach ($marcas as $dep => $palabras) {
                if ($dep === $deporte) {
                    continue;
                }
                foreach ($palabras as $palabra) {
                    if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($palabra, '/').'(?![\p{L}\p{N}])/u', $bajo)) {
                        return true;
                    }
                }
            }

            return false;
        };

        $total = count($clubes);
        for ($k = 0; $k < $total; $k++) {
            $candidato = $clubes[($indice + $k) % $total];
            if (! $choca($candidato)) {
                return $candidato;
            }
        }

        // Todos los clubes de esa provincia llevan otro deporte en el nombre: extraemos el barrio o zona.
        $base = $clubes[$indice % $total];
        $limpio = trim((string) preg_replace('/\b(pádel|padel|vóley|voley|basket|runners|running|tenis|balonmano|atletismo|fc|fs|bc|cb|bm)\b/iu', '', $base));
        $limpio = trim((string) preg_replace('/\s+/u', ' ', $limpio));

        if ($limpio === '') {
            return 'Club '.$provincia;
        }

        $prefijos = ['Club ', 'Grupo ', 'Peña '];

        return $prefijos[$indice % count($prefijos)].$limpio;
    }
}
