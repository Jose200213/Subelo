<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Reputacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Niveles y medallas: puntos por votos recibidos, umbrales, medallas y dónde se ven
class ReputacionTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    // Da $votos votos (de usuarios nuevos) a un post o comentario
    private function votar($item, int $votos): void
    {
        for ($i = 0; $i < $votos; $i++) {
            $this->votoDe(User::factory()->create(), $item);
        }
    }

    // ——— Puntos ———

    public function test_los_puntos_suman_los_votos_de_posts_y_de_comentarios(): void
    {
        $usuario = User::factory()->create();
        $this->votar($this->postDe($usuario), 2);
        $this->votar($this->postDe($usuario), 1);
        $this->votar($this->comentarioDe($usuario, $this->postDe(User::factory()->create())), 3);

        $this->assertSame(6, Reputacion::de($usuario)->puntos);
        $this->assertSame(6, $usuario->votesReceivedCount());
    }

    public function test_sin_votos_tiene_cero_puntos(): void
    {
        $usuario = User::factory()->create();
        $this->postDe($usuario);

        $this->assertSame(0, Reputacion::de($usuario)->puntos);
        $this->assertSame([$usuario->id => 0], Reputacion::puntosDe([$usuario->id]));
        $this->assertSame([], Reputacion::puntosDe([]));
    }

    public function test_no_cuentan_los_votos_que_reciben_otros_ni_los_que_uno_da(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();
        $postPropio = $this->postDe($usuario);
        $postAjeno = $this->postDe($otro);

        $this->votar($postPropio, 1);
        // Votos a contenido de otro, incluido un comentario ajeno en el post propio
        $this->votar($postAjeno, 4);
        $this->votar($this->comentarioDe($otro, $postPropio), 2);
        // Los votos que da el usuario no le suman a él
        $this->votoDe($usuario, $postAjeno);

        $this->assertSame(1, Reputacion::de($usuario)->puntos);
        $this->assertSame(7, Reputacion::de($otro)->puntos);
    }

    public function test_un_post_y_un_comentario_con_el_mismo_id_no_se_mezclan(): void
    {
        // Los votos son polimórficos: POST 1 y COMMENT 1 son cosas distintas
        $autor = User::factory()->create();
        $comentarista = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($comentarista, $post);
        $this->assertSame($post->post_id, $comentario->comment_id);

        $this->votar($post, 3);
        $this->votar($comentario, 1);

        $this->assertSame(3, Reputacion::de($autor)->puntos);
        $this->assertSame(1, Reputacion::de($comentarista)->puntos);
    }

    public function test_los_puntos_de_varios_usuarios_salen_de_una_sola_consulta(): void
    {
        $usuarios = User::factory()->count(4)->create();
        foreach ($usuarios as $i => $usuario) {
            $this->votar($this->postDe($usuario), $i);
        }
        $ids = $usuarios->pluck('id');

        $puntos = [];
        $consultas = $this->contarConsultas(function () use (&$puntos, $ids) {
            $puntos = Reputacion::puntosDe($ids);
        });

        $this->assertSame(1, $consultas);
        $this->assertSame([0, 1, 2, 3], array_values($puntos));
        $this->assertSame($ids->all(), array_keys($puntos));
    }

    // ——— Niveles ———

    public static function limitesDeNivel(): array
    {
        return [
            'sin puntos' => [0, 'Debutante', 'Suplente', 0],
            'justo antes de Suplente' => [9, 'Debutante', 'Suplente', 90],
            'entra en Suplente' => [10, 'Suplente', 'Titular', 0],
            'justo antes de Titular' => [24, 'Suplente', 'Titular', 93],
            'entra en Titular' => [25, 'Titular', 'Crack', 0],
            'justo antes de Crack' => [49, 'Titular', 'Crack', 96],
            'entra en Crack' => [50, 'Crack', 'Leyenda', 0],
            'justo antes de Leyenda' => [89, 'Crack', 'Leyenda', 97],
            'entra en Leyenda' => [90, 'Leyenda', null, 100],
            'muy por encima' => [500, 'Leyenda', null, 100],
        ];
    }

    #[DataProvider('limitesDeNivel')]
    public function test_el_nivel_cambia_justo_en_cada_umbral(int $puntos, string $nivel, ?string $siguiente, int $progreso): void
    {
        $reputacion = new Reputacion($puntos);

        $this->assertSame($nivel, $reputacion->nivel()['nombre']);
        $this->assertSame($nivel, Reputacion::nivelPara($puntos)['nombre']);
        $this->assertSame($siguiente, $reputacion->siguienteNivel()['nombre'] ?? null);
        $this->assertSame($progreso, $reputacion->progreso());
    }

    public function test_los_puntos_que_faltan_para_el_siguiente_nivel(): void
    {
        $this->assertSame(10, (new Reputacion(0))->puntosParaSiguiente());
        $this->assertSame(1, (new Reputacion(24))->puntosParaSiguiente());
        $this->assertSame(40, (new Reputacion(50))->puntosParaSiguiente());
        $this->assertNull((new Reputacion(90))->puntosParaSiguiente());
    }

    public function test_los_niveles_empiezan_en_cero_y_van_de_menor_a_mayor(): void
    {
        $minimos = array_column(Reputacion::NIVELES, 'minimo');
        $ordenados = $minimos;
        sort($ordenados);

        $this->assertSame(0, $minimos[0]);
        $this->assertSame($ordenados, $minimos);
        $this->assertSame(count($minimos), count(array_unique($minimos)));
        $this->assertSame(['Debutante', 'Suplente', 'Titular', 'Crack', 'Leyenda'], array_column(Reputacion::NIVELES, 'nombre'));
    }

    // ——— Medallas ———

    // [slug => obtenida]
    private function medallasDe(Reputacion $reputacion): array
    {
        return array_column($reputacion->medallas(), 'obtenida', 'slug');
    }

    public function test_un_usuario_nuevo_solo_tiene_la_medalla_de_juego_limpio(): void
    {
        $reputacion = Reputacion::de(User::factory()->create());

        $this->assertSame([
            'primer-post' => false,
            'primer-voto' => false,
            'manita' => false,
            'conversador' => false,
            'juego-limpio' => true,
            'convocante' => false,
        ], $this->medallasDe($reputacion));
        $this->assertSame(1, $reputacion->medallasObtenidas());
    }

    public function test_las_medallas_se_consiguen_justo_al_cumplir_su_requisito(): void
    {
        $usuario = User::factory()->create();
        $ajeno = $this->postDe(User::factory()->create());

        // Un post menos y un comentario menos de lo que piden (ninguno es convocatoria todavía)
        $post = $this->postDe($usuario);
        for ($i = 1; $i < Reputacion::POSTS_MANITA - 1; $i++) {
            $this->postDe($usuario);
        }
        for ($i = 0; $i < Reputacion::COMENTARIOS_CONVERSADOR - 1; $i++) {
            $this->comentarioDe($usuario, $ajeno);
        }

        $medallas = $this->medallasDe(Reputacion::de($usuario));
        $this->assertTrue($medallas['primer-post']);
        $this->assertFalse($medallas['primer-voto']);
        $this->assertFalse($medallas['manita']);
        $this->assertFalse($medallas['conversador']);
        $this->assertFalse($medallas['convocante']);

        $this->postDe($usuario, ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);
        $this->comentarioDe($usuario, $ajeno);
        $this->votar($post, 1);

        $this->assertSame([
            'primer-post' => true,
            'primer-voto' => true,
            'manita' => true,
            'conversador' => true,
            'juego-limpio' => true,
            'convocante' => true,
        ], $this->medallasDe(Reputacion::de($usuario)));
    }

    public function test_la_medalla_convocante_solo_cuenta_convocatorias_faltan_jugadores(): void
    {
        $usuario = User::factory()->create();
        $this->postDe($usuario, ['kind' => 'cronica']);
        $this->postDe($usuario, ['kind' => 'debate']);
        $this->postDe($usuario, ['kind' => 'busco-rival']);

        $this->assertFalse($this->medallasDe(Reputacion::de($usuario))['convocante']);

        $this->postDe($usuario, ['kind' => Post::KIND_SIGNUPS, 'slots' => 6]);

        $this->assertTrue($this->medallasDe(Reputacion::de($usuario))['convocante']);
    }

    public function test_la_medalla_de_primer_voto_tambien_vale_con_un_voto_a_un_comentario(): void
    {
        $usuario = User::factory()->create();
        $this->votar($this->comentarioDe($usuario, $this->postDe(User::factory()->create())), 1);

        $medallas = $this->medallasDe(Reputacion::de($usuario));
        $this->assertTrue($medallas['primer-voto']);
        $this->assertFalse($medallas['primer-post']);
    }

    public function test_una_sancion_quita_juego_limpio_aunque_haya_caducado_pero_no_si_se_levanto(): void
    {
        $sancionado = User::factory()->create();
        Sanction::create(['user_id' => $sancionado->id, 'sanction_type' => 'WARNING', 'reason' => 'Aviso']);

        $caducada = User::factory()->create();
        Sanction::create([
            'user_id' => $caducada->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Ya terminó',
            'expires_at' => now()->subDay(),
        ]);

        $levantada = User::factory()->create();
        Sanction::create(['user_id' => $levantada->id, 'sanction_type' => 'BAN', 'reason' => 'Error'])
            ->forceFill(['revoked_at' => now()])->save();

        $this->assertFalse($this->medallasDe(Reputacion::de($sancionado))['juego-limpio']);
        $this->assertFalse($this->medallasDe(Reputacion::de($caducada))['juego-limpio']);
        $this->assertTrue($this->medallasDe(Reputacion::de($levantada))['juego-limpio']);
        // Las sanciones de otros no afectan
        $this->assertTrue($this->medallasDe(Reputacion::de(User::factory()->create()))['juego-limpio']);
    }

    public function test_hay_como_mucho_seis_medallas_con_nombre_descripcion_e_icono(): void
    {
        $medallas = (new Reputacion(0))->medallas();

        $this->assertLessThanOrEqual(6, count($medallas));
        foreach ($medallas as $medalla) {
            $this->assertNotSame('', $medalla['nombre']);
            $this->assertNotSame('', $medalla['descripcion']);
            $this->assertStringStartsWith('fa-', $medalla['icono']);
        }
    }

    // ——— Dónde se ve ———

    public function test_el_perfil_muestra_nivel_puntos_progreso_y_medallas(): void
    {
        $usuario = User::factory()->create(['username' => 'la_suplente']);
        $this->votar($this->postDe($usuario), 13);

        $this->get(route('users.show', 'la_suplente'))
            ->assertOk()
            ->assertSee('Reputación')
            ->assertSee('data-level="suplente"', false)
            ->assertSeeInOrder(['Nivel: ', 'Suplente'], false)
            ->assertSeeInOrder(['13', 'puntos'])
            // 13 puntos: 3 de los 15 que separan Suplente (10) de Titular (25)
            ->assertSee('role="progressbar"', false)
            ->assertSee('aria-valuenow="20"', false)
            ->assertSee('aria-label="Progreso hasta el nivel Titular"', false)
            ->assertSee('aria-valuetext="13 de 25 puntos"', false)
            ->assertSee('Faltan 12 puntos')
            ->assertSeeInOrder(['Medallas', '3 de 6'])
            // Conseguidas y pendientes (estas, marcadas y con su requisito)
            ->assertSee('<li class="medal" data-medal="primer-post">', false)
            ->assertSee('<li class="medal" data-medal="primer-voto">', false)
            ->assertSee('<li class="medal" data-medal="juego-limpio">', false)
            ->assertSee('<li class="medal is-pending" data-medal="manita">', false)
            ->assertSee('<li class="medal is-pending" data-medal="conversador">', false)
            ->assertSee('<li class="medal is-pending" data-medal="convocante">', false)
            ->assertSeeInOrder([
                'Manita', 'Pendiente', 'Publicar 5 crónicas.',
                'Conversador', 'Pendiente', 'Escribir 10 comentarios.',
                'Convocante', 'Pendiente', 'Publicar una convocatoria «Faltan jugadores».',
            ]);
    }

    public function test_el_perfil_de_una_leyenda_no_tiene_siguiente_nivel(): void
    {
        $usuario = User::factory()->create(['username' => 'la_leyenda']);
        $this->votar($this->postDe($usuario), 90);

        $this->get(route('users.show', 'la_leyenda'))
            ->assertOk()
            ->assertSee('data-level="leyenda"', false)
            ->assertSee('aria-valuenow="100"', false)
            ->assertSee('Ha llegado al nivel más alto.')
            ->assertDontSee('para el nivel');
    }

    public function test_la_pagina_de_un_post_muestra_la_insignia_de_nivel_del_autor(): void
    {
        $autor = User::factory()->create(['username' => 'la_titular']);
        $post = $this->postDe($autor);
        $this->votar($post, 25);
        // Un comentarista con otro nivel: la insignia es la del autor del post
        $this->comentarioDe(User::factory()->create(), $post);

        $respuesta = $this->get(route('post.show', $post->post_id))->assertOk()
            ->assertSee('data-level="titular"', false)
            ->assertSeeInOrder(['la_titular', 'Nivel: ', 'Titular'], false);

        $this->assertSame(1, substr_count($respuesta->getContent(), 'data-level='));
    }

    public function test_las_listas_de_posts_no_llevan_insignia_de_nivel(): void
    {
        $autor = User::factory()->create();
        $this->votar($this->postDe($autor), 5);

        $this->actingAs($autor)->get(route('homepage'))->assertOk()->assertDontSee('data-level=', false);

        // Para visitantes, el líder de la temporada lleva su insignia en el campo, pero nunca en las filas de posts
        $html = $this->get(route('homepage'))->assertOk()->getContent();
        $lista = substr($html, strpos($html, 'class="standings'));

        $this->assertStringNotContainsString('data-level=', $lista);
    }

    // ——— Rendimiento ———

    public function test_el_perfil_no_lanza_mas_consultas_con_mas_posts_comentarios_votos_y_sanciones(): void
    {
        $usuario = User::factory()->create();
        $crecer = function () use ($usuario) {
            for ($i = 0; $i < 4; $i++) {
                $post = $this->postDe($usuario);
                $this->votar($post, 2);
                $this->votar($this->comentarioDe($usuario, $post), 1);
                Sanction::create(['user_id' => $usuario->id, 'sanction_type' => 'WARNING', 'reason' => 'Aviso']);
            }
        };
        $crecer();

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('users.show', $usuario->username))->assertOk(),
            $crecer,
            // 7 del perfil y la reputación + 2 del mapa de actividad (una por tabla) + 1 de los
            // trofeos de temporada (constante, tenga los que tenga)
            maximo: 10,
        );
    }

    public function test_la_reputacion_de_un_perfil_son_dos_consultas(): void
    {
        $usuario = User::factory()->create();
        $this->votar($this->postDe($usuario), 3);

        $this->assertSame(2, $this->contarConsultas(fn () => Reputacion::de($usuario)));
    }
}
