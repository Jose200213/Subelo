<?php

namespace Tests\Feature;

use App\Livewire\MatchdaySummary;
use App\Models\Sanction;
use App\Models\User;
use App\Models\Vote;
use App\Support\ResumenJornada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «Resumen de la jornada» (portada de los últimos 7 días)
class ResumenJornadaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function votos(int $cuantos, $item, ?string $hace = null): void
    {
        foreach (User::factory()->count($cuantos)->create() as $votante) {
            $voto = $this->votoDe($votante, $item);
            if ($hace) {
                $voto->forceFill(['vote_date' => now()->sub($hace)])->save();
            }
        }
    }

    public function test_cerrado_no_consulta_nada(): void
    {
        $this->postDe(User::factory()->create());

        $consultas = $this->contarConsultas(fn () => Livewire::test(MatchdaySummary::class)->assertSee('Resumen'));

        $this->assertSame(0, $consultas);
        $this->get(route('homepage'))->assertOk()->assertSee('Resumen')->assertDontSee('La crónica de la semana');
    }

    public function test_la_portada_con_cronica_debate_y_figura(): void
    {
        $estrella = User::factory()->create(['username' => 'la_estrella']);
        $mvp = $this->postDe($estrella, ['title' => 'Remontada en el último minuto']);
        $this->votos(4, $mvp);

        $charla = $this->postDe(User::factory()->create(), ['title' => '¿VAR en el fútbol base?']);
        foreach (range(1, 3) as $i) {
            $this->comentarioDe(User::factory()->create(), $charla);
        }
        // El MVP también tiene comentarios, pero el debate es otro post
        $this->comentarioDe(User::factory()->create(), $mvp);

        Livewire::test(MatchdaySummary::class)
            ->call('openSummary')
            ->assertSet('open', true)
            ->assertSee('Resumen de la jornada')
            ->assertSee('Últimos 7 días, del ')
            ->assertSee(', como el MVP.')
            ->assertDontSee('No va por semanas del calendario')
            ->assertSee('Remontada en el último minuto')
            ->assertSee('¿VAR en el fútbol base?')
            ->assertSee('la_estrella')
            ->assertSee('Ver el ranking general');
    }

    public function test_solo_cuentan_los_ultimos_siete_dias(): void
    {
        $viejo = $this->postDe(User::factory()->create(), ['title' => 'Crónica de hace un mes']);
        $this->votos(5, $viejo, '10 days');
        $comentario = $this->comentarioDe(User::factory()->create(), $viejo);
        $comentario->forceFill(['creation_date' => now()->subDays(10)])->save();

        $resumen = ResumenJornada::calcular();

        $this->assertTrue($resumen->vacio());
        Livewire::test(MatchdaySummary::class)->call('openSummary')->assertSee('Semana en blanco');
    }

    public function test_la_figura_suma_posts_y_comentarios_y_no_es_un_baneado(): void
    {
        $baneado = User::factory()->create();
        $this->votos(9, $this->postDe($baneado));
        Sanction::create(['user_id' => $baneado->id, 'moderator_id' => User::factory()->admin()->create()->id, 'sanction_type' => 'BAN', 'reason' => 'x']);

        $figura = User::factory()->create();
        $this->votos(2, $this->postDe($figura));
        $this->votos(2, $this->comentarioDe($figura, $this->postDe(User::factory()->create())));

        $otro = User::factory()->create();
        $this->votos(3, $this->postDe($otro));

        $resumen = ResumenJornada::calcular();

        $this->assertTrue($resumen->figura->is($figura));
        $this->assertSame(4, (int) $resumen->figura->week_points);
    }

    public function test_abrirlo_no_lanza_mas_consultas_con_mas_datos(): void
    {
        $this->votos(2, $this->postDe(User::factory()->create()));

        $this->assertConsultasNoCrecen(
            fn () => ResumenJornada::calcular(),
            function () {
                foreach (range(1, 5) as $i) {
                    $post = $this->postDe(User::factory()->create());
                    $this->votos(2, $post);
                    $this->comentarioDe(User::factory()->create(), $post);
                }
            },
            maximo: 6,
        );
    }

    public function test_los_votos_de_hace_mas_de_siete_dias_no_cuentan_para_la_figura(): void
    {
        $antigua = User::factory()->create();
        $this->votos(6, $this->postDe($antigua), '8 days');
        $reciente = User::factory()->create();
        $this->votos(1, $this->postDe($reciente));

        $this->assertTrue(ResumenJornada::calcular()->figura->is($reciente));
        $this->assertSame(7, Vote::count());
    }
}
