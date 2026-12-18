<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Support\Demo\VariadorComentarios;
use App\Support\Menciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CuentaConsultas;
use Tests\TestCase;

class DemoVariadaTest extends TestCase
{
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_demo_variar_elimina_repeticiones_y_pegados_y_es_idempotente(): void
    {
        $this->seed();

        $diag = VariadorComentarios::diagnosticar();
        $this->assertGreaterThan(350, $diag['total']);
        $this->assertSame(0, $diag['pegados']);
        $this->assertSame(0, $diag['exceso_largos']);
        $this->assertSame(0, $diag['exceso_cortos']);

        // Segunda pasada: no elimina ni sustituye ninguna fila
        $res = VariadorComentarios::ejecutar();
        $this->assertSame(0, $res['eliminados']);
        $this->assertSame(0, $res['sustituidos']);

        $this->artisan('demo:variar')
            ->expectsOutputToContain('Sin repeticiones ni comentarios artificiales')
            ->assertSuccessful();
    }

    public function test_demo_variar_borra_sobrantes_sin_respuestas_sustituye_padres_y_respeta_cuentas_reales(): void
    {
        $real = User::factory()->create(['email' => 'persona@gmail.com', 'username' => 'persona_real']);
        $demo1 = User::factory()->create(['email' => 'uno@aficion.test', 'username' => 'demo_uno']);
        $demo2 = User::factory()->create(['email' => 'dos@subelo.test', 'username' => 'demo_dos']);
        $cat = Category::create(['name' => 'Fútbol']);

        $post = Post::create([
            'title' => 'Partido de prueba en barrio',
            'content' => 'Crónica de prueba.',
            'category_id' => $cat->category_id,
            'user_id' => $demo1->id,
            'creation_date' => now(),
        ]);

        $repetido = 'Muy buena crónica, gracias por compartirla con todo el grupo.';
        $pegado = 'Se nota por cómo lo cuentas que fue uno de esos partidos que enganchan hasta el final. Cerrar bien las líneas por dentro.';

        // Dos comentarios repetidos de cuenta real: intocables
        $r1 = Comment::create(['content' => $repetido, 'post_id' => $post->post_id, 'user_id' => $real->id, 'creation_date' => now()]);
        $r2 = Comment::create(['content' => $repetido, 'post_id' => $post->post_id, 'user_id' => $real->id, 'creation_date' => now()]);

        // Comentario pegado con respuesta hija -> debe sustituirse por frase natural, nunca borrarse
        $padre = Comment::create(['content' => $pegado, 'post_id' => $post->post_id, 'user_id' => $demo1->id, 'creation_date' => now()]);
        $hija = Comment::create(['content' => 'Totalmente de acuerdo contigo en esa lectura.', 'post_id' => $post->post_id, 'user_id' => $demo2->id, 'parent_id' => $padre->comment_id, 'creation_date' => now()]);

        // Comentario pegado hoja (sin respuestas) -> debe eliminarse
        $hojaPegada = Comment::create(['content' => $pegado, 'post_id' => $post->post_id, 'user_id' => $demo2->id, 'creation_date' => now()]);

        // Repetición en hoja -> la primera se queda y la segunda se elimina
        $d1 = Comment::create(['content' => $repetido, 'post_id' => $post->post_id, 'user_id' => $demo1->id, 'creation_date' => now()]);
        $d2 = Comment::create(['content' => $repetido, 'post_id' => $post->post_id, 'user_id' => $demo2->id, 'creation_date' => now()]);

        // Respuesta pegada a su vez con una nieta -> se sustituye conservando @mención válida
        $respuestaPadre = Comment::create(['content' => $pegado, 'post_id' => $post->post_id, 'user_id' => $demo2->id, 'parent_id' => $d1->comment_id, 'creation_date' => now()]);
        Comment::create(['content' => 'Qué razón tienes en ese detalle concreto.', 'post_id' => $post->post_id, 'user_id' => $demo1->id, 'parent_id' => $respuestaPadre->comment_id, 'creation_date' => now()]);

        $res = VariadorComentarios::ejecutar();
        $this->assertSame(2, $res['eliminados']);
        $this->assertSame(2, $res['sustituidos']);

        // Cuenta real intacta
        $this->assertSame($repetido, $r1->fresh()->content);
        $this->assertSame($repetido, $r2->fresh()->content);

        // Hojas sobrantes eliminadas
        $this->assertNull(Comment::find($hojaPegada->comment_id));
        $this->assertNull(Comment::find($d2->comment_id));

        // Padre pegado sustituido por una frase completa y natural, hija intacta
        $this->assertFalse(VariadorComentarios::esComentarioPegado($padre->fresh()->content));
        $this->assertNotNull($hija->fresh());

        // Respuesta padre sustituida conservando mención válida al padre
        $menciones = Menciones::extraer($respuestaPadre->fresh()->content);
        $this->assertContains('demo_uno', $menciones);
    }

    public function test_detalle_de_debate_con_hilos_no_crece_en_consultas(): void
    {
        $autor = User::factory()->create();
        $otros = User::factory()->count(4)->create();
        $cat = Category::create(['name' => 'Pádel']);

        $debate = Post::create([
            'title' => '¿Punto de oro o ventajas?',
            'content' => 'Abrimos debate en el club.',
            'category_id' => $cat->category_id,
            'kind' => 'debate',
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);

        $raiz = Comment::create([
            'content' => 'Yo voto punto de oro para no alargar dos horas.',
            'post_id' => $debate->post_id,
            'user_id' => $otros[0]->id,
            'creation_date' => now(),
        ]);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('post.show', $debate->post_id))->assertOk(),
            function () use ($debate, $raiz, $otros) {
                $hijo = Comment::create([
                    'content' => 'Con ventajas se disfruta más el set decisivo.',
                    'post_id' => $debate->post_id,
                    'parent_id' => $raiz->comment_id,
                    'user_id' => $otros[1]->id,
                    'creation_date' => now(),
                ]);
                Comment::create([
                    'content' => 'Depende de si reserváis pista de hora o hora y media.',
                    'post_id' => $debate->post_id,
                    'parent_id' => $hijo->comment_id,
                    'user_id' => $otros[2]->id,
                    'creation_date' => now(),
                ]);
            }
        );
    }
}
