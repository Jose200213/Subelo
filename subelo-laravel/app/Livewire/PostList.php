<?php

namespace App\Livewire;

use App\Models\Follow;
use App\Models\Post;
use App\Support\Cercania;
use App\Support\ParaTi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class PostList extends Component
{
    use WithPagination;

    // Posts por página en la portada
    public const PER_PAGE = 20;

    #[Url(except: '')]
    public $search = '';

    #[Url(except: '')]
    public $category = '';

    #[Url(except: '')]
    public $dateFrom = '';

    #[Url(except: '')]
    public $dateTo = '';

    // 'votes' (más votados) o 'recent' (más recientes)
    #[Url(except: 'votes')]
    public $sort = 'votes';

    // «Qué buscas»: solo un tipo de post (Post::KINDS)
    #[Url(except: '')]
    public $kind = '';

    // Pestaña activa: '' (todos), 'para-ti', 'cerca' o 'following' (solo con sesión)
    #[Url(except: '')]
    public $feed = '';

    // Solo en el primer render (carga de la página): las filas entran con un fundido.
    // No es pública, así que no viaja al navegador y en las actualizaciones vale false.
    private bool $entering = false;

    public function mount(): void
    {
        $this->entering = true;
        $this->feed = ParaTi::normalizarFeed($this->feed, Auth::check());
    }

    // La pestaña y el tipo viajan aparte del array de filtros (la pestaña no es un filtro:
    // «Limpiar filtros» la respeta; el tipo sí lo es)
    #[On('filter-changed')]
    public function syncFilters($filters, $feed = '', $kind = '')
    {
        $this->search = $filters['search'] ?? '';
        $this->category = $filters['category'] ?? '';
        $this->dateFrom = $filters['dateFrom'] ?? '';
        $this->dateTo = $filters['dateTo'] ?? '';
        $this->sort = $filters['sort'] ?? 'votes';
        $this->feed = ParaTi::normalizarFeed($feed, Auth::check());
        $this->kind = (string) $kind;

        $this->applyFilters();
    }

    // Al cambiar un filtro o el orden se vuelve a la primera página
    public function applyFilters()
    {
        $this->resetPage();
    }

    // ¿Hay algún filtro activo? (para el mensaje de "sin resultados")
    public function hasFilters(): bool
    {
        return trim((string) $this->search) !== ''
            || $this->validCategoryId() !== null
            || $this->validDate($this->dateFrom) !== null
            || $this->validDate($this->dateTo) !== null
            || $this->validKind() !== null;
    }

    // El tipo pedido, si es uno de Post::KINDS (un valor inventado en la URL se ignora)
    private function validKind(): ?string
    {
        return array_key_exists((string) $this->kind, Post::KINDS) ? (string) $this->kind : null;
    }

    // Categoría válida (entero positivo; texto raro en la URL se ignora)
    private function validCategoryId(): ?int
    {
        $valor = trim((string) $this->category);

        return ctype_digit($valor) && (int) $valor > 0 ? (int) $valor : null;
    }

    // Fecha ISO válida YYYY-MM-DD (evita pasar basura a whereDate en MariaDB/SQLite)
    private function validDate(mixed $valor): ?string
    {
        $fecha = trim((string) $valor);
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $fecha : null;
    }

    // ¿Está en la pestaña «Siguiendo»? Solo con sesión: un visitante con ?feed=following ve todo
    public function onFollowing(): bool
    {
        return $this->feed === 'following' && Auth::check();
    }

    // ¿Está en la pestaña «Para ti»? Solo con sesión: un visitante con ?feed=para-ti ve todo
    public function onForYou(): bool
    {
        return $this->feed === ParaTi::FEED && Auth::check();
    }

    // ¿Está en la pestaña «Cerca de ti»? Solo con sesión
    public function onNearby(): bool
    {
        return $this->feed === Cercania::FEED && Auth::check();
    }

    /**
     * Provincia de quien mira (sin consultas: la lista de provincias va en caché).
     *
     * @return array{provincia: ?string, id: ?int}
     */
    private function cerca(): array
    {
        $provincia = Auth::user()->provincia();

        return ['provincia' => $provincia?->name, 'id' => $provincia?->id];
    }

    /**
     * @param  ?array{deportes: list<array{category_id: int, nombre: string, puntos: int}>, total_puntos: int, sigue_a_alguien: bool, arranque_en_frio: bool}  $paraTi
     */
    private function query(?array $paraTi = null, ?array $cerca = null)
    {
        // Una sola consulta trae todo lo que pinta cada tarjeta (sin N+1)
        $query = Post::query()->forCards(Auth::user());

        // Título, crónica o nombre de usuario del autor. Escapamos % y _ para que se busquen
        // tal cual (mismo escape «!» que QuickSearch, compatible con MariaDB y SQLite).
        $busqueda = mb_substr(trim((string) $this->search), 0, 100);
        if ($busqueda !== '') {
            $termino = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $busqueda).'%';
            $query->where(function ($q) use ($termino) {
                $q->whereRaw("title like ? escape '!'", [$termino])
                    ->orWhereRaw("content like ? escape '!'", [$termino])
                    ->orWhereHas('user', fn ($autor) => $autor->whereRaw("username like ? escape '!'", [$termino]));
            });
        }

        // Siguiendo: una subconsulta (IN) por el índice único de follows, dentro de la misma consulta
        if ($this->onFollowing()) {
            $query->whereIn('user_id', Follow::select('followed_id')->where('follower_id', Auth::id()));
        }

        // Para ti (fuera del arranque en frío): deportes afines o gente seguida, excluyendo posts propios
        if ($paraTi !== null && ! $paraTi['arranque_en_frio']) {
            $categoriaIds = array_column($paraTi['deportes'], 'category_id');
            $sigueAAlguien = $paraTi['sigue_a_alguien'];
            $lectorId = (int) Auth::id();

            $query->where('posts.user_id', '!=', $lectorId)
                ->where(function ($q) use ($categoriaIds, $sigueAAlguien, $lectorId) {
                    if ($categoriaIds !== []) {
                        $q->whereIn('posts.category_id', $categoriaIds);
                    }
                    if ($sigueAAlguien) {
                        $metodo = $categoriaIds !== [] ? 'orWhereIn' : 'whereIn';
                        $q->{$metodo}('posts.user_id', Follow::select('followed_id')->where('follower_id', $lectorId));
                    }
                });
        }

        // Cerca de ti: lo publicado en su provincia (sin provincia elegida, la vista invita a elegirla)
        if ($cerca !== null) {
            Cercania::filtrar($query, $cerca['id'] ?? 0);
        }

        if ($this->validCategoryId() !== null) {
            $query->where('category_id', $this->validCategoryId());
        }

        if ($kind = $this->validKind()) {
            $query->where('kind', $kind);
        }

        if ($desde = $this->validDate($this->dateFrom)) {
            $query->whereDate('creation_date', '>=', $desde);
        }

        if ($hasta = $this->validDate($this->dateTo)) {
            $query->whereDate('creation_date', '<=', $hasta);
        }

        // Más recientes: por fecha y post_id (usa el índice compuesto sin filesort de 100k filas).
        // Más votados: por votos totales y, a igualdad, el más reciente.
        if ($this->sort === 'recent') {
            $query->orderByDate('desc');
        } else {
            $query->orderByVotes('desc')->orderByDate('desc');
        }

        return $query->orderByDesc('post_id');
    }

    // El MVP de la semana solo acompaña a la clasificación sin tocar: primera
    // página, sin búsqueda ni filtros (el orden no es un filtro) y solo en «Todos»
    private function showsMvp(): bool
    {
        return ! $this->hasFilters() && ! $this->onFollowing() && ! $this->onForYou() && ! $this->onNearby() && $this->getPage() === 1;
    }

    public function render()
    {
        $paraTi = $this->onForYou() ? ParaTi::resumenDe(Auth::user()) : null;
        $cerca = $this->onNearby() ? $this->cerca() : null;

        // Sin provincia elegida, «Cerca de ti» no consulta: invita a elegirla
        $posts = $cerca !== null && $cerca['id'] === null
            ? new LengthAwarePaginator([], 0, self::PER_PAGE)
            // Sin autor ni categoría todavía: se cargan abajo, junto a los del MVP
            : $this->query($paraTi, $cerca)->withoutEagerLoads()->paginate(self::PER_PAGE);

        $mvp = $this->showsMvp() ? Post::mvpOfWeek(Auth::user()) : null;

        // Autor y categoría de la lista y del MVP en las mismas dos consultas:
        // así el MVP solo cuesta una consulta más
        Collection::make($posts->items())
            ->when($mvp, fn ($all) => $all->push($mvp))
            ->load(['user', 'category']);

        // Siguiendo y vacío: ¿no sigue a nadie o sus seguidos no tienen nada? Solo entonces se pregunta
        $followsAnyone = $this->onFollowing() && $posts->isEmpty()
            ? Follow::where('follower_id', Auth::id())->exists()
            : null;

        return view('livewire.post-list', compact('posts', 'mvp', 'followsAnyone', 'paraTi', 'cerca') + ['entering' => $this->entering]);
    }
}
