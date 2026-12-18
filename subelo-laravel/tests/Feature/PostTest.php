<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class PostTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_usuario_crea_un_post(): void
    {
        $usuario = User::factory()->create();
        $categoria = Category::create(['name' => 'tenis']);

        Livewire::actingAs($usuario)
            ->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.title', 'Mi primer post')
            ->set('form.content', '**Hola** foro')
            ->call('sendPost')
            ->assertHasNoErrors()
            ->assertRedirect(route('homepage'));

        $this->assertDatabaseHas('posts', ['title' => 'Mi primer post', 'user_id' => $usuario->id]);
    }

    public function test_un_post_incompleto_muestra_todos_los_errores(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(SendPost::class)
            ->call('sendPost')
            ->assertHasErrors(['form.category_id', 'form.title', 'form.content'])
            ->assertSee('El título es obligatorio.')
            ->assertSee('El contenido es obligatorio.')
            ->assertSee('Debes seleccionar una categoría.');

        $this->assertSame(0, Post::count());
    }

    public function test_mis_posts_muestra_la_paginacion(): void
    {
        $usuario = User::factory()->create();
        for ($i = 1; $i <= 11; $i++) {
            $this->postDe($usuario, ['title' => "Post $i"]);
        }

        $this->actingAs($usuario)
            ->get(route('posts.mine'))
            ->assertOk()
            ->assertSee('page=2', false);
    }

    public function test_se_puede_ordenar_por_mas_recientes(): void
    {
        $usuario = User::factory()->create();
        $votado = $this->postDe($usuario, ['title' => 'Antiguo y votado', 'creation_date' => now()->subDays(3)]);
        $this->postDe($usuario, ['title' => 'Nuevo sin votos', 'creation_date' => now()]);
        $this->votoDe(User::factory()->create(), $votado);

        // La lista llega paginada a la vista (ya no es una propiedad pública del componente)
        $porVotos = Livewire::actingAs($usuario)->test(PostList::class)->viewData('posts')->pluck('title')->all();
        $recientes = Livewire::actingAs($usuario)->test(PostList::class, ['sort' => 'recent'])->viewData('posts')->pluck('title')->all();

        $this->assertSame(['Antiguo y votado', 'Nuevo sin votos'], $porVotos);
        $this->assertSame(['Nuevo sin votos', 'Antiguo y votado'], $recientes);
    }
}
