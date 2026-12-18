<?php

namespace Tests\Feature;

use App\Livewire\QuickSearch;
use App\Models\Province;
use App\Models\User;
use App\Support\Asistente\GuiaSubelo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CuentaConsultas;
use Tests\TestCase;

class TecladoAtajosTest extends TestCase
{
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_ctrl_k_busca_provincias_por_nombre_y_alias_sin_consultas_extra(): void
    {
        // Precargamos la caché de provincias (como en producción)
        Province::todas();

        $cadiz = Province::where('slug', 'cadiz')->firstOrFail();
        $pontevedra = Province::where('slug', 'pontevedra')->firstOrFail();
        $baleares = Province::where('slug', 'islas-baleares')->firstOrFail();

        // Por nombre sin tilde
        Livewire::test(QuickSearch::class)
            ->set('q', 'cadiz')
            ->assertSee('Provincias (Mapa)')
            ->assertSee('Cádiz')
            ->assertSee($cadiz->urlMapa(), false);

        // Por alias (Vigo -> Pontevedra, Mallorca -> Islas Baleares)
        Livewire::test(QuickSearch::class)
            ->set('q', 'vigo')
            ->assertSee('Pontevedra')
            ->assertSee('Vigo')
            ->assertSee($pontevedra->urlMapa(), false);

        Livewire::test(QuickSearch::class)
            ->set('q', 'mallorca')
            ->assertSee('Islas Baleares')
            ->assertSee($baleares->urlMapa(), false);

        // Buscar provincia NO suma consultas a la tabla `provinces`
        $consultas = $this->contarConsultas(fn () => Livewire::test(QuickSearch::class)->set('q', 'vigo'));
        // Solo posts (1) + users (1) = 2 consultas en total (0 a provinces)
        $this->assertLessThanOrEqual(2, $consultas);
    }

    public function test_ayuda_de_atajos_y_pestanas_de_inicio_muestran_nuevos_atajos(): void
    {
        $user = User::factory()->create();

        // Con IA apagada no enseña el atajo del asistente
        config(['ayudante.gemini.key' => '', 'ayudante.falso' => false]);
        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertDontSee('Abrir o cerrar el asistente');

        // Con clave configurada sí aparece el atajo B junto al resto
        config(['ayudante.gemini.key' => 'clave-falsa-test', 'ayudante.falso' => false]);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('data-go="e"', false)
            ->assertSee('Ir al mapa')
            ->assertSee('Cambiar pestaña en Inicio')
            ->assertSee('Abrir o cerrar el asistente')
            ->assertSee('data-feed-tab="1"', false)
            ->assertSee('data-feed-tab="4"', false);
    }

    public function test_guia_del_asistente_incluye_nuevos_atajos_y_provincias_en_ctrl_k(): void
    {
        $guia = GuiaSubelo::paraRol('USER');

        $this->assertStringContainsString('G+E', $guia);
        $this->assertStringContainsString('1 a 4', $guia);
        $this->assertStringContainsString('con B', $guia);
        $this->assertStringContainsString('Vigo', $guia);
    }
}
