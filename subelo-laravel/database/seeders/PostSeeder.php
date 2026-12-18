<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PostSeeder extends Seeder
{
    // Autor de demo de cada deporte (usernames de UserSeeder)
    private const AUTHORS = [
        'fútbol' => 'lucia_ferrer',
        'baloncesto' => 'marcos_basket',
        'tenis' => 'ana_tenis',
        'voleibol' => 'pablo_voley',
        'balonmano' => 'irene_balonmano',
    ];

    /**
     * Los 3 posts de bienvenida del admin + los 10 posts de ejemplo de
     * data/posts-ejemplo.md. Idempotente: un post con el mismo título no se repite.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@admin.com')->firstOrFail();
        $categorias = Category::pluck('category_id', 'name');

        $bienvenida = [
            ['Bienvenidos al Foro PW', 'Este es nuestro post de bienvenida. ¡Comenta y participa!', 'fútbol', 12],
            ['¿Cuál es tu jugador favorito?', 'Comparte aquí cuál es tu jugador de fútbol preferido y por qué.', 'fútbol', 11],
            ['Debate sobre la final de la NBA', 'Analizamos el último partido y estrategias de los equipos.', 'baloncesto', 10],
        ];

        foreach ($bienvenida as [$title, $content, $categoria, $diasAtras]) {
            $this->crear($title, $content, $categorias[$categoria], $admin, $diasAtras);
        }

        // Los de ejemplo, del más antiguo (hace 9 días) al más reciente (hoy)
        foreach (array_values($this->postsDeEjemplo()) as $i => $post) {
            $autor = User::where('username', self::AUTHORS[$post['category']])->firstOrFail();
            $this->crear($post['title'], $post['content'], $categorias[$post['category']], $autor, 9 - $i);
        }
    }

    private function crear(string $title, string $content, int $categoryId, User $author, int $daysAgo): void
    {
        Post::firstOrCreate(['title' => $title], [
            'content' => $content,
            'category_id' => $categoryId,
            'user_id' => $author->id,
            // Nunca en el futuro (a primera hora, «hoy a las 10:15» aún no ha llegado): con margen
            // para que sus comentarios y votos, unas horas después, tampoco lo estén
            'creation_date' => now()->subDays($daysAgo)->setTime(10 + $daysAgo % 8, 15)->min(now()->subHours(9)),
        ]);
    }

    /**
     * Lee el archivo de ejemplo: cada post empieza con "## Deporte emoji: Título"
     * (también "##Futbol" sin espacio) y su contenido llega hasta el siguiente.
     *
     * @return array<int, array{title: string, category: string, content: string}>
     */
    public function postsDeEjemplo(): array
    {
        $texto = str_replace("\r\n", "\n", file_get_contents(database_path('seeders/data/posts-ejemplo.md')));
        $bloques = preg_split('/^##(?!#)\s*/m', $texto, -1, PREG_SPLIT_NO_EMPTY);

        return array_map(function (string $bloque) {
            [$cabecera, $contenido] = array_pad(explode("\n", $bloque, 2), 2, '');
            [$deporte, $titulo] = array_map('trim', explode(':', $cabecera, 2));

            return [
                'title' => $titulo,
                'category' => $this->categoria($deporte),
                'content' => trim($contenido),
            ];
        }, $bloques);
    }

    // "Futbol ⚽", "Vóley Playa 🏐"… → nombre de la categoría en la BD
    private function categoria(string $deporte): string
    {
        $normalizado = Str::of($deporte)->ascii()->lower()->trim()->value();

        return match (true) {
            str_starts_with($normalizado, 'futbol') => 'fútbol',
            str_starts_with($normalizado, 'baloncesto') => 'baloncesto',
            str_starts_with($normalizado, 'tenis') => 'tenis',
            str_starts_with($normalizado, 'voley') => 'voleibol',
            str_starts_with($normalizado, 'balonmano') => 'balonmano',
            default => throw new \RuntimeException("Deporte desconocido en posts-ejemplo.md: {$deporte}"),
        };
    }
}
