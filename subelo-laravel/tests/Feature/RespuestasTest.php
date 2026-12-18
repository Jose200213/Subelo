<?php

namespace Tests\Feature;

use App\Actions\Comments\PublishComment;
use App\Livewire\DeleteItem;
use App\Livewire\PinCommentButton;
use App\Livewire\SendComment;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Sanction;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\CommentReplied;
use App\Notifications\PostCommented;
use App\Notifications\UserMentioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Respuestas a comentarios (hilos de hasta Comment::MAX_DEPTH niveles), en todos los tipos de post
class RespuestasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function responder(User $autor, Comment $respondido, string $texto = 'Respuesta'): Testable
    {
        return Livewire::actingAs($autor)->test(SendComment::class, ['post' => $respondido->post])
            ->set('replyingTo', $respondido->comment_id)
            ->set('form.content', $texto)
            ->call('sendComment');
    }

    // Respuesta guardada directamente (sin avisos), para montar hilos
    private function respuestaDe(User $autor, Comment $padre): Comment
    {
        return Comment::create([
            'content' => 'Respuesta',
            'post_id' => $padre->post_id,
            'parent_id' => $padre->comment_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);
    }

    private function ultimo(): Comment
    {
        return Comment::latest('comment_id')->first();
    }

    // ——— Crear ———

    public function test_responder_a_un_comentario_lo_cuelga_de_el(): void
    {
        $post = $this->postDe(User::factory()->create(), ['kind' => 'debate']);
        $comentario = $this->comentarioDe(User::factory()->create(), $post);

        $envio = $this->responder(User::factory()->create(), $comentario, 'Totalmente de acuerdo')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $respuesta = $this->ultimo();
        // Recarga la página en la respuesta (una redirección que solo cambia el #ancla no recargaría)
        $this->assertStringContainsString('comentario-'.$respuesta->comment_id, json_encode($envio->effects['xjs'] ?? []));
        $this->assertSame($comentario->comment_id, $respuesta->parent_id);
        $this->assertSame($post->post_id, $respuesta->post_id);
        $this->assertSame('Totalmente de acuerdo', $respuesta->content);
        $this->assertSame(2, $respuesta->depth());
    }

    public function test_sin_responder_a_nadie_es_un_comentario_de_primer_nivel(): void
    {
        $post = $this->postDe(User::factory()->create());

        $envio = Livewire::actingAs(User::factory()->create())->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Comentario normal')
            ->call('sendComment')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $comentario = $this->ultimo();
        $this->assertNull($comentario->parent_id);
        $this->assertStringContainsString('comentario-'.$comentario->comment_id, json_encode($envio->effects['xjs'] ?? []));
    }

    public function test_enviar_dos_veces_seguidas_publica_una_sola_vez(): void
    {
        $post = $this->postDe(User::factory()->create());
        $comentario = $this->comentarioDe(User::factory()->create(), $post);
        $antes = Comment::count();

        // Ctrl+Intro dos veces: Livewire manda la segunda llamada en la misma petición o en cola
        // detrás de la primera, con el estado que esta deja (el texto sigue en el campo)
        Livewire::actingAs(User::factory()->create())->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Qué partidazo')
            ->call('sendComment')
            ->call('sendComment');
        $this->responder(User::factory()->create(), $comentario, 'De acuerdo')
            ->call('sendComment');

        $this->assertSame($antes + 2, Comment::count());
    }

    public function test_si_el_respondido_se_borra_justo_antes_de_enviar_se_explica_sin_error_de_base_de_datos(): void
    {
        $post = $this->postDe(User::factory()->create());
        $suelto = $this->comentarioDe(User::factory()->create(), $post);
        $nivel2 = $this->respuestaDe(User::factory()->create(), $this->comentarioDe(User::factory()->create(), $post));
        $nivel3 = $this->respuestaDe(User::factory()->create(), $nivel2);

        // Como lo cargó SendComment; luego otro lo borra (en el nivel 3, su padre: se va en cascada)
        foreach ([[$suelto, $suelto], [$nivel3, $nivel2]] as [$respondido, $borrado]) {
            $cargado = Comment::with('user')->find($respondido->comment_id);
            $borrado->delete();

            $this->assertThrows(
                fn () => app(PublishComment::class)->handle($post, User::factory()->create(), 'Respuesta', $cargado),
                ValidationException::class,
                'El comentario al que respondías ya no existe.',
            );
        }
        // Solo queda el comentario de primer nivel del segundo hilo
        $this->assertSame(1, Comment::where('post_id', $post->post_id)->count());

        // En el formulario: el mensaje bajo el campo y se vuelve a comentar el post
        $this->responder(User::factory()->create(), $nivel3)
            ->assertHasErrors(['form.content' => 'El comentario al que respondías ya no existe.'])
            ->assertSet('replyingTo', null)
            ->assertSee("this.\$watch('\$wire.replyingTo'", false);
    }

    public function test_no_se_responde_a_un_comentario_de_otro_post(): void
    {
        $post = $this->postDe(User::factory()->create());
        $deOtroPost = $this->comentarioDe(User::factory()->create(), $this->postDe(User::factory()->create()));

        Livewire::actingAs(User::factory()->create())->test(SendComment::class, ['post' => $post])
            ->set('replyingTo', $deOtroPost->comment_id)
            ->set('form.content', 'Me cuelo')
            ->call('sendComment')
            ->assertHasErrors('form.content')
            ->assertSet('replyingTo', null);

        $this->assertSame(1, Comment::count());
    }

    public function test_un_usuario_suspendido_no_puede_responder(): void
    {
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe(User::factory()->create()));
        $suspendido = User::factory()->create();
        Sanction::create([
            'user_id' => $suspendido->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Prueba',
            'expires_at' => now()->addDay(),
        ]);

        $this->responder($suspendido, $comentario)->assertForbidden();

        $this->assertSame(1, Comment::count());
    }

    // ——— Profundidad máxima ———

    public function test_responder_en_el_ultimo_nivel_queda_al_lado_y_menciona_al_respondido(): void
    {
        $post = $this->postDe(User::factory()->create());
        $nivel1 = $this->comentarioDe(User::factory()->create(), $post);
        $nivel2 = $this->respuestaDe(User::factory()->create(), $nivel1);
        $nivel3 = $this->respuestaDe(User::factory()->create(['username' => 'lateral_zurdo']), $nivel2);
        $this->assertSame(Comment::MAX_DEPTH, $nivel3->depth());

        $this->responder(User::factory()->create(), $nivel3, 'Eso mismo pensé yo')->assertHasNoErrors();

        $respuesta = $this->ultimo();
        $this->assertSame($nivel2->comment_id, $respuesta->parent_id);
        $this->assertSame(Comment::MAX_DEPTH, $respuesta->depth());
        $this->assertSame('@lateral_zurdo Eso mismo pensé yo', $respuesta->content);
    }

    public function test_en_el_ultimo_nivel_no_se_repite_la_mencion_si_ya_esta(): void
    {
        $post = $this->postDe(User::factory()->create());
        $nivel2 = $this->respuestaDe(User::factory()->create(), $this->comentarioDe(User::factory()->create(), $post));
        $nivel3 = $this->respuestaDe(User::factory()->create(['username' => 'pivote']), $nivel2);

        $this->responder(User::factory()->create(), $nivel3, 'Gran partido, @Pivote');

        $this->assertSame('Gran partido, @Pivote', $this->ultimo()->content);
    }

    public function test_en_el_ultimo_nivel_la_mencion_cuenta_para_el_maximo_de_caracteres(): void
    {
        $post = $this->postDe(User::factory()->create());
        $nivel2 = $this->respuestaDe(User::factory()->create(), $this->comentarioDe(User::factory()->create(), $post));
        $nivel3 = $this->respuestaDe(User::factory()->create(['username' => 'pivote']), $nivel2);
        $mencion = mb_strlen('@pivote ');
        $antes = Comment::count();

        // Cabe en el campo, pero no con «@pivote » delante: no se guarda y se explica por qué
        $this->responder(User::factory()->create(), $nivel3, str_repeat('á', Comment::MAX_LENGTH - $mencion + 1))
            ->assertHasErrors('form.content')
            ->assertSet('replyingTo', $nivel3->comment_id);
        $this->assertSame($antes, Comment::count());

        // Justo en el límite contando la mención, sí
        $this->responder(User::factory()->create(), $nivel3, str_repeat('á', Comment::MAX_LENGTH - $mencion))
            ->assertHasNoErrors();
        $this->assertSame(Comment::MAX_LENGTH, mb_strlen($this->ultimo()->content));
    }

    public function test_en_el_ultimo_nivel_el_aviso_va_a_quien_se_responde_no_al_padre_guardado(): void
    {
        $post = $this->postDe(User::factory()->create());
        $autorNivel2 = User::factory()->create();
        $autorNivel3 = User::factory()->create();
        $nivel2 = $this->respuestaDe($autorNivel2, $this->comentarioDe(User::factory()->create(), $post));
        $nivel3 = $this->respuestaDe($autorNivel3, $nivel2);

        $this->responder(User::factory()->create(), $nivel3);

        $aviso = $autorNivel3->notifications()->where('type', CommentReplied::class)->sole();
        $this->assertSame($nivel3->comment_id, $aviso->data['replied_id']);
        $this->assertSame($this->ultimo()->comment_id, $aviso->data['comment_id']);
        $this->assertSame(0, $autorNivel2->notifications()->count());
        // Ni la @mención automática le avisa dos veces
        $this->assertSame(1, $autorNivel3->notifications()->count());
    }

    // ——— Avisos ———

    public function test_avisa_al_respondido_y_al_autor_del_post_una_vez_cada_uno(): void
    {
        $autorPost = User::factory()->create();
        $autorComentario = User::factory()->create(['username' => 'extremo']);
        $comentario = $this->comentarioDe($autorComentario, $this->postDe($autorPost));

        // Mencionarle en la respuesta no le da un segundo aviso
        $this->responder(User::factory()->create(), $comentario, 'Bien visto, @extremo');

        $this->assertSame(1, $autorComentario->notifications()->count());
        $this->assertSame(1, $autorComentario->notifications()->where('type', CommentReplied::class)->count());
        $this->assertSame(1, $autorPost->notifications()->count());
        $this->assertSame(1, $autorPost->notifications()->where('type', PostCommented::class)->count());
    }

    public function test_si_el_respondido_es_el_autor_del_post_recibe_un_solo_aviso(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe($autor));

        $this->responder(User::factory()->create(), $comentario);

        $this->assertSame(1, $autor->notifications()->count());
        $this->assertSame(1, $autor->notifications()->where('type', CommentReplied::class)->count());
    }

    public function test_responderse_a_uno_mismo_no_avisa(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe($autor));

        $this->responder($autor, $comentario, 'Me corrijo: @'.$autor->username);

        $this->assertSame(0, $autor->notifications()->count());
        $this->assertSame(0, DB::table('notifications')->where('type', UserMentioned::class)->count());
    }

    public function test_el_aviso_lleva_a_la_respuesta(): void
    {
        $autorComentario = User::factory()->create();
        $comentario = $this->comentarioDe($autorComentario, $this->postDe(User::factory()->create()));
        $this->responder(User::factory()->create(), $comentario);
        $aviso = $autorComentario->notifications()->sole();

        $this->actingAs($autorComentario)->get(route('notifications.redirect', $aviso->id))
            ->assertRedirect(route('post.show', $comentario->post_id).'#comentario-'.$this->ultimo()->comment_id);
    }

    // ——— Borrar ———

    public function test_borrar_un_comentario_borra_sus_respuestas_y_lo_que_cuelga_de_ellas(): void
    {
        $autorPost = User::factory()->create();
        $post = $this->postDe($autorPost);
        $raiz = $this->comentarioDe($autorPost, $post);
        $nivel2 = $this->respuestaDe(User::factory()->create(), $raiz);
        $nivel3 = $this->respuestaDe(User::factory()->create(), $nivel2);
        $hermano = $this->comentarioDe(User::factory()->create(), $post);
        $this->votoDe(User::factory()->create(), $nivel3);
        $this->votoDe(User::factory()->create(), $hermano);
        $this->responder(User::factory()->create(), $nivel3); // avisa al autor de $nivel3

        Livewire::actingAs($autorPost)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $raiz->comment_id])
            ->call('deleteItem');

        $this->assertSame([$hermano->comment_id], Comment::pluck('comment_id')->all());
        $this->assertSame(1, Vote::where('type', 'COMMENT')->count());
        $this->assertSame(0, DB::table('notifications')->where('type', CommentReplied::class)->count());
    }

    public function test_borrar_el_post_borra_todos_sus_hilos(): void
    {
        $post = $this->postDe(User::factory()->create());
        $this->respuestaDe(User::factory()->create(), $this->comentarioDe(User::factory()->create(), $post));

        $post->delete();

        $this->assertSame(0, Comment::count());
    }

    public function test_el_aviso_de_borrar_dice_cuantas_respuestas_se_van(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $raiz = $this->comentarioDe($autor, $post);
        $this->respuestaDe(User::factory()->create(), $this->respuestaDe(User::factory()->create(), $raiz));

        $this->actingAs($autor)->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Se borrarán también sus 2 respuestas.');
    }

    // ——— Destacar ———

    public function test_solo_se_destaca_un_comentario_de_primer_nivel(): void
    {
        $autor = User::factory()->create();
        $raiz = $this->comentarioDe(User::factory()->create(), $this->postDe($autor));
        $respuesta = $this->respuestaDe(User::factory()->create(), $raiz);

        $this->assertTrue($autor->can('pin', $raiz->load('post')));
        $this->assertFalse($autor->can('pin', $respuesta->load('post')));

        Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $respuesta->comment_id])
            ->call('toggle')
            ->assertForbidden();
        $this->assertNull($respuesta->fresh()->pinned_at);
    }

    // ——— Vista y rendimiento ———

    public function test_el_hilo_se_ve_anidado_y_el_aviso_vacio_depende_del_tipo(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'debate']);
        $raiz = $this->comentarioDe(User::factory()->create(), $post);
        $respuesta = $this->respuestaDe(User::factory()->create(), $raiz);

        $html = $this->actingAs($autor)->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Responder')
            ->getContent();

        // La respuesta va dentro de la lista de respuestas, después de su comentario
        $this->assertMatchesRegularExpression(
            '/id="comentario-'.$raiz->comment_id.'".*class="comment-replies".*id="comentario-'.$respuesta->comment_id.'"/s',
            $html,
        );

        $this->get(route('post.show', $this->postDe($autor, ['kind' => 'debate'])->post_id))
            ->assertSee('Todavía nadie ha entrado al debate.');
        $this->get(route('post.show', $this->postDe($autor, ['kind' => 'faltan-jugadores', 'slots' => 4])->post_id))
            ->assertSee('Nadie ha preguntado aún por el partido.');
        $this->get(route('post.show', $this->postDe($autor, ['kind' => 'busco-rival'])->post_id))
            ->assertSee('Aún no hay respuestas al reto.');
        $this->get(route('post.show', $this->postDe($autor)->post_id))
            ->assertSee('Todavía nadie ha comentado esta crónica.');
    }

    public function test_el_detalle_con_300_comentarios_en_hilos_no_lanza_mas_consultas(): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $autores = User::factory()->count(5)->create();
        $hilos = function (int $cuantos) use ($post, $autores) {
            // Bloques de tres: un comentario, su respuesta y la respuesta a esta
            for ($i = 0; $i < $cuantos / 3; $i++) {
                $padre = null;
                foreach (range(1, 3) as $nivel) {
                    $padre = Comment::create([
                        'content' => "Nivel {$nivel}",
                        'post_id' => $post->post_id,
                        'parent_id' => $padre?->comment_id,
                        'user_id' => $autores[($i + $nivel) % 5]->id,
                        'creation_date' => now(),
                    ]);
                }
            }
        };
        $hilos(3);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', $post->post_id))->assertOk(),
            fn () => $hilos(300),
            maximo: 16,
        );
        $this->assertSame(303, Comment::where('post_id', $post->post_id)->count());
    }

    public function test_las_respuestas_van_por_orden_de_llegada_aunque_tengan_mas_votos(): void
    {
        $post = $this->postDe(User::factory()->create());
        $raiz = $this->comentarioDe(User::factory()->create(), $post);
        $primera = $this->respuestaDe(User::factory()->create(), $raiz);
        $segunda = $this->respuestaDe(User::factory()->create(), $raiz);
        $segunda->forceFill(['creation_date' => now()->addMinute()])->save();
        $this->votoDe(User::factory()->create(), $segunda);

        $hilos = Comment::hilos(Post::find($post->post_id)->comments);

        $this->assertSame([$primera->comment_id, $segunda->comment_id], $hilos->sole()->replies->pluck('comment_id')->all());
    }

    public function test_los_hilos_se_montan_en_memoria_en_el_orden_recibido(): void
    {
        $post = $this->postDe(User::factory()->create());
        $a = $this->comentarioDe(User::factory()->create(), $post);
        $b = $this->comentarioDe(User::factory()->create(), $post);
        $a1 = $this->respuestaDe(User::factory()->create(), $a);
        $a1x = $this->respuestaDe(User::factory()->create(), $a1);

        $comentarios = Post::find($post->post_id)->comments;
        $hilos = null;
        $consultas = $this->contarConsultas(function () use ($comentarios, &$hilos) {
            $hilos = Comment::hilos($comentarios);
            $hilos->each->descendantsCount();
        });
        $this->assertSame(0, $consultas, 'Montar los hilos no debe consultar la BD');

        $this->assertEqualsCanonicalizing([$a->comment_id, $b->comment_id], $hilos->pluck('comment_id')->all());
        $raiz = $hilos->firstWhere('comment_id', $a->comment_id);
        $this->assertSame([$a1->comment_id], $raiz->replies->pluck('comment_id')->all());
        $this->assertSame([$a1x->comment_id], $raiz->replies->first()->replies->pluck('comment_id')->all());
        $this->assertSame(2, $raiz->descendantsCount());
    }
}
