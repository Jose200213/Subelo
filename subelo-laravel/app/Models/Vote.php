<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vote extends Model
{
    use HasFactory;

    protected $primaryKey = 'vote_id';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'type',
        'object_id',
        'value',
        'vote_date',
    ];

    protected $casts = [
        'vote_date' => 'datetime',
        'value'     => 'integer',
    ];

    // —— Relaciones —
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }


    public function votable()
    {
        return $this->morphTo(__FUNCTION__, 'type', 'object_id');
    }

    // ——  Posibles helpers ——
    public function scopeForPosts($query)
    {
        return $query->where('type', 'POST');
    }

    public function scopeForComments($query)
    {
        return $query->where('type', 'COMMENT');
    }

}

