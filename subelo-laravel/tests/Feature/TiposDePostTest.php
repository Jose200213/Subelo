<?php

namespace Tests\Feature;

use App\Livewire\EditPost;
use App\Livewire\PostFilters;
use App\Livewire\PostList;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Etiquetas «Qué buscas» (crónica, debate, faltan jugadores, busco rival)
class TiposDePostTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_post_sin_tipo_es_una_cronica(): void
    {
        $post = $this->postDe(User::factory()->create());

        $this->assertSame('cronica', $post->kind);
        $this->assertSame('cronica', $post->fresh()->kind);
    }

    public function test_publicar_con_tipo(): void
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::actingAs(User::factory()->create())->test(SendPost::class)
            ->assertSee('¿Qué quieres publicar?')
            ->assertSee('Reto abierto a otro equipo o pareja')
            ->assertSet('form.kind', 'cronica')
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', 'busco-rival')
            ->set('form.province_id', (string) Province::deSlug('madrid')->id)
            ->set('form.title', 'Buscamos rival para el sábado')
            ->set('form.content', 'Equipo de fútbol 7, nivel medio.')
            ->call('sendPost')
            ->assertHasNoErrors();

        $this->assertSame('busco-rival', Post::sole()->kind);
        $this->assertSame('Post publicado. A por los votos.', session('flash.banner'));
    }

    public function test_un_tipo_inventado_no_se_acepta(): void
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::actingAs(User::factory()->create())->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', 'spam')
            ->set('form.title', 'Título')
            ->set('form.content', 'Texto')
            ->call('sendPost')
            ->assertHasErrors(['form.kind' => 'in']);

        $this->assertSame(0, Post::count());
    }

    public function test_editar_conserva_y_cambia_el_tipo(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'debate']);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->assertSet('form.kind', 'debate')
            ->set('form.kind', 'faltan-jugadores')
            ->set('form.slots', 4)
            // Pasar a convocatoria pide cuándo y dónde (convocatorias con calendario)
            ->set('form.match_at', now()->addDays(2)->format('Y-m-d\TH:i'))
            ->set('form.location', 'Campo municipal')
            ->call('save')
            ->assertHasErrors(['form.province_id' => 'required'])
            ->set('form.province_id', (string) Province::deSlug('madrid')->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('faltan-jugadores', $post->fresh()->kind);
        $this->assertSame(4, $post->fresh()->slots);
    }

    public function test_con_gente_apuntada_no_se_cambia_el_tipo(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'faltan-jugadores', 'slots' => 4]);
        $post->signups()->create(['user_id' => User::factory()->create()->id]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.kind', 'debate')
            ->call('save')
            ->assertHasErrors('form.kind')
            ->assertSee('Ya hay gente apuntada: no puedes cambiar el tipo de este post.');

        $this->assertSame('faltan-jugadores', $post->fresh()->kind);
        $this->assertSame(4, $post->fresh()->slots);
        $this->assertSame(1, $post->signups()->count());
    }

    public function test_con_confirmaciones_no_se_cambia_el_tipo_de_la_cronica(): void
    {
        $autor = User::factory()->create();
        $cronica = $this->postDe($autor);
        $cronica->confirmations()->create(['user_id' => User::factory()->create()->id]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $cronica])
            ->set('form.kind', 'busco-rival')
            ->call('save')
            ->assertHasErrors('form.kind');

        $this->assertSame('cronica', $cronica->fresh()->kind);
    }

    public function test_con_apuntados_se_puede_editar_lo_demas_sin_cambiar_el_tipo(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'faltan-jugadores', 'slots' => 4]);
        $post->signups()->create(['user_id' => User::factory()->create()->id]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.title', 'Nuevo título')
            ->set('form.slots', 6)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Nuevo título', $post->fresh()->title);
        $this->assertSame(6, $post->fresh()->slots);
    }

    public function test_la_ficha_sale_en_la_fila_y_el_detalle_salvo_en_las_cronicas(): void
    {
        $autor = User::factory()->create();
        $debate = $this->postDe($autor, ['title' => 'El VAR en categorías base', 'kind' => 'debate']);
        $cronica = $this->postDe($autor, ['title' => 'Crónica normal']);

        $this->get(route('homepage'))->assertOk()->assertSeeHtml('kind-chip kind-debate');
        $this->get(route('post.show', $debate->post_id))
            ->assertOk()
            ->assertSee('Debate')
            ->assertSeeHtml('kind-chip')
            ->assertSee('title="Copiar el enlace de este post"', false);
        $this->get(route('post.show', $cronica->post_id))
            ->assertOk()
            ->assertDontSeeHtml('kind-chip')
            ->assertSee('title="Copiar el enlace de esta crónica"', false);
    }

    public function test_filtrar_por_tipo_en_el_inicio(): void
    {
        $autor = User::factory()->create();
        $this->postDe($autor, ['title' => 'Crónica del derbi']);
        $this->postDe($autor, ['title' => 'Faltan dos para el pádel', 'kind' => 'faltan-jugadores']);

        Livewire::test(PostList::class)
            ->assertSee('Crónica del derbi')
            ->dispatch('filter-changed', filters: ['search' => '', 'category' => '', 'dateFrom' => '', 'dateTo' => '', 'sort' => 'votes'], kind: 'faltan-jugadores')
            ->assertSee('Faltan dos para el pádel')
            ->assertDontSee('Crónica del derbi')
            ->assertViewHas('mvp', null);
    }

    public function test_un_tipo_inventado_en_la_url_se_ignora(): void
    {
        $this->postDe(User::factory()->create(), ['title' => 'Crónica visible']);

        Livewire::test(PostList::class, ['kind' => 'nada'])->assertSee('Crónica visible');
        $this->get(route('homepage', ['kind' => 'nada']))->assertOk()->assertSee('Crónica visible');
    }

    public function test_limpiar_filtros_quita_el_tipo(): void
    {
        Livewire::test(PostFilters::class)
            ->set('kind', 'debate')
            ->assertDispatched('filter-changed', kind: 'debate')
            ->call('resetFilters')
            ->assertSet('kind', '')
            ->assertDispatched('filter-changed', kind: '');
    }

    public function test_el_filtro_del_inicio_lista_los_cuatro_tipos_en_el_desplegable(): void
    {
        $respuesta = $this->get(route('homepage'))->assertOk()
            ->assertSee('aria-controls="filtro-tipo-menu"', false)
            ->assertSee('id="filtro-tipo-menu"', false);

        foreach (Post::KINDS as $tipo) {
            $respuesta->assertSee($tipo['plural'])
                ->assertSee($tipo['descripcion']);
        }
    }
}
