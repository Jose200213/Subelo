<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Encuesta de un post (como mucho una): opciones y un voto por persona
class Poll extends Model
{
    public const MIN_OPTIONS = 2;

    public const MAX_OPTIONS = 5;

    public const OPTION_MAX = 80;

    protected $fillable = ['post_id', 'closes_at'];

    protected $casts = [
        'closes_at' => 'datetime',
    ];

    // Cerrada: tenía fecha de cierre y ya pasó. Sin fecha, sigue abierta
    public function isClosed(): bool
    {
        return $this->closes_at !== null && ! $this->closes_at->isFuture();
    }

    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id', 'post_id');
    }

    public function options()
    {
        return $this->hasMany(PollOption::class)->orderBy('position');
    }

    public function votes()
    {
        return $this->hasMany(PollVote::class);
    }
}
