<?php

namespace Tests\Feature;

use App\Livewire\VoteButton;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\CommentVoted;
use App\Notifications\PostVoted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class VotoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_votar_y_quitar_el_voto_de_un_post(): void
    {
        $post = $this->postDe(User::factory()->create());
        $boton = Livewire::actingAs(User::factory()->create())->test(VoteButton::class, ['item' => $post]);

        $boton->call('voteItem')->assertSet('hasVoted', true);
        $this->assertDatabaseHas('votes', ['type' => 'POST', 'object_id' => $post->post_id]);

        $boton->call('voteItem')->assertSet('hasVoted', false);
        $this->assertSame(0, Vote::count());
    }

    public function test_votar_un_comentario_guarda_el_tipo_comment(): void
    {
        $usuario = User::factory()->create();
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe($usuario));

        Livewire::actingAs($usuario)->test(VoteButton::class, ['item' => $comentario])->call('voteItem');

        $this->assertDatabaseHas('votes', ['type' => 'COMMENT', 'object_id' => $comentario->comment_id]);
    }

    public function test_votar_varias_veces_solo_notifica_la_primera(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $boton = Livewire::actingAs(User::factory()->create())->test(VoteButton::class, ['item' => $post]);

        $boton->call('voteItem')->call('voteItem')->call('voteItem');

        $this->assertSame(1, $autor->notifications()->where('type', PostVoted::class)->count());
    }

    public function test_votos_de_personas_distintas_notifican_cada_uno(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        Livewire::actingAs(User::factory()->create())->test(VoteButton::class, ['item' => $post])->call('voteItem');
        Livewire::actingAs(User::factory()->create())->test(VoteButton::class, ['item' => $post])->call('voteItem');

        $this->assertSame(2, $autor->notifications()->count());
    }

    public function test_votar_lo_propio_no_notifica(): void
    {
        $autor = User::factory()->create();

        Livewire::actingAs($autor)->test(VoteButton::class, ['item' => $this->postDe($autor)])->call('voteItem');

        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_si_se_quita_el_voto_antes_de_procesar_la_cola_no_falla_ni_notifica(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);
        $votante = User::factory()->create();

        $votoPost = $this->votoDe($votante, $post);
        $votoComentario = $this->votoDe($votante, $comentario);
        $notificaciones = [new PostVoted($votoPost), new CommentVoted($votoComentario)];
        $votoPost->delete();
        $votoComentario->delete();

        foreach ($notificaciones as $notificacion) {
            $autor->notify($notificacion);
        }

        $this->assertSame(0, $autor->notifications()->count());
    }
}
