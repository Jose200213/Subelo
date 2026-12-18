<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBlock extends Model
{
    protected $fillable = [
        'blocker_id',
        'blocked_id',
    ];

    /**
     * Cierto si existe un bloqueo en cualquiera de los dos sentidos entre dos cuentas.
     */
    public static function existsBetween(int $userA, int $userB): bool
    {
        return static::query()
            ->where(function ($q) use ($userA, $userB) {
                $q->where('blocker_id', $userA)->where('blocked_id', $userB);
            })
            ->orWhere(function ($q) use ($userA, $userB) {
                $q->where('blocker_id', $userB)->where('blocked_id', $userA);
            })
            ->exists();
    }

    /**
     * Cierto si $blockerId ha bloqueado a $blockedId (sentido concreto).
     */
    public static function hasBlocked(int $blockerId, int $blockedId): bool
    {
        return static::query()
            ->where('blocker_id', $blockerId)
            ->where('blocked_id', $blockedId)
            ->exists();
    }

    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id');
    }

    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id');
    }
}
