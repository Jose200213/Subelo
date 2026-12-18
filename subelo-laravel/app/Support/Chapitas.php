<?php

namespace App\Support;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Chapitas del perfil: hasta tres distintivos calculados con datos que ya existen, sin tablas.
 *
 * - «Racha de N semanas»: sale del mapa de actividad (Actividad::racha), sin consultas.
 * - «Cronista de [deporte]»: el deporte con más posts del usuario, si tiene al menos
 *   CRONISTA_MINIMO. Una consulta agregada.
 * - «Recién llegado»: se registró hace menos de RECIEN_LLEGADO_DIAS días. Sin consultas.
 *
 * Neutras (no son medallas ni dan puntos) y con un `title` que explica de dónde salen.
 */
final class Chapitas
{
    public const RACHA_MINIMA = 2;

    public const CRONISTA_MINIMO = 3;

    public const RECIEN_LLEGADO_DIAS = 30;

    /**
     * @return list<array{slug: string, nombre: string, icono: string, titulo: string}>
     */
    public static function de(User $user, Actividad $actividad): array
    {
        $chapitas = [];

        $racha = $actividad->racha();
        if ($racha >= self::RACHA_MINIMA) {
            $chapitas[] = [
                'slug' => 'racha',
                'nombre' => "Racha de {$racha} semanas",
                'icono' => 'fa-fire',
                'titulo' => "Ha publicado o comentado {$racha} semanas seguidas, hasta esta semana o la anterior.",
            ];
        }

        if ($cronista = self::deporteFavorito($user)) {
            $deporte = $cronista['nombre'];
            $chapitas[] = [
                'slug' => 'cronista',
                'nombre' => 'Cronista de '.$deporte,
                'icono' => Category::iconoDe($cronista['nombre']),
                'titulo' => "Su deporte con más crónicas: {$cronista['total']} de {$deporte}.",
            ];
        }

        $alta = $user->registration_date;
        if ($alta && $alta->greaterThan(now()->subDays(self::RECIEN_LLEGADO_DIAS))) {
            $chapitas[] = [
                'slug' => 'recien-llegado',
                'nombre' => 'Recién llegado',
                'icono' => 'fa-seedling',
                'titulo' => 'Se unió a Súbelo hace menos de '.self::RECIEN_LLEGADO_DIAS.' días.',
            ];
        }

        return array_slice($chapitas, 0, 3);
    }

    /**
     * Subconsultas para añadir a la consulta que carga al usuario (addSelect): nombre del deporte
     * con más posts y cuántos. Así el perfil no lanza una consulta más. A igualdad, el de la
     * crónica más reciente.
     *
     * @return array<string, Builder>
     */
    public static function columnas(): array
    {
        $favorito = fn (string $columna) => DB::table('posts')
            ->join('categories', 'categories.category_id', '=', 'posts.category_id')
            ->whereColumn('posts.user_id', 'users.id')
            ->groupBy('categories.category_id', 'categories.name')
            ->orderByRaw('COUNT(*) desc')
            ->orderByRaw('MAX(posts.creation_date) desc')
            ->limit(1)
            ->selectRaw($columna);

        return [
            'cronista_nombre' => $favorito('categories.name'),
            'cronista_total' => $favorito('COUNT(*)'),
        ];
    }

    /**
     * El deporte con más posts. Usa las columnas de columnas() si el usuario ya las trae; si no,
     * las pide (una consulta). Null por debajo de CRONISTA_MINIMO.
     *
     * @return array{nombre: string, total: int}|null
     */
    private static function deporteFavorito(User $user): ?array
    {
        if (! array_key_exists('cronista_total', $user->getAttributes())) {
            $fila = User::query()->whereKey($user->id)->select('users.id')->addSelect(self::columnas())->first();
            $user->forceFill(['cronista_nombre' => $fila?->cronista_nombre, 'cronista_total' => $fila?->cronista_total]);
        }

        $total = (int) $user->getAttribute('cronista_total');

        if ($user->getAttribute('cronista_nombre') === null || $total < self::CRONISTA_MINIMO) {
            return null;
        }

        return ['nombre' => $user->getAttribute('cronista_nombre'), 'total' => $total];
    }
}
