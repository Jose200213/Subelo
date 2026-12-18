<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Actividad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Mapa de actividad del perfil: posts + comentarios por día en las últimas 26 semanas
class ActividadTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Un miércoles: la semana en curso queda a medias (lunes 9 a domingo 15)
        $this->travelTo(Carbon::parse('2026-11-11 12:00:00'));
    }

    // $posts posts y $comentarios comentarios del usuario en la fecha indicada
    private function actividad(User $usuario, string $fecha, int $posts = 0, int $comentarios = 0): void
    {
        $cuando = Carbon::parse($fecha);
        $ajeno = $this->postDe(User::factory()->create(), ['creation_date' => Carbon::parse('2020-01-01')]);

        for ($i = 0; $i < $posts; $i++) {
            $this->postDe($usuario, ['creation_date' => $cuando]);
        }
        for ($i = 0; $i < $comentarios; $i++) {
            $this->comentarioDe($usuario, $ajeno)->forceFill(['creation_date' => $cuando])->save();
        }
    }

    // [fecha => total] de todos los días pintados
    private function dias(Actividad $actividad): array
    {
        $dias = [];
        foreach ($actividad->semanas() as $semana) {
            foreach (array_filter($semana) as $dia) {
                $dias[$dia['fecha']->toDateString()] = $dia['total'];
            }
        }

        return $dias;
    }

    // ——— Conteo ———

    public function test_cuenta_posts_y_comentarios_de_cada_dia(): void
    {
        $usuario = User::factory()->create();
        $this->actividad($usuario, '2026-11-10 09:00', posts: 1, comentarios: 2);
        $this->actividad($usuario, '2026-11-10 23:30', comentarios: 1);
        $this->actividad($usuario, '2026-11-03 18:00', posts: 2);
        $this->actividad($usuario, '2026-10-20 08:00', comentarios: 1);

        $actividad = Actividad::de($usuario);
        $dias = $this->dias($actividad);

        $this->assertSame(4, $dias['2026-11-10']);
        $this->assertSame(2, $dias['2026-11-03']);
        $this->assertSame(1, $dias['2026-10-20']);
        $this->assertSame(0, $dias['2026-11-09']);
        $this->assertSame(7, $actividad->total());
        $this->assertSame(3, $actividad->diasActivos());
        $this->assertSame('7 contribuciones en las últimas 26 semanas', $actividad->resumen());
        $this->assertSame(['2026-11-10', 4], [$actividad->mejorDia()['fecha']->toDateString(), $actividad->mejorDia()['total']]);
    }

    public function test_no_cuenta_la_actividad_de_otros_usuarios(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();
        $this->actividad($usuario, '2026-11-10', posts: 1);
        $this->actividad($otro, '2026-11-10', posts: 3, comentarios: 2);
        // Un comentario de otro en un post del usuario tampoco es actividad suya
        $this->comentarioDe($otro, $usuario->posts()->first());

        $this->assertSame(1, Actividad::de($usuario)->total());
    }

    public static function intensidades(): array
    {
        return [[0, 0], [1, 1], [2, 2], [3, 3], [4, 3], [5, 4], [40, 4]];
    }

    #[DataProvider('intensidades')]
    public function test_la_intensidad_cambia_en_cada_corte(int $total, int $nivel): void
    {
        $this->assertSame($nivel, Actividad::nivelPara($total));
    }

    public function test_cada_dia_lleva_su_nivel_y_un_titulo_en_texto(): void
    {
        $usuario = User::factory()->create();
        $this->actividad($usuario, '2026-11-10', posts: 1);
        $this->actividad($usuario, '2026-11-09', comentarios: 5);

        $semana = Actividad::de($usuario)->semanas()[Actividad::SEMANAS - 1];

        $this->assertSame([4, '5 contribuciones el 9 de noviembre de 2026'], [$semana[0]['nivel'], $semana[0]['titulo']]);
        $this->assertSame([1, '1 contribución el 10 de noviembre de 2026'], [$semana[1]['nivel'], $semana[1]['titulo']]);
        $this->assertSame([0, 'Sin contribuciones el 11 de noviembre de 2026'], [$semana[2]['nivel'], $semana[2]['titulo']]);
    }

    // ——— Ventana ———

    public function test_el_mapa_son_26_semanas_de_lunes_a_domingo_hasta_hoy(): void
    {
        $actividad = Actividad::de(User::factory()->create());
        $semanas = $actividad->semanas();

        $this->assertCount(26, $semanas);
        foreach ($semanas as $semana) {
            $this->assertCount(7, $semana);
        }

        // Empieza el lunes de hace 25 semanas y cada columna empieza en lunes
        $this->assertSame('2026-05-18', $semanas[0][0]['fecha']->toDateString());
        $this->assertTrue($semanas[0][0]['fecha']->isMonday());
        $this->assertSame('2026-11-09', $semanas[25][0]['fecha']->toDateString());

        // Hoy (miércoles) es el último día; el resto de la semana aún no existe
        $this->assertSame('2026-11-11', $semanas[25][2]['fecha']->toDateString());
        $this->assertSame([null, null, null, null], array_slice($semanas[25], 3));
        $this->assertCount(25 * 7 + 3, $this->dias($actividad));
    }

    public function test_la_actividad_anterior_a_la_ventana_no_cuenta_y_la_del_primer_dia_si(): void
    {
        $usuario = User::factory()->create();
        // Domingo anterior al primer lunes: fuera por un minuto
        $this->actividad($usuario, '2026-05-17 23:59', posts: 1, comentarios: 1);
        // Primer lunes a las 00:00: dentro
        $this->actividad($usuario, '2026-05-18 00:00', comentarios: 1);
        // Hoy mismo: dentro
        $this->actividad($usuario, '2026-11-11 11:00', posts: 1);

        $actividad = Actividad::de($usuario);
        $dias = $this->dias($actividad);

        $this->assertSame(2, $actividad->total());
        $this->assertSame(1, $dias['2026-05-18']);
        $this->assertSame(1, $dias['2026-11-11']);
        $this->assertArrayNotHasKey('2026-05-17', $dias);
    }

    public function test_los_rotulos_de_mes_van_en_su_primera_semana(): void
    {
        $meses = Actividad::de(User::factory()->create())->meses();

        // Mayo solo tiene dos columnas al principio (18 y 25): no lleva rótulo
        $this->assertSame([3 => 'jun', 8 => 'jul', 12 => 'ago', 17 => 'sep', 21 => 'oct', 25 => 'nov'], $meses);
    }

    // ——— Sin actividad ———

    public function test_un_usuario_sin_actividad_tiene_el_mapa_vacio_y_un_texto_claro(): void
    {
        $usuario = User::factory()->create(['username' => 'recien_llegada']);
        $actividad = Actividad::de($usuario);

        $this->assertSame(0, $actividad->total());
        $this->assertSame(0, $actividad->diasActivos());
        $this->assertNull($actividad->mejorDia());
        $this->assertSame('Sin contribuciones en las últimas 26 semanas', $actividad->resumen());
        $this->assertSame([0], array_values(array_unique($this->dias($actividad))));

        $respuesta = $this->get(route('users.show', 'recien_llegada'))->assertOk()
            ->assertSee('data-actividad-total="0"', false)
            ->assertSee('Sin contribuciones en las últimas 26 semanas')
            ->assertSee('Aquí aparecerán sus posts y comentarios, día a día.')
            ->assertDontSee('Su mejor día');

        $html = $respuesta->getContent();
        $this->assertSame(0, preg_match('/class="heat heat-[1-4]" title/', $html));
        $this->assertSame(25 * 7 + 3, substr_count($html, 'class="heat heat-0" title="Sin contribuciones el '));
    }

    // ——— Perfil ———

    public function test_el_perfil_pinta_el_mapa_accesible_bajo_la_reputacion(): void
    {
        $usuario = User::factory()->create(['username' => 'la_activa']);
        $this->actividad($usuario, '2026-11-10', posts: 1, comentarios: 2);
        $this->actividad($usuario, '2026-11-02', comentarios: 1);

        $respuesta = $this->get(route('users.show', 'la_activa'))->assertOk();

        $respuesta->assertSeeInOrder([
            'id="reputacion"',
            '<h2 id="actividad-titulo"', 'Actividad',
            '4 contribuciones en las últimas 26 semanas', 'en 2 días', 'Su mejor día, el 10 de noviembre', '3 contribuciones',
            // Bloque desplazable con nombre y alcanzable con teclado; el mapa, como imagen con texto
            'class="heatmap-scroll', 'tabindex="0"', 'aria-label="Mapa de actividad de la_activa',
            'role="img" aria-label="4 contribuciones en las últimas 26 semanas"',
            // No solo color: cada día dice cuánto y cuándo
            'class="heat heat-1" title="1 contribución el 2 de noviembre de 2026"',
            'class="heat heat-3" title="3 contribuciones el 10 de noviembre de 2026"',
            'Menos', 'Más',
            'Sus crónicas',
        ], false);

        $html = $respuesta->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        // Las cinco intensidades en la leyenda
        foreach (range(0, 4) as $nivel) {
            $this->assertStringContainsString('<span class="heat heat-'.$nivel.'" aria-hidden="true"></span>', $html);
        }
    }

    // ——— Rendimiento ———

    public function test_la_actividad_son_dos_consultas_una_por_tabla(): void
    {
        $usuario = User::factory()->create();
        $this->actividad($usuario, '2026-11-10', posts: 2, comentarios: 3);
        $this->actividad($usuario, '2026-09-01', posts: 1, comentarios: 1);

        $this->assertSame(2, $this->contarConsultas(fn () => Actividad::de($usuario)->semanas()));
    }

    public function test_el_perfil_no_lanza_mas_consultas_con_mas_dias_de_actividad(): void
    {
        $usuario = User::factory()->create();
        $crecer = function (int $desde, int $hasta) use ($usuario) {
            for ($i = $desde; $i < $hasta; $i++) {
                $this->actividad($usuario, now()->subDays($i * 3)->toDateTimeString(), posts: 1, comentarios: 2);
            }
        };
        $crecer(0, 2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('users.show', $usuario->username))->assertOk(),
            fn () => $crecer(2, 12),
            maximo: 10,
        );
    }
}
