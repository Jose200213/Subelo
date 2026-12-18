<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

// Apelación de una suspensión: el usuario explica por qué cree que es injusta
// y un moderador o admin (distinto de quien la impuso) la acepta o la rechaza
class Appeal extends Model
{
    // Estados y su nombre en la interfaz
    public const STATUSES = [
        'PENDING' => 'Pendiente',
        'ACCEPTED' => 'Aceptada',
        'REJECTED' => 'Rechazada',
    ];

    // Longitud del mensaje de apelación y de la nota de quien resuelve
    public const MESSAGE_MIN = 20;

    public const MESSAGE_MAX = 1000;

    public const NOTE_MAX = 255;

    // Nota con la que se cierra una apelación pendiente si se levanta la sanción desde el historial
    public const NOTE_LIFTED = 'Un administrador levantó la suspensión desde el historial de sanciones.';

    protected $fillable = [
        'sanction_id',
        'user_id',
        'message',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    protected $attributes = [
        'status' => 'PENDING',
    ];

    protected static function booted()
    {
        // Avisos de "nueva apelación" que apuntan a esta apelación
        static::deleting(function (Appeal $appeal) {
            DB::table('notifications')->where('data->appeal_id', $appeal->id)->delete();
        });
    }

    public function sanction()
    {
        return $this->belongsTo(Sanction::class);
    }

    // Quien apela (el usuario sancionado)
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function resolver()
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'PENDING');
    }

    // Apelaciones que este usuario ve en su panel: el admin todas; el moderador
    // solo las de usuarios con rol USER (los mismos a los que puede sancionar)
    public function scopeVisibleFor(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        return $query->whereHas('user', fn (Builder $appellant) => $appellant->where('role', 'USER'));
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
