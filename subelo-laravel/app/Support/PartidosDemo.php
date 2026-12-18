<?php

namespace App\Support;

use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Las convocatorias de la demo se siembran con fecha futura, pero el tiempo pasa y acabarían todas
 * jugadas: el mapa y «Cerca de ti» se quedarían vacíos. `renovar()` lleva las ya pasadas a la misma
 * hora y día de la semana de la semana siguiente que quede por delante.
 *
 * Solo toca cuentas de demo: todas las convocatorias de @ciudades.test y las de @cantera.test que
 * la siembra pone en un día de la semana (`partido.dia`); la que se siembra jugada a propósito
 * (`hace_dias`) se queda jugada. Sin avisos. Lo lanza a diario `demo:partidos` y, al sembrar,
 * CiudadesDemoSeeder.
 */
class PartidosDemo
{
    public const DOMINIO_CIUDADES = 'ciudades.test';

    public const DOMINIO_CANTERA = 'cantera.test';

    public const DOMINIO_LIGA = 'liga.test';

    /** Margen: un partido que empieza en menos de esto ya no admite apuntados con calma */
    public const MARGEN_MINUTOS = 60;

    /** @return int convocatorias movidas */
    public static function renovar(?CarbonImmutable $ahora = null): int
    {
        $ahora ??= CarbonImmutable::now();
        $limite = $ahora->addMinutes(self::MARGEN_MINUTOS);

        $partidos = DB::table('posts')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('posts.kind', Post::KIND_SIGNUPS)
            ->whereNotNull('posts.match_at')
            ->where('posts.match_at', '<', $limite)
            ->where(function ($q) {
                $q->where('users.email', 'like', '%@'.self::DOMINIO_CIUDADES)
                    ->orWhere('users.email', 'like', '%@'.self::DOMINIO_LIGA)
                    ->orWhere(fn ($q) => $q->where('users.email', 'like', '%@'.self::DOMINIO_CANTERA)
                        ->whereIn('posts.title', self::titulosCantera() ?: ['']));
            })
            ->pluck('posts.match_at', 'posts.post_id');

        foreach ($partidos as $id => $fecha) {
            $fecha = CarbonImmutable::parse($fecha);
            // Semanas enteras hasta quedar por delante del límite (misma hora y día de la semana)
            $semanas = (int) floor(abs($fecha->diffInMinutes($limite)) / (7 * 24 * 60)) + 1;
            DB::table('posts')->where('post_id', $id)->update(['match_at' => $fecha->addWeeks($semanas)]);
        }

        return $partidos->count();
    }

    /**
     * Evita que los retos «busco rival» (> 30 días) y las crónicas/debates (> 90 días) de la demo
     * desaparezcan del mapa con el paso del tiempo. Solo toca cuentas de @liga.test y retos de
     *
     * @cantera.test, nunca cuentas reales ni fechas futuras.
     *
     * @return int publicaciones refrescadas
     */
    public static function renovarPublicaciones(?CarbonImmutable $ahora = null): int
    {
        $ahora ??= CarbonImmutable::now()->startOfMinute();
        $refrescadas = 0;

        // 1. Retos «busco-rival» a punto de salir de la ventana de 30 días del mapa
        $limiteReto = $ahora->subDays(max(1, Mapa::DIAS_ABIERTO - 5));
        $retos = DB::table('posts')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->where('posts.kind', 'busco-rival')
            ->where('posts.creation_date', '<', $limiteReto)
            ->where(fn ($q) => $q->where('users.email', 'like', '%@'.self::DOMINIO_LIGA)
                ->orWhere('users.email', 'like', '%@'.self::DOMINIO_CANTERA))
            ->pluck('posts.post_id');

        foreach ($retos as $i => $id) {
            DB::table('posts')->where('post_id', $id)->update([
                'creation_date' => $ahora->subDays(2 + ($i % 12))->subHours($i % 6),
            ]);
            $refrescadas++;
        }

        // 2. Crónicas y debates de @liga.test a punto de salir de la ventana de 90 días del mapa
        $limiteLeer = $ahora->subDays(max(1, Mapa::DIAS_LEER - 10));
        $lecturas = DB::table('posts')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->whereIn('posts.kind', ['cronica', 'debate'])
            ->where('posts.creation_date', '<', $limiteLeer)
            ->where('users.email', 'like', '%@'.self::DOMINIO_LIGA)
            ->pluck('posts.post_id');

        foreach ($lecturas as $i => $id) {
            DB::table('posts')->where('post_id', $id)->update([
                'creation_date' => $ahora->subDays(5 + ($i % 35))->subHours($i % 8),
            ]);
            $refrescadas++;
        }

        return $refrescadas;
    }

    /** @return array<int, string> títulos de las convocatorias de la cantera con día de la semana */
    private static function titulosCantera(): array
    {
        $archivo = database_path('seeders/data/cantera.php');
        if (! is_file($archivo)) {
            return [];
        }

        return collect((require $archivo)['posts'] ?? [])
            ->filter(fn ($post) => isset($post['partido']['dia']))
            ->pluck('titulo')
            ->values()
            ->all();
    }
}
