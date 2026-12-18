<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Temporadas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

class InicioLiderTemporadaTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_visitante_ve_la_ficha_del_lider_de_la_temporada_actual_en_el_campo(): void
    {
        $lider = User::factory()->create([
            'name' => 'Nombre Privado Secreto',
            'username' => 'lider_diciembre',
        ]);
        $post = $this->postDe($lider);

        foreach (User::factory()->count(4)->create() as $votante) {
            $this->votoDe($votante, $post);
        }
        // El autovoto no debe sumar puntos en la ficha del líder
        $this->votoDe($lider, $post);

        $temporada = Temporadas::actual();

        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('class="pitch-leader-card"', false)
            ->assertSee($temporada->nombre())
            ->assertSee('lider_diciembre')
            ->assertSee('>4<', false)
            ->assertSee('puntos este mes')
            ->assertSee('Ver ranking')
            ->assertDontSee('Nombre Privado Secreto');
    }

    public function test_sin_votos_en_la_temporada_el_campo_no_pinta_una_ficha_vacia(): void
    {
        $this->postDe(User::factory()->create());

        $this->get(route('homepage'))
            ->assertOk()
            ->assertDontSee('class="pitch-leader-card"', false);
    }

    public function test_con_sesion_no_se_pinta_el_campo_ni_la_ficha_del_lider(): void
    {
        $lector = User::factory()->create();
        $lider = User::factory()->create(['username' => 'lider_mes']);
        $post = $this->postDe($lider);
        $this->votoDe(User::factory()->create(), $post);

        $this->actingAs($lector)
            ->get(route('homepage'))
            ->assertOk()
            ->assertDontSee('class="pitch-leader-card"', false);
    }
}
