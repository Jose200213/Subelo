<?php

namespace Tests\Feature;

use App\Actions\Seasons\CloseSeason;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Sanction;
use App\Models\Season;
use App\Models\SeasonResult;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\SeasonTrophy;
use App\Support\Reputacion;
use App\Support\Temporada;
use App\Support\Temporadas;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Temporadas (ranking mensual con trofeos)
class TemporadasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Lunes 23 de noviembre de 2026, 12:00 en Madrid: temporada de noviembre en curso
        $this->travelTo(CarbonImmutable::parse('2026-11-23 12:00', 'Europe/Madrid'));
    }

    private function votoEn(User $votante, Post|Comment $item, string $cuando): Vote
    {
        $esPost = $item instanceof Post;

        return Vote::create([
            'user_id' => $votante->id,
            'type' => $esPost ? 'POST' : 'COMMENT',
            'object_id' => $esPost ? $item->post_id : $item->comment_id,
            'value' => 1,
            'vote_date' => CarbonImmutable::parse($cuando, 'Europe/Madrid'),
        ]);
    }

    // Usuario con $cuantos votos ajenos a un post suyo en la fecha dada
    private function jugador(string $username, int $cuantos, string $cuando = '2026-10-15 18:00'): User
    {
        $usuario = User::factory()->create(['username' => $username]);
        $post = $this->postDe($usuario);
        for ($i = 0; $i < $cuantos; $i++) {
            $this->votoEn(User::factory()->create(), $post, $cuando);
        }

        return $usuario;
    }

    private function octubre(): Temporada
    {
        return new Temporada(2026, 10);
    }

    private function banear(User $usuario): void
    {
        Sanction::create(['user_id' => $usuario->id, 'sanction_type' => 'BAN', 'reason' => 'Motivo']);
    }

    // ——— Reputación: la consulta compartida no cambia sin ventana ———

    public function test_sin_ventana_la_consulta_de_reputacion_es_la_de_siempre(): void
    {
        $a = $this->jugador('a', 3, '2026-09-10 10:00');
        $b = $this->jugador('b', 2, '2026-11-20 10:00');
        $this->votoEn($a, $a->posts()->first(), '2026-11-01 00:00');          // autovoto: no cuenta
        $comentario = $this->comentarioDe($b, $a->posts()->first());
        $this->votoEn($a, $comentario, '2026-10-01 09:00');

        // La consulta de antes de las temporadas, copiada tal cual
        $porPosts = DB::table('votes')->join('posts', 'posts.post_id', '=', 'votes.object_id')
            ->where('votes.type', 'POST')->whereColumn('votes.user_id', '!=', 'posts.user_id')->select('posts.user_id');
        $porComentarios = DB::table('votes')->join('comments', 'comments.comment_id', '=', 'votes.object_id')
            ->where('votes.type', 'COMMENT')->whereColumn('votes.user_id', '!=', 'comments.user_id')->select('comments.user_id');
        $antes = DB::query()->fromSub($porPosts->unionAll($porComentarios), 'votos_recibidos')
            ->selectRaw('user_id, COUNT(*) as puntos')->groupBy('user_id');

        $ahora = Reputacion::puntosPorUsuario();

        $this->assertSame($antes->toSql(), $ahora->toSql());
        $this->assertSame($antes->getBindings(), $ahora->getBindings());
        $this->assertEquals($antes->orderBy('user_id')->get()->all(), $ahora->orderBy('user_id')->get()->all());
        $this->assertStringNotContainsString('vote_date', $ahora->toSql());
    }

    // ——— Temporada y puntos ———

    public function test_una_temporada_es_un_mes_natural_en_madrid(): void
    {
        $actual = Temporadas::actual();

        $this->assertSame('2026-11', $actual->slug());
        $this->assertSame('Temporada de noviembre', $actual->nombre());
        $this->assertSame('Temporada de noviembre de 2026', $actual->nombreCompleto());
        $this->assertSame('2026-11-01 00:00:00', $actual->inicio()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-01 00:00:00', $actual->fin()->format('Y-m-d H:i:s'));
        $this->assertSame('Europe/Madrid', $actual->inicio()->timezoneName);
        $this->assertSame('2026-10', $actual->anterior()->slug());
        $this->assertSame('2025-12', (new Temporada(2026, 1))->anterior()->slug());

        // A las 00:30 del día 1 en Madrid (23:30 UTC del día anterior) ya es el mes nuevo
        $this->assertSame('2026-12', Temporada::de(CarbonImmutable::parse('2026-11-30 23:30', 'UTC'))->slug());

        $this->assertNull(Temporada::desdeSlug('2026-13'));
        $this->assertNull(Temporada::desdeSlug('2026-1'));
    }

    public function test_los_puntos_de_temporada_respetan_los_limites_del_mes(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);

        $this->votoEn(User::factory()->create(), $post, '2026-09-30 23:59:59');   // septiembre
        $this->votoEn(User::factory()->create(), $post, '2026-10-01 00:00:00');   // primer segundo de octubre
        $this->votoEn(User::factory()->create(), $comentario, '2026-10-25 02:30'); // día del cambio de hora
        $this->votoEn(User::factory()->create(), $post, '2026-10-31 23:59:59');   // último segundo de octubre
        $this->votoEn(User::factory()->create(), $post, '2026-11-01 00:00:00');   // noviembre
        $this->votoEn($autor, $post, '2026-10-10 10:00');                          // autovoto

        $this->assertSame([$autor->id => 3], Temporadas::puntos($this->octubre(), [$autor->id]));
        $this->assertSame([$autor->id => 1], Temporadas::puntos(new Temporada(2026, 9), [$autor->id]));
        $this->assertSame([$autor->id => 1], Temporadas::puntos(new Temporada(2026, 11), [$autor->id]));

        // Los puntos globales, el nivel y las medallas no cambian: siguen contándolo todo
        $this->assertSame(5, Reputacion::puntosDe([$autor->id])[$autor->id]);
    }

    public function test_el_ranking_de_temporada_ordena_desempata_y_deja_fuera_a_baneados_y_sin_puntos(): void
    {
        $veterana = $this->jugador('veterana', 4);
        $novato = $this->jugador('novato', 4);
        $lider = $this->jugador('lider', 7);
        $baneado = $this->jugador('baneado', 9);
        $suspendido = $this->jugador('suspendido', 2);
        $this->jugador('de_otro_mes', 20, '2026-11-02 10:00');
        User::factory()->create(['username' => 'sin_puntos']);

        $this->banear($baneado);
        Sanction::create(['user_id' => $suspendido->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'x', 'expires_at' => now()->addDay()]);

        $ranking = Temporadas::ranking($this->octubre());

        $this->assertSame(['lider', 'veterana', 'novato', 'suspendido'], $ranking->pluck('username')->all());
        $this->assertSame([7, 4, 4, 2], $ranking->pluck('puntos')->all());
        // El nivel sale de los puntos globales
        $this->assertSame(7, $ranking->first()->puntos_globales);
        $this->assertSame(1, $this->contarConsultas(fn () => Temporadas::ranking($this->octubre())));
        $this->assertTrue($veterana->id < $novato->id);
    }

    public function test_la_cuenta_atras_cuenta_hoy(): void
    {
        $this->assertSame(8, Temporadas::cuentaAtras());
        $this->travelTo(CarbonImmutable::parse('2026-11-30 23:00', 'Europe/Madrid'));
        $this->assertSame(1, Temporadas::cuentaAtras());
    }

    // ——— Cierre ———

    public function test_cerrar_guarda_el_podio_y_avisa_una_vez_a_cada_ganador(): void
    {
        $oro = $this->jugador('oro', 9);
        $plata = $this->jugador('plata', 5);
        $bronce = $this->jugador('bronce', 3);
        $cuarto = $this->jugador('cuarto', 1);

        $this->artisan('temporadas:cerrar')->assertSuccessful()->expectsOutputToContain('Podio: 1.º oro (9)');
        $this->artisan('temporadas:cerrar')->assertSuccessful()->expectsOutputToContain('ya estaba cerrada');

        $season = Season::sole();
        $this->assertSame([2026, 10, 'Temporada de octubre'], [$season->year, $season->month, $season->name]);
        $this->assertNotNull($season->closed_at);
        $this->assertSame('2026-10-01 00:00', $season->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-11-01 00:00', $season->ends_at->format('Y-m-d H:i'));
        $this->assertSame(
            [[$oro->id, 1, 9], [$plata->id, 2, 5], [$bronce->id, 3, 3]],
            $season->results->map(fn ($r) => [$r->user_id, $r->position, $r->points])->all(),
        );

        foreach ([$oro, $plata, $bronce] as $ganador) {
            $this->assertSame(1, $ganador->notifications()->where('type', SeasonTrophy::class)->count());
        }
        $this->assertSame(0, $cuarto->notifications()->count());

        $aviso = $oro->notifications()->first()->data;
        $this->assertSame('season-trophy', $aviso['kind']);
        $this->assertSame('oro', $aviso['trophy']);
        $this->assertSame(route('seasons.show', '2026-10'), $aviso['url']);
        $this->assertStringContainsString('Temporada de octubre de 2026', $aviso['message']);
    }

    public function test_dos_cierres_dan_el_mismo_resultado(): void
    {
        $this->jugador('uno', 3);
        $this->jugador('dos', 2);

        $primero = app(CloseSeason::class)->handle($this->octubre());
        $despuesDelPrimero = [SeasonResult::orderBy('position')->get(['user_id', 'position', 'points'])->toArray(), DB::table('notifications')->count()];

        // Llega un voto tarde (o se borra uno): el podio guardado no cambia al volver a cerrar
        $this->jugador('tarde', 10);
        $segundo = app(CloseSeason::class)->handle($this->octubre());

        $this->assertTrue($primero['closed']);
        $this->assertFalse($segundo['closed']);
        $this->assertSame($despuesDelPrimero, [SeasonResult::orderBy('position')->get(['user_id', 'position', 'points'])->toArray(), DB::table('notifications')->count()]);
        $this->assertSame(1, Season::count());
    }

    public function test_menos_de_tres_con_puntos_o_un_mes_sin_votos(): void
    {
        $solo = $this->jugador('solo', 2);
        app(CloseSeason::class)->handle($this->octubre());
        $this->assertSame([$solo->id], SeasonResult::pluck('user_id')->all());

        $vacio = app(CloseSeason::class)->handle(new Temporada(2026, 8));
        $this->assertTrue($vacio['closed']);
        $this->assertTrue($vacio['season']->results->isEmpty());
        $this->assertSame(1, DB::table('notifications')->count());
    }

    public function test_un_baneado_no_sube_al_podio_ni_recibe_aviso(): void
    {
        $baneado = $this->jugador('baneado', 9);
        $limpio = $this->jugador('limpio', 1);
        $this->banear($baneado);

        app(CloseSeason::class)->handle($this->octubre());

        $this->assertSame([$limpio->id], SeasonResult::pluck('user_id')->all());
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $baneado->id)->count());
        $this->assertSame(1, $limpio->notifications()->count());
    }

    public function test_la_temporada_en_curso_no_se_cierra(): void
    {
        $this->jugador('ahora', 3, '2026-11-10 10:00');

        $this->assertSame(['season' => null, 'closed' => false], app(CloseSeason::class)->handle(Temporadas::actual()));
        $this->assertSame(0, Season::count());
    }

    public function test_el_comando_cierra_el_mes_anterior_y_las_pendientes_pero_no_recupera_meses_viejos(): void
    {
        $this->jugador('agosto', 3, '2026-08-10 10:00');
        $this->jugador('octubre', 2);
        // Una temporada ya creada que acabó sin cerrarse (por ejemplo, un cierre a medias)
        Season::create(['year' => 2026, 'month' => 7, 'name' => 'Temporada de julio',
            'starts_at' => '2026-07-01 00:00', 'ends_at' => '2026-08-01 00:00']);

        $this->artisan('temporadas:cerrar')->assertSuccessful();

        $this->assertSame(['2026-07', '2026-10'], Season::closed()->get()->map(fn ($s) => $s->temporada()->slug())->sort()->values()->all());
        $this->assertSame(0, Season::where('month', 8)->count());
    }

    public function test_el_cierre_esta_programado_a_diario(): void
    {
        $evento = collect(app(Schedule::class)->events())
            ->first(fn ($e) => str_contains($e->command ?? '', 'temporadas:cerrar'));

        $this->assertNotNull($evento);
        $this->assertSame('10 0 * * *', $evento->expression);
        $this->assertSame('Europe/Madrid', $evento->timezone);
    }

    public function test_el_aviso_lleva_a_la_temporada_y_tiene_su_icono(): void
    {
        $oro = $this->jugador('oro', 2);
        app(CloseSeason::class)->handle($this->octubre());
        $aviso = $oro->notifications()->sole();

        $this->actingAs($oro)->get(route('notifications.redirect', $aviso->id))->assertRedirect(route('seasons.show', '2026-10'));
        $this->actingAs($oro)->get(route('notifications.index'))->assertOk()->assertSee('trophy-tile trophy-oro', false);
    }

    public function test_el_aviso_de_trofeo_concuerda_en_singular_y_plural(): void
    {
        $oro = $this->jugador('oro', 2);
        $plata = $this->jugador('plata', 1);
        app(CloseSeason::class)->handle($this->octubre());

        $this->assertStringContainsString('con 2 puntos.', $oro->notifications()->sole()->data['message']);
        $this->assertStringContainsString('con 1 punto.', $plata->notifications()->sole()->data['message']);
    }

    // ——— Páginas ———

    public function test_el_ranking_muestra_la_temporada_en_curso_con_su_cuenta_atras(): void
    {
        $this->jugador('de_octubre', 20);
        $this->jugador('de_noviembre', 3, '2026-11-20 10:00');

        $this->get(route('ranking'))
            ->assertOk()
            ->assertSee('Temporada de noviembre')
            ->assertSee('Quedan')
            ->assertSee('de_noviembre')
            ->assertDontSee('de_octubre')
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('seasons.index'));
    }

    public function test_el_historico_es_el_ranking_global(): void
    {
        $this->jugador('de_octubre', 20);
        $this->jugador('de_noviembre', 3, '2026-11-20 10:00');

        $this->get(route('ranking', ['vista' => 'historico']))
            ->assertOk()
            ->assertSeeInOrder(['de_octubre', '20', 'de_noviembre'])
            ->assertDontSee('Quedan');
    }

    public function test_la_pagina_de_una_temporada_cerrada(): void
    {
        $this->jugador('oro', 9);
        $this->jugador('plata', 5);
        $this->jugador('bronce', 3);
        $this->jugador('cuarta', 2);
        app(CloseSeason::class)->handle($this->octubre(), avisar: false);
        // Un voto de octubre que llega después: el resto se recalcula, el podio no
        $this->votoEn(User::factory()->create(), User::where('username', 'cuarta')->first()->posts()->first(), '2026-10-20 10:00');

        $html = $this->get(route('seasons.show', '2026-10'))
            ->assertOk()
            ->assertSee('<title>Temporada de octubre de 2026 · Súbelo</title>', false)
            ->assertSeeInOrder(['season-podium', 'data-puesto="1"', 'oro', '9', 'data-puesto="2"', 'plata', 'data-puesto="3"', 'bronce', 'El resto de la tabla', 'data-puesto="4"', 'cuarta', '3'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(3, substr_count($html, 'class="trophy trophy-'));
        // Sin niveles: saldrían de los puntos del mes, no de los globales
        $this->assertStringNotContainsString('data-level=', $html);
    }

    public function test_temporadas_que_no_tienen_pagina(): void
    {
        $this->get(route('seasons.show', '2026-11'))->assertRedirect(route('ranking'));
        $this->get(route('seasons.show', '2026-10'))->assertNotFound();   // pasada sin cerrar
        $this->get(route('seasons.show', '2027-03'))->assertNotFound();   // futura
        $this->get('/temporadas/2026-13')->assertNotFound();
        $this->get('/temporadas/octubre')->assertNotFound();
    }

    public function test_una_temporada_sin_votos_dice_que_no_hubo_podio(): void
    {
        app(CloseSeason::class)->handle($this->octubre());

        $this->get(route('seasons.show', '2026-10'))->assertOk()->assertSee('Sin podio');
        $this->get(route('seasons.index'))->assertOk()->assertSee('Sin votos ese mes: sin podio.');
    }

    public function test_el_archivo_lista_las_cerradas_de_la_mas_reciente_a_la_mas_antigua(): void
    {
        $this->get(route('seasons.index'))->assertOk()->assertSee('Aún no ha terminado ninguna temporada');

        $this->jugador('en_septiembre', 2, '2026-09-10 10:00');
        $this->jugador('en_octubre', 4);
        app(CloseSeason::class)->handle(new Temporada(2026, 9), avisar: false);
        app(CloseSeason::class)->handle($this->octubre(), avisar: false);

        $this->get(route('seasons.index'))
            ->assertOk()
            ->assertSeeInOrder(['Temporada de octubre', 'en_octubre', 'Temporada de septiembre', 'en_septiembre'])
            ->assertSee(route('seasons.show', '2026-09'));
    }

    // ——— Perfil ———

    public function test_el_perfil_enseña_los_trofeos_y_sin_ellos_no_sale_la_seccion(): void
    {
        $ganadora = $this->jugador('ganadora', 3);
        $this->jugador('segunda', 2);
        app(CloseSeason::class)->handle($this->octubre(), avisar: false);

        $this->get(route('users.show', 'ganadora'))
            ->assertOk()
            ->assertSee('id="trofeos"', false)
            ->assertSee('Temporada de octubre de 2026')
            ->assertSee('data-trophy="oro"', false)
            ->assertSee(route('seasons.show', '2026-10'));

        $this->get(route('users.show', 'segunda'))->assertSee('data-trophy="plata"', false);

        $sin = User::factory()->create(['username' => 'sin_trofeos']);
        $this->get(route('users.show', $sin->username))->assertOk()->assertDontSee('id="trofeos"', false);
        $this->assertSame(1, $ganadora->trophies()->count());
    }

    public function test_el_perfil_no_suma_consultas_con_mas_trofeos(): void
    {
        $usuario = $this->jugador('coleccionista', 2, '2026-01-10 10:00');
        $mes = 1;
        $crecer = function () use ($usuario, &$mes) {
            for ($i = 0; $i < 3; $i++, $mes++) {
                $this->votoEn(User::factory()->create(), $usuario->posts()->first(), sprintf('2026-%02d-10 10:00', $mes));
                app(CloseSeason::class)->handle(new Temporada(2026, $mes), avisar: false);
            }
        };
        $crecer();

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('users.show', 'coleccionista'))->assertOk()->assertSee('id="trofeos"', false),
            $crecer,
        );
        $this->assertSame(6, $usuario->trophies()->count());
    }

    public function test_las_paginas_de_temporadas_no_suman_consultas(): void
    {
        $mes = 1;
        $crecer = function () use (&$mes) {
            for ($i = 0; $i < 3; $i++, $mes++) {
                foreach ([5, 3, 2, 1] as $j => $votos) {
                    $this->jugador("j{$mes}_{$j}", $votos, sprintf('2026-%02d-10 10:00', $mes));
                }
                app(CloseSeason::class)->handle(new Temporada(2026, $mes), avisar: false);
            }
        };
        $crecer();

        $this->assertConsultasNoCrecen(fn () => $this->get(route('seasons.index'))->assertOk(), $crecer);
        $this->assertConsultasNoCrecen(fn () => $this->get(route('seasons.show', '2026-01'))->assertOk(), $crecer);
        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('ranking'))->assertOk(),
            fn () => $this->jugador('nuevo_'.uniqid(), 2, '2026-11-15 10:00'),
            maximo: 2,
        );
    }

    // ——— Limpieza ———

    public function test_borrar_un_usuario_se_lleva_sus_trofeos(): void
    {
        $oro = $this->jugador('oro', 9);
        $plata = $this->jugador('plata', 5);
        $bronce = $this->jugador('bronce', 3);
        $cuarta = $this->jugador('cuarta', 2);
        app(CloseSeason::class)->handle($this->octubre());

        $oro->delete();

        $this->assertSame([$plata->id, $bronce->id], SeasonResult::orderBy('position')->pluck('user_id')->all());

        // «El resto de la tabla» sigue empezando en 4.º (sin duplicar el 3.º)
        $html = $this->get(route('seasons.show', '2026-10'))
            ->assertOk()
            ->assertSeeInOrder(['data-puesto="2"', 'plata', 'data-puesto="3"', 'bronce', 'El resto de la tabla', 'data-puesto="4"', 'cuarta'], false)
            ->getContent();
        $this->assertSame(1, substr_count($html, 'data-puesto="3"'));

        // Si un jugador del resto supera los puntos del líder guardado (diferencia < 0), no dice «empatado con el líder»
        for ($i = 0; $i < 5; $i++) {
            $this->votoEn(User::factory()->create(), $cuarta->posts()->first(), '2026-10-20 10:00');
        }
        $this->get(route('seasons.show', '2026-10'))
            ->assertOk()
            ->assertDontSee('empatado con el líder');

        // Si se borran todos los del podio pero queda gente en el resto, no sale el estado vacío «Sin podio»
        $plata->delete();
        $bronce->delete();
        $this->get(route('seasons.show', '2026-10'))
            ->assertOk()
            ->assertDontSee('Sin podio')
            ->assertSeeInOrder(['El resto de la tabla', 'data-puesto="4"', 'cuarta'], false);
    }
}
