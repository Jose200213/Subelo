<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// El voto de una persona en una encuesta (uno por encuesta; cambiar de opción actualiza la fila)
class PollVote extends Model
{
    protected $fillable = ['poll_id', 'poll_option_id', 'user_id'];

    public function poll()
    {
        return $this->belongsTo(Poll::class);
    }

    public function option()
    {
        return $this->belongsTo(PollOption::class, 'poll_option_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
