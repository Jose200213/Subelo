<?php

namespace Tests\Feature;

use App\Livewire\EditPost;
use App\Livewire\PostFilters;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Pádel, running y «otros deportes» junto a los cinco deportes clásicos
class DeportesTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_el_seeder_crea_los_ocho_deportes_sin_duplicar(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(CategorySeeder::class);

        $this->assertSame(8, Category::count());
        $this->assertSame(
            ['baloncesto', 'balonmano', 'fútbol', 'pádel', 'running', 'tenis', 'voleibol', 'otros deportes'],
            Category::ordenadas()->pluck('name')->all(),
        );
    }

    public function test_otros_deportes_va_siempre_al_final(): void
    {
        // Creada antes que el resto y con un nombre que iría en medio por orden alfabético
        Category::create(['name' => Category::OTROS]);
        Category::create(['name' => 'voleibol']);
        Category::create(['name' => 'atletismo']);

        $this->assertSame(['atletismo', 'voleibol', 'otros deportes'], Category::ordenadas()->pluck('name')->all());
    }

    public function test_cada_deporte_tiene_clase_css_e_icono(): void
    {
        $this->assertSame('padel', Category::slugDe('pádel'));
        $this->assertSame('running', Category::slugDe('running'));
        $this->assertSame('otros', Category::slugDe(Category::OTROS));
        $this->assertSame('futbol', Category::slugDe('fútbol'));
        $this->assertSame('none', Category::slugDe(null));

        // Todos los del seeder tienen su icono y su color en app.css (claro y oscuro)
        $css = $this->cssDeApp();
        foreach (CategorySeeder::CATEGORIES as $nombre) {
            $this->assertArrayHasKey($nombre, Category::ICONOS, "Falta el icono de {$nombre}.");
            $slug = Category::slugDe($nombre);
            $this->assertStringContainsString(".cat-{$slug} { --cat-fill:", $css, "Falta el color de {$nombre}.");
            $this->assertStringContainsString(".dark .cat-{$slug} { --cat-fill:", $css, "Falta el color oscuro de {$nombre}.");
        }
    }

    public function test_los_filtros_y_la_ficha_usan_los_deportes_nuevos(): void
    {
        $this->seed(CategorySeeder::class);
        $padel = Category::where('name', 'pádel')->first();
        $this->postDe(User::factory()->create(), ['title' => 'Final del torneo de pádel', 'category_id' => $padel->category_id]);

        Livewire::test(PostFilters::class)
            ->assertSeeHtmlInOrder(['class="filter-chip cat cat-padel"', 'fa-table-tennis-paddle-ball', 'Pádel'])
            ->assertSeeHtmlInOrder(['Voleibol', 'class="filter-chip cat cat-otros"', 'fa-medal', 'Otros deportes']);

        $this->get(route('homepage'))->assertOk()->assertSee('chip cat cat-padel', false)->assertSee('Final del torneo de pádel');
    }

    public function test_se_puede_publicar_y_editar_en_un_deporte_nuevo(): void
    {
        $this->seed(CategorySeeder::class);
        $running = Category::where('name', 'running')->first();
        $otros = Category::where('name', Category::OTROS)->first();
        $autor = User::factory()->create();

        Livewire::actingAs($autor)->test(SendPost::class)
            ->assertSeeHtml('class="sport-option cat cat-running"')
            ->set('form.category_id', $running->category_id)
            ->set('form.title', 'Mi primera media maratón')
            ->set('form.content', 'Crónica de los 21 kilómetros.')
            ->call('sendPost')
            ->assertHasNoErrors();

        $post = Post::where('title', 'Mi primera media maratón')->firstOrFail();
        $this->assertSame($running->category_id, $post->category_id);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.category_id', $otros->category_id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($otros->category_id, $post->fresh()->category_id);
    }

    public function test_el_selector_de_deporte_es_un_grupo_de_radios_con_leyenda(): void
    {
        $this->seed(CategorySeeder::class);

        Livewire::actingAs(User::factory()->create())->test(SendPost::class)
            ->assertSeeHtmlInOrder(['<fieldset>', '<legend', 'Deporte', 'type="radio"', 'name="postCategory"'])
            ->call('sendPost')
            ->assertHasErrors(['form.category_id' => 'required']);
    }
}
