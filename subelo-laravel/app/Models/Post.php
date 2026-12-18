<?php

namespace App\Models;

use App\Models\Concerns\HasViewerState;
use App\Support\Limpieza;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Post extends Model
{
    use HasFactory;
    use HasViewerState;

    // Días de votos que cuentan para el «MVP de la semana»
    public const MVP_DAYS = 7;

    // Confirmaciones de «Yo estuve allí» (de personas distintas) para el sello «Resultado verificado»
    public const CONFIRMATIONS_TO_VERIFY = 3;

    /**
     * Tipos de post («¿Qué quieres publicar?»). Única fuente de los valores válidos (PostForm),
     * sus nombres, sus iconos y su frase corta (desplegable del Inicio y formulario).
     */
    public const KINDS = [
        'cronica' => [
            'nombre' => 'Crónica',
            'plural' => 'Crónicas',
            'icono' => 'fa-newspaper',
            'descripcion' => 'Cuenta un partido, torneo o entreno',
        ],
        'debate' => [
            'nombre' => 'Debate',
            'plural' => 'Debates',
            'icono' => 'fa-comments',
            'descripcion' => 'Abre un tema o pide opiniones',
        ],
        'faltan-jugadores' => [
            'nombre' => 'Faltan jugadores',
            'plural' => 'Faltan jugadores',
            'icono' => 'fa-user-plus',
            'descripcion' => 'Convocatoria con plazas para apuntarse',
        ],
        'busco-rival' => [
            'nombre' => 'Busco rival',
            'plural' => 'Busco rival',
            'icono' => 'fa-people-arrows',
            'descripcion' => 'Reto abierto a otro equipo o pareja',
        ],
    ];

    public const DEFAULT_KIND = 'cronica';

    // «Faltan jugadores» y «Busco rival»: convocatorias y retos (exigen provincia)
    public const KIND_SIGNUPS = 'faltan-jugadores';

    public const KIND_RIVAL = 'busco-rival';

    public const KINDS_REQUIRING_PROVINCE = [self::KIND_SIGNUPS, self::KIND_RIVAL];

    public const MIN_SLOTS = 2;

    public const MAX_SLOTS = 22;

    // Convocatoria con calendario: lo que dura el partido en el .ics y con cuánta antelación
    // mínima se puede fijar la fecha al crearla o cambiarla
    public const MATCH_HOURS = 2;

    public const MIN_LEAD_MINUTES = 15;

    public const LOCATION_MAX = 120;

    // Días de la semana abreviados para la fecha corta («dom 24, 20:00»), sin el punto de Carbon
    private const DIAS_CORTOS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];

    protected $primaryKey = 'post_id';

    public $timestamps = false;

    protected $fillable = [
        'title',
        'content',
        'creation_date',
        'user_id',
        'category_id',
        'kind',
        'slots',
        'match_at',
        'location',
        'province_id',
    ];

    // Igual que el valor por defecto de la columna: un post recién creado ya lo trae en memoria
    protected $attributes = [
        'kind' => self::DEFAULT_KIND,
    ];

    protected $casts = [
        'creation_date' => 'datetime',
        'edited_at' => 'datetime',
        'verified_at' => 'datetime',
        'slots' => 'integer',
        'match_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::deleting(function (Post $post) {
            // Los comentarios se borran en cascada en la BD (sin eventos): sus votos,
            // reportes y avisos se limpian aquí junto a los del post
            Limpieza::contenido([$post->post_id]);
        });
    }

    /**
     * Todo lo que pinta una tarjeta de post, cargado de una vez: autor, categoría,
     * número de comentarios y de votos, y el estado de quien mira (si ha votado,
     * reportado o guardado). Lo usan la portada, el detalle, "Mis posts" y el perfil público.
     */
    public function scopeForCards($query, ?User $viewer = null)
    {
        return $query->with(['user', 'category'])
            ->withCount(['comments', 'votes'])
            ->withViewerState($viewer)
            // Confirmaciones de «Yo estuve allí» (el sello sale de aquí) y plazas ocupadas de «Faltan
            // jugadores»: subconsultas de la misma consulta, no consultas nuevas
            ->withCount(['confirmations', 'signups'])
            // ¿Lo tiene guardado o confirmado quien mira? (solo posts; sin sesión no se añade)
            ->when($viewer, fn ($posts) => $posts->withExists([
                'bookmarks as viewer_has_bookmarked' => fn ($bookmarks) => $bookmarks->where('user_id', $viewer->id),
                'confirmations as viewer_has_confirmed' => fn ($confirmaciones) => $confirmaciones->where('user_id', $viewer->id),
            ]));
    }

    /**
     * Nombre, icono y descripción de su tipo. Un valor desconocido cuenta como crónica.
     *
     * @return array{nombre: string, plural: string, icono: string, descripcion: string}
     */
    public function kindInfo(): array
    {
        return self::KINDS[$this->kind] ?? self::KINDS[self::DEFAULT_KIND];
    }

    // ¿Admite apuntarse? Solo un «Faltan jugadores» con plazas (que queden libres es otra cosa)
    public function acceptsSignups(): bool
    {
        return $this->kind === self::KIND_SIGNUPS && (int) $this->slots > 0;
    }

    /**
     * Plazas libres según `signups_count` (forCards). Null si el post no admite apuntarse.
     */
    public function slotsLeft(): ?int
    {
        return $this->acceptsSignups() ? max(0, $this->slots - (int) ($this->signups_count ?? 0)) : null;
    }

    // ¿Convocatoria con fecha? Solo «Faltan jugadores»; las anteriores al calendario no la tienen
    public function hasMatchDate(): bool
    {
        return $this->kind === self::KIND_SIGNUPS && $this->match_at !== null;
    }

    // «Ya jugado»: la hora del partido ha pasado. No cierra nada solo: deja de admitir apuntados
    public function isPlayed(): bool
    {
        return $this->hasMatchDate() && $this->match_at->isPast();
    }

    // Fecha corta para filas y fichas: «dom 24, 20:00» (columnas del propio post, sin consultas)
    public function matchShortLabel(): ?string
    {
        if (! $this->hasMatchDate()) {
            return null;
        }

        return self::DIAS_CORTOS[$this->match_at->dayOfWeek].' '.$this->match_at->format('j, H:i');
    }

    /**
     * «Resultado verificado»: solo crónicas, con las confirmaciones que tiene ahora (si alguien
     * la quita, el sello se va). Necesita `confirmations_count` (forCards); sin él, cuenta como sin verificar.
     */
    public function isVerified(): bool
    {
        return $this->kind === self::DEFAULT_KIND
            && (int) ($this->confirmations_count ?? 0) >= self::CONFIRMATIONS_TO_VERIFY;
    }

    /**
     * «MVP de la semana»: el post con más votos de otras personas en los últimos
     * MVP_DAYS días (cuenta la fecha del voto, no la del post; el autovoto no cuenta).
     * A igualdad, el del voto más reciente. Null si ningún post recibió votos ajenos
     * en ese tiempo.
     *
     * Es UNA consulta: lleva los contadores y el estado del lector de forCards(),
     * más `week_votes`. El autor y la categoría no se cargan aquí: quien lo llama
     * los trae junto a los de su lista (ver PostList::render).
     *
     * Parte de los votos de la semana (índice votes_type_date_object_index) y elige
     * el ganador dentro de la subconsulta: así no calcula nada para los posts sin
     * votos recientes. Contarlos post a post costaba ~300 ms con 20.000 posts.
     */
    public static function mvpOfWeek(?User $viewer = null): ?self
    {
        // Solo votos a posts (los de comentarios no entran) que sigan existiendo y de otras
        // personas: el autovoto sube el marcador, pero no hace MVP
        $ganador = DB::table('votes')
            ->join('posts', 'posts.post_id', '=', 'votes.object_id')
            ->where('votes.type', 'POST')
            ->whereColumn('votes.user_id', '!=', 'posts.user_id')
            ->where('votes.vote_date', '>=', now()->subDays(self::MVP_DAYS))
            ->groupBy('votes.object_id')
            ->select('votes.object_id')
            ->selectRaw('COUNT(*) as week_votes, MAX(votes.vote_date) as last_week_vote_at')
            ->orderByDesc('week_votes')
            ->orderByDesc('last_week_vote_at')
            ->orderByDesc('votes.object_id')
            ->limit(1);

        return static::query()
            ->forCards($viewer)
            ->withoutEagerLoads()
            ->joinSub($ganador, 'semana', 'semana.object_id', '=', 'posts.post_id')
            ->addSelect('semana.week_votes', 'semana.last_week_vote_at')
            ->first();
    }

    // Scope para ordenar por fecha (más reciente primero)
    public function scopeOrderByDate($query, $direction = 'desc')
    {
        return $query->orderBy('creation_date', $direction);
    }

    // Scope para ordenar por votos
    public function scopeOrderByVotes($query, $direction = 'desc')
    {
        return $query->withCount(['votes as total_votes' => function ($query) {
            $query->select(DB::raw('SUM(value)'));
        }])->orderBy('total_votes', $direction);
    }

    // Relaciones

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // Provincia del post (todos los tipos): dónde se juega o de dónde habla. Al crearlo, la del autor
    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    // La provincia sin consultar la BD (la lista de provincias va en caché)
    public function provincia(): ?Province
    {
        return Province::deId($this->province_id);
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'post_id', 'post_id')
            ->withCount(['votes as total_votes' => function ($query) {
                $query->select(DB::raw('SUM(value)'));
            }])
            // El destacado por el autor, primero (los NULL quedan detrás en MySQL/MariaDB y SQLite)
            ->orderByDesc('pinned_at')
            ->orderByDesc('total_votes')
            ->orderByDesc('creation_date');
    }

    public function votes()
    {
        return $this->morphMany(Vote::class, 'votable', 'type', 'object_id', 'post_id');
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    // «Yo estuve allí»: quienes confirman que vieron el partido
    public function confirmations()
    {
        return $this->hasMany(PostConfirmation::class, 'post_id', 'post_id');
    }

    // Quienes se han apuntado a un «Faltan jugadores» (el orden de llegada es el id)
    public function signups()
    {
        return $this->hasMany(PostSignup::class, 'post_id', 'post_id');
    }

    // Encuesta del post (como mucho una, en cualquier tipo)
    public function poll()
    {
        return $this->hasOne(Poll::class, 'post_id', 'post_id');
    }

    // Usuarios que lo han guardado
    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class, 'post_id', 'post_id');
    }

    // Chat de grupo de una convocatoria «Faltan jugadores» (como mucho uno por post)
    public function signupConversation()
    {
        return $this->hasOne(Conversation::class, 'post_id', 'post_id')
            ->where('kind', Conversation::KIND_SIGNUP);
    }
}
