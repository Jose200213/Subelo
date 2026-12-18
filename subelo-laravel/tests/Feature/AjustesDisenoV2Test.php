<?php

namespace Tests\Feature;

use App\Livewire\PostFilters;
use App\Livewire\PostList;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Cabecera «Inicio», logo sin texto, fichas de deporte, fuentes, paneles y filas
class AjustesDisenoV2Test extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_el_menu_y_el_pie_dicen_inicio_y_el_h1_sigue_siendo_la_clasificacion(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('homepage'))->getContent();

        $this->assertStringContainsString('>Inicio</a>', $html);
        $this->assertStringNotContainsString('Portada', $html);
        $this->assertMatchesRegularExpression('/<h1[^>]*>\s*La clasificación\s*<\/h1>/u', $html);
    }

    public function test_el_logo_es_solo_el_icono_con_nombre_accesible(): void
    {
        foreach ([route('homepage'), route('login')] as $url) {
            $html = $this->get($url)->getContent();

            $this->assertMatchesRegularExpression('/aria-label="Súbelo, ir al inicio">\s*<svg/u', $html);
            $this->assertDoesNotMatchRegularExpression('/aria-label="Súbelo, ir al inicio">.*?<span[^>]*>Súbelo<\/span>\s*<\/a>/su', $html);
        }

        // El pie conserva el nombre
        $this->get(route('homepage'))->assertSee('<span class="display text-base text-ink">Súbelo</span>', false);
    }

    public function test_las_fichas_de_deporte_no_llevan_punto_y_se_rellenan_al_seleccionarlas(): void
    {
        $tenis = Category::firstOrCreate(['name' => 'tenis']);
        $css = $this->cssDeApp();

        $this->assertStringNotContainsString('.chip::before', $css);
        $this->assertStringNotContainsString('.filter-chip::before', $css);
        $this->assertStringContainsString(".filter-chip.cat[aria-pressed='true']", $css);

        Livewire::test(PostFilters::class)
            ->set('category', $tenis->category_id)
            ->assertSeeHtml('class="filter-chip cat cat-tenis"');
    }

    public function test_las_dos_tipografias_se_precargan_solo_en_latin(): void
    {
        $html = $this->get(route('login'))->getContent();

        $this->assertSame(2, substr_count($html, 'rel="preload" as="font" type="font/woff2" crossorigin'));
        $this->assertStringContainsString('dm-sans-latin-wght-normal', $html);
        $this->assertStringContainsString('archivo-latin-wdth-normal', $html);
        $css = $this->cssDeApp();
        $this->assertStringContainsString('font-display: fallback;', $css);
        $this->assertStringContainsString('font-display: swap;', $css);
        $this->assertSame(2, substr_count($css, '@font-face'));
        $this->assertStringNotContainsString('@fontsource-variable', file_get_contents(resource_path('js/app.js')));
    }

    public function test_en_los_paneles_rojo_solo_borra_y_ambar_sanciona(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create();

        $html = $this->actingAs($admin)->get(route('admin-panel'))->getContent();

        $this->assertStringContainsString('class="icon-btn icon-btn-danger"', $html);
        $this->assertStringContainsString('class="icon-btn icon-btn-warn"', $html);
        $this->assertStringContainsString('class="btn btn-warn"', $html);
        $this->assertStringNotContainsString('btn-primary', $html);
    }

    public function test_la_clasificacion_son_filas_sin_caja_y_el_podio_pesa_mas(): void
    {
        $autor = User::factory()->create();
        foreach (range(1, 4) as $i) {
            $this->postDe($autor, ['title' => "Crónica {$i}"]);
        }

        Livewire::test(PostList::class)
            ->assertSeeHtml('class="standings is-ranked"')
            ->assertSeeHtml('class="rank is-podium"')
            ->assertSeeHtml('class="rank "')
            ->assertDontSeeHtml('class="card');

        // Ordenado por fecha no hay posiciones ni línea de podio
        Livewire::test(PostList::class, ['sort' => 'recent'])
            ->assertSeeHtml('class="standings"')
            ->assertDontSeeHtml('class="rank');
    }

    public function test_el_perfil_publico_no_parte_el_nombre_y_separa_los_contadores(): void
    {
        $usuario = User::factory()->create(['username' => 'un_nombre_de_usuario_largo']);

        $this->get(route('users.show', $usuario->username))
            ->assertSee('truncate" title="un_nombre_de_usuario_largo"', false)
            ->assertDontSee('break-words">un_nombre', false)
            // Carta del perfil: los contadores van en su propia franja, separados del nombre
            ->assertSee('<dl class="player-card-stats">', false);
    }
}
