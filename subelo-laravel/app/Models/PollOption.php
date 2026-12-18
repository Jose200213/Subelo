<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Una opción de una encuesta (texto de 1 a 80 caracteres, en su orden)
class PollOption extends Model
{
    public $timestamps = false;

    protected $fillable = ['poll_id', 'text', 'position'];

    protected $casts = [
        'position' => 'integer',
    ];

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }
}
