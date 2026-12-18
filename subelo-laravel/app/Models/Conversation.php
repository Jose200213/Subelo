<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Conversation extends Model
{
    public const KIND_DIRECT = 'direct';

    public const KIND_SIGNUP = 'signup';

    /** @var list<string> */
    public const KINDS = [
        self::KIND_DIRECT,
        self::KIND_SIGNUP,
    ];

    protected $fillable = [
        'kind',
        'post_id',
        'pair_key',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * Clave única y simétrica para conversaciones 1 a 1: «menorId-mayorId».
     */
    public static function pairKey(int $userA, int $userB): string
    {
        return $userA < $userB ? "{$userA}-{$userB}" : "{$userB}-{$userA}";
    }

    public function isDirect(): bool
    {
        return $this->kind === self::KIND_DIRECT;
    }

    public function isSignup(): bool
    {
        return $this->kind === self::KIND_SIGNUP;
    }

    /**
     * Comprueba si el usuario participa actualmente en la conversación.
     * En 'direct' se mira `conversation_user`; en 'signup' se comprueba EN VIVO
     * contra el autor del post y `post_signups` (si alguien se baja, pierde el acceso al instante).
     */
    public function hasParticipant(User $user): bool
    {
        if ($this->isDirect()) {
            if ($this->relationLoaded('participants')) {
                return $this->participants->contains('id', $user->id);
            }

            return DB::table('conversation_user')
                ->where('conversation_id', $this->id)
                ->where('user_id', $user->id)
                ->exists();
        }

        if ($this->isSignup() && $this->post_id !== null) {
            $post = $this->relationLoaded('post') ? $this->post : $this->post()->first(['post_id', 'user_id', 'kind', 'slots']);

            if ($post === null || ! $post->acceptsSignups()) {
                return false;
            }

            if ((int) $post->user_id === (int) $user->id) {
                return true;
            }

            return DB::table('post_signups')
                ->where('post_id', $this->post_id)
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }

    /**
     * En una conversación 1 a 1, devuelve la otra persona (o null si es de grupo).
     */
    public function otherParticipant(User $viewer): ?User
    {
        if (! $this->isDirect()) {
            return null;
        }

        if ($this->relationLoaded('participants')) {
            return $this->participants->first(fn (User $u) => (int) $u->id !== (int) $viewer->id);
        }

        return $this->participants()
            ->where('users.id', '!=', $viewer->id)
            ->first();
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'conversation_user')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'conversation_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'conversation_id')->latestOfMany('id');
    }
}
