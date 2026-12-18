<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use App\Models\Province;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Datos de la página «Mapa»: solo cifras agregadas por provincia (nunca posts sueltos, pueblos,
 * direcciones ni coordenadas de nadie). La provincia de un post es la que guarda el post (todos los
 * tipos; por defecto, la de su autor al publicarlo): si su autor se muda, el post no se mueve.
 * Qué cuenta:
 *  - «Faltan jugadores» con plazas libres y sin jugar (con fecha futura, o sin fecha y publicada hace
 *    menos de DIAS_ABIERTO días). Las plazas libres se suman.
 *  - «Busco rival» de los últimos DIAS_ABIERTO días.
 *  - Crónicas y debates de los últimos DIAS_LEER días («Para leer»).
 */
class Mapa
{
    public const DIAS_ABIERTO = 30;

    public const DIAS_LEER = 90;

    // Filas por pestaña en la hoja de una provincia
    public const FILAS = 30;

    public const CACHE_PROVINCIAS = 'provincias.mapa';

    // Tipo de cada fila de cifras: convocatoria, rival o para leer
    public const TIPO_CONVOCATORIA = 'c';

    public const TIPO_RIVAL = 'r';

    public const TIPO_LEER = 'l';

    public const PESTANAS = ['jugar', 'leer'];

    /**
     * Todo lo que el mapa necesita, en un array pequeño que va en la página como JSON: provincias (en
     * caché), deportes y cifras (una consulta agrupada, crezca lo que crezca el foro).
     *
     * @return array<string, mixed>
     */
    public static function datos(?Province $miProvincia = null): array
    {
        return [
            'provincias' => self::provincias(),
            'deportes' => Category::ordenadas()->get()->map(fn (Category $c) => [
                $c->category_id, $c->slug(), Str::ucfirst($c->name === Category::OTROS ? 'otros' : $c->name), $c->icono(),
            ])->all(),
            'cifras' => self::cifras(),
            'miProvincia' => $miProvincia?->slug,
            'dias' => ['abierto' => self::DIAS_ABIERTO, 'leer' => self::DIAS_LEER],
        ];
    }

    /**
     * [id, código del INE, nombre, slug, otros nombres] de las 52 provincias. El código une cada una
     * con sus límites y su comunidad en resources/js/mapa/espana.js.
     *
     * @return list<array{0: int, 1: string, 2: string, 3: string, 4: string}>
     */
    public static function provincias(): array
    {
        return Cache::rememberForever(self::CACHE_PROVINCIAS, fn () => Province::todas()
            ->sortBy('name')
            ->map(fn (Province $p) => [$p->id, $p->code, $p->name, $p->slug, (string) $p->aliases])
            ->values()
            ->all());
    }

    /**
     * Cifras por provincia, deporte y tipo: [id de provincia, id de deporte (0 = sin deporte), tipo,
     * posts, plazas libres]. Una sola consulta agrupada (por el índice de posts.province_id).
     *
     * @return list<array{0: int, 1: int, 2: string, 3: int, 4: int}>
     */
    public static function cifras(): array
    {
        $apuntados = 'coalesce(apuntados.n, 0)';
        $tipo = "case when posts.kind = '".Post::KIND_SIGNUPS."' then '".self::TIPO_CONVOCATORIA."'"
            ." when posts.kind = 'busco-rival' then '".self::TIPO_RIVAL."' else '".self::TIPO_LEER."' end";

        $consulta = Post::query()
            ->leftJoinSub(
                DB::table('post_signups')->select('post_id', DB::raw('count(*) as n'))->groupBy('post_id'),
                'apuntados', 'apuntados.post_id', '=', 'posts.post_id',
            )
            ->whereNotNull('posts.province_id')
            ->selectRaw("posts.province_id as provincia, coalesce(posts.category_id, 0) as deporte, {$tipo} as tipo, count(*) as n")
            ->selectRaw("sum(case when posts.kind = ? then posts.slots - {$apuntados} else 0 end) as libres", [Post::KIND_SIGNUPS])
            ->groupByRaw("posts.province_id, coalesce(posts.category_id, 0), {$tipo}");

        return self::abiertos($consulta, $apuntados)
            ->toBase()
            ->get()
            ->map(fn ($f) => [(int) $f->provincia, (int) $f->deporte, $f->tipo, (int) $f->n, (int) $f->libres])
            ->all();
    }

    /**
     * Posts de una provincia para su hoja: «jugar» (convocatorias con sitio y retos) o «leer» (crónicas
     * y debates), con el deporte opcional. Post::forCards y FILAS como mucho: consultas constantes.
     *
     * @return Collection<int, Post>
     */
    public static function postsDe(Province $provincia, string $pestana, ?int $deporte = null)
    {
        $consulta = Post::forCards()
            ->when($deporte, fn ($q) => $q->where('posts.category_id', $deporte));
        Cercania::filtrar($consulta, $provincia->id);

        if ($pestana === 'leer') {
            $consulta->whereIn('posts.kind', ['cronica', 'debate'])
                ->where('posts.creation_date', '>=', now()->subDays(self::DIAS_LEER))
                ->latest('posts.creation_date');
        } else {
            $consulta->whereIn('posts.kind', [Post::KIND_SIGNUPS, 'busco-rival'])
                ->leftJoinSub(
                    DB::table('post_signups')->select('post_id', DB::raw('count(*) as n'))->groupBy('post_id'),
                    'apuntados', 'apuntados.post_id', '=', 'posts.post_id',
                );
            self::abiertos($consulta, 'coalesce(apuntados.n, 0)');
            // Primero lo que tiene fecha (lo más cercano antes); después, lo más reciente
            $consulta->orderByRaw('case when posts.match_at is null then 1 else 0 end')
                ->orderBy('posts.match_at')
                ->latest('posts.creation_date');
        }

        return $consulta->limit(self::FILAS)->get();
    }

    /**
     * Solo lo que cuenta en el mapa (ver la cabecera de la clase).
     *
     * @param  Builder<Post>  $consulta
     * @return Builder<Post>
     */
    private static function abiertos(Builder $consulta, string $apuntados): Builder
    {
        $ahora = now();
        $abierto = $ahora->copy()->subDays(self::DIAS_ABIERTO);

        return $consulta->where(fn ($q) => $q
            ->where(fn ($c) => $c
                ->where('posts.kind', Post::KIND_SIGNUPS)
                ->whereRaw("posts.slots > {$apuntados}")
                ->where(fn ($f) => $f
                    ->where('posts.match_at', '>', $ahora)
                    ->orWhere(fn ($sinFecha) => $sinFecha->whereNull('posts.match_at')->where('posts.creation_date', '>=', $abierto))))
            ->orWhere(fn ($r) => $r->where('posts.kind', 'busco-rival')->where('posts.creation_date', '>=', $abierto))
            ->orWhere(fn ($l) => $l->whereIn('posts.kind', ['cronica', 'debate'])->where('posts.creation_date', '>=', $ahora->copy()->subDays(self::DIAS_LEER))));
    }
}
