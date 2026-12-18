<?php

namespace App\Models;

use App\Models\Concerns\HasViewerState;
use App\Support\Limpieza;
use App\Support\OrdenComentarios;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory; // Esto permite usar los factories de Laravel que son útiles para pruebas y generación de datos ficticios
    use HasViewerState;

    /**
     * Niveles de un hilo: 1 = comentario al post, 2 = respuesta, 3 = respuesta a una respuesta.
     * Quien responde a un comentario del último nivel queda en ese mismo nivel (al lado, con una
     * mención a su autor): así el hilo no se estrecha sin fin en el móvil.
     */
    public const MAX_DEPTH = 3;

    // Caracteres como mucho, contando la mención que se antepone en el último nivel
    public const MAX_LENGTH = 2000;

    protected $primaryKey = 'comment_id';

    public $timestamps = false;

    protected $fillable = [
        'content',
        'creation_date',
        'post_id',
        'parent_id',
        'user_id',
    ];

    protected $casts = [
        'creation_date' => 'datetime',
        'edited_at' => 'datetime',
        'pinned_at' => 'datetime',
    ];

    protected static function booted()
    {
        // Sus votos, sus reportes y los avisos de todo ello (comentado, votado y reportado)
        static::deleting(fn (Comment $comment) => Limpieza::contenido([], [$comment->comment_id]));
    }

    // Destacado por el autor del post (sale el primero, con su etiqueta)
    public function isPinned(): bool
    {
        return $this->pinned_at !== null;
    }

    /**
     * Monta los hilos de un post en memoria a partir de sus comentarios ya cargados (una sola
     * consulta, sin N+1): deja en cada uno su relación `replies` y devuelve los de primer nivel.
     * Con «mejores» (por omisión) los de primer nivel conservan exactamente el orden recibido
     * desde Post::comments (destacado, votos, fecha); con «recientes» o «antiguos» se reordena
     * solo el primer nivel manteniendo siempre primero el destacado por el autor. Las respuestas
     * van siempre por orden de llegada, como una conversación (en el último nivel quedan una al
     * lado de otra y, si no, una respuesta podría salir antes que aquello a lo que contesta).
     *
     * @param  Collection<int, Comment>  $comments
     * @return Collection<int, Comment>
     */
    public static function hilos(Collection $comments, string $orden = OrdenComentarios::POR_DEFECTO): Collection
    {
        $orden = OrdenComentarios::normalizar($orden);
        $porPadre = $comments->groupBy('parent_id');

        foreach ($comments as $comment) {
            $respuestas = $porPadre->get($comment->comment_id, new Collection)
                ->sortBy([['creation_date', 'asc'], ['comment_id', 'asc']])
                ->values();

            $comment->setRelation('replies', $respuestas);
        }

        $raiz = $comments->whereNull('parent_id')->values();

        // Con «mejores» no se toca el orden que llega de SQL (trata los comentarios sin votos de una forma concreta)
        if ($orden === OrdenComentarios::MEJORES) {
            return $raiz;
        }

        $descendente = $orden === OrdenComentarios::RECIENTES;

        return $raiz->sort(function (Comment $a, Comment $b) use ($descendente): int {
            // El comentario destacado por el autor va siempre el primero en cualquier orden
            if ($a->isPinned() !== $b->isPinned()) {
                return $a->isPinned() ? -1 : 1;
            }

            $comparacionFecha = $descendente
                ? ($b->creation_date <=> $a->creation_date)
                : ($a->creation_date <=> $b->creation_date);

            if ($comparacionFecha !== 0) {
                return $comparacionFecha;
            }

            return $descendente
                ? ($b->comment_id <=> $a->comment_id)
                : ($a->comment_id <=> $b->comment_id);
        })->values();
    }

    // Nivel en el hilo (1 = comentario al post). Sube por los padres: MAX_DEPTH - 1 consultas como mucho.
    public function depth(): int
    {
        $nivel = 1;

        for ($actual = $this; $actual->parent_id !== null && $actual->parent !== null; $actual = $actual->parent) {
            $nivel++;
        }

        return $nivel;
    }

    // Respuestas que cuelgan de él a cualquier nivel. Usa `replies` ya montado (hilos()): no consulta.
    public function descendantsCount(): int
    {
        return $this->replies->sum(fn (Comment $reply) => 1 + $reply->descendantsCount());
    }

    // ——— Relaciones ——

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    // Comentario al que responde (null si es de primer nivel)
    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id', 'comment_id');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id', 'comment_id');
    }

    public function votes()
    {
        return $this->morphMany(Vote::class, 'votable', 'type', 'object_id', 'comment_id');
    }

    public function reports()
    {
        return $this->morphMany(Report::class, 'reportable');
    }
}
