<?php

namespace Tests\Feature;

use App\Livewire\SendComment;
use App\Livewire\VoteButton;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Un visitante sin sesión puede leer la portada y los posts, pero no votar ni comentar
// (la portada pública tiene sus tests en PortadaPublicaTest)
class VisitanteTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_visitante_puede_leer_un_post_y_sus_comentarios(): void
    {
        $autor = User::factory()->create(['username' => 'autora_ana']);
        $post = $this->postDe($autor, ['title' => 'Final de Copa']);
        $this->comentarioDe(User::factory()->create(), $post);

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Final de Copa')
            ->assertSee('Comentario')
            ->assertSee('alt="autora_ana"', false)
            ->assertDontSee('wire:submit.prevent="sendComment"', false)
            ->assertSee(route('login'));
    }

    public function test_tras_iniciar_sesion_desde_un_post_vuelve_a_ese_post(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        $this->get(route('post.show', $post->post_id))->assertOk();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(route('post.show', $post->post_id));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_resto_de_la_web_sigue_exigiendo_login(): void
    {
        $this->get(route('posts.mine'))->assertRedirect(route('login'));
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_un_visitante_no_puede_votar(): void
    {
        $post = $this->postDe(User::factory()->create());

        Livewire::test(VoteButton::class, ['item' => $post])
            ->call('voteItem')
            ->assertRedirect(route('login'));

        $this->assertSame(0, $post->votes()->count());
    }

    public function test_un_visitante_no_puede_comentar(): void
    {
        $post = $this->postDe(User::factory()->create());

        Livewire::test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Hola')
            ->call('sendComment')
            ->assertRedirect(route('login'));

        $this->assertSame(0, $post->comments()->count());
    }

    public function test_el_alt_del_avatar_es_el_username_del_autor_y_no_el_del_usuario_actual(): void
    {
        $autor = User::factory()->create(['username' => 'autora_ana']);
        $lector = User::factory()->create(['username' => 'lector_luis', 'name' => 'Luis Nombre Real']);
        $post = $this->postDe($autor);

        $html = $this->actingAs($lector)->get(route('post.show', $post->post_id))->getContent();

        // Avatares de autor (data-author-avatar): siempre el username del autor
        $this->assertMatchesRegularExpression('/<img[^>]*alt="autora_ana"[^>]*data-author-avatar/', $html);
        $this->assertDoesNotMatchRegularExpression('/<img[^>]*alt="lector_luis"[^>]*data-author-avatar/', $html);

        // El avatar del menú es el del lector, con su username y nunca su nombre real
        $this->assertStringContainsString('alt="lector_luis"', $html);
        $this->assertStringNotContainsString('alt="Luis Nombre Real"', $html);
        $this->assertStringNotContainsString('Luis Nombre Real', $html);
    }
}
