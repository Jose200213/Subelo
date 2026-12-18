<?php

namespace Tests\Feature;

use App\Actions\Comments\PinComment;
use App\Livewire\SendComment;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;
use App\Support\OrdenComentarios;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Ordenar los comentarios de primer nivel de un post: Mejores, Recientes y Antiguos
class OrdenComentariosTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function crearComentario(Post $post, string $texto, CarbonInterface $fecha, ?Comment $padre = null): Comment
    {
        return Comment::create([
            'content' => $texto,
            'post_id' => $post->post_id,
            'parent_id' => $padre?->comment_id,
            'user_id' => User::factory()->create()->id,
            'creation_date' => $fecha,
        ]);
    }

    private function votarComentario(Comment $comment, int $valor): void
    {
        Vote::create([
            'user_id' => User::factory()->create()->id,
            'object_id' => $comment->comment_id,
            'type' => 'COMMENT',
            'value' => $valor,
            'vote_date' => now(),
        ]);
    }

    /**
     * Extrae el orden en que aparecen los IDs de comentario dentro del HTML devuelto.
     *
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function ordenEnHtml(string $html, array $ids): array
    {
        $posiciones = [];
        foreach ($ids as $id) {
            $pos = strpos($html, 'id="comentario-'.$id.'"');
            $this->assertNotFalse($pos, "No se encontró el comentario {$id} en el HTML");
            $posiciones[$id] = $pos;
        }

        asort($posiciones);

        return array_keys($posiciones);
    }

    public function test_cada_orden_devuelve_el_primer_nivel_en_el_orden_esperado_y_mejores_no_cambia_el_sql(): void
    {
        $post = $this->postDe(User::factory()->create());

        // Cuatro comentarios con combinaciones de fecha y votos: positivos, sin votos y negativos
        $antiguoMuyVotado = $this->crearComentario($post, 'Antiguo con 3 votos', now()->subHours(4));
        $this->votarComentario($antiguoMuyVotado, 1);
        $this->votarComentario($antiguoMuyVotado, 1);
        $this->votarComentario($antiguoMuyVotado, 1);

        $intermedioSinVotos = $this->crearComentario($post, 'Intermedio sin votos', now()->subHours(3));

        $recienteNegativo = $this->crearComentario($post, 'Reciente con voto negativo', now()->subHours(2));
        $this->votarComentario($recienteNegativo, -1);

        $ultimoUnVoto = $this->crearComentario($post, 'Más reciente con 1 voto', now()->subHour());
        $this->votarComentario($ultimoUnVoto, 1);

        $ids = [
            $antiguoMuyVotado->comment_id,
            $intermedioSinVotos->comment_id,
            $recienteNegativo->comment_id,
            $ultimoUnVoto->comment_id,
        ];

        // «mejores» devuelve exactamente el mismo orden que trae la relación Post::comments()
        $ordenSql = Post::find($post->post_id)->comments->whereNull('parent_id')->pluck('comment_id')->all();
        $hilosMejores = Comment::hilos(Post::find($post->post_id)->comments, OrdenComentarios::MEJORES);
        $this->assertSame($ordenSql, $hilosMejores->pluck('comment_id')->all());

        $htmlMejores = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => 'mejores']))
            ->assertOk()
            ->getContent();
        $this->assertSame($ordenSql, $this->ordenEnHtml($htmlMejores, $ids));

        // «recientes»: fecha descendente sin importar votos
        $htmlRecientes = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => 'recientes']))
            ->assertOk()
            ->getContent();
        $this->assertSame(
            [$ultimoUnVoto->comment_id, $recienteNegativo->comment_id, $intermedioSinVotos->comment_id, $antiguoMuyVotado->comment_id],
            $this->ordenEnHtml($htmlRecientes, $ids),
        );

        // «antiguos»: fecha ascendente sin importar votos
        $htmlAntiguos = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => 'antiguos']))
            ->assertOk()
            ->getContent();
        $this->assertSame(
            [$antiguoMuyVotado->comment_id, $intermedioSinVotos->comment_id, $recienteNegativo->comment_id, $ultimoUnVoto->comment_id],
            $this->ordenEnHtml($htmlAntiguos, $ids),
        );
    }

    public function test_empate_de_fecha_desempata_por_comment_id_en_recientes_y_antiguos(): void
    {
        $post = $this->postDe(User::factory()->create());
        $mismaFecha = now()->subHour()->startOfSecond();
        $primero = $this->crearComentario($post, 'Primero', $mismaFecha);
        $segundo = $this->crearComentario($post, 'Segundo', $mismaFecha);

        $cargados = Post::find($post->post_id)->comments;

        $this->assertSame(
            [$segundo->comment_id, $primero->comment_id],
            Comment::hilos($cargados, OrdenComentarios::RECIENTES)->pluck('comment_id')->all(),
        );
        $this->assertSame(
            [$primero->comment_id, $segundo->comment_id],
            Comment::hilos($cargados, OrdenComentarios::ANTIGUOS)->pluck('comment_id')->all(),
        );
    }

    public function test_el_destacado_va_primero_en_los_tres_ordenes_y_las_respuestas_por_llegada(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $antiguo = $this->crearComentario($post, 'Antiguo normal', now()->subHours(5));
        $destacado = $this->crearComentario($post, 'Intermedio destacado', now()->subHours(3));
        $reciente = $this->crearComentario($post, 'Más reciente', now()->subHour());

        // Dos respuestas bajo el más reciente: la segunda tiene votos, pero sigue saliendo después
        $resp1 = $this->crearComentario($post, 'Primera respuesta', now()->subMinutes(40), $reciente);
        $resp2 = $this->crearComentario($post, 'Segunda respuesta votada', now()->subMinutes(20), $reciente);
        $this->votarComentario($resp2, 1);
        $this->votarComentario($resp2, 1);

        app(PinComment::class)->pin($destacado);

        foreach (array_keys(OrdenComentarios::opciones()) as $orden) {
            $hilos = Comment::hilos(Post::find($post->post_id)->comments, $orden);

            $this->assertSame($destacado->comment_id, $hilos->first()->comment_id, "El destacado debe ir primero en {$orden}");
            $hiloReciente = $hilos->firstWhere('comment_id', $reciente->comment_id);
            $this->assertSame(
                [$resp1->comment_id, $resp2->comment_id],
                $hiloReciente->replies->pluck('comment_id')->all(),
                "Las respuestas deben seguir por orden de llegada en {$orden}",
            );
        }

        // En «recientes» el destacado va primero, seguido de reciente y antiguo
        $this->assertSame(
            [$destacado->comment_id, $reciente->comment_id, $antiguo->comment_id],
            Comment::hilos(Post::find($post->post_id)->comments, OrdenComentarios::RECIENTES)->pluck('comment_id')->all(),
        );
        // En «antiguos» el destacado va primero, seguido de antiguo y reciente
        $this->assertSame(
            [$destacado->comment_id, $antiguo->comment_id, $reciente->comment_id],
            Comment::hilos(Post::find($post->post_id)->comments, OrdenComentarios::ANTIGUOS)->pluck('comment_id')->all(),
        );
    }

    public function test_valor_invalido_o_ausente_cae_en_mejores(): void
    {
        $post = $this->postDe(User::factory()->create());
        $votado = $this->crearComentario($post, 'Antiguo con votos', now()->subHours(2));
        $this->votarComentario($votado, 1);
        $this->votarComentario($votado, 1);
        $reciente = $this->crearComentario($post, 'Reciente sin votos', now()->subMinutes(5));

        $this->assertSame(OrdenComentarios::MEJORES, OrdenComentarios::normalizar(null));
        $this->assertSame(OrdenComentarios::MEJORES, OrdenComentarios::normalizar(''));
        $this->assertSame(OrdenComentarios::MEJORES, OrdenComentarios::normalizar('aleatorio'));
        $this->assertSame(OrdenComentarios::MEJORES, OrdenComentarios::normalizar(['recientes']));

        foreach ([route('post.show', $post->post_id), route('post.show', ['id' => $post->post_id, 'orden' => 'inventado'])] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertSame([$votado->comment_id, $reciente->comment_id], $this->ordenEnHtml($html, [$votado->comment_id, $reciente->comment_id]));
            $this->assertMatchesRegularExpression('/href="[^"]*orden=mejores#comentarios"[^>]*aria-current="page"/', $html);
        }
    }

    public function test_el_selector_solo_sale_con_dos_o_mas_comentarios_de_primer_nivel(): void
    {
        $post = $this->postDe(User::factory()->create());

        // 0 comentarios: no sale
        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertDontSee('aria-label="Ordenar comentarios"', false);

        // 1 comentario de primer nivel + 1 respuesta: sigue sin salir (no hay nada que reordenar arriba)
        $primero = $this->crearComentario($post, 'Primero', now()->subHours(2));
        $this->crearComentario($post, 'Respuesta', now()->subHour(), $primero);

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertDontSee('aria-label="Ordenar comentarios"', false);

        // 2 comentarios de primer nivel: aparece con enlaces reales, query preservada, #comentarios y aria-current
        $this->crearComentario($post, 'Segundo', now()->subMinutes(10));

        $html = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => 'recientes', 'origen' => 'portada']))
            ->assertOk()
            ->assertSee('aria-label="Ordenar comentarios"', false)
            ->assertSee('Mejores')
            ->assertSee('Recientes')
            ->assertSee('Antiguos')
            ->getContent();

        $this->assertMatchesRegularExpression('/href="[^"]*origen=portada[^"]*orden=recientes#comentarios"[^>]*aria-current="page"|href="[^"]*orden=recientes[^"]*origen=portada#comentarios"[^>]*aria-current="page"/', $html);
        $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        // El contenedor estable data-comentarios-lista está presente para la mejora progresiva por fetch
        $this->assertStringContainsString('data-comentarios-lista', $html);
    }

    public function test_cada_enlace_de_orden_devuelve_la_pagina_completa_con_nav_y_contenedor_de_lista(): void
    {
        $post = $this->postDe(User::factory()->create());
        $this->crearComentario($post, 'Primero', now()->subHours(2));
        $this->crearComentario($post, 'Segundo', now()->subHour());

        foreach (array_keys(OrdenComentarios::opciones()) as $orden) {
            $this->get(route('post.show', ['id' => $post->post_id, 'orden' => $orden]), [
                'X-Requested-With' => 'XMLHttpRequest',
            ])
                ->assertOk()
                ->assertSee('aria-label="Ordenar comentarios"', false)
                ->assertSee('data-comentarios-lista', false)
                ->assertSee('<h1 id="post-titulo"', false);
        }
    }

    public function test_publicar_con_orden_recientes_mantiene_el_orden_al_recargar_y_salta_al_comentario(): void
    {
        $post = $this->postDe(User::factory()->create());
        $viejo = $this->crearComentario($post, 'Comentario anterior', now()->subHour());

        $envio = Livewire::actingAs(User::factory()->create())
            ->withQueryParams(['orden' => OrdenComentarios::RECIENTES])
            ->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Comentario recién publicado')
            ->call('sendComment')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $nuevo = Comment::latest('comment_id')->first();
        $js = json_encode($envio->effects['xjs'] ?? []);
        $this->assertStringContainsString('comentario-'.$nuevo->comment_id, $js);
        $this->assertStringContainsString('window.location.reload()', $js);

        // Al recargar con ?orden=recientes el nuevo comentario aparece el primero
        $htmlRecientes = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => OrdenComentarios::RECIENTES]))
            ->assertOk()
            ->getContent();
        $this->assertSame([$nuevo->comment_id, $viejo->comment_id], $this->ordenEnHtml($htmlRecientes, [$viejo->comment_id, $nuevo->comment_id]));

        // Y con ?orden=antiguos aparece el último
        $htmlAntiguos = $this->get(route('post.show', ['id' => $post->post_id, 'orden' => OrdenComentarios::ANTIGUOS]))
            ->assertOk()
            ->getContent();
        $this->assertSame([$viejo->comment_id, $nuevo->comment_id], $this->ordenEnHtml($htmlAntiguos, [$viejo->comment_id, $nuevo->comment_id]));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function ordenesValidos(): array
    {
        return [
            'mejores' => [OrdenComentarios::MEJORES],
            'recientes' => [OrdenComentarios::RECIENTES],
            'antiguos' => [OrdenComentarios::ANTIGUOS],
        ];
    }

    #[DataProvider('ordenesValidos')]
    public function test_ordenar_comentarios_no_lanza_mas_consultas_con_mas_comentarios(string $orden): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $autores = User::factory()->count(4)->create();

        $crear = function (int $cuantos, int $offsetMinutos) use ($post, $autores): void {
            for ($i = 0; $i < $cuantos; $i++) {
                $c = Comment::create([
                    'content' => "Comentario {$offsetMinutos}-{$i}",
                    'post_id' => $post->post_id,
                    'user_id' => $autores[$i % 4]->id,
                    'creation_date' => now()->subMinutes($offsetMinutos + $i),
                ]);
                if ($i % 2 === 0) {
                    $this->votoDe($autores[($i + 1) % 4], $c);
                }
            }
        };

        $crear(3, 60);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', ['id' => $post->post_id, 'orden' => $orden]))->assertOk(),
            fn () => $crear(9, 10),
            maximo: 16,
        );
        $this->assertSame(12, $post->comments()->count());
    }
}
