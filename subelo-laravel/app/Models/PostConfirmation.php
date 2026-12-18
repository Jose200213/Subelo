<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// «Yo estuve allí»: un usuario confirma que vio el partido de una crónica.
// No da reputación (no cuenta en App\Support\Reputacion): así no se puede granjear.
class PostConfirmation extends Model
{
    protected $fillable = ['user_id', 'post_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }
}
