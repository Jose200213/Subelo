<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Una plaza ocupada en un post «Faltan jugadores» («¡Me apunto!»)
class PostSignup extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['post_id', 'user_id'];

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
