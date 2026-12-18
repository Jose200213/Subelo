<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

// De ciudades a provincias: con una lista de ciudades, quien vive en un pueblo no se encontraba. Ahora
// se elige provincia (50 + Ceuta y Melilla) y el pueblo concreto va en el «Lugar» o en el texto.
// Convierte lo que ya hay: cada cuenta y cada convocatoria pasan a la provincia de su ciudad, y los
// demás posts toman la de su autor (así el mapa sigue contándolos donde los contaba).
return new class extends Migration
{
    // Fuera de una transacción: en SQLite, quitar una columna rehace la tabla, y solo es seguro con las
    // claves ajenas apagadas (dentro de una transacción no se apagan y rehacer «users» borraría sus posts)
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            // Código del INE: el mismo de los límites del mapa (resources/js/mapa/espana.js)
            $table->char('code', 2)->unique();
            $table->string('name', 60)->unique();
            // Para las direcciones del mapa (#/andalucia/cadiz)
            $table->string('slug', 60)->unique();
            $table->string('community', 60);
            // Otros nombres para el buscador del mapa (la otra lengua, islas, ciudades grandes)
            $table->string('aliases', 255)->nullable();
        });

        $ahora = [];
        foreach (require database_path('seeders/data/provincias.php') as [$codigo, $nombre, $comunidad, $alias]) {
            $ahora[] = ['code' => $codigo, 'name' => $nombre, 'slug' => Str::slug($nombre), 'community' => $comunidad, 'aliases' => $alias ?: null];
        }
        DB::table('provinces')->insert($ahora);

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('province_id')->nullable()->constrained('provinces')->nullOnDelete();
        });

        Schema::table('posts', function (Blueprint $table) {
            // Todos los tipos: dónde se juega o de dónde habla el post (por defecto, la de su autor)
            $table->foreignId('province_id')->nullable()->after('location')->constrained('provinces')->nullOnDelete();
        });

        if (Schema::hasTable('cities')) {
            $this->convertir();

            Schema::table('posts', fn (Blueprint $table) => $table->dropConstrainedForeignId('city_id'));
            Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('city_id'));
            Schema::dropIfExists('cities');
        }
    }

    // Cada ciudad, a su provincia (la lista de ciudades usaba algunos nombres en la otra lengua)
    private function convertir(): void
    {
        $provincias = DB::table('provinces')->pluck('id', 'name');
        $ciudadesPorProvincia = DB::table('cities')->get(['id', 'province'])
            ->groupBy(fn ($c) => [
                'Araba' => 'Álava', 'Illes Balears' => 'Islas Baleares', 'A Coruña' => 'La Coruña', 'Girona' => 'Gerona',
                'Gipuzkoa' => 'Guipúzcoa', 'Lleida' => 'Lérida', 'Ourense' => 'Orense', 'Bizkaia' => 'Vizcaya',
            ][$c->province] ?? $c->province);

        foreach ($ciudadesPorProvincia as $nombre => $ciudades) {
            $provincia = $provincias[$nombre] ?? null;
            if ($provincia === null) {
                continue;
            }
            $ids = $ciudades->pluck('id')->all();
            DB::table('users')->whereIn('city_id', $ids)->update(['province_id' => $provincia]);
            DB::table('posts')->whereIn('city_id', $ids)->update(['province_id' => $provincia]);
        }

        // El resto de posts, la provincia de su autor
        DB::table('posts')->whereNull('province_id')->update([
            'province_id' => DB::table('users')->select('province_id')->whereColumn('users.id', 'posts.user_id'),
        ]);
    }

    // Vuelve a la estructura de ciudades, vacía (la provincia no dice en qué ciudad estaba nadie)
    public function down(): void
    {
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->string('province', 60);
            $table->string('community', 60);
            $table->decimal('latitude', 8, 5);
            $table->decimal('longitude', 8, 5);
        });

        Schema::table('users', fn (Blueprint $table) => $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete());
        Schema::table('posts', fn (Blueprint $table) => $table->foreignId('city_id')->nullable()->after('location')->constrained('cities')->nullOnDelete());

        Schema::table('posts', fn (Blueprint $table) => $table->dropConstrainedForeignId('province_id'));
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('province_id'));
        Schema::dropIfExists('provinces');
    }
};
