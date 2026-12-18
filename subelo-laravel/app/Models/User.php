<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Limpieza;
use App\Support\Reputacion;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Usarise\Identicon\Identicon;
use Usarise\Identicon\Image\Svg\Canvas as SvgCanvas;

class User extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'registration_date',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'registration_date' => 'datetime',
            'password' => 'hashed',
        ];
    }

    protected static function booted()
    {
        // La BD borra en cascada sus posts, comentarios, votos, reportes, sanciones y
        // apelaciones, pero sin eventos de Eloquent. Lo que cuelga de todo ello (votos y
        // reportes ajenos sobre su contenido, guardados y avisos) se limpia de una vez:
        // borrarlo post a post costaba varias consultas y una pasada por los avisos cada uno.
        static::deleting(function (User $user) {
            $postIds = $user->posts()->pluck('post_id');

            Limpieza::contenido(
                $postIds,
                // Sus comentarios en posts de otros (los de sus posts ya van con ellos)
                Comment::where('user_id', $user->id)->whereNotIn('post_id', $postIds)->pluck('comment_id'),
                votante: $user->id,
                reportIds: $user->reportsMade()->pluck('id'),
                appealIds: $user->appeals()->pluck('id'),
            );

            $user->bookmarks()->delete();
            // A quién sigue y quién le sigue (la cascada de la BD también lo hace; aquí, como los guardados)
            Follow::where('follower_id', $user->id)->orWhere('followed_id', $user->id)->delete();
            // Mensajes, participaciones, bloqueos y conversaciones 1 a 1 en bloque
            Limpieza::mensajesDeUsuario((int) $user->id);
            $user->notifications()->delete();
        });
    }

    public function profile()
    {
        return $this->hasOne(Profile::class, 'user_id', 'id');
    }

    // Su provincia (opcional; solo la provincia: nunca el pueblo, la dirección ni el GPS)
    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    // La provincia sin consultar la BD (la lista de provincias va en caché)
    public function provincia(): ?Province
    {
        return Province::deId($this->province_id);
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'user_id', 'id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_id', 'id');
    }

    public function votes()
    {
        return $this->hasMany(Vote::class, 'user_id', 'id');
    }

    public function reportsMade()
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    // Sanciones recibidas por este usuario.
    public function sanctions()
    {
        return $this->hasMany(Sanction::class, 'user_id');
    }

    // Trofeos de temporada: sus puestos en el podio de temporadas cerradas
    public function trophies()
    {
        return $this->hasMany(SeasonResult::class, 'user_id');
    }

    // Posts que ha guardado («Guardados»).
    public function bookmarks()
    {
        return $this->hasMany(Bookmark::class, 'user_id');
    }

    // Quienes le siguen (filas de `follows` en las que es el seguido)
    public function followers()
    {
        return $this->hasMany(Follow::class, 'followed_id');
    }

    // A quienes sigue (filas de `follows` en las que es el seguidor)
    public function following()
    {
        return $this->hasMany(Follow::class, 'follower_id');
    }

    // Apelaciones que ha presentado este usuario contra sus suspensiones.
    public function appeals()
    {
        return $this->hasMany(Appeal::class, 'user_id');
    }

    // Sanciones que ha puesto este usuario (si es moderador).
    public function sanctionsIssued()
    {
        return $this->hasMany(Sanction::class, 'moderator_id');
    }

    // Conversaciones en las que participa (con marca de última lectura)
    public function conversations()
    {
        return $this->belongsToMany(Conversation::class, 'conversation_user')
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function messages()
    {
        return $this->hasMany(Message::class, 'user_id');
    }

    public function blockedUsers()
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    public function blockedByUsers()
    {
        return $this->hasMany(UserBlock::class, 'blocked_id');
    }

    // Seccion provisional Helpers, igual los borro despues

    public function isAdmin()
    {
        return $this->role === 'ADMIN';
    }

    public function isModerator()
    {
        return $this->role === 'MODERATOR';
    }

    // Cierto si es el único ADMIN utilizable que queda (los admins baneados no cuentan)
    public function isLastAdmin(): bool
    {
        // Es el último si no queda OTRO admin utilizable (sin baneo en vigor).
        // Contando "admins sin baneo" incluyéndose, un admin baneado contaría
        // como el último y no se le podría borrar ni bajar de rol.
        return $this->isAdmin()
            && ! static::where('role', 'ADMIN')
                ->whereKeyNot($this->id)
                ->whereDoesntHave('sanctions', fn ($q) => $q->active()->where('sanction_type', 'BAN'))
                ->exists();
    }

    // Votos de otras personas a sus posts y a sus comentarios: son sus puntos de reputación
    public function votesReceivedCount(): int
    {
        return Reputacion::puntosDe([$this->id])[$this->id];
    }

    // ——— Sanciones en vigor ———
    // once(): una sola consulta por petición aunque se pregunte muchas veces
    // (por ejemplo, un botón de votar por cada post de la portada)

    public function activeBan(): ?Sanction
    {
        return once(fn () => $this->sanctions()->active()->where('sanction_type', 'BAN')->latest('id')->first());
    }

    public function activeSuspension(): ?Sanction
    {
        return once(fn () => $this->sanctions()->active()
            ->where('sanction_type', 'SUSPENSION')
            ->orderByDesc('expires_at')
            ->first());
    }

    // Consulta directa, sin caché: la usa el middleware en cada petición
    public function isBanned(): bool
    {
        return $this->sanctions()->active()->where('sanction_type', 'BAN')->exists();
    }

    // Puede publicar, comentar, votar y reportar (no está baneado ni suspendido)
    public function canParticipate(): bool
    {
        return $this->activeBan() === null && $this->activeSuspension() === null;
    }

    // Identicons ya generados en esta petición (el mismo autor sale en muchas tarjetas)
    private static array $identicons = [];

    public function defaultProfilePhotoUrl()
    {
        // Identicon: generador de imágenes de perfil en base al nombre del usuario
        return self::$identicons[$this->username] ??= (function () {
            $identiconResponse = (new Identicon(new SvgCanvas, 420))->generate($this->username);

            return sprintf(
                'data:%s;base64,%s',
                $identiconResponse->mimeType,
                base64_encode((string) $identiconResponse),
            );
        })();
    }
}
