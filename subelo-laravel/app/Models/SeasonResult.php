<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Un puesto del podio de una temporada cerrada (1 oro, 2 plata, 3 bronce) con sus puntos de entonces
class SeasonResult extends Model
{
    public const UPDATED_AT = null;

    // Nombre e icono de cada trofeo (perfil, página de la temporada y aviso)
    public const TROFEOS = [
        1 => ['slug' => 'oro', 'nombre' => 'Oro', 'puesto' => '1.º'],
        2 => ['slug' => 'plata', 'nombre' => 'Plata', 'puesto' => '2.º'],
        3 => ['slug' => 'bronce', 'nombre' => 'Bronce', 'puesto' => '3.º'],
    ];

    protected $fillable = ['season_id', 'user_id', 'position', 'points'];

    protected $casts = [
        'position' => 'integer',
        'points' => 'integer',
    ];

    public function season()
    {
        return $this->belongsTo(Season::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
