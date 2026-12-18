<?php

namespace Tests\Feature;

use App\Livewire\DeleteItem;
use App\Livewire\PostFilters;
use App\Livewire\VoteButton;
use App\Models\Category;
use App\Models\User;
use App\Models\Vote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Casos límite de filtros, ordenación y validaciones
class PulidoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    // ——— Punto 3: post sin categoría ———

    public function test_un_post_sin_categoria_no_rompe_las_vistas(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario, ['title' => 'Huérfano de categoría']);
        Category::query()->delete(); // la FK pone category_id a NULL

        $this->assertNull($post->fresh()->category_id);
        $this->actingAs($usuario)->get('/')->assertOk()->assertSee('Sin categoría');
        $this->get(route('post.show', $post->post_id))->assertOk()->assertSee('Sin categoría');
        $this->get(route('posts.mine'))->assertOk();
    }

    // ——— Punto 4: votos repetidos por doble clic o dos pestañas ———

    public function test_un_voto_duplicado_por_carrera_no_da_error(): void
    {
        $votante = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        // Simula otra pestaña que guarda el mismo voto justo antes que nosotros
        Vote::creating(function (Vote $vote) {
            DB::table('votes')->insertOrIgnore([
                'user_id' => $vote->user_id,
                'type' => $vote->type,
                'object_id' => $vote->object_id,
                'value' => 1,
            ]);
        });

        Livewire::actingAs($votante)
            ->test(VoteButton::class, ['item' => $post])
            ->call('voteItem')
            ->assertSet('hasVoted', true);

        $this->assertSame(1, Vote::count());
    }

    public function test_el_boton_de_votar_se_deshabilita_mientras_se_procesa(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(VoteButton::class, ['item' => $this->postDe(User::factory()->create())])
            ->assertSeeHtml('wire:loading.attr="disabled"');
    }

    // ——— Punto 5: a dónde se vuelve tras borrar ———

    public function test_borrar_un_post_desde_mis_posts_vuelve_a_mis_posts(): void
    {
        $usuario = User::factory()->create();
        $this->postDe($usuario);

        // La página "Mis posts" monta el botón de borrar con su URL de vuelta
        $this->actingAs($usuario)->get(route('posts.mine'))
            ->assertSee('redirectTo&quot;:&quot;'.str_replace('/', '\/', route('posts.mine')), false);
    }

    public function test_borrar_respeta_la_url_de_vuelta_y_si_no_va_a_la_portada(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario);
        $otro = $this->postDe($usuario);

        Livewire::actingAs($usuario)
            ->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id, 'redirectTo' => route('posts.mine')])
            ->call('deleteItem')
            ->assertRedirect(route('posts.mine'));

        Livewire::actingAs($usuario)
            ->test(DeleteItem::class, ['type' => 'post', 'postId' => $otro->post_id])
            ->call('deleteItem')
            ->assertRedirect(route('homepage'));
    }

    public function test_borrar_un_comentario_vuelve_a_su_post(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario);
        $comentario = $this->comentarioDe($usuario, $post);

        Livewire::actingAs($usuario)
            ->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentario->comment_id])
            ->call('deleteItem')
            ->assertRedirect(route('post.show', $post->post_id));
    }

    // ——— Punto 6: username vacío o ausente en el perfil ———

    public function test_el_perfil_exige_username_aunque_no_llegue(): void
    {
        $this->actingAs($usuario = User::factory()->create(['username' => 'original']));

        foreach ([['username' => ''], []] as $extra) {
            Livewire::test(UpdateProfileInformationForm::class)
                ->set('state', ['name' => 'Otro', 'email' => $usuario->email] + $extra)
                ->call('updateProfileInformation')
                ->assertHasErrors(['username' => 'required']);
        }

        $this->assertSame('original', $usuario->fresh()->username);
    }

    // ——— Punto 7: role fuera de la asignación masiva ———

    public function test_role_no_se_puede_asignar_en_masa(): void
    {
        $usuario = User::create([
            'name' => 'Intruso',
            'username' => 'intruso',
            'email' => 'intruso@example.com',
            'password' => 'password',
            'role' => 'ADMIN',
        ]);

        $this->assertSame('USER', $usuario->fresh()->role);
    }

    public function test_el_seeder_sigue_creando_el_admin_de_demo(): void
    {
        $this->seed(\Database\Seeders\UserSeeder::class);

        $this->assertSame('ADMIN', User::where('email', 'admin@admin.com')->value('role'));
    }

    public function test_el_registro_siempre_crea_usuarios_user(): void
    {
        $this->post('/register', [
            'name' => 'Persona',
            'username' => 'persona',
            'email' => 'persona@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'ADMIN',
        ]);

        $this->assertSame('USER', User::where('username', 'persona')->value('role'));
    }

    // ——— Punto 8d: componente de filtros ———

    public function test_cambiar_el_orden_avisa_a_la_lista(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(PostFilters::class)
            ->set('sort', 'recent')
            ->assertDispatched('filter-changed', fn ($nombre, $params) => $params['filters']['sort'] === 'recent');
    }

    public function test_limpiar_filtros_los_deja_por_defecto(): void
    {
        Livewire::actingAs(User::factory()->create())
            ->test(PostFilters::class)
            ->set('search', 'final')
            ->set('category', '3')
            ->set('dateFrom', '2026-01-01')
            ->set('sort', 'recent')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSet('category', '')
            ->assertSet('dateFrom', '')
            ->assertSet('sort', 'votes')
            ->assertDispatched('filter-changed', fn ($nombre, $params) => $params['filters'] === [
                'search' => '', 'category' => '', 'dateFrom' => '', 'dateTo' => '', 'sort' => 'votes',
            ]);
    }
}
