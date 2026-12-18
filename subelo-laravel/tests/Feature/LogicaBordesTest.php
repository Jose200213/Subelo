<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LogicaBordesTest extends TestCase
{
    use RefreshDatabase;

    public function test_buscador_de_inicio_escapa_comodines_like(): void
    {
        $autor = User::factory()->create(['username' => 'raul_campo']);
        $deporte = Category::create(['name' => 'Fútbol']);

        Post::create([
            'title' => 'Victoria al 100% en la liga',
            'content' => 'Partido con remontada.',
            'category_id' => $deporte->category_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);

        Post::create([
            'title' => 'Entreno normal sin simbolos',
            'content' => 'Sesión tranquila de pases.',
            'category_id' => $deporte->category_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);

        Livewire::test(PostList::class)
            ->set('search', '%')
            ->assertSee('Victoria al 100% en la liga')
            ->assertDontSee('Entreno normal sin simbolos');

        Livewire::test(PostList::class)
            ->set('search', '_')
            ->assertSee('Victoria al 100% en la liga') // autor raul_campo contiene _
            ->assertSee('Entreno normal sin simbolos');

        Livewire::test(PostList::class)
            ->set('search', '___')
            ->assertDontSee('Victoria al 100% en la liga')
            ->assertDontSee('Entreno normal sin simbolos');
    }

    public function test_parametros_url_invalidos_no_producen_errores_500(): void
    {
        $autor = User::factory()->create();
        $deporte = Category::create(['name' => 'Tenis']);
        $post = Post::create([
            'title' => 'Set de desempate',
            'content' => 'Buen partido en pista rápida.',
            'category_id' => $deporte->category_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);

        $this->get('/?dateFrom=basura&dateTo=2026-99-99&category=abc&sort=inventado&feed=inventado&kind=inventado&page=-1')
            ->assertOk()
            ->assertSee('Set de desempate');

        $this->get('/?page=9999')->assertOk();
        $this->get('/post/no-numerico')->assertNotFound();
        $this->get('/post/12abc')->assertNotFound();
        $this->get('/post/no-numerico/calendario.ics')->assertNotFound();
        $this->get('/post/'.$post->post_id.'?orden=inventado')->assertOk();
        $this->get('/ranking?vista=inventada')->assertOk();
        $this->get('/mapa/provincia/no-existe-jamas')->assertNotFound();
        $this->get('/temporadas/2026-99')->assertNotFound();
    }
}
