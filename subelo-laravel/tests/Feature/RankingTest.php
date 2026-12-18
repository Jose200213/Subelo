<?php

namespace Tests\Feature;

use App\Http\Controllers\RankingController;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Reputacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «Ranking»: el ranking público de usuarios por reputación (/ranking)
class RankingTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    // Usuario con $puntos votos recibidos, repartidos entre un post y un comentario
    private function jugador(string $username, int $puntos): User
    {
        $usuario = User::factory()->create(['username' => $username]);
        $post = $this->postDe($usuario);
        $comentario = $this->comentarioDe($usuario, $post);

        for ($i = 0; $i < $puntos; $i++) {
            $this->votoDe(User::factory()->create(), $i % 2 === 0 ? $post : $comentario);
        }

        return $usuario;
    }

    public function test_ordena_por_puntos_de_mas_a_menos_con_votos_de_posts_y_comentarios(): void
    {
        $this->jugador('la_segunda', 5);
        $this->jugador('el_lider', 9);
        $this->jugador('el_tercero', 2);

        $ranking = Reputacion::ranking();

        $this->assertSame(['el_lider', 'la_segunda', 'el_tercero'], $ranking->pluck('username')->all());
        $this->assertSame([9, 5, 2], $ranking->pluck('puntos')->all());
    }

    public function test_solo_salen_los_diez_primeros_y_nadie_sin_puntos(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            $this->jugador("jugador_{$i}", $i);
        }
        $this->jugador('sin_puntos', 0);

        $ranking = Reputacion::ranking(RankingController::PUESTOS);

        $this->assertCount(10, $ranking);
        $this->assertSame('jugador_12', $ranking->first()->username);
        $this->assertSame('jugador_3', $ranking->last()->username);
        $this->assertNotContains('sin_puntos', $ranking->pluck('username'));
    }

    public function test_a_igualdad_de_puntos_va_antes_la_cuenta_mas_antigua(): void
    {
        $this->jugador('veterana', 4);
        $this->jugador('recien_llegado', 4);

        $this->assertSame(['veterana', 'recien_llegado'], Reputacion::ranking()->pluck('username')->all());
    }

    public function test_un_baneado_no_sale_pero_un_suspendido_o_con_el_baneo_levantado_si(): void
    {
        $baneado = $this->jugador('baneado', 9);
        $suspendido = $this->jugador('suspendido', 5);
        $perdonado = $this->jugador('perdonado', 3);

        Sanction::create(['user_id' => $baneado->id, 'sanction_type' => 'BAN', 'reason' => 'Motivo']);
        Sanction::create(['user_id' => $suspendido->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Motivo', 'expires_at' => now()->addDay()]);
        Sanction::create(['user_id' => $perdonado->id, 'sanction_type' => 'BAN', 'reason' => 'Motivo'])
            ->forceFill(['revoked_at' => now()])->save();

        $this->assertSame(['suspendido', 'perdonado'], Reputacion::ranking()->pluck('username')->all());
    }

    public function test_un_visitante_ve_la_pagina_con_puesto_nivel_puntos_y_enlace_al_perfil(): void
    {
        $this->jugador('la_crack', 50);
        $this->jugador('el_suplente', 10);
        $this->jugador('la_debutante', 1);

        $respuesta = $this->get(route('ranking'))->assertOk();

        $respuesta->assertSeeInOrder([
            '<h1', 'Ranking',
            'data-puesto="1"', 'rank is-podium', 'alt="la_crack"', 'href="'.route('users.show', 'la_crack').'"',
            'data-level="crack"', '50', 'puntos', 'líder',
            'data-puesto="2"', 'el_suplente', 'data-level="suplente"', '10', 'a 40 del líder',
            'data-puesto="3"', 'la_debutante', 'data-level="debutante"', '1', 'punto', 'a 49 del líder',
            'Cómo se sube de nivel', 'desde 90 puntos',
        ], false);

        // Un solo h1, título y descripción propios, y no enseña datos privados
        $html = $respuesta->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<title>Ranking · Súbelo</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Ranking de Súbelo', $html);
        $this->assertStringNotContainsString(User::where('username', 'la_crack')->value('email'), $html);
    }

    public function test_el_cuarto_ya_no_va_destacado_como_podio(): void
    {
        foreach ([8, 6, 4, 2] as $i => $puntos) {
            $this->jugador('jugador_'.($i + 1), $puntos);
        }

        $html = $this->get(route('ranking'))->getContent();

        $this->assertSame(3, substr_count($html, 'class="squad-row is-podium"'));
        $this->assertStringContainsString('<li class="squad-row" data-puesto="4">', $html);
    }

    public function test_dos_lideres_empatados_se_indican(): void
    {
        $this->jugador('primera', 6);
        $this->jugador('segundo', 6);

        $this->get(route('ranking'))->assertSeeInOrder(['primera', 'líder', 'segundo', 'empatado con el líder']);
    }

    public function test_sin_nadie_con_puntos_muestra_el_estado_vacio(): void
    {
        User::factory()->create();

        // Histórico (desde las temporadas, la vista por defecto es la temporada en curso, con su
        // propio estado vacío)
        $this->get(route('ranking', ['vista' => 'historico']))
            ->assertOk()
            ->assertSee('El ranking está por formar')
            ->assertDontSee('squad-row', false);

        $this->get(route('ranking'))
            ->assertOk()
            ->assertSee('La temporada acaba de empezar')
            ->assertDontSee('squad-row', false);
    }

    public function test_la_navegacion_y_el_pie_enlazan_al_ranking(): void
    {
        $enlace = 'href="'.route('ranking').'"';

        $this->assertGreaterThanOrEqual(2, substr_count($this->get(route('homepage'))->getContent(), $enlace));
        $this->assertGreaterThanOrEqual(3, substr_count(
            $this->actingAs(User::factory()->create())->get(route('homepage'))->getContent(),
            $enlace,
        ));
    }

    public function test_el_ranking_es_una_sola_consulta(): void
    {
        $this->jugador('uno', 3);
        $this->jugador('dos', 2);

        $this->assertSame(1, $this->contarConsultas(fn () => Reputacion::ranking()));
    }

    public function test_la_pagina_no_lanza_mas_consultas_con_mas_usuarios_y_votos(): void
    {
        $crecer = function (int $cuantos) {
            for ($i = 0; $i < $cuantos; $i++) {
                $this->jugador('jugador_'.uniqid(), 2 + $i);
            }
        };
        $crecer(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('ranking'))->assertOk(),
            fn () => $crecer(7),
            maximo: 2,
        );
    }
}
