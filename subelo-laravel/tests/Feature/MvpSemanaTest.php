<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «MVP de la semana»: el post con más votos recibidos en los últimos 7 días, destacado en el Inicio
class MvpSemanaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Reloj parado: los límites de la ventana de 7 días se prueban al minuto
        $this->freezeTime();
    }

    private function cronica(string $titulo): Post
    {
        return $this->postDe(User::factory()->create(), ['title' => $titulo]);
    }

    // $cuantos votos (de usuarios nuevos) a un post o comentario, con la fecha indicada
    private function votar($item, int $cuantos, ?Carbon $cuando = null): void
    {
        for ($i = 0; $i < $cuantos; $i++) {
            $this->votoDe(User::factory()->create(), $item)
                ->forceFill(['vote_date' => $cuando ?? now()])
                ->save();
        }
    }

    private function assertMvp(?Post $esperado): void
    {
        $mvp = Post::mvpOfWeek();
        $this->assertSame($esperado?->post_id, $mvp?->post_id);
    }

    // ——— Quién es el MVP ———

    public function test_el_mvp_es_el_post_con_mas_votos_de_la_semana_no_el_mas_votado_de_siempre(): void
    {
        $clasico = $this->cronica('El clásico de siempre');
        $nuevo = $this->cronica('La sorpresa de la jornada');
        $otro = $this->cronica('Uno más');

        // El clásico tiene más votos en total, pero casi todos son antiguos
        $this->votar($clasico, 10, now()->subDays(30));
        $this->votar($clasico, 1, now()->subDay());
        $this->votar($nuevo, 3, now()->subDays(2));
        $this->votar($otro, 2);

        $this->assertMvp($nuevo);
        $this->assertSame(3, (int) Post::mvpOfWeek()->week_votes);
        $this->assertSame(3, (int) Post::mvpOfWeek()->votes_count);
        // Del clásico se contaría 1 esta semana aunque tenga 11 en total
        $nuevo->delete();
        $otro->delete();
        $this->assertSame(1, (int) Post::mvpOfWeek()->week_votes);
        $this->assertSame(11, (int) Post::mvpOfWeek()->votes_count);
    }

    public function test_cuenta_la_fecha_del_voto_no_la_del_post(): void
    {
        $viejo = $this->postDe(User::factory()->create(), ['title' => 'Post antiguo', 'creation_date' => now()->subYear()]);
        $reciente = $this->cronica('Post de hoy');

        $this->votar($viejo, 2);
        $this->votar($reciente, 1);

        $this->assertMvp($viejo);
    }

    public function test_un_voto_justo_dentro_de_los_7_dias_cuenta_y_uno_justo_fuera_no(): void
    {
        $dentro = $this->cronica('Votado hace 7 días menos un minuto');
        $fuera = $this->cronica('Votado hace 7 días y un minuto');

        $this->votar($fuera, 5, now()->subDays(7)->subMinute());
        $this->assertMvp(null);

        $this->votar($dentro, 1, now()->subDays(7)->addMinute());
        $this->assertMvp($dentro);

        // El límite exacto (7 días justos) todavía entra
        $enElLimite = $this->cronica('Votado hace 7 días exactos');
        $this->votar($enElLimite, 2, now()->subDays(7));
        $this->assertMvp($enElLimite);
    }

    public function test_los_votos_a_comentarios_no_cuentan(): void
    {
        $post = $this->cronica('Post con un comentario muy votado');
        $comentario = $this->comentarioDe(User::factory()->create(), $post);
        $this->votar($comentario, 5);

        $this->assertMvp(null);

        // Ni siquiera cuando el id del comentario coincide con el de otro post
        $otro = $this->cronica('Otro post');
        $this->assertSame($post->post_id, $comentario->comment_id);
        $this->votar($otro, 1);

        $this->assertMvp($otro);
        $this->assertSame(1, (int) Post::mvpOfWeek()->week_votes);
    }

    public function test_a_igualdad_de_votos_gana_el_del_voto_mas_reciente(): void
    {
        $primero = $this->cronica('Votado ayer');
        $segundo = $this->cronica('Votado hace una hora');
        $tercero = $this->cronica('Votado hace tres días');

        $this->votar($primero, 2, now()->subDay());
        $this->votar($tercero, 2, now()->subDays(3));
        $this->votar($segundo, 1, now()->subDays(5));
        $this->votar($segundo, 1, now()->subHour());

        $this->assertMvp($segundo);

        // Un voto antiguo (fuera de la semana) no sirve para desempatar ni para sumar
        $this->votar($primero, 1, now()->subDays(8));
        $this->assertMvp($segundo);
    }

    public function test_sin_votos_esta_semana_no_hay_mvp_ni_seccion(): void
    {
        $post = $this->cronica('Solo votos antiguos');
        $this->cronica('Sin votos');
        $this->votar($post, 4, now()->subDays(10));

        $this->assertMvp(null);
        Livewire::test(PostList::class)
            ->assertViewHas('mvp', null)
            ->assertDontSee('MVP de la semana')
            ->assertDontSee('esta semana')
            ->assertDontSee('mvp-titulo', false)
            // La clasificación sigue ahí
            ->assertSee('Solo votos antiguos');
    }

    // ——— Dónde se ve ———

    public function test_un_visitante_ve_el_mvp_en_el_inicio_con_sus_datos(): void
    {
        $autor = User::factory()->create(['username' => 'la_mvp']);
        $post = $this->postDe($autor, ['title' => 'Remontada en el descuento']);
        $this->votar($post, 2, now()->subDays(20));
        $this->votar($post, 3);

        $respuesta = $this->get(route('homepage'))->assertOk();

        $respuesta->assertSeeInOrder([
            '<section class="mvp"',
            'fa-solid fa-trophy" aria-hidden="true"',
            'MVP de la semana',
            'href="'.route('post.show', $post->post_id).'"',
            'Remontada en el descuento',
            'cat-futbol',
            'href="'.route('users.show', 'la_mvp').'"',
            // Los votos de la semana (3), no los de siempre (5)
            'data-mvp-votes="3"',
            'votos',
            'esta semana',
            // Va encima de la clasificación
            'class="standings',
        ], false);

        // Un solo h1 en la página y el MVP como h2
        $html = $respuesta->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('<h2 id="mvp-titulo"', $html);
    }

    public function test_con_sesion_tambien_se_ve_y_un_voto_se_escribe_en_singular(): void
    {
        $post = $this->cronica('Con un solo voto');
        $this->votar($post, 1);

        $this->actingAs(User::factory()->create())->get(route('homepage'))
            ->assertOk()
            ->assertSeeInOrder(['MVP de la semana', 'Con un solo voto', 'data-mvp-votes="1"', 'voto <br>esta semana'], false);
    }

    public function test_se_oculta_al_buscar_o_filtrar_y_el_orden_no_lo_oculta(): void
    {
        $post = $this->cronica('Crónica destacada');
        $this->votar($post, 2);
        $esElMvp = fn ($mvp) => $mvp?->post_id === $post->post_id;

        Livewire::test(PostList::class)->assertViewHas('mvp', $esElMvp)->assertSee('MVP de la semana');

        // Cada filtro por separado, aunque el post siga saliendo en los resultados
        foreach ([
            'search' => 'destacada',
            'category' => (string) $post->category_id,
            'dateFrom' => now()->subDay()->toDateString(),
            'dateTo' => now()->addDay()->toDateString(),
        ] as $filtro => $valor) {
            Livewire::test(PostList::class)
                ->set($filtro, $valor)
                ->assertViewHas('mvp', null)
                ->assertDontSee('MVP de la semana')
                ->assertSee('Crónica destacada')
                // Al quitar el filtro vuelve
                ->set($filtro, '')
                ->assertViewHas('mvp', $esElMvp);
        }

        // Llegar con el filtro en la URL también lo oculta
        $this->get(route('homepage', ['search' => 'destacada']))->assertOk()->assertDontSee('MVP de la semana');

        // Cambiar el orden no es filtrar
        Livewire::test(PostList::class)->set('sort', 'recent')->assertViewHas('mvp', $esElMvp);
    }

    public function test_solo_se_ve_en_la_primera_pagina(): void
    {
        $post = $this->cronica('Crónica destacada');
        $this->votar($post, 2);
        for ($i = 0; $i < PostList::PER_PAGE; $i++) {
            $this->cronica("Relleno {$i}");
        }

        Livewire::test(PostList::class)
            ->assertSee('MVP de la semana')
            ->call('gotoPage', 2)
            ->assertViewHas('mvp', null)
            ->assertDontSee('MVP de la semana')
            ->call('gotoPage', 1)
            ->assertSee('MVP de la semana');

        $this->get(route('homepage', ['page' => 2]))->assertOk()->assertDontSee('MVP de la semana');
    }

    public function test_el_mvp_trae_el_estado_de_voto_del_lector(): void
    {
        $lector = User::factory()->create();
        $post = $this->cronica('Crónica destacada');
        $this->votar($post, 1);

        $this->assertFalse((bool) Post::mvpOfWeek($lector)->viewer_has_voted);
        $this->votoDe($lector, $post);
        $this->assertTrue((bool) Post::mvpOfWeek($lector)->viewer_has_voted);
    }

    // ——— Rendimiento ———

    // Posts de autores distintos con votos de esta semana y antiguos
    private function crearPosts(int $cuantos): void
    {
        for ($i = 0; $i < $cuantos; $i++) {
            $post = $this->cronica("Post {$i} ".uniqid());
            $this->comentarioDe(User::factory()->create(), $post);
            $this->votar($post, 2);
            $this->votar($post, 1, now()->subDays(15));
        }
    }

    public function test_el_inicio_con_mvp_no_lanza_mas_consultas_con_mas_posts_y_votos(): void
    {
        $this->crearPosts(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('homepage'))->assertOk()->assertSee('MVP de la semana'),
            fn () => $this->crearPosts(6),
            maximo: 9,
        );
    }

    public function test_el_inicio_con_mvp_no_lanza_mas_consultas_con_sesion(): void
    {
        $lector = User::factory()->create();
        $this->crearPosts(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('homepage'))->assertOk()->assertSee('MVP de la semana'),
            fn () => $this->crearPosts(6),
            maximo: 16,
        );
    }

    public function test_el_mvp_cuesta_una_sola_consulta_mas(): void
    {
        $this->crearPosts(3);
        $categoria = (string) Post::first()->category_id;

        // Misma lista con y sin MVP: el filtro por deporte deja los mismos posts
        $sinMvp = $this->contarConsultas(fn () => Livewire::test(PostList::class, ['category' => $categoria])->assertViewHas('mvp', null));
        $conMvp = $this->contarConsultas(fn () => Livewire::test(PostList::class)->assertSee('MVP de la semana'));

        $this->assertSame($sinMvp + 1, $conMvp);
        $this->assertSame(1, $this->contarConsultas(fn () => Post::mvpOfWeek()));
    }
}
