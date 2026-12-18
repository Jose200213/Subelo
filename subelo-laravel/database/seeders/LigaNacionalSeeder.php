<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Province;
use App\Models\User;
use App\Support\PartidosDemo;
use App\Support\Temporada;
use Carbon\CarbonImmutable;
use Database\Seeders\Liga\LigaActividad;
use Database\Seeders\Liga\LigaComentarios;
use Database\Seeders\Liga\LigaPosts;
use Database\Seeders\Liga\LigaUsuarios;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo ampliada y geográficamente coherente («Liga Nacional», dominio `@liga.test`).
 *
 * Reparte cuentas, publicaciones, comentarios con hilos, votos de temporada actual,
 * seguidores, encuestas y chats por las provincias españolas de forma determinista e idempotente.
 */
class LigaNacionalSeeder extends Seeder
{
    public const DOMINIO = 'liga.test';

    public static function cuentas(): int
    {
        return self::sumarPorTier(LigaUsuarios::CUENTAS_POR_TIER);
    }

    public static function posts(): int
    {
        return self::sumarPorTier(LigaPosts::POSTS_POR_TIER);
    }

    public static function encuestas(): int
    {
        return count(LigaActividad::ENCUESTAS_PLANTILLAS);
    }

    /** @param array<string, int> $mapa */
    private static function sumarPorTier(array $mapa): int
    {
        $catalogo = require database_path('seeders/data/liga_nacional.php');
        $total = 0;
        foreach ($catalogo as $datos) {
            $total += $mapa[$datos['tier']] ?? 0;
        }

        return $total;
    }

    public function run(): void
    {
        $provincias = Province::pluck('id', 'name');
        if ($provincias->isEmpty()) {
            $this->command?->warn('  No hay provincias: lanza antes ProvinceSeeder.');

            return;
        }

        if (User::where('email', 'like', '%@'.self::DOMINIO)->exists()) {
            PartidosDemo::renovar();
            PartidosDemo::renovarPublicaciones();

            return;
        }

        $catalogo = require database_path('seeders/data/liga_nacional.php');
        $voces = require database_path('seeders/data/liga_voces.php');
        $ahora = CarbonImmutable::now()->startOfMinute();
        $inicioTemporada = Temporada::actual($ahora)->inicio();
        $categorias = [];
        foreach (LigaPosts::DEPORTES as $dep) {
            $categorias[$dep] = Category::firstOrCreate(['name' => $dep])->category_id;
        }

        DB::transaction(function () use ($catalogo, $voces, $provincias, $ahora, $inicioTemporada, $categorias) {
            ['usuarios' => $usuarios, 'porProvincia' => $porProvincia] = (new LigaUsuarios)->sembrar($catalogo, $provincias, $ahora);
            if (count($usuarios) < 4) {
                return;
            }

            $postsCreados = (new LigaPosts)->sembrar($catalogo, $voces, $provincias, $categorias, $usuarios, $porProvincia, $ahora);
            $comentariosCreados = (new LigaComentarios)->sembrar($postsCreados, $usuarios, $voces, $ahora);
            (new LigaActividad)->sembrar($usuarios, $postsCreados, $comentariosCreados, $inicioTemporada, $ahora);
        });

        PartidosDemo::renovar();
        PartidosDemo::renovarPublicaciones();
    }
}
