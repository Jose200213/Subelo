<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Sanction extends Model
{
    // Tipos y su nombre en la interfaz
    public const TYPES = [
        'WARNING' => 'Aviso',
        'SUSPENSION' => 'Suspensión',
        'BAN' => 'Baneo',
    ];

    // Duraciones permitidas para una suspensión (días)
    public const SUSPENSION_DAYS = [1, 3, 7, 30];

    protected $fillable = [
        'user_id',
        'moderator_id',
        'sanction_type',
        'reason',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function moderator()
    {
        return $this->belongsTo(User::class, 'moderator_id');
    }

    public function revoker()
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    // Apelación del usuario sancionado (una como mucho por sanción)
    public function appeal()
    {
        return $this->hasOne(Appeal::class);
    }

    // En vigor: no levantada y sin caducar (un baneo no caduca)
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')
            ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function label(): string
    {
        return self::TYPES[$this->sanction_type] ?? $this->sanction_type;
    }

    // Estado para el historial: "En vigor", "Levantada" o "Terminada"
    public function statusLabel(): string
    {
        return match (true) {
            $this->revoked_at !== null => 'Levantada',
            $this->sanction_type === 'WARNING' => 'Aviso',
            $this->isActive() => 'En vigor',
            default => 'Terminada',
        };
    }
}
