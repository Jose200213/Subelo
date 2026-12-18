<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Message extends Model
{
    // Longitud máxima de un mensaje (texto plano, sin Markdown)
    public const MAX_LENGTH = 1000;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'body',
        'post_id',
    ];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    public function isDeleted(): bool
    {
        return $this->deleted_at !== null;
    }

    /**
     * Retirado por moderación cuando lo borró alguien distinto de su autor
     * (o si la cuenta del moderador se eliminó después y deleted_by quedó a null).
     */
    public function isRemovedByModeration(): bool
    {
        return $this->deleted_at !== null
            && ($this->deleted_by === null || (int) $this->deleted_by !== (int) $this->user_id);
    }

    public function textoVisible(): string
    {
        if ($this->isRemovedByModeration()) {
            return 'Mensaje retirado por moderación';
        }

        if ($this->isDeleted()) {
            return 'Mensaje eliminado';
        }

        return $this->body;
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class, 'conversation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Post opcional al que hace referencia este mensaje («Sobre: título»)
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /**
     * ¿Tiene ya un reporte pendiente de este usuario?
     * Aprovecha `viewer_has_reported` precargado en ConversationView para evitar consultas extra.
     */
    public function hasPendingReportFrom(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if (array_key_exists('viewer_has_reported', $this->attributes)) {
            return (bool) $this->attributes['viewer_has_reported'];
        }

        return $this->reports()->pending()->where('reporter_id', $user->id)->exists();
    }
}
