<?php

namespace Tests\Feature;

use App\Livewire\BookmarkButton;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Comportamiento en servidor del diseño y animaciones declaradas bajo movimiento permitido
class DisenoV3Test extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    // ——— Armazón: barra de pestañas del móvil, tema y atajos ———

    public function test_la_barra_de_pestanas_cambia_con_la_sesion_y_cuenta_los_avisos(): void
    {
        $visitante = $this->get(route('homepage'))->assertOk();
        $visitante->assertSee('<nav class="tabbar" aria-label="Accesos rápidos">', false)
            ->assertSeeInOrder(['class="tabbar"', 'Inicio', 'Ranking', 'Buscar', 'Entrar'], false)
            ->assertDontSee('tabbar-badge', false);
        // La pestaña de la página en la que se está va marcada
        $this->assertMatchesRegularExpression('/class="tabbar-item"\s+aria-current="page"\s*>\s*<i[^>]*><\/i>\s*Inicio/u', $visitante->getContent());

        $usuario = User::factory()->create(['username' => 'la_lectora']);
        $usuario->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'aviso', 'data' => ['message' => 'Uno']]);
        $usuario->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'aviso', 'data' => ['message' => 'Dos']]);

        $this->actingAs($usuario)->get(route('ranking'))->assertOk()
            ->assertSeeInOrder(['class="tabbar"', 'Avisos', 'tabbar-badge">2<span class="sr-only"> sin leer</span>', 'Mi perfil'], false)
            ->assertDontSee('Entrar');

        // «Mi perfil» se marca solo en el perfil propio
        $perfil = $this->actingAs($usuario)->get(route('users.show', 'la_lectora'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/class="tabbar-item"\s+aria-current="page"\s*>\s*<i[^>]*><\/i>\s*Mi perfil/u', $perfil);
    }

    public function test_el_pie_es_simetrico_sin_selector_de_tema_y_abre_los_atajos(): void
    {
        $html = $this->get(route('homepage'))->assertOk()->getContent();
        $pie = substr($html, strpos($html, '<footer'));

        $this->assertStringContainsString('El foro del deporte de barrio. Si te gusta, súbelo.', $pie);
        $this->assertStringContainsString('Hecho con Laravel y Livewire', $pie);
        $this->assertStringNotContainsString('Proyecto de portfolio', $pie);
        $this->assertStringContainsString("x-on:click=\"\$dispatch('open-shortcuts')\"", $pie);
        $this->assertStringNotContainsString('aria-label="Tema"', $pie);
        $this->assertStringNotContainsString('setTheme(', $html);
    }

    public function test_el_tema_y_la_densidad_se_aplican_antes_de_pintar(): void
    {
        foreach ([route('homepage'), route('login')] as $url) {
            $html = $this->get($url)->getContent();
            $head = substr($html, 0, strpos($html, '</head>'));

            $this->assertStringContainsString("classList.add('dark')", $head);
            $this->assertStringContainsString("localStorage.getItem('density') === 'compact'", $head);
        }
    }

    // ——— Inicio ———

    public function test_el_inicio_lleva_la_jornada_y_el_selector_de_densidad(): void
    {
        $this->travelTo('2026-11-15 12:00:00');

        $this->get(route('homepage'))->assertOk()
            ->assertSeeInOrder(['class="matchday"', 'Jornada', '<span class="score">46</span>'], false)
            ->assertSeeInOrder(['aria-label="Densidad de la lista"', 'aria-label="Vista cómoda"', 'aria-label="Vista compacta"'], false);
    }

    public function test_la_fila_marca_lo_que_esconde_la_vista_compacta_y_nombra_su_transicion(): void
    {
        $post = $this->postDe(User::factory()->create(), [
            'title' => 'Crónica con foto',
            'content' => "Texto de la crónica\n\n![Pista](https://ejemplo.com/pista.jpg)",
        ]);

        $inicio = $this->get(route('homepage'))->assertOk();
        $inicio->assertSee('class="row-title display text-ink is-podium"', false)
            ->assertSee('class="row-excerpt ', false)
            ->assertSee('class="row-cover ', false)
            ->assertSee('wire:loading.delay.block', false)
            ->assertSee('skeleton-row', false);

        // El mismo nombre de transición en la fila y en el <h1> del post: el título viaja
        $nombre = "view-transition-name: post-{$post->post_id}; view-transition-class: post-title";
        $inicio->assertSee($nombre, false);
        $detalle = $this->get(route('post.show', $post->post_id))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<h1 id="post-titulo"[^>]*style="'.preg_quote($nombre, '/').'"/', $detalle);

        // Y una sola vez por página (dos elementos con el mismo nombre anulan la transición)
        $this->assertSame(1, substr_count($inicio->getContent(), "view-transition-name: post-{$post->post_id};"));
    }

    // ——— Post ———

    public function test_el_post_lleva_progreso_de_lectura_y_copiar_enlace(): void
    {
        $post = $this->postDe(User::factory()->create());

        $this->get(route('post.show', $post->post_id))->assertOk()
            ->assertSeeInOrder(['reading-scope', 'class="reading-progress" aria-hidden="true"', 'class="reading-target'], false)
            ->assertSee('data-copy-link="'.route('post.show', $post->post_id).'"', false)
            ->assertSee('aria-label="Copiar el enlace de esta crónica"', false);
    }

    public function test_guardar_avisa_al_navegador_para_animar_y_confirmar(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        Livewire::actingAs($usuario)
            ->test(BookmarkButton::class, ['postId' => $post->post_id, 'title' => $post->title, 'bookmarked' => false])
            ->assertSee('data-saved-url="'.route('bookmarks.index').'"', false)
            ->call('toggle')
            ->assertDispatched('bookmark-changed', saved: true)
            ->call('toggle')
            ->assertDispatched('bookmark-changed', saved: false);
    }

    // ——— Ranking y perfil ———

    public function test_el_ranking_monta_el_podio_sin_cambiar_el_orden_del_html(): void
    {
        $lider = User::factory()->create(['username' => 'la_lider']);
        $segundo = User::factory()->create(['username' => 'el_segundo']);
        $postLider = $this->postDe($lider);
        $postSegundo = $this->postDe($segundo);
        foreach (User::factory()->count(6)->create() as $votante) {
            $this->votoDe($votante, $postLider);
        }
        $this->votoDe($lider, $postSegundo);

        $this->get(route('ranking'))->assertOk()
            ->assertSee('<ol class="standings is-ranked has-podium">', false)
            ->assertSeeInOrder(['data-puesto="1"', 'podium-crown', 'la_lider', 'data-countup', '>6<', 'data-puesto="2"', 'el_segundo'], false);
    }

    public function test_el_perfil_pinta_la_escalera_de_niveles(): void
    {
        $usuario = User::factory()->create(['username' => 'la_suplente']);
        $post = $this->postDe($usuario);
        foreach (User::factory()->count(12)->create() as $votante) {
            $this->votoDe($votante, $post);
        }

        $this->get(route('users.show', 'la_suplente'))->assertOk()
            ->assertSeeInOrder([
                'aria-label="Escalera de niveles"',
                '<li class="level-step is-reached">', 'Debutante', '(alcanzado)',
                '<li class="level-step is-reached is-current">', 'Suplente', '10 pts',
                '<li class="level-step">', 'Titular', '(por alcanzar)',
                'Crack', 'Leyenda', '90 pts',
            ], false);
    }

    // ——— Acceso ———

    public function test_las_contrasenas_se_pueden_ver_al_escribirlas(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('class="password-field', false)
            ->assertSee('aria-label="Mostrar la contraseña"', false);

        $this->assertSame(2, substr_count($this->get(route('register'))->getContent(), 'class="password-field'));
    }

    // ——— Movimiento ———

    public function test_todo_el_movimiento_nuevo_respeta_el_movimiento_reducido(): void
    {
        $css = $this->cssDeApp();

        // Las animaciones de interfaz solo se declaran dentro de `no-preference`…
        $inicio = strpos($css, '@media (prefers-reduced-motion: no-preference)');
        $fin = strrpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertNotFalse($inicio);
        $bloque = substr($css, $inicio, $fin - $inicio);
        $fuera = substr($css, 0, $inicio).substr($css, $fin);

        foreach (['pitch-draw', 'rise-in', 'vote-burst', 'pop-in', 'step-rise', 'level-on', 'heat-reveal', 'shimmer'] as $animacion) {
            $this->assertStringContainsString("@keyframes {$animacion}", $bloque, "Falta {$animacion} en el bloque de movimiento.");
            $this->assertDoesNotMatchRegularExpression("/animation:[^;]*\\b{$animacion}\\b/", $fuera, "{$animacion} se usa fuera de no-preference.");
        }

        // …y las transiciones de las piezas nuevas se apagan con `reduce`
        $reducido = substr($css, $fin);
        foreach (['.segmented::before', '.nav-link::after', '.toast', '.row-title a'] as $selector) {
            $this->assertStringContainsString($selector, $reducido, "Falta apagar {$selector} con movimiento reducido.");
        }

        // El JavaScript tampoco mueve nada: cada animación comprueba la preferencia
        $js = file_get_contents(resource_path('js/interacciones.js'));
        $this->assertGreaterThanOrEqual(2, substr_count($js, 'reduceMotion()'));
    }

    // ——— Colores sobrios y retoques de contraste ———

    public function test_el_mvp_y_el_podio_no_llevan_resplandores_ni_tramas(): void
    {
        $css = $this->cssDeApp();

        $this->assertStringNotContainsString('text-shadow', $css);
        $this->assertStringNotContainsString('--stadium-glow', $css);
        $this->assertStringNotContainsString('@keyframes sheen', $css);
        $this->assertDoesNotMatchRegularExpression('/\.mvp::before\s*\{[^}]*radial-gradient/', $css);
        // Ni sombras de color: las que quedan son las neutras del tema
        $this->assertDoesNotMatchRegularExpression('/box-shadow:[^;]*rgb\(94 233 181/', $css);
    }

    public function test_las_cifras_que_cuentan_dejan_la_real_a_los_lectores_de_pantalla(): void
    {
        $html = $this->blade('<x-count-up :value="131" class="score" />');

        $html->assertSee('<span class="score" data-countup="131"><span class="sr-only">131</span><span aria-hidden="true">131</span></span>', false);
    }

    public function test_la_jornada_explica_que_el_mvp_va_por_los_ultimos_siete_dias(): void
    {
        $this->get(route('homepage'))->assertOk()
            ->assertSeeInOrder(['<button type="button" class="matchday"', 'aria-controls="jornada-info"', 'id="jornada-info"', 'los últimos 7 días'], false);
    }

    public function test_los_atajos_tienen_donde_agarrarse_en_la_pagina_del_post(): void
    {
        $post = $this->postDe(User::factory()->create());

        $this->get(route('post.show', $post->post_id))->assertOk()->assertSee('data-shortcut-scope="post"', false);
    }

    public function test_las_fichas_y_el_trofeo_del_mvp_se_alinean_y_la_tira_avisa_en_movil(): void
    {
        $css = $this->cssDeApp();

        $this->assertMatchesRegularExpression('/\.matchday\s*\{[^}]*align-items:\s*center;/', $css);
        $this->assertMatchesRegularExpression('/\.mvp-label i\s*\{[^}]*--fa-display:\s*grid;/', $css);
        $this->assertMatchesRegularExpression('/\.sport-strip\s*\{[^}]*mask-image:\s*linear-gradient/', $css);
    }
}
