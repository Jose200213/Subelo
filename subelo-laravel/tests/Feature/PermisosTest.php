<?php

namespace Tests\Feature;

use App\Livewire\ChangeRole;
use App\Livewire\DeleteItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\DeleteUserForm;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function borrar(User $actor, array $params)
    {
        return Livewire::actingAs($actor)->test(DeleteItem::class, $params)->call('deleteItem');
    }

    // ——— Ataque S1: propiedades bloqueadas ———

    public function test_las_propiedades_de_delete_item_no_se_pueden_cambiar_desde_el_cliente(): void
    {
        $usuario = User::factory()->create();
        $propio = $this->postDe($usuario);
        $ajeno = $this->postDe(User::factory()->create());

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($usuario)
            ->test(DeleteItem::class, ['type' => 'post', 'postId' => $propio->post_id])
            ->set('postId', $ajeno->post_id);
    }

    // ——— USER ———

    public function test_un_usuario_borra_su_propio_post_y_comentario(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario);
        $comentario = $this->comentarioDe($usuario, $post);

        $this->borrar($usuario, ['type' => 'comment', 'commentId' => $comentario->comment_id])->assertRedirect();
        $this->borrar($usuario, ['type' => 'post', 'postId' => $post->post_id])->assertRedirect();

        $this->assertNull($comentario->fresh());
        $this->assertNull($post->fresh());
    }

    public function test_un_usuario_no_borra_posts_comentarios_ni_usuarios_ajenos(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();
        $post = $this->postDe($otro);
        $comentario = $this->comentarioDe($otro, $post);

        $this->borrar($usuario, ['type' => 'post', 'postId' => $post->post_id])->assertForbidden();
        $this->borrar($usuario, ['type' => 'comment', 'commentId' => $comentario->comment_id])->assertForbidden();
        $this->borrar($usuario, ['type' => 'user', 'userId' => $otro->id])->assertForbidden();

        $this->assertNotNull($post->fresh());
        $this->assertNotNull($comentario->fresh());
        $this->assertNotNull($otro->fresh());
    }

    public function test_un_usuario_no_puede_cambiar_roles(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();

        Livewire::actingAs($usuario)
            ->test(ChangeRole::class, ['user' => $otro])
            ->call('updateRole', 'ADMIN')
            ->assertForbidden();

        $this->assertSame('USER', $otro->fresh()->role);
    }

    // ——— MODERATOR ———

    public function test_un_moderador_borra_posts_y_comentarios_de_usuarios(): void
    {
        $moderador = User::factory()->moderator()->create();
        $post = $this->postDe(User::factory()->create());
        $comentario = $this->comentarioDe(User::factory()->create(), $post);

        $this->borrar($moderador, ['type' => 'comment', 'commentId' => $comentario->comment_id])->assertRedirect();
        $this->borrar($moderador, ['type' => 'post', 'postId' => $post->post_id])->assertRedirect();

        $this->assertNull($post->fresh());
    }

    public function test_un_moderador_no_borra_lo_de_admins_u_otros_moderadores_ni_usuarios(): void
    {
        $moderador = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();
        $otroModerador = User::factory()->moderator()->create();
        $postAdmin = $this->postDe($admin);
        $postModerador = $this->postDe($otroModerador);
        $comentarioAdmin = $this->comentarioDe($admin, $postAdmin);

        $this->borrar($moderador, ['type' => 'post', 'postId' => $postAdmin->post_id])->assertForbidden();
        $this->borrar($moderador, ['type' => 'post', 'postId' => $postModerador->post_id])->assertForbidden();
        $this->borrar($moderador, ['type' => 'comment', 'commentId' => $comentarioAdmin->comment_id])->assertForbidden();
        $this->borrar($moderador, ['type' => 'user', 'userId' => User::factory()->create()->id])->assertForbidden();

        $this->assertNotNull($postAdmin->fresh());
        $this->assertNotNull($postModerador->fresh());
    }

    // ——— ADMIN ———

    public function test_un_admin_borra_cualquier_post_y_usuarios(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $post = $this->postDe($moderador);

        $this->borrar($admin, ['type' => 'post', 'postId' => $post->post_id])->assertRedirect();
        $this->borrar($admin, ['type' => 'user', 'userId' => $moderador->id])->assertRedirect();

        $this->assertNull($post->fresh());
        $this->assertNull($moderador->fresh());
    }

    public function test_un_admin_puede_bajar_de_rol_y_borrar_a_otro_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $otroAdmin = User::factory()->admin()->create();
        $tercerAdmin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(ChangeRole::class, ['user' => $otroAdmin])
            ->call('updateRole', 'USER');
        $this->assertSame('USER', $otroAdmin->fresh()->role);

        $this->borrar($admin, ['type' => 'user', 'userId' => $tercerAdmin->id])->assertRedirect();
        $this->assertNull($tercerAdmin->fresh());
    }

    public function test_un_admin_no_puede_borrarse_ni_cambiarse_el_rol_desde_el_panel(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();

        $this->borrar($admin, ['type' => 'user', 'userId' => $admin->id])->assertForbidden();

        Livewire::actingAs($admin)
            ->test(ChangeRole::class, ['user' => $admin])
            ->call('updateRole', 'USER')
            ->assertForbidden();

        $this->assertSame('ADMIN', $admin->fresh()->role);
    }

    public function test_el_ultimo_admin_no_se_puede_borrar_ni_bajar_de_rol(): void
    {
        $ultimoAdmin = User::factory()->admin()->create();

        $this->assertFalse($ultimoAdmin->can('delete', $ultimoAdmin));
        $this->assertFalse($ultimoAdmin->can('updateRole', $ultimoAdmin));

        // Tampoco desde "Eliminar cuenta" del perfil (Jetstream)
        Livewire::actingAs($ultimoAdmin)
            ->test(DeleteUserForm::class)
            ->set('password', 'password')
            ->call('deleteUser')
            ->assertHasErrors('password');

        $this->assertNotNull($ultimoAdmin->fresh());
    }

    public function test_borrar_algo_que_ya_no_existe_no_da_error(): void
    {
        $admin = User::factory()->admin()->create();

        $this->borrar($admin, ['type' => 'post', 'postId' => 999])->assertRedirect();
        $this->borrar($admin, ['type' => 'comment', 'commentId' => 999])->assertRedirect();
        $this->borrar($admin, ['type' => 'user', 'userId' => 999])->assertRedirect();
    }

    // ——— Rutas de prueba eliminadas ———

    public function test_las_rutas_de_prueba_ya_no_existen(): void
    {
        foreach (['/test', '/test-relations', '/test-notification', '/test-post-delete'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
    }
}
