<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Lo que el servidor decide de las animaciones de entrada (el movimiento en sí se comprueba en el navegador)
class AnimacionesTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_las_filas_del_inicio_solo_llevan_la_entrada_en_la_carga_inicial(): void
    {
        $post = $this->postDe(User::factory()->create(), ['title' => 'Crónica']);

        // Carga de la página: la lista lleva data-entering
        $this->get(route('homepage'))->assertOk()->assertSee('data-entering', false);

        // Actualizaciones de Livewire (filtrar, ordenar, paginar): ya no
        Livewire::test(PostList::class)
            ->assertSee('data-entering', false)
            ->set('category', (string) $post->category_id)
            ->assertSee('Crónica')
            ->assertDontSee('data-entering', false)
            ->set('category', '')
            ->assertDontSee('data-entering', false)
            ->set('sort', 'recent')
            ->assertDontSee('data-entering', false);
    }

    public function test_las_demas_listas_de_posts_no_llevan_la_entrada(): void
    {
        $autor = User::factory()->create();
        $this->postDe($autor);

        $this->get(route('users.show', $autor->username))->assertOk()->assertDontSee('data-entering', false);
        $this->actingAs($autor)->get(route('posts.mine'))->assertOk()->assertDontSee('data-entering', false);
    }

    public function test_las_pantallas_de_acceso_llevan_la_entrada_del_formulario(): void
    {
        foreach (['login', 'register'] as $ruta) {
            $this->get(route($ruta))->assertOk()->assertSee('auth-enter', false);
        }
    }

    public function test_la_transicion_entre_paginas_se_activa_en_el_head_y_respeta_el_movimiento_reducido(): void
    {
        foreach ([route('homepage'), route('login')] as $url) {
            $html = $this->get($url)->getContent();
            $head = substr($html, 0, strpos($html, '</head>'));

            $this->assertMatchesRegularExpression(
                '/@media \(prefers-reduced-motion: no-preference\) \{\s*@view-transition \{ navigation: auto; \}/',
                $head,
            );
        }
    }

    public function test_el_css_apaga_todas_las_entradas_con_movimiento_reducido(): void
    {
        $css = $this->cssDeApp();
        $reducido = substr($css, strrpos($css, '@media (prefers-reduced-motion: reduce)'));

        foreach (['.standings[data-entering] > .post-row', '.level-progress-fill', '.medal .medal-icon', '.auth-enter'] as $selector) {
            $this->assertStringContainsString($selector, $reducido, "Falta apagar {$selector} con movimiento reducido.");
        }
        $this->assertStringContainsString('animation: none !important', $reducido);

        // Ninguna animación de entrada pasa de 400 ms
        preg_match_all('/animation: (?:row-in|progress-fill|medal-pop|auth-in) (\d+)ms/', $css, $duraciones);
        $this->assertCount(4, $duraciones[1]);
        $this->assertLessThanOrEqual(400, max(array_map('intval', $duraciones[1])));
    }
}
