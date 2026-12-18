<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Marcador: un post que un usuario ha guardado para leerlo o encontrarlo después
class Bookmark extends Model
{
    protected $fillable = [
        'user_id',
        'post_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }
}
