<?php

namespace Tests\Feature;

use App\Livewire\CommentBody;
use App\Livewire\EditPost;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class EdicionTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function suspender(User $usuario): void
    {
        Sanction::create([
            'user_id' => $usuario->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Prueba',
            'expires_at' => now()->addDay(),
        ]);
    }

    // ——— Posts ———

    public function test_el_autor_edita_su_post_y_aparece_la_marca_editado(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['title' => 'Título viejo', 'content' => 'Texto **original**']);

        // El editor Markdown arranca con el contenido actual del post
        $this->actingAs($autor)->get(route('post.edit', $post->post_id))
            ->assertOk()
            ->assertSee('data-markdown-editor="form.content">Texto **original**</textarea>', false);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.title', 'Título nuevo')
            ->set('form.content', '## Contenido nuevo')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('post.show', $post->post_id));

        $post->refresh();
        $this->assertSame('Título nuevo', $post->title);
        $this->assertNotNull($post->edited_at);
        $this->actingAs($autor)->get(route('post.show', $post->post_id))->assertSee('(editado)');
    }

    public function test_al_editar_un_post_se_aplican_las_mismas_validaciones(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.title', '')
            ->set('form.content', '')
            ->call('save')
            ->assertHasErrors(['form.title' => 'required', 'form.content' => 'required']);

        $this->assertNull($post->fresh()->edited_at);
    }

    public function test_nadie_mas_edita_un_post_ajeno_ni_moderadores_ni_admins(): void
    {
        $post = $this->postDe(User::factory()->create());

        foreach ([User::factory()->create(), User::factory()->moderator()->create(), User::factory()->admin()->create()] as $otro) {
            $this->actingAs($otro)->get(route('post.edit', $post->post_id))->assertForbidden();
            $this->actingAs($otro)->get(route('post.show', $post->post_id))
                ->assertDontSee(route('post.edit', $post->post_id));
        }
    }

    public function test_un_visitante_no_puede_abrir_la_edicion(): void
    {
        $post = $this->postDe(User::factory()->create());

        $this->get(route('post.edit', $post->post_id))->assertRedirect(route('login'));
    }

    public function test_un_suspendido_no_edita_su_post(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->suspender($autor);

        $this->actingAs($autor)->get(route('post.edit', $post->post_id))->assertForbidden();
    }

    public function test_el_autor_ve_el_boton_de_editar(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->actingAs($autor)->get(route('post.show', $post->post_id))
            ->assertSee(route('post.edit', $post->post_id));
    }

    // ——— Comentarios ———

    public function test_el_autor_edita_su_comentario(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe(User::factory()->create()));

        Livewire::actingAs($autor)->test(CommentBody::class, ['comment' => $comentario])
            ->call('startEditing')
            ->assertSet('form.content', 'Comentario')
            ->set('form.content', "Corregido\ncon dos líneas")
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('editing', false)
            ->assertSee('(editado)');

        $comentario->refresh();
        $this->assertSame("Corregido\ncon dos líneas", $comentario->content);
        $this->assertNotNull($comentario->edited_at);
    }

    public function test_un_comentario_editado_no_puede_quedar_vacio(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe($autor));

        Livewire::actingAs($autor)->test(CommentBody::class, ['comment' => $comentario])
            ->call('startEditing')
            ->set('form.content', '   ')
            ->call('save')
            ->assertHasErrors(['form.content' => 'required']);

        $this->assertSame('Comentario', $comentario->fresh()->content);
    }

    public function test_nadie_mas_edita_un_comentario_ajeno(): void
    {
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe(User::factory()->create()));

        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $otro) {
            Livewire::actingAs($otro)->test(CommentBody::class, ['comment' => $comentario])
                ->call('startEditing')
                ->assertForbidden();

            Livewire::actingAs($otro)->test(CommentBody::class, ['comment' => $comentario])
                ->set('form.content', 'Hackeado')
                ->call('save')
                ->assertForbidden();
        }

        $this->assertSame('Comentario', $comentario->fresh()->content);
    }

    public function test_un_suspendido_no_edita_su_comentario(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe($autor));
        $this->suspender($autor);

        Livewire::actingAs($autor)->test(CommentBody::class, ['comment' => $comentario])
            ->call('startEditing')
            ->assertForbidden();
    }
}
