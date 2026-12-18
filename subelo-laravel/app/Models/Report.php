<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Report extends Model
{
    protected $fillable = [
        'reporter_id',
        'reportable_id',
        'reportable_type',
        'reason',
        'status',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'PENDING',
    ];

    protected static function booted()
    {
        // Avisos de "nuevo reporte" que apuntan a este reporte
        static::deleting(function (Report $report) {
            DB::table('notifications')->where('data->report_id', $report->id)->delete();
        });
    }

    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    // Post, comentario o mensaje reportado (morphMap POST/COMMENT/MESSAGE en AppServiceProvider)
    public function reportable()
    {
        return $this->morphTo();
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'PENDING');
    }

    // Reportes que este usuario puede gestionar: el admin todos; el moderador
    // solo los de contenido cuyo autor tiene rol USER
    public function scopeVisibleFor(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHasMorph('reportable', [Post::class, Comment::class, Message::class], function (Builder $content) {
            $content->whereHas('user', fn (Builder $author) => $author->where('role', 'USER'));
        });
    }

    // Autor del contenido reportado (null si ya no existe)
    public function contentAuthor(): ?User
    {
        return $this->reportable?->user;
    }

    // Texto corto para avisos y la cola: "post", "comentario" o "mensaje"
    public function contentLabel(): string
    {
        return match ($this->reportable_type) {
            'COMMENT' => 'comentario',
            'MESSAGE' => 'mensaje',
            default => 'post',
        };
    }

    // Enlace al contenido reportado (los mensajes privados nunca tienen URL pública)
    public function contentUrl(): ?string
    {
        $content = $this->reportable;

        return match (true) {
            $content instanceof Post => route('post.show', $content->post_id),
            $content instanceof Comment => route('post.show', $content->post_id).'#comentario-'.$content->comment_id,
            default => null,
        };
    }

    /**
     * Contexto acotado para reportes de mensajes: únicamente el mensaje reportado
     * y los 2 mensajes inmediatamente anteriores de esa misma conversación (máx. 3 en 1 consulta).
     *
     * @return Collection<int, Message>
     */
    public function contextoMensaje(): Collection
    {
        $content = $this->reportable;

        if (! $content instanceof Message) {
            return collect();
        }

        return Message::query()
            ->where('conversation_id', $content->conversation_id)
            ->where('id', '<=', $content->id)
            ->with('user:id,username,profile_photo_path')
            ->orderByDesc('id')
            ->limit(3)
            ->get()
            ->reverse()
            ->values();
    }
}
