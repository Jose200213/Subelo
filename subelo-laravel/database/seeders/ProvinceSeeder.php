<?php

namespace Database\Seeders;

use App\Models\Province;
use App\Support\Mapa;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

// Las 52 provincias (database/seeders/data/provincias.php). Idempotente: crea las que falten y pone al
// día las que ya estén (se reconocen por su código del INE). La migración que las creó ya las siembra.
class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require __DIR__.'/data/provincias.php' as [$codigo, $nombre, $comunidad, $alias]) {
            Province::updateOrCreate(['code' => $codigo], [
                'name' => $nombre,
                'slug' => Str::slug($nombre),
                'community' => $comunidad,
                'aliases' => $alias ?: null,
            ]);
        }

        Cache::forget(Province::CACHE);
        Cache::forget(Mapa::CACHE_PROVINCIAS);
    }
}
