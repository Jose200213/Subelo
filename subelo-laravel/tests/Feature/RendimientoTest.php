<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Livewire\SanctionUser;
use App\Livewire\UserSanctions;
use App\Livewire\VoteButton;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Las páginas no lanzan más consultas al aumentar los posts, comentarios o usuarios (sin N+1)
class RendimientoTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    // Posts de autores distintos, con comentarios, votos y un reporte del lector
    private function crearPosts(int $cuantos, ?User $lector = null): void
    {
        for ($i = 0; $i < $cuantos; $i++) {
            $autor = User::factory()->create();
            $post = $this->postDe($autor);
            $comentario = $this->comentarioDe(User::factory()->create(), $post);
            $this->votoDe(User::factory()->create(), $post);

            if ($lector) {
                $this->votoDe($lector, $post);
                $this->votoDe($lector, $comentario);
            }
        }
    }

    public function test_la_portada_no_lanza_mas_consultas_con_mas_posts_para_un_visitante(): void
    {
        $this->crearPosts(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('homepage'))->assertOk(),
            fn () => $this->crearPosts(6),
            maximo: 8,
        );
    }

    public function test_la_portada_no_lanza_mas_consultas_con_mas_posts_con_sesion(): void
    {
        $lector = User::factory()->create();
        $this->crearPosts(2, $lector);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('homepage'))->assertOk(),
            fn () => $this->crearPosts(6, $lector),
            maximo: 15,
        );
    }

    public function test_la_portada_no_lanza_mas_consultas_para_un_moderador(): void
    {
        $moderador = User::factory()->moderator()->create();
        $this->crearPosts(2, $moderador);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($moderador)->get(route('homepage'))->assertOk(),
            fn () => $this->crearPosts(6, $moderador),
            maximo: 15,
        );
    }

    public function test_la_portada_pagina_y_mantiene_filtros_y_orden(): void
    {
        $porPagina = PostList::PER_PAGE;
        $autor = User::factory()->create();
        for ($i = 1; $i <= $porPagina + 2; $i++) {
            $this->postDe($autor, ['title' => "Crónica número {$i}", 'creation_date' => now()->subMinutes($i)]);
        }
        $this->postDe($autor, ['title' => 'Otro tema distinto']);

        $lista = Livewire::test(PostList::class, ['sort' => 'recent', 'search' => 'Crónica']);

        $this->assertSame($porPagina, $lista->viewData('posts')->count());
        $this->assertSame($porPagina + 2, $lista->viewData('posts')->total());
        $lista->assertSee('Crónica número 1')
            ->assertDontSee('Crónica número '.($porPagina + 1))
            ->assertDontSee('Otro tema distinto');

        $lista->call('gotoPage', 2)
            ->assertSee('Crónica número '.($porPagina + 1))
            ->assertSee('Crónica número '.($porPagina + 2))
            ->assertDontSee('Otro tema distinto')
            ->assertSet('sort', 'recent')
            ->assertSet('search', 'Crónica');
    }

    public function test_la_busqueda_encuentra_por_nombre_de_usuario_del_autor(): void
    {
        $this->postDe(User::factory()->create(['username' => 'marcos_basket']), ['title' => 'Triple sobre la bocina', 'content' => 'Partidazo']);
        $this->postDe(User::factory()->create(['username' => 'ana_tenis']), ['title' => 'Bola de partido', 'content' => 'Otro día']);

        Livewire::test(PostList::class, ['search' => 'marcos'])
            ->assertSee('Triple sobre la bocina')
            ->assertDontSee('Bola de partido');

        // El título y la crónica siguen contando
        Livewire::test(PostList::class, ['search' => 'Bola'])
            ->assertSee('Bola de partido')
            ->assertDontSee('Triple sobre la bocina');
    }

    public function test_buscar_por_autor_no_lanza_una_consulta_por_post(): void
    {
        // Partimos de un resultado: así se compara 1 post encontrado con 7
        $this->postDe(User::factory()->create(['username' => 'autor_0']));

        $this->assertConsultasNoCrecen(
            fn () => Livewire::test(PostList::class, ['search' => 'autor_']),
            fn () => collect(range(1, 6))->each(fn ($i) => $this->postDe(User::factory()->create(['username' => "autor_{$i}"]))),
        );
    }

    public function test_el_buscador_anuncia_que_busca_tambien_por_autor(): void
    {
        $this->get(route('homepage'))->assertSee('placeholder="Buscar por título, crónica o autor"', false);
    }

    public function test_cambiar_un_filtro_vuelve_a_la_primera_pagina(): void
    {
        $autor = User::factory()->create();
        for ($i = 1; $i <= PostList::PER_PAGE + 2; $i++) {
            $this->postDe($autor, ['title' => "Crónica número {$i}"]);
        }

        Livewire::test(PostList::class)
            ->call('gotoPage', 2)
            ->assertSet('paginators.page', 2)
            ->dispatch('filter-changed', filters: ['search' => 'Crónica', 'sort' => 'recent'])
            ->assertSet('paginators.page', 1);
    }

    public function test_el_detalle_de_un_post_no_lanza_mas_consultas_con_mas_comentarios(): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $comentar = function (int $cuantos) use ($post, $lector) {
            for ($i = 0; $i < $cuantos; $i++) {
                $comentario = $this->comentarioDe(User::factory()->create(), $post);
                $this->votoDe($lector, $comentario);
                $this->votoDe(User::factory()->create(), $comentario);
            }
        };
        $comentar(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', $post->post_id))->assertOk(),
            fn () => $comentar(6),
            maximo: 16,
        );
    }

    public function test_el_detalle_no_lanza_mas_consultas_para_un_visitante(): void
    {
        $post = $this->postDe(User::factory()->create());
        $comentar = function (int $cuantos) use ($post) {
            for ($i = 0; $i < $cuantos; $i++) {
                $this->comentarioDe(User::factory()->create(), $post);
            }
        };
        $comentar(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('post.show', $post->post_id))->assertOk(),
            fn () => $comentar(6),
            maximo: 8,
        );
    }

    public function test_el_perfil_publico_no_lanza_mas_consultas_con_mas_posts(): void
    {
        $lector = User::factory()->create();
        $autor = User::factory()->create();
        $publicar = function (int $cuantos) use ($autor, $lector) {
            for ($i = 0; $i < $cuantos; $i++) {
                $post = $this->postDe($autor);
                $this->comentarioDe($lector, $post);
                $this->votoDe($lector, $post);
            }
        };
        $publicar(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('users.show', $autor->username))->assertOk(),
            fn () => $publicar(6),
            maximo: 16,
        );
    }

    public function test_mis_posts_no_lanza_mas_consultas_con_mas_posts(): void
    {
        $autor = User::factory()->create();
        $publicar = function (int $cuantos) use ($autor) {
            for ($i = 0; $i < $cuantos; $i++) {
                $post = $this->postDe($autor);
                $this->comentarioDe(User::factory()->create(), $post);
                $this->votoDe(User::factory()->create(), $post);
            }
        };
        $publicar(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($autor)->get(route('posts.mine'))->assertOk(),
            fn () => $publicar(6),
            maximo: 14,
        );
    }

    // Usuarios USER con sanciones y posts, y un reporte pendiente por cada uno
    private function poblarPanel(int $cuantos): void
    {
        $admin = User::where('role', 'ADMIN')->first();

        for ($i = 0; $i < $cuantos; $i++) {
            $usuario = User::factory()->create();
            $post = $this->postDe($usuario);
            Sanction::create([
                'user_id' => $usuario->id,
                'moderator_id' => $admin->id,
                'sanction_type' => $i % 2 ? 'SUSPENSION' : 'WARNING',
                'reason' => 'Motivo',
                'expires_at' => $i % 2 ? now()->addDays(3) : null,
            ]);
            Report::create([
                'reporter_id' => $admin->id,
                'reportable_type' => 'POST',
                'reportable_id' => $post->post_id,
                'reason' => 'Spam',
            ]);
        }
    }

    public function test_el_panel_de_administracion_no_lanza_mas_consultas_con_mas_usuarios_y_posts(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        $this->poblarPanel(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($admin)->get(route('admin-panel'))->assertOk(),
            fn () => $this->poblarPanel(5),
            maximo: 25,
        );
    }

    public function test_el_panel_de_moderacion_no_lanza_mas_consultas_con_mas_usuarios_y_posts(): void
    {
        User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $this->poblarPanel(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($moderador)->get(route('moderation-panel'))->assertOk(),
            fn () => $this->poblarPanel(5),
            maximo: 25,
        );
    }

    public function test_los_paneles_paginan_usuarios_y_posts(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'la_admin']);
        $autor = User::factory()->create(['username' => 'autor_antiguo']);
        $this->postDe($autor, ['title' => 'Post más antiguo']);
        User::factory()->count(12)->create();
        for ($i = 1; $i <= 11; $i++) {
            $this->postDe($autor, ['title' => "Post reciente {$i}"]);
        }

        // Primera página: los 10 posts más nuevos y los 10 primeros usuarios
        $this->actingAs($admin)->get(route('admin-panel'))
            ->assertOk()
            ->assertSee('Total: 14 usuarios')
            ->assertSee('Total: 12 publicaciones')
            ->assertSee('Post reciente 11')
            ->assertDontSee('Post más antiguo');

        // Cada tabla tiene su propia paginación
        $this->actingAs($admin)->get(route('admin-panel', ['posts_page' => 2]))
            ->assertOk()
            ->assertSee('Post más antiguo')
            ->assertSee('la_admin');
    }

    public function test_el_panel_muestra_el_estado_de_sancion_de_cada_usuario(): void
    {
        $admin = User::factory()->admin()->create();
        $baneado = User::factory()->create();
        $suspendido = User::factory()->create();
        Sanction::create(['user_id' => $baneado->id, 'moderator_id' => $admin->id, 'sanction_type' => 'BAN', 'reason' => 'Spam']);
        Sanction::create([
            'user_id' => $suspendido->id, 'moderator_id' => $admin->id, 'sanction_type' => 'SUSPENSION',
            'reason' => 'Insultos', 'expires_at' => now()->addDays(3),
        ]);

        $this->actingAs($admin)->get(route('admin-panel'))
            ->assertOk()
            ->assertSee('Baneado')
            ->assertSee('Suspendido hasta el '.now()->addDays(3)->format('d/m/Y'))
            ->assertSee('Activo');
    }

    public function test_los_botones_de_sancion_no_consultan_nada_hasta_abrir_su_modal(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        $usuario = User::factory()->create();
        Sanction::create(['user_id' => $usuario->id, 'moderator_id' => $admin->id, 'sanction_type' => 'WARNING', 'reason' => 'Aviso']);
        $this->actingAs($admin);

        // Con los datos que les pasa la tabla, montar los botones no consulta la BD
        $consultas = $this->contarConsultas(function () use ($usuario) {
            Livewire::test(UserSanctions::class, ['userId' => $usuario->id, 'target' => $usuario, 'count' => 1])
                ->assertSee('1');
            Livewire::test(SanctionUser::class, ['userId' => $usuario->id, 'username' => $usuario->username]);
        });
        $this->assertSame(0, $consultas);

        // Al abrir el historial sí se carga
        Livewire::test(UserSanctions::class, ['userId' => $usuario->id, 'target' => $usuario, 'count' => 1])
            ->assertDontSee('Aviso')
            ->set('showing', true)
            ->assertSee('Aviso');
    }

    public function test_votar_actualiza_el_contador_sin_recontar(): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $this->votoDe(User::factory()->create(), $post);

        Livewire::actingAs($lector)
            ->test(VoteButton::class, ['item' => $post, 'hasVoted' => false, 'count' => 1])
            ->assertSet('votesCount', 1)
            ->call('voteItem')
            ->assertSet('votesCount', 2)
            ->assertSet('hasVoted', true)
            ->call('voteItem')
            ->assertSet('votesCount', 1)
            ->assertSet('hasVoted', false);
    }
}
