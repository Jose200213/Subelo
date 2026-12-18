<?php

namespace App\Support;

use App\Models\Post;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

// Reputación de un usuario: puntos, nivel y medallas. No hay tablas propias:
// todo se calcula con datos que ya existen (votos, posts, comentarios y sanciones).
final class Reputacion
{
    // Niveles, de menor a mayor. `minimo` son los puntos con los que se entra en el nivel.
    // Único sitio donde viven los umbrales. Calibrados con la base sembrada (demo +
    // ComunidadSeeder): unas pocas Leyendas, algunos Cracks y la mayoría entre Debutante y Titular.
    public const NIVELES = [
        ['slug' => 'debutante', 'nombre' => 'Debutante', 'minimo' => 0, 'icono' => 'fa-shirt'],
        ['slug' => 'suplente', 'nombre' => 'Suplente', 'minimo' => 10, 'icono' => 'fa-chair'],
        ['slug' => 'titular', 'nombre' => 'Titular', 'minimo' => 25, 'icono' => 'fa-person-running'],
        ['slug' => 'crack', 'nombre' => 'Crack', 'minimo' => 50, 'icono' => 'fa-star'],
        ['slug' => 'leyenda', 'nombre' => 'Leyenda', 'minimo' => 90, 'icono' => 'fa-crown'],
    ];

    // Requisitos de las medallas que cuentan algo
    public const POSTS_MANITA = 5;

    public const COMENTARIOS_CONVERSADOR = 10;

    public function __construct(
        public readonly int $puntos,
        public readonly int $posts = 0,
        public readonly int $comentarios = 0,
        public readonly bool $sancionado = false,
        public readonly bool $convocante = false,
    ) {}

    /**
     * Reputación completa de un usuario (perfil público): dos consultas agregadas,
     * una para los puntos y otra para lo que piden las medallas. Con $recargar = false
     * aprovecha los contadores ya cargados en el modelo (p. ej. el withCount inicial
     * de PublicProfileController) sin lanzar un loadCount extra.
     */
    public static function de(User $user, bool $recargar = true): self
    {
        if ($recargar) {
            $user->loadCount([
                'posts',
                'posts as convocatorias_count' => fn ($posts) => $posts->where('kind', Post::KIND_SIGNUPS),
                'comments',
                // Una sanción levantada queda anulada y no quita la medalla
                'sanctions as sanciones_count' => fn ($sanciones) => $sanciones->whereNull('revoked_at'),
            ]);
        }

        return new self(
            puntos: self::puntosDe([$user->id])[$user->id],
            posts: (int) $user->posts_count,
            comentarios: (int) $user->comments_count,
            sancionado: ((int) $user->sanciones_count) > 0,
            convocante: ((int) $user->convocatorias_count) > 0,
        );
    }

    /**
     * Puntos de varios usuarios en UNA consulta: un punto por cada voto que otra persona
     * ha dado a sus posts o a sus comentarios. Devuelve [id de usuario => puntos].
     *
     * @param  iterable<int>  $userIds
     * @return array<int, int>
     */
    public static function puntosDe(iterable $userIds): array
    {
        $ids = collect($userIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $puntos = self::puntosPorUsuario($ids)->pluck('puntos', 'user_id');

        // Quien no ha recibido votos no sale en la consulta: tiene 0 puntos
        return $ids->mapWithKeys(fn ($id) => [$id => (int) ($puntos[$id] ?? 0)])->all();
    }

    /**
     * «Ranking»: los $limite usuarios con más puntos, de más a menos, con
     * `puntos` en cada uno. Es UNA consulta (la de puntos, unida a `users`).
     * No salen quienes no tienen puntos ni los baneados. A igualdad de puntos,
     * va antes la cuenta más antigua.
     *
     * @return Collection<int, User>
     */
    public static function ranking(int $limite = 10): Collection
    {
        return User::query()
            ->joinSub(self::puntosPorUsuario(), 'reputacion', 'reputacion.user_id', '=', 'users.id')
            ->whereDoesntHave('sanctions', fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'))
            ->orderByDesc('reputacion.puntos')
            ->orderBy('users.id')
            ->limit($limite)
            ->get(['users.*', 'reputacion.puntos'])
            ->each(fn (User $user) => $user->puntos = (int) $user->puntos);
    }

    /**
     * Consulta base de la reputación: una fila (user_id, puntos) por usuario con
     * algún voto recibido en sus posts o en sus comentarios. Con $ids, solo esos.
     * Solo cuentan los votos de otras personas: el autovoto (votar lo propio) se guarda y
     * sube el marcador, pero no da puntos (ni nivel, ranking o medallas).
     *
     * Con $desde / $hasta, solo los votos con `vote_date` en [desde, hasta): así la usan las
     * temporadas (App\Support\Temporadas) con el mismo filtro del autovoto. Sin ellos, la consulta
     * es exactamente la de siempre (lo vigila TemporadasTest).
     */
    public static function puntosPorUsuario(
        ?iterable $ids = null,
        ?CarbonInterface $desde = null,
        ?CarbonInterface $hasta = null,
    ): Builder {
        $ventana = fn ($query) => $query
            ->when($desde !== null, fn ($q) => $q->where('votes.vote_date', '>=', $desde))
            ->when($hasta !== null, fn ($q) => $q->where('votes.vote_date', '<', $hasta));

        $porPosts = DB::table('votes')
            ->join('posts', 'posts.post_id', '=', 'votes.object_id')
            ->where('votes.type', 'POST')
            ->whereColumn('votes.user_id', '!=', 'posts.user_id')
            ->when($ids !== null, fn ($query) => $query->whereIn('posts.user_id', $ids))
            ->tap($ventana)
            ->select('posts.user_id');

        $porComentarios = DB::table('votes')
            ->join('comments', 'comments.comment_id', '=', 'votes.object_id')
            ->where('votes.type', 'COMMENT')
            ->whereColumn('votes.user_id', '!=', 'comments.user_id')
            ->when($ids !== null, fn ($query) => $query->whereIn('comments.user_id', $ids))
            ->tap($ventana)
            ->select('comments.user_id');

        return DB::query()
            ->fromSub($porPosts->unionAll($porComentarios), 'votos_recibidos')
            ->selectRaw('user_id, COUNT(*) as puntos')
            ->groupBy('user_id');
    }

    /**
     * Nivel que corresponde a unos puntos.
     *
     * @return array{slug: string, nombre: string, minimo: int, icono: string}
     */
    public static function nivelPara(int $puntos): array
    {
        $nivel = self::NIVELES[0];

        foreach (self::NIVELES as $candidato) {
            if ($puntos >= $candidato['minimo']) {
                $nivel = $candidato;
            }
        }

        return $nivel;
    }

    public function nivel(): array
    {
        return self::nivelPara($this->puntos);
    }

    // El nivel que viene después, o null si ya está en el más alto
    public function siguienteNivel(): ?array
    {
        foreach (self::NIVELES as $candidato) {
            if ($candidato['minimo'] > $this->puntos) {
                return $candidato;
            }
        }

        return null;
    }

    public function puntosParaSiguiente(): ?int
    {
        $siguiente = $this->siguienteNivel();

        return $siguiente ? $siguiente['minimo'] - $this->puntos : null;
    }

    // Porcentaje (0-100) recorrido entre el nivel actual y el siguiente
    public function progreso(): int
    {
        $siguiente = $this->siguienteNivel();

        if ($siguiente === null) {
            return 100;
        }

        $desde = $this->nivel()['minimo'];

        return (int) floor(($this->puntos - $desde) * 100 / ($siguiente['minimo'] - $desde));
    }

    /**
     * Todas las medallas, con `obtenida` a true o false. La descripción dice
     * qué hay que hacer, así que sirve igual para las pendientes.
     *
     * @return list<array{slug: string, nombre: string, descripcion: string, icono: string, obtenida: bool}>
     */
    public function medallas(): array
    {
        return [
            [
                'slug' => 'primer-post',
                'nombre' => 'Primer post',
                'descripcion' => 'Publicar la primera crónica.',
                'icono' => 'fa-pen-nib',
                'obtenida' => $this->posts >= 1,
            ],
            [
                'slug' => 'primer-voto',
                'nombre' => 'Primer voto recibido',
                'descripcion' => 'Recibir un voto en un post o en un comentario.',
                'icono' => 'fa-thumbs-up',
                'obtenida' => $this->puntos >= 1,
            ],
            [
                'slug' => 'manita',
                'nombre' => 'Manita',
                'descripcion' => 'Publicar '.self::POSTS_MANITA.' crónicas.',
                'icono' => 'fa-futbol',
                'obtenida' => $this->posts >= self::POSTS_MANITA,
            ],
            [
                'slug' => 'conversador',
                'nombre' => 'Conversador',
                'descripcion' => 'Escribir '.self::COMENTARIOS_CONVERSADOR.' comentarios.',
                'icono' => 'fa-comments',
                'obtenida' => $this->comentarios >= self::COMENTARIOS_CONVERSADOR,
            ],
            [
                'slug' => 'juego-limpio',
                'nombre' => 'Juego limpio',
                'descripcion' => 'No tener ninguna sanción.',
                'icono' => 'fa-handshake',
                'obtenida' => ! $this->sancionado,
            ],
            [
                'slug' => 'convocante',
                'nombre' => 'Convocante',
                'descripcion' => 'Publicar una convocatoria «Faltan jugadores».',
                'icono' => 'fa-bullhorn',
                'obtenida' => $this->convocante,
            ],
        ];
    }

    public function medallasObtenidas(): int
    {
        return count(array_filter($this->medallas(), fn ($medalla) => $medalla['obtenida']));
    }
}
