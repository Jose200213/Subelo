<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un usuario mencionado (@username) en un post o un comentario. Solo sirve para avisar
// una vez por usuario y contenido (clave única): ver App\Actions\Mentions\NotifyMentions.
class Mention extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'mentionable_type', 'mentionable_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Post o comentario (morphMap POST/COMMENT en AppServiceProvider)
    public function mentionable()
    {
        return $this->morphTo();
    }
}
