<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    public $timestamps = false;

    protected $primaryKey = 'category_id';

    protected $fillable = ['name'];

    // El cajón de sastre: siempre al final de las listas de deportes
    public const OTROS = 'otros deportes';

    // Icono de Font Awesome de cada deporte (fichas de filtro y selector de «Crear post»)
    public const ICONOS = [
        'fútbol' => 'fa-futbol',
        'baloncesto' => 'fa-basketball',
        'tenis' => 'fa-baseball',
        'balonmano' => 'fa-hand',
        'voleibol' => 'fa-volleyball',
        'pádel' => 'fa-table-tennis-paddle-ball',
        'running' => 'fa-person-running',
        self::OTROS => 'fa-medal',
    ];

    public function posts()
    {
        return $this->hasMany(Post::class, 'category_id', 'category_id');
    }

    public function getPostsCountAttribute()
    {
        return $this->posts()->count();
    }

    /**
     * Orden de las listas de deportes: por nombre y «Otros deportes» al final.
     */
    public function scopeOrdenadas(Builder $query): Builder
    {
        return $query->orderByRaw('case when name = ? then 1 else 0 end', [self::OTROS])->orderBy('name');
    }

    /**
     * Parte del nombre de la clase CSS de un deporte (.cat-{slug}): «pádel» → «padel»,
     * «otros deportes» → «otros». Sin categoría, «none» (ficha neutra).
     */
    public static function slugDe(?string $name): string
    {
        if ($name === null || $name === '') {
            return 'none';
        }

        return $name === self::OTROS ? 'otros' : Str::slug($name);
    }

    public static function iconoDe(?string $name): string
    {
        return self::ICONOS[$name] ?? 'fa-medal';
    }

    public function slug(): string
    {
        return self::slugDe($this->name);
    }

    public function icono(): string
    {
        return self::iconoDe($this->name);
    }
}
