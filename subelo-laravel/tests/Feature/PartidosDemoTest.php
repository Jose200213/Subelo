<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\PartidosDemo;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

// Las convocatorias de la demo no se quedan todas en el pasado (orden `demo:partidos`)
class PartidosDemoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function convocatoria(string $email, string $titulo, CarbonImmutable $cuando): Post
    {
        return $this->postDe(User::factory()->create(['email' => $email]), [
            'title' => $titulo, 'kind' => Post::KIND_SIGNUPS, 'slots' => 4,
            'match_at' => $cuando, 'location' => 'Polideportivo',
        ]);
    }

    public function test_las_jugadas_de_la_demo_pasan_a_la_semana_siguiente_a_la_misma_hora(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 18:00', 'Europe/Madrid'));
        $hace10 = CarbonImmutable::parse('2026-12-06 20:30', 'Europe/Madrid');   // domingo
        $jugada = $this->convocatoria('lucia@ciudades.test', 'Pachanga', $hace10);
        $enMediaHora = $this->convocatoria('pepe@ciudades.test', 'Ya casi', now()->toImmutable()->addMinutes(30));
        $futura = $this->convocatoria('rosa@ciudades.test', 'Más adelante', now()->toImmutable()->addDays(3));

        $this->artisan('demo:partidos')->expectsOutputToContain('movidas: 2')->assertSuccessful();

        $this->assertEquals(CarbonImmutable::parse('2026-12-20 20:30', 'Europe/Madrid'), $jugada->fresh()->match_at);
        $this->assertTrue($enMediaHora->fresh()->match_at->isSameDay(now()->addWeek()));
        $this->assertEquals($futura->match_at, $futura->fresh()->match_at);

        // Otra vez: ya no queda nada que mover
        $this->assertSame(0, PartidosDemo::renovar());
    }

    public function test_no_toca_cuentas_reales_ni_la_convocatoria_de_la_cantera_que_se_siembra_jugada(): void
    {
        $ayer = now()->toImmutable()->subDay();
        $real = $this->convocatoria('alguien@gmail.test', 'Partido de verdad', $ayer);
        $jugadaAProposito = $this->convocatoria('nuria.padel@cantera.test', 'Buscamos 5 relevistas para el relevo 6x5K de la ribera', $ayer);
        $conDia = $this->convocatoria('javi.bandeja@cantera.test', 'Nos faltan 3 para un partido el viernes a las 20:00', $ayer);

        $this->assertSame(1, PartidosDemo::renovar());
        $this->assertEquals($ayer->startOfSecond(), $real->fresh()->match_at);
        $this->assertEquals($ayer->startOfSecond(), $jugadaAProposito->fresh()->match_at);
        $this->assertTrue($conDia->fresh()->match_at->isFuture());
    }

    public function test_esta_programada_a_diario(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('demo:partidos')->assertSuccessful();
    }

    public function test_renovar_publicaciones_mantiene_vivos_los_retos_y_cronicas_de_demo_sin_tocar_cuentas_reales(): void
    {
        $ahora = CarbonImmutable::parse('2026-12-17 15:00', 'Europe/Madrid');
        $this->travelTo($ahora);

        $liga = User::factory()->create(['email' => 'alvaro.madrid@liga.test']);
        $real = User::factory()->create(['email' => 'persona@ejemplo.test']);

        $retoViejo = $this->postDe($liga, ['kind' => 'busco-rival', 'creation_date' => $ahora->subDays(40)]);
        $cronicaVieja = $this->postDe($liga, ['kind' => 'cronica', 'creation_date' => $ahora->subDays(95)]);
        $cronicaReciente = $this->postDe($liga, ['kind' => 'cronica', 'creation_date' => $ahora->subDays(10)]);
        $retoRealViejo = $this->postDe($real, ['kind' => 'busco-rival', 'creation_date' => $ahora->subDays(40)]);

        $this->assertSame(2, PartidosDemo::renovarPublicaciones($ahora));
        $this->assertTrue($retoViejo->fresh()->creation_date->greaterThan($ahora->subDays(25)));
        $this->assertTrue($cronicaVieja->fresh()->creation_date->greaterThan($ahora->subDays(80)));
        $this->assertEquals($cronicaReciente->creation_date, $cronicaReciente->fresh()->creation_date);
        $this->assertEquals($retoRealViejo->creation_date, $retoRealViejo->fresh()->creation_date);
        $this->assertSame(0, PartidosDemo::renovarPublicaciones($ahora));
    }
}
