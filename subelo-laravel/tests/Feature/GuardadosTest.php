<?php

namespace Tests\Feature;

use App\Livewire\BookmarkButton;
use App\Models\Bookmark;
use App\Models\Post;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «Guardados»: guardar posts para después y verlos en /guardados
class GuardadosTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function boton(?User $quien, Post $post, ?bool $guardado = false)
    {
        $livewire = $quien ? Livewire::actingAs($quien) : Livewire::withoutLazyLoading();

        return $livewire->test(BookmarkButton::class, ['postId' => $post->post_id, 'title' => $post->title, 'bookmarked' => $guardado]);
    }

    private function guardar(User $quien, Post $post, $cuando = null): Bookmark
    {
        return Bookmark::forceCreate([
            'user_id' => $quien->id,
            'post_id' => $post->post_id,
            'created_at' => $cuando ?? now(),
            'updated_at' => $cuando ?? now(),
        ]);
    }

    // ——— Guardar y quitar ———

    public function test_un_usuario_guarda_un_post_y_lo_quita(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create(), ['title' => 'Crónica del derbi']);

        $boton = $this->boton($usuario, $post)
            ->assertSee('aria-label="Guardar: Crónica del derbi"', false)
            ->assertSee('aria-pressed="false"', false)
            ->call('toggle')
            ->assertSet('bookmarked', true)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('Quitar de guardados: Crónica del derbi');

        $marcador = Bookmark::sole();
        $this->assertSame($usuario->id, $marcador->user_id);
        $this->assertSame($post->post_id, $marcador->post_id);

        $boton->call('toggle')->assertSet('bookmarked', false)->assertSee('aria-pressed="false"', false);
        $this->assertSame(0, Bookmark::count());
    }

    public function test_puede_guardar_tambien_un_post_propio(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->boton($autor, $post)->call('toggle')->assertSet('bookmarked', true);
        $this->assertSame(1, $autor->bookmarks()->count());
    }

    public function test_guardar_dos_veces_no_crea_un_duplicado(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        // Dos pestañas con el botón sin pulsar: las dos intentan guardar
        $this->boton($usuario, $post)->call('toggle')->assertSet('bookmarked', true);
        $this->guardarOtraVezDesdeOtraPestana($usuario, $post);

        $this->assertSame(1, Bookmark::count());
    }

    // Segunda pestaña desactualizada: el marcador ya existe, así que lo quita (no falla ni duplica)
    private function guardarOtraVezDesdeOtraPestana(User $usuario, Post $post): void
    {
        $this->boton($usuario, $post)->call('toggle')->assertHasNoErrors()->assertSet('bookmarked', false);
        $this->boton($usuario, $post)->call('toggle')->assertSet('bookmarked', true);
    }

    public function test_la_base_de_datos_no_admite_dos_marcadores_del_mismo_usuario_y_post(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $this->guardar($usuario, $post);

        // Lo que usa el botón no falla: devuelve el que ya había
        $this->assertSame(Bookmark::sole()->id, Bookmark::createOrFirst(['user_id' => $usuario->id, 'post_id' => $post->post_id])->id);

        $this->expectException(UniqueConstraintViolationException::class);
        $this->guardar($usuario, $post);
    }

    public function test_los_marcadores_de_cada_usuario_son_independientes(): void
    {
        $ana = User::factory()->create();
        $luis = User::factory()->create();
        $post = $this->postDe(User::factory()->create(), ['title' => 'Crónica compartida']);

        $this->boton($ana, $post)->call('toggle');
        $this->boton($luis, $post)->call('toggle');
        $this->boton($ana, $post, guardado: true)->call('toggle');

        $this->assertSame(0, $ana->bookmarks()->count());
        $this->assertSame(1, $luis->bookmarks()->count());
        $this->actingAs($ana)->get(route('bookmarks.index'))->assertDontSee('Crónica compartida');
        $this->actingAs($luis)->get(route('bookmarks.index'))->assertSee('Crónica compartida');
    }

    public function test_no_se_puede_guardar_un_post_que_no_existe(): void
    {
        $usuario = User::factory()->create();

        try {
            Livewire::actingAs($usuario)
                ->test(BookmarkButton::class, ['postId' => 9999, 'bookmarked' => false])
                ->call('toggle');
            $this->fail('Guardar un post que no existe debería dar 404.');
        } catch (ModelNotFoundException) {
            $this->assertSame(0, Bookmark::count());
        }
    }

    // ——— Quién puede ———

    public function test_un_visitante_ve_el_boton_como_enlace_al_login_y_no_guarda(): void
    {
        $post = $this->postDe(User::factory()->create(), ['title' => 'Crónica del derbi']);

        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('aria-label="Inicia sesión para guardar: Crónica del derbi"', false);
        $this->get(route('post.show', $post->post_id))->assertOk()->assertSee('Inicia sesión para guardar', false);

        Livewire::test(BookmarkButton::class, ['postId' => $post->post_id, 'bookmarked' => false])
            ->call('toggle')
            ->assertRedirect(route('login'));
        $this->assertSame(0, Bookmark::count());

        $this->get(route('bookmarks.index'))->assertRedirect(route('login'));
    }

    public function test_un_suspendido_no_guarda_ni_quita_pero_ve_sus_guardados(): void
    {
        $usuario = User::factory()->create();
        $guardado = $this->postDe(User::factory()->create(), ['title' => 'Ya guardado']);
        $otro = $this->postDe(User::factory()->create());
        $this->guardar($usuario, $guardado);
        Sanction::create(['user_id' => $usuario->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Motivo', 'expires_at' => now()->addDay()]);

        $this->boton($usuario, $otro)->assertSee('disabled', false)->call('toggle')->assertForbidden();
        $this->boton($usuario, $guardado, guardado: true)->call('toggle')->assertForbidden();
        $this->assertSame([$guardado->post_id], Bookmark::pluck('post_id')->all());

        $this->actingAs($usuario)->get(route('bookmarks.index'))->assertOk()->assertSee('Ya guardado');
    }

    public function test_un_baneado_no_guarda(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        Sanction::create(['user_id' => $usuario->id, 'sanction_type' => 'BAN', 'reason' => 'Motivo']);

        // La página le cierra la sesión, como todas
        $this->actingAs($usuario)->get(route('bookmarks.index'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Y la policy y el botón lo impiden igualmente
        $this->assertFalse($usuario->fresh()->can('create', Bookmark::class));
        $this->boton($usuario->fresh(), $post)->call('toggle')->assertForbidden();
        $this->assertSame(0, Bookmark::count());
    }

    // ——— Estado cargado y página ———

    public function test_el_estado_llega_cargado_desde_for_cards(): void
    {
        $usuario = User::factory()->create();
        $guardado = $this->postDe(User::factory()->create(), ['title' => 'Guardado']);
        $sinGuardar = $this->postDe(User::factory()->create(), ['title' => 'Sin guardar']);
        $this->guardar($usuario, $guardado);
        // El marcador de otra persona no cuenta para mí
        $this->guardar(User::factory()->create(), $sinGuardar);

        $posts = Post::forCards($usuario)->get()->keyBy('post_id');
        $this->assertTrue((bool) $posts[$guardado->post_id]->viewer_has_bookmarked);
        $this->assertFalse((bool) $posts[$sinGuardar->post_id]->viewer_has_bookmarked);

        // Sin sesión no se añade nada
        $this->assertNull(Post::forCards(null)->first()->viewer_has_bookmarked);

        // El Inicio y la página del post pintan cada botón en su estado
        $this->actingAs($usuario)->get(route('homepage'))
            ->assertSee('aria-label="Quitar de guardados: Guardado"', false)
            ->assertSee('aria-label="Guardar: Sin guardar"', false);
        $this->actingAs($usuario)->get(route('post.show', $guardado->post_id))
            ->assertSee('aria-label="Quitar de guardados: Guardado"', false);
        $this->actingAs($usuario)->get(route('post.show', $sinGuardar->post_id))
            ->assertSee('aria-label="Guardar: Sin guardar"', false);
    }

    public function test_la_pagina_lista_mis_guardados_del_ultimo_al_primero(): void
    {
        $usuario = User::factory()->create();
        $autor = User::factory()->create();
        $primero = $this->postDe($autor, ['title' => 'Guardado primero']);
        $ultimo = $this->postDe($autor, ['title' => 'Guardado después']);
        $this->postDe($autor, ['title' => 'Nunca guardado']);
        $this->guardar($usuario, $primero, now()->subDay());
        $this->guardar($usuario, $ultimo, now());

        $respuesta = $this->actingAs($usuario)->get(route('bookmarks.index'))->assertOk();

        $respuesta->assertSeeInOrder(['<h1', 'Guardados', '2 crónicas guardadas', 'Guardado después', 'Guardado primero'], false)
            ->assertDontSee('Nunca guardado')
            ->assertSee('aria-label="Quitar de guardados: Guardado primero"', false);
        $this->assertSame(1, substr_count($respuesta->getContent(), '<h1'));
        $this->assertStringContainsString('<title>Guardados · Súbelo</title>', $respuesta->getContent());
    }

    public function test_la_pagina_esta_paginada(): void
    {
        $usuario = User::factory()->create();
        $autor = User::factory()->create();
        for ($i = 1; $i <= 11; $i++) {
            $this->guardar($usuario, $this->postDe($autor, ['title' => "Crónica número {$i}"]), now()->subMinutes(20 - $i));
        }

        $this->actingAs($usuario)->get(route('bookmarks.index'))
            ->assertSee('11 crónicas guardadas')
            ->assertSee('Crónica número 11')
            ->assertDontSee('Crónica número 1<', false)
            ->assertSee('page=2', false);
        $this->actingAs($usuario)->get(route('bookmarks.index', ['page' => 2]))->assertSee('Crónica número 1');
    }

    public function test_sin_guardados_muestra_el_estado_vacio_con_una_salida(): void
    {
        $this->actingAs(User::factory()->create())->get(route('bookmarks.index'))
            ->assertOk()
            ->assertSee('El banquillo está vacío')
            ->assertSee('href="'.route('homepage').'"', false)
            ->assertDontSee('post-row', false);
    }

    public function test_el_menu_del_usuario_enlaza_a_guardados(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('homepage'))->getContent();

        // En el menú de escritorio, en el del móvil y en la búsqueda rápida (Ctrl K)
        $this->assertSame(3, substr_count($html, 'href="'.route('bookmarks.index').'"'));
    }

    public function test_un_visitante_no_tiene_enlace_a_guardados(): void
    {
        $this->get(route('homepage'))->assertOk()->assertDontSee(route('bookmarks.index'), false);
    }

    // ——— Borrados ———

    public function test_borrar_un_post_borra_sus_marcadores_y_no_los_de_otros_posts(): void
    {
        $usuario = User::factory()->create();
        $borrado = $this->postDe(User::factory()->create());
        $otro = $this->postDe(User::factory()->create(), ['title' => 'Sigue guardado']);
        $this->guardar($usuario, $borrado);
        $this->guardar(User::factory()->create(), $borrado);
        $this->guardar($usuario, $otro);

        $borrado->delete();

        $this->assertSame([$otro->post_id], Bookmark::pluck('post_id')->all());
        $this->actingAs($usuario)->get(route('bookmarks.index'))->assertOk()->assertSee('1 crónica guardada')->assertSee('Sigue guardado');
    }

    public function test_borrar_un_usuario_borra_sus_marcadores_y_los_de_sus_posts(): void
    {
        $usuario = User::factory()->create();
        $otro = User::factory()->create();
        $postDelUsuario = $this->postDe($usuario);
        $postAjeno = $this->postDe($otro);
        $this->guardar($usuario, $postAjeno);
        $this->guardar($otro, $postDelUsuario);
        $this->guardar($otro, $postAjeno);

        $usuario->delete();

        $this->assertSame(1, Bookmark::count());
        $this->assertSame([$otro->id, $postAjeno->post_id], [Bookmark::sole()->user_id, Bookmark::sole()->post_id]);
    }

    public function test_la_cascada_de_la_base_de_datos_tambien_limpia_sin_eventos(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $this->guardar($usuario, $post);

        // Borrado directo en la tabla: no pasa por los eventos del modelo
        DB::table('posts')->where('post_id', $post->post_id)->delete();

        $this->assertSame(0, Bookmark::count());
    }

    // ——— Rendimiento ———

    public function test_la_pagina_de_guardados_no_lanza_mas_consultas_con_mas_guardados(): void
    {
        $usuario = User::factory()->create();
        $crecer = function (int $cuantos) use ($usuario) {
            for ($i = 0; $i < $cuantos; $i++) {
                $post = $this->postDe(User::factory()->create());
                $this->comentarioDe(User::factory()->create(), $post);
                $this->votoDe(User::factory()->create(), $post);
                $this->guardar($usuario, $post);
            }
        };
        $crecer(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($usuario)->get(route('bookmarks.index'))->assertOk(),
            fn () => $crecer(6),
            maximo: 16,
        );
    }

    public function test_el_inicio_con_guardados_no_lanza_mas_consultas_con_mas_posts(): void
    {
        $usuario = User::factory()->create();
        $crecer = function (int $cuantos) use ($usuario) {
            for ($i = 0; $i < $cuantos; $i++) {
                $post = $this->postDe(User::factory()->create());
                $this->guardar($usuario, $post);
            }
        };
        $crecer(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($usuario)->get(route('homepage'))->assertOk(),
            fn () => $crecer(6),
            maximo: 16,
        );
    }

    public function test_montar_el_boton_con_el_estado_cargado_no_consulta_nada(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $this->actingAs($usuario);
        $usuario->canParticipate();

        $this->assertSame(0, $this->contarConsultas(
            fn () => Livewire::test(BookmarkButton::class, ['postId' => $post->post_id, 'title' => $post->title, 'bookmarked' => true]),
        ));
    }
}
