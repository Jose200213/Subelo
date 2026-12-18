<?php

namespace Tests\Feature;

use App\Livewire\QuickSearch;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Búsqueda rápida (Ctrl K): órdenes de navegación y, al escribir, crónicas y usuarios
class BusquedaRapidaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_esta_en_las_paginas_del_foro_tambien_para_visitantes(): void
    {
        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('aria-label="Búsqueda rápida"', false)
            ->assertSee('role="combobox"', false)
            ->assertSee('Atajos de teclado');

        // Las pantallas de acceso no la llevan
        $this->get(route('login'))->assertOk()->assertDontSee('aria-label="Búsqueda rápida"', false);
    }

    public function test_sin_escribir_no_consulta_la_base_de_datos(): void
    {
        $this->postDe(User::factory()->create(), ['title' => 'Crónica del derbi']);

        $consultas = $this->contarConsultas(fn () => Livewire::test(QuickSearch::class)->set('q', 'c'));

        $this->assertSame(0, $consultas, 'Con menos de dos letras no se busca.');
    }

    public function test_encuentra_cronicas_por_titulo_y_usuarios_por_nombre(): void
    {
        $autora = User::factory()->create(['username' => 'derbi_fan']);
        $post = $this->postDe($autora, ['title' => 'Crónica del derbi']);
        $this->postDe($autora, ['title' => 'Triple sobre la bocina']);

        Livewire::test(QuickSearch::class)
            ->set('q', 'derbi')
            ->assertSee('Crónica del derbi')
            ->assertSee('href="'.route('post.show', $post->post_id).'"', false)
            ->assertSee('href="'.route('users.show', 'derbi_fan').'"', false)
            ->assertDontSee('Triple sobre la bocina')
            // Y ofrece seguir buscando dentro del texto, en el Inicio
            ->assertSee('href="'.route('homepage', ['search' => 'derbi']).'"', false);
    }

    public function test_sin_resultados_lo_dice(): void
    {
        Livewire::test(QuickSearch::class)
            ->set('q', 'nadie-escribio-esto')
            ->assertSee('Ninguna crónica lleva «nadie-escribio-esto» en el título.');
    }

    public function test_los_comodines_se_buscan_como_texto(): void
    {
        $autor = User::factory()->create(['username' => 'autor_normal']);
        $this->postDe($autor, ['title' => 'Ganamos al 100% de intensidad']);
        $this->postDe($autor, ['title' => 'Otra crónica cualquiera']);

        Livewire::test(QuickSearch::class)
            ->set('q', '100%')
            ->assertSee('Ganamos al 100% de intensidad')
            ->assertDontSee('Otra crónica cualquiera');

        // «%%» no es «cualquier cosa»: ningún título lleva dos signos seguidos
        Livewire::test(QuickSearch::class)
            ->set('q', '%%')
            ->assertDontSee('Otra crónica cualquiera')
            ->assertDontSee('autor_normal');
    }

    public function test_no_ensena_usuarios_baneados(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'la_admin']);
        $baneado = User::factory()->create(['username' => 'tramposo_uno']);
        User::factory()->create(['username' => 'tramposo_dos']);
        Sanction::create([
            'user_id' => $baneado->id,
            'moderator_id' => $admin->id,
            'sanction_type' => 'BAN',
            'reason' => 'Trampas',
        ]);

        Livewire::test(QuickSearch::class)
            ->set('q', 'tramposo')
            ->assertSee('tramposo_dos')
            ->assertDontSee('tramposo_uno');
    }

    public function test_las_ordenes_dependen_de_la_sesion(): void
    {
        Livewire::test(QuickSearch::class)
            ->assertSee('Iniciar sesión')
            ->assertDontSee('Mis posts')
            ->assertDontSee(route('bookmarks.index'), false);

        Livewire::actingAs(User::factory()->create())
            ->test(QuickSearch::class)
            ->assertSee('Mis posts')
            ->assertSee('data-go="g"', false)
            ->assertDontSee('Panel de administración');

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(QuickSearch::class)
            ->assertSee('Panel de administración');
    }

    public function test_buscar_no_lanza_mas_consultas_con_mas_resultados(): void
    {
        $autor = User::factory()->create(['username' => 'cronista_1']);
        $this->postDe($autor, ['title' => 'Crónica número 1']);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::test(QuickSearch::class)->set('q', 'cronista')->set('q', 'Crónica'),
            function () {
                foreach (range(2, 5) as $i) {
                    $otro = User::factory()->create(['username' => "cronista_{$i}"]);
                    $this->postDe($otro, ['title' => "Crónica número {$i}"]);
                }
            },
            maximo: 8,
        );
    }

    public function test_recorta_lo_que_llega_del_navegador(): void
    {
        $componente = Livewire::test(QuickSearch::class)->set('q', '  '.str_repeat('a', 200).'  ');

        $this->assertSame(QuickSearch::MAX, mb_strlen($componente->instance()->term()));
    }
}
