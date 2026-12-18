<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Comportamientos del rediseño que no deben perderse: estados vacíos, errores sin duplicar,
// acciones discretas y el marcador de votos
class DisenoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_la_portada_sin_posts_muestra_su_estado_vacio(): void
    {
        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('Aún no hay posts');
    }

    public function test_sin_resultados_con_filtros_muestra_otro_mensaje(): void
    {
        $this->postDe(User::factory()->create(), ['title' => 'Crónica del derbi']);

        Livewire::test(PostList::class, ['search' => 'no-existe-nada-asi'])
            ->assertSee('No se encontraron posts con los filtros aplicados')
            ->assertDontSee('Aún no hay posts');
    }

    public function test_la_posicion_solo_se_muestra_al_ordenar_por_votos(): void
    {
        $this->postDe(User::factory()->create());

        Livewire::test(PostList::class)->assertSee('en la clasificación');
        Livewire::test(PostList::class, ['sort' => 'recent'])->assertDontSee('en la clasificación');
    }

    public function test_los_errores_del_registro_salen_una_sola_vez(): void
    {
        User::factory()->create(['username' => 'repetido']);

        $html = $this->followingRedirects()
            ->from(route('register'))
            ->post(route('register'), [
                'name' => 'Ana',
                'username' => 'repetido',
                'email' => 'nueva@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertOk()
            ->getContent();

        $mensaje = __('validation.unique', ['attribute' => __('validation.attributes.username')]);
        $this->assertSame(1, substr_count($html, e($mensaje)), 'El error del username debe salir una sola vez.');
    }

    public function test_el_error_del_login_sale_una_sola_vez(): void
    {
        $html = $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), ['email' => 'nadie@example.com', 'password' => 'mala'])
            ->getContent();

        $this->assertSame(1, substr_count($html, e(__('auth.failed'))));
    }

    public function test_el_autor_tiene_editar_y_borrar_recogidos_en_el_menu_de_acciones(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['title' => 'Mi crónica']);

        $this->actingAs($autor)->get(route('homepage'))
            ->assertOk()
            ->assertSee('Más acciones para «Mi crónica»', false)
            ->assertSee(route('post.edit', $post->post_id))
            ->assertSee('Eliminar')
            // Sigue habiendo confirmación antes de borrar
            ->assertSee('¿Eliminar el post?');
    }

    public function test_quien_no_puede_hacer_nada_no_ve_el_menu_de_acciones(): void
    {
        $this->postDe(User::factory()->create(), ['title' => 'Crónica ajena']);

        $this->get(route('homepage'))->assertDontSee('Más acciones para');
    }

    public function test_el_marcador_indica_si_ya_se_ha_votado(): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $this->votoDe($lector, $post);

        $this->actingAs($lector)->get(route('homepage'))
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('Quitar mi voto');
    }

    public function test_los_comentarios_muestran_autor_enlazado_fecha_y_marca_de_editado(): void
    {
        $autor = User::factory()->create(['username' => 'comentarista']);
        $post = $this->postDe(User::factory()->create());
        $comentario = $this->comentarioDe($autor, $post);
        $comentario->forceFill(['edited_at' => now()])->save();

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSeeText('1 comentario')
            ->assertSee(route('users.show', 'comentarista'))
            ->assertSee('datetime="', false)
            ->assertSee('(editado)')
            ->assertSee('id="comentario-'.$comentario->comment_id.'"', false);
    }
}
