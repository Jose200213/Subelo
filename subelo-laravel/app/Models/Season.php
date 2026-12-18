<?php

namespace App\Models;

use App\Support\Temporada;
use Illuminate\Database\Eloquent\Model;

// Temporada guardada (al cerrarla): su mes, su nombre y su podio (season_results)
class Season extends Model
{
    protected $fillable = ['year', 'month', 'name', 'starts_at', 'ends_at', 'closed_at'];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function temporada(): Temporada
    {
        return new Temporada($this->year, $this->month);
    }

    public function results()
    {
        return $this->hasMany(SeasonResult::class)->orderBy('position');
    }

    public function scopeClosed($query)
    {
        return $query->whereNotNull('closed_at');
    }
}
