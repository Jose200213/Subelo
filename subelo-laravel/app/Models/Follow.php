<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un usuario sigue a otro (pestaña «Siguiendo» del Inicio y contadores del perfil)
class Follow extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['follower_id', 'followed_id'];

    public function follower()
    {
        return $this->belongsTo(User::class, 'follower_id');
    }

    public function followed()
    {
        return $this->belongsTo(User::class, 'followed_id');
    }
}
