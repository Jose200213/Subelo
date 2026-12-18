<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// La migración de ciudades a provincias convierte los datos que había. Sin la transacción de
// RefreshDatabase: en SQLite, rehacer una tabla con datos solo es seguro con las claves ajenas apagadas,
// y dentro de una transacción no se pueden apagar
class ProvinciasMigracionTest extends TestCase
{
    use DatabaseMigrations;

    private function id(string $nombre): int
    {
        return Province::where('name', $nombre)->value('id');
    }

    public function test_la_migracion_pasa_cada_ciudad_a_su_provincia_y_los_posts_a_la_de_su_autor(): void
    {
        // Las migraciones posteriores que indexan `posts.province_id` deben revertirse antes (orden inverso real)
        $indices = require database_path('migrations/2026_12_18_100000_add_covering_performance_indexes.php');
        $indices->down();

        $migracion = require database_path('migrations/2026_12_17_090000_cambiar_ciudades_por_provincias.php');
        $migracion->down();

        $ciudad = fn (string $nombre, string $provincia) => DB::table('cities')->insertGetId([
            'name' => $nombre, 'slug' => str($nombre)->slug(), 'province' => $provincia, 'community' => 'x', 'latitude' => 0, 'longitude' => 0,
        ]);
        $vigo = $ciudad('Vigo', 'Pontevedra');
        $vitoria = $ciudad('Vitoria-Gasteiz', 'Araba');

        $deVigo = User::factory()->create(['email' => 'vigo@ejemplo.test']);
        DB::table('users')->where('id', $deVigo->id)->update(['city_id' => $vigo]);
        $deVitoria = User::factory()->create(['email' => 'vitoria@ejemplo.test']);
        DB::table('users')->where('id', $deVitoria->id)->update(['city_id' => $vitoria]);
        $sinCiudad = User::factory()->create(['email' => 'sin@ejemplo.test']);

        $cronica = DB::table('posts')->insertGetId(['title' => 'a', 'content' => 'a', 'user_id' => $deVigo->id, 'creation_date' => now(), 'kind' => 'cronica'], 'post_id');
        $convocatoria = DB::table('posts')->insertGetId(['title' => 'b', 'content' => 'b', 'user_id' => $deVigo->id, 'creation_date' => now(), 'kind' => Post::KIND_SIGNUPS, 'city_id' => $vitoria], 'post_id');
        $huerfano = DB::table('posts')->insertGetId(['title' => 'c', 'content' => 'c', 'user_id' => $sinCiudad->id, 'creation_date' => now(), 'kind' => 'cronica'], 'post_id');

        $migracion->up();
        $indices->up();

        $this->assertSame($this->id('Pontevedra'), $deVigo->fresh()->province_id);
        $this->assertSame($this->id('Álava'), $deVitoria->fresh()->province_id);
        $this->assertNull($sinCiudad->fresh()->province_id);
        $this->assertSame($this->id('Pontevedra'), Post::find($cronica)->province_id);
        $this->assertSame($this->id('Álava'), Post::find($convocatoria)->province_id);
        $this->assertNull(Post::find($huerfano)->province_id);
        $this->assertFalse(Schema::hasTable('cities'));
    }
}
