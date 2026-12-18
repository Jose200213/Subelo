<?php

namespace Tests\Feature;

use App\Actions\Comments\PinComment;
use App\Livewire\PinCommentButton;
use App\Models\Comment;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Reputacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// El autor del post destaca un comentario de primer nivel
class ComentarioDestacadoTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_el_autor_destaca_un_comentario_y_sale_el_primero(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $votado = $this->comentarioDe(User::factory()->create(), $post);
        $this->votoDe(User::factory()->create(), $votado);
        $tranquilo = $this->comentarioDe(User::factory()->create(), $post);
        $tranquilo->update(['content' => 'El comentario que el autor quiere destacar']);

        Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $tranquilo->comment_id])
            ->assertSee('Destacar')
            ->call('toggle')
            ->assertHasNoErrors();

        $this->assertNotNull($tranquilo->fresh()->pinned_at);

        $html = $this->actingAs($autor)->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Destacado por el autor')
            ->assertSee('Quitar destacado')
            ->getContent();

        // Arriba del todo, aunque el otro tenga más votos
        $this->assertLessThan(
            strpos($html, 'id="comentario-'.$votado->comment_id.'"'),
            strpos($html, 'id="comentario-'.$tranquilo->comment_id.'"'),
        );
    }

    public function test_destacar_lleva_al_comentario_y_quitarlo_limpia_el_ancla(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe($autor));
        $ancla = 'comentario-'.$comentario->comment_id;

        $boton = Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $comentario->comment_id])
            ->call('toggle');
        $alDestacar = json_encode($boton->effects['xjs'] ?? []);
        $this->assertStringContainsString($ancla, $alDestacar);
        $this->assertStringNotContainsString('replaceState', $alDestacar);

        $boton = Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $comentario->comment_id, 'pinned' => true])
            ->call('toggle');
        $alQuitar = json_encode($boton->effects['xjs'] ?? []);
        $this->assertNull($comentario->fresh()->pinned_at);
        $this->assertStringContainsString('replaceState', $alQuitar);
        $this->assertStringNotContainsString($ancla, $alQuitar);
    }

    public function test_solo_hay_un_destacado_por_post(): void
    {
        $post = $this->postDe(User::factory()->create());
        $primero = $this->comentarioDe(User::factory()->create(), $post);
        $segundo = $this->comentarioDe(User::factory()->create(), $post);
        $otroPost = $this->postDe(User::factory()->create());
        $deOtroPost = $this->comentarioDe(User::factory()->create(), $otroPost);

        app(PinComment::class)->pin($deOtroPost);
        app(PinComment::class)->pin($primero);
        app(PinComment::class)->pin($segundo);

        $this->assertNull($primero->fresh()->pinned_at);
        $this->assertNotNull($segundo->fresh()->pinned_at);
        // El de otro post no se toca
        $this->assertNotNull($deOtroPost->fresh()->pinned_at);
    }

    public function test_quitar_el_destacado(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe($autor));
        app(PinComment::class)->pin($comentario);

        Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $comentario->comment_id, 'pinned' => true])
            ->assertSee('Quitar destacado')
            ->call('toggle');

        $this->assertNull($comentario->fresh()->pinned_at);
    }

    public function test_nadie_mas_puede_destacar(): void
    {
        $post = $this->postDe(User::factory()->create());
        $comentarista = User::factory()->create();
        $comentario = $this->comentarioDe($comentarista, $post);

        foreach ([$comentarista, User::factory()->create(), User::factory()->admin()->create()] as $usuario) {
            Livewire::actingAs($usuario)->test(PinCommentButton::class, ['commentId' => $comentario->comment_id])
                ->call('toggle')
                ->assertForbidden();
        }

        $this->assertNull($comentario->fresh()->pinned_at);

        $this->actingAs($comentarista)->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertDontSee('fa-thumbtack', false);
    }

    public function test_un_autor_suspendido_no_destaca(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe($autor));
        Sanction::create([
            'user_id' => $autor->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'x',
            'expires_at' => now()->addDay(),
        ]);

        Livewire::actingAs($autor)->test(PinCommentButton::class, ['commentId' => $comentario->comment_id])
            ->call('toggle')
            ->assertForbidden();
    }

    public function test_destacar_no_da_puntos(): void
    {
        $autor = User::factory()->create();
        $comentarista = User::factory()->create();
        $comentario = $this->comentarioDe($comentarista, $this->postDe($autor));
        $antes = Reputacion::de($comentarista)->puntos;

        app(PinComment::class)->pin($comentario);

        $this->assertSame($antes, Reputacion::de($comentarista->fresh())->puntos);
    }

    public function test_borrar_el_destacado_lo_quita_sin_romper_el_post(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe(User::factory()->create(), $post);
        app(PinComment::class)->pin($comentario);

        $comentario->delete();

        $this->get(route('post.show', $post->post_id))->assertOk()->assertDontSee('Destacado por el autor');
        $this->assertSame(0, Comment::count());
    }

    public function test_el_detalle_no_lanza_mas_consultas_con_mas_comentarios_para_el_autor(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        app(PinComment::class)->pin($this->comentarioDe(User::factory()->create(), $post));

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($autor)->get(route('post.show', $post->post_id))->assertOk(),
            fn () => collect(range(1, 5))->each(fn () => $this->comentarioDe(User::factory()->create(), $post)),
        );
    }
}
