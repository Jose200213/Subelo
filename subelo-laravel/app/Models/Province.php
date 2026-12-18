<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

// Una provincia (50 + Ceuta y Melilla; lista en database/seeders/data/provincias.php). Solo la provincia:
// nunca el pueblo, la dirección ni la posición de nadie.
class Province extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'slug', 'community', 'aliases'];

    // Clave de caché de la lista entera (se olvida al sembrar provincias)
    public const CACHE = 'provincias.todas';

    /**
     * Las 52 provincias por id, en caché: pintar una provincia (perfil, post, mapa) no suma consultas.
     *
     * @return Collection<int, Province>
     */
    public static function todas(): Collection
    {
        return collect(Cache::rememberForever(self::CACHE, fn () => self::query()
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'slug', 'community', 'aliases'])
            ->map(fn (Province $p) => $p->only(['id', 'code', 'name', 'slug', 'community', 'aliases']))
            ->keyBy('id')
            ->all()))
            ->map(fn (array $p) => (new self)->forceFill($p)->syncOriginal());
    }

    public static function deId(mixed $id): ?self
    {
        return filled($id) ? self::todas()->get((int) $id) : null;
    }

    public static function deSlug(?string $slug): ?self
    {
        return $slug === null ? null : self::todas()->first(fn (Province $p) => $p->slug === $slug);
    }

    /**
     * id => nombre, en orden alfabético, para los selectores.
     *
     * @return array<int, string>
     */
    public static function opciones(): array
    {
        return self::todas()
            ->sortBy(fn (Province $p) => Str::ascii($p->name))
            ->mapWithKeys(fn (Province $p) => [$p->id => $p->name])
            ->all();
    }

    // La hoja de la provincia en el mapa (#/comunidad/provincia, la misma ruta que escribe el mapa)
    public function urlMapa(): string
    {
        return route('mapa').'#/'.Str::slug($this->community).'/'.$this->slug;
    }
}
