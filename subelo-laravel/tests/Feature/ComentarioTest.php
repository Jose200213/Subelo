<?php

namespace Tests\Feature;

use App\Livewire\SendComment;
use App\Models\User;
use App\Notifications\PostCommented;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class ComentarioTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_comentario_vacio_se_rechaza(): void
    {
        $post = $this->postDe(User::factory()->create());

        Livewire::actingAs(User::factory()->create())
            ->test(SendComment::class, ['post' => $post])
            ->set('form.content', '   ')
            ->call('sendComment')
            ->assertHasErrors('form.content');

        $this->assertSame(0, $post->comments()->count());
    }

    public function test_comentar_avisa_al_autor_del_post(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        Livewire::actingAs(User::factory()->create())
            ->test(SendComment::class, ['post' => $post])
            ->set('form.content', "Primera línea\nSegunda línea")
            ->call('sendComment')
            ->assertHasNoErrors();

        $this->assertSame(1, $post->comments()->count());
        $this->assertSame(1, $autor->notifications()->where('type', PostCommented::class)->count());
    }

    public function test_la_notificacion_de_un_comentario_borrado_no_falla_ni_se_envia(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe($autor));
        $notificacion = new PostCommented($comentario);
        $comentario->delete();

        $autor->notify($notificacion);

        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_los_comentarios_respetan_los_saltos_de_linea(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario);
        $comentario = $this->comentarioDe($usuario, $post);
        $comentario->update(['content' => "Línea uno\nLínea dos"]);

        $html = $this->actingAs($usuario)->get(route('post.show', $post->post_id))->getContent();

        // El texto se guarda con el salto de línea y se pinta tal cual en un
        // párrafo que lo respeta (whitespace-pre-line), sin <br> ni HTML extra
        $this->assertSame("Línea uno\nLínea dos", $comentario->fresh()->content);
        $this->assertMatchesRegularExpression('/<p class="[^"]*whitespace-pre-line[^"]*">Línea uno\nLínea dos<\/p>/u', $html);
    }

    public function test_tras_comentar_vuelve_al_post(): void
    {
        $post = $this->postDe(User::factory()->create());

        $envio = Livewire::actingAs(User::factory()->create())
            ->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Hola')
            ->call('sendComment')
            ->assertHasNoErrors()
            ->assertNoRedirect();

        $comentario = $post->comments()->sole();
        $js = json_encode($envio->effects['xjs'] ?? []);
        $this->assertStringContainsString('comentario-'.$comentario->comment_id, $js);
        $this->assertStringContainsString('window.location.reload()', $js);
    }
}
