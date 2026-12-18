<?php

namespace Database\Seeders;

use App\Support\Demo\VariadorComentarios;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos de demo. Todos los seeders son idempotentes: "php artisan db:seed"
     * se puede ejecutar varias veces (o con datos ya existentes) sin duplicar.
     * No envían notificaciones. CargaSeeder (prueba de carga) no va aquí: se lanza aparte.
     */
    public function run(): void
    {
        $this->call([
            // Las 52 provincias (perfil, posts y mapa)
            ProvinceSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
            PostSeeder::class,
            CommentSeeder::class,
            VoteSeeder::class,
            ModerationSeeder::class,
            // Después de la demo, para no cambiar lo que ModerationSeeder elige
            ComunidadSeeder::class,
            // Demo de comunidad ampliada (pádel, running, otros, tipos, convocatorias, seguidores…)
            CanteraSeeder::class,
            // Conversaciones de demo (3 directas + 1 chat de convocatoria, sin notificaciones)
            MessageSeeder::class,
            // Al final: provincia para las cuentas de demo y sus posts, y convocatorias futuras por España
            CiudadesDemoSeeder::class,
            // Demo ampliada por las 52 provincias (coherente por provincia y deporte, sin notificaciones)
            LigaNacionalSeeder::class,
        ]);

        // Garantiza variedad real en todos los comentarios de cuentas demo (idempotente y sin tocar cuentas reales)
        VariadorComentarios::ejecutar();
    }
}
