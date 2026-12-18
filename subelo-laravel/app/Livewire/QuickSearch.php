<?php

namespace App\Livewire;

use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Component;

// Búsqueda rápida (Ctrl K): órdenes de navegación y, al escribir, crónicas por título y
// usuarios por nombre. Es pública, como la portada y los perfiles: solo enseña lo que ya
// puede ver cualquiera. Mientras no se escribe no consulta nada.
class QuickSearch extends Component
{
    // Letras mínimas para buscar y máximas que se aceptan
    public const MIN = 2;

    public const MAX = 60;

    // Resultados de cada tipo, como mucho
    public const POSTS = 6;

    public const USERS = 4;

    public const PROVINCES = 4;

    public string $q = '';

    // Lo escrito, recortado (la propiedad llega del navegador)
    public function term(): string
    {
        return mb_substr(trim($this->q), 0, self::MAX);
    }

    public function searching(): bool
    {
        return mb_strlen($this->term()) >= self::MIN;
    }

    /**
     * Crónicas cuyo título contiene el término, de la más nueva a la más antigua.
     * Tres consultas en total (posts, autores y categorías), haya los resultados que haya.
     */
    private function posts(string $like): Collection
    {
        return Post::query()
            ->select(['post_id', 'title', 'user_id', 'category_id', 'creation_date'])
            ->whereRaw("title like ? escape '!'", [$like])
            ->with(['user:id,username', 'category:category_id,name'])
            ->orderByDesc('creation_date')
            ->orderByDesc('post_id')
            ->limit(self::POSTS)
            ->get();
    }

    /**
     * Usuarios cuyo nombre de usuario contiene el término. Como en el ranking, sin baneados.
     */
    private function users(string $like): Collection
    {
        // Solo lo que pinta la fila: nombre y avatar (la foto o, sin ella, el identicon del nombre)
        return User::query()
            ->select(['id', 'username', 'profile_photo_path'])
            ->whereRaw("username like ? escape '!'", [$like])
            ->whereDoesntHave('sanctions', fn ($sanciones) => $sanciones->active()->where('sanction_type', 'BAN'))
            ->orderBy('username')
            ->limit(self::USERS)
            ->get();
    }

    /**
     * Provincias que encajan por nombre, alias (ciudades/islas como «Vigo» o «Mallorca») o comunidad.
     * Se filtra en memoria sobre Province::todas() (en caché): 0 consultas a la BD.
     *
     * @return Collection<int, array{provincia: Province, pista: string}>
     */
    private function provinces(string $term): Collection
    {
        $q = Str::ascii(mb_strtolower($term, 'UTF-8'));
        if ($q === '') {
            return collect();
        }

        return Province::todas()
            ->map(function (Province $provincia) use ($q): ?array {
                $nombre = Str::ascii(mb_strtolower($provincia->name, 'UTF-8'));
                $comunidad = Str::ascii(mb_strtolower((string) $provincia->community, 'UTF-8'));
                $aliases = array_values(array_filter(array_map('trim', explode(',', (string) $provincia->aliases))));

                $aliasEmpieza = null;
                $aliasContiene = null;
                foreach ($aliases as $alias) {
                    $norm = Str::ascii(mb_strtolower($alias, 'UTF-8'));
                    if ($aliasEmpieza === null && str_starts_with($norm, $q)) {
                        $aliasEmpieza = $alias;
                    } elseif ($aliasContiene === null && str_contains($norm, $q)) {
                        $aliasContiene = $alias;
                    }
                }

                $orden = match (true) {
                    str_starts_with($nombre, $q) => 0,
                    $aliasEmpieza !== null => 1,
                    str_contains($nombre, $q) => 2,
                    $aliasContiene !== null => 3,
                    str_contains($comunidad, $q) => 4,
                    default => 9,
                };

                if ($orden === 9) {
                    return null;
                }

                $pista = $orden === 1 ? $aliasEmpieza : ($orden === 3 ? $aliasContiene : (string) $provincia->community);

                return [
                    'orden' => $orden,
                    'clave' => $nombre,
                    'provincia' => $provincia,
                    'pista' => $pista,
                ];
            })
            ->filter()
            ->sortBy([['orden', 'asc'], ['clave', 'asc']])
            ->take(self::PROVINCES)
            ->map(fn (array $item) => ['provincia' => $item['provincia'], 'pista' => $item['pista']])
            ->values();
    }

    public function render()
    {
        $term = $this->term();
        $posts = $users = $provinces = collect();

        if ($this->searching()) {
            // % y _ escritos por el usuario se buscan tal cual, no como comodines.
            // El carácter de escape es «!» porque vale igual en MariaDB y en SQLite (tests).
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
            $posts = $this->posts($like);
            $users = $this->users($like);
            $provinces = $this->provinces($term);
        }

        return view('livewire.quick-search', [
            'term' => $term,
            'searching' => $this->searching(),
            'posts' => $posts,
            'users' => $users,
            'provinces' => $provinces,
        ]);
    }
}
