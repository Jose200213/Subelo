<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;

class CommentSeeder extends Seeder
{
    // Comentarios de ejemplo variados según el deporte del post (se rotan sin repetir)
    private const COMMENTS = [
        'fútbol' => [
            '¡Qué partidazo! Estuve en la grada y el ambiente fue increíble.',
            'Ese gol del final no lo olvida nadie en el barrio.',
            'El equipo ha mejorado muchísimo desde el principio de temporada.',
            'Aguantar con el campo tan pesado tiene mucho mérito.',
            'Buenísima la remontada en los últimos veinte minutos.',
            'Qué importante empezar sumando fuera de casa.',
            'El portero estuvo segurísimo en todos los centros laterales.',
            'Da gusto bajar un domingo por la mañana a ver fútbol así.',
            'Con ese ritmo en el medio campo va a costar ganarnos.',
        ],
        'baloncesto' => [
            'Los chavales se lo dejaron todo en la pista, enhorabuena.',
            '¿Alguien sabe si quedan plazas para el campus?',
            'Gran trabajo del cuerpo técnico con la cantera.',
            'Qué parcial en el tercer cuarto para romper el partido.',
            'Cerrar el rebote defensivo nos dio muchísima tranquilidad.',
            'Buena rotación de banquillo, llegaron frescos al final.',
        ],
        'tenis' => [
            'Me apunto a la próxima clínica sin dudarlo.',
            'Qué bonito ver a gente de todas las edades en la pista.',
            'El revés de la final fue de otro nivel.',
            'El tie-break del segundo set fue de infarto.',
            'Pista rápida y viento cruzado: doble mérito sacar adelante el saque.',
            'Ojalá se organicen más torneos sociales así este trimestre.',
        ],
        'voleibol' => [
            'El atardecer en la playa con vóley es el mejor plan del verano.',
            'Muy buena iniciativa solidaria, el año que viene repetimos.',
            '¡Vaya bloqueos en la final!',
            'Qué buena recepción en el quinto set cuando más apretaban.',
            'El ambiente entre equipos durante todo el torneo fue de diez.',
            'Si montáis otra jornada mixta avisad con tiempo.',
        ],
        'balonmano' => [
            'Ojalá hubiera más ligas vecinales como esta.',
            'El picnic del final fue el broche perfecto.',
            'Mucha suerte a todos los equipos en la liga.',
            'Defensa 6-0 muy seria durante toda la segunda mitad.',
            'Qué porterazos salieron hoy, pararon de todo.',
            'Da gusto ver el pabellón lleno en un amistoso de barrio.',
        ],
    ];

    /**
     * Dos o tres comentarios de otros usuarios de demo en cada post del seeder.
     * Idempotente: el mismo usuario no duplica comentario en el mismo post.
     */
    public function run(): void
    {
        // Comentan los usuarios de demo (sin el admin), solo en posts del seeder
        $seeded = User::whereIn('email', UserSeeder::SEEDED_EMAILS)->orderBy('id')->get();
        $demo = $seeded->where('email', '!=', 'admin@admin.com')->values();

        $posts = Post::with('category')
            ->whereIn('user_id', $seeded->pluck('id'))
            ->orderBy('creation_date')
            ->get();

        $indicePorDeporte = [];

        foreach ($posts as $i => $post) {
            $deporte = $post->category?->name ?? 'fútbol';
            $textos = self::COMMENTS[$deporte] ?? self::COMMENTS['fútbol'];
            $comentaristas = $demo->where('id', '!=', $post->user_id)->values();
            $cuantos = $i % 2 === 0 ? 3 : 2;
            $inicio = $indicePorDeporte[$deporte] ?? 0;

            for ($j = 0; $j < $cuantos; $j++) {
                $pos = $inicio + $j;
                if (! isset($textos[$pos])) {
                    break;
                }
                $autor = $comentaristas[($i + $j) % $comentaristas->count()];

                Comment::firstOrCreate(
                    ['post_id' => $post->post_id, 'user_id' => $autor->id],
                    [
                        'content' => $textos[$pos],
                        'creation_date' => $post->creation_date->copy()->addHours(2 + $j * 3)->min(now()),
                    ],
                );
            }

            $indicePorDeporte[$deporte] = $inicio + $cuantos;
        }
    }
}
