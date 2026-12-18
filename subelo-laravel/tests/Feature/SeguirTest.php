<?php

namespace Tests\Feature;

use App\Actions\Follows\FollowUser;
use App\Livewire\FollowButton;
use App\Livewire\PostFilters;
use App\Livewire\PostList;
use App\Models\Follow;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Seguir usuarios y pestaña «Siguiendo» del Inicio
class SeguirTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function boton(?User $lector, User $perfil, bool $siguiendo = false, bool $puede = true)
    {
        $componente = $lector ? Livewire::actingAs($lector) : Livewire::withQueryParams([]);

        return $componente->test(FollowButton::class, [
            'user' => $perfil,
            'following' => $siguiendo,
            'followers' => Follow::where('followed_id', $perfil->id)->count(),
            'followingCount' => 0,
            'canFollow' => $puede,
        ]);
    }

    private function sancionar(User $usuario, string $tipo): void
    {
        Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => $tipo,
            'reason' => 'x',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDay() : null,
        ]);
    }

    public function test_seguir_y_dejar_de_seguir(): void
    {
        $lector = User::factory()->create();
        $perfil = User::factory()->create();

        $this->boton($lector, $perfil)
            ->assertSee('Seguir')
            ->call('toggle')
            ->assertSet('following', true)
            ->assertSet('followers', 1)
            ->assertSee('Siguiendo')
            ->assertDispatched('follow-changed', following: true, username: $perfil->username)
            ->call('toggle')
            ->assertSet('following', false)
            ->assertSet('followers', 0);

        $this->assertSame(0, Follow::count());
    }

    public function test_seguir_dos_veces_no_duplica_la_fila(): void
    {
        $lector = User::factory()->create();
        $perfil = User::factory()->create();
        $accion = app(FollowUser::class);

        // Doble clic u otra pestaña con el botón desfasado: siempre una sola fila
        $this->assertSame(1, $accion->follow($lector, $perfil));
        $this->assertSame(1, $accion->follow($lector, $perfil));
        $this->assertSame(1, Follow::count());

        // Y dejar de seguir dos veces tampoco falla
        $this->assertSame(0, $accion->unfollow($lector, $perfil));
        $this->assertSame(0, $accion->unfollow($lector, $perfil));
    }

    public function test_un_boton_desfasado_no_invierte_lo_que_pide(): void
    {
        $lector = User::factory()->create();
        $perfil = User::factory()->create();
        app(FollowUser::class)->follow($lector, $perfil);

        // Esta pestaña aún enseña «Seguir»: pulsar sigue (y no deja de seguir)
        $this->boton($lector, $perfil, siguiendo: false)
            ->call('toggle')
            ->assertSet('following', true)
            ->assertSet('followers', 1);

        $this->assertSame(1, Follow::count());
    }

    public function test_nadie_se_sigue_a_si_mismo(): void
    {
        $lector = User::factory()->create();

        $this->boton($lector, $lector)
            ->assertDontSeeHtml('wire:click="toggle"')
            ->call('toggle')
            ->assertForbidden();

        $this->assertSame(0, Follow::count());
    }

    public function test_no_se_sigue_a_una_cuenta_baneada(): void
    {
        $lector = User::factory()->create();
        $baneado = User::factory()->create();
        $this->sancionar($baneado, 'BAN');

        $this->boton($lector, $baneado)->call('toggle')->assertForbidden();
        $this->assertSame(0, Follow::count());

        // En su perfil el botón sale desactivado
        $this->actingAs($lector)->get(route('users.show', $baneado->username))
            ->assertOk()
            ->assertSee('Ahora no puedes seguir a esta cuenta');
    }

    public function test_un_suspendido_no_puede_seguir_pero_si_dejar_de_seguir(): void
    {
        $suspendido = User::factory()->create();
        $perfil = User::factory()->create();
        app(FollowUser::class)->follow($suspendido, $perfil);
        $otro = User::factory()->create();
        $this->sancionar($suspendido, 'SUSPENSION');

        $this->boton($suspendido, $otro)->call('toggle')->assertForbidden();

        $this->boton($suspendido, $perfil, siguiendo: true)
            ->call('toggle')
            ->assertSet('following', false);

        $this->assertSame(0, Follow::count());
    }

    public function test_un_visitante_va_al_login(): void
    {
        $perfil = User::factory()->create();

        $this->boton(null, $perfil)
            ->assertSeeHtml('href="'.route('login').'"')
            ->call('toggle')
            ->assertRedirect(route('login'));

        $this->get(route('users.show', $perfil->username))->assertOk()->assertSee('Inicia sesión para seguir');
    }

    public function test_el_perfil_muestra_seguidores_y_seguidos(): void
    {
        $perfil = User::factory()->create();
        $lector = User::factory()->create();
        $accion = app(FollowUser::class);
        $accion->follow($lector, $perfil);
        $accion->follow(User::factory()->create(), $perfil);
        $accion->follow($perfil, User::factory()->create());

        $respuesta = $this->actingAs($lector)->get(route('users.show', $perfil->username))->assertOk();

        $componente = $respuesta->viewData('user');
        $this->assertSame(2, $componente->followers_count);
        $this->assertSame(1, $componente->following_count);
        $respuesta->assertSee('seguidores')->assertSee('Siguiendo')->assertSeeHtml('aria-pressed="true"');

        // En su propio perfil no hay botón
        $this->actingAs($perfil)->get(route('users.show', $perfil->username))
            ->assertOk()
            ->assertDontSee('Dejar de seguir');
    }

    public function test_la_pestana_siguiendo_solo_muestra_a_quien_sigo_y_sin_mvp(): void
    {
        $lector = User::factory()->create();
        $seguido = User::factory()->create();
        $otro = User::factory()->create();
        // Con un voto ajeno (el autovoto no hace MVP), para que en «Todos» haya MVP
        $this->votoDe(User::factory()->create(), $this->postDe($otro, ['title' => 'Crónica de otro']));
        $this->postDe($seguido, ['title' => 'Crónica del seguido']);
        app(FollowUser::class)->follow($lector, $seguido);

        Livewire::actingAs($lector)->test(PostList::class)
            ->assertSee('Crónica de otro')
            ->assertSee('MVP')
            ->set('feed', 'following')
            ->assertSee('Crónica del seguido')
            ->assertDontSee('Crónica de otro')
            ->assertViewHas('mvp', null);
    }

    public function test_un_visitante_con_feed_following_ve_todo(): void
    {
        $autor = User::factory()->create();
        $this->postDe($autor, ['title' => 'Crónica pública']);

        $this->get(route('homepage', ['feed' => 'following']))
            ->assertOk()
            ->assertSee('Crónica pública')
            ->assertDontSee('Qué crónicas ver');
    }

    public function test_las_pestanas_solo_salen_con_sesion(): void
    {
        $this->get(route('homepage'))->assertDontSee('Qué crónicas ver');

        // Un visitante no puede activar la pestaña por Livewire
        Livewire::test(PostFilters::class)->call('setFeed', 'following')->assertSet('feed', '');

        $this->actingAs(User::factory()->create())->get(route('homepage'))->assertSee('Qué crónicas ver');
    }

    public function test_los_estados_vacios_de_siguiendo(): void
    {
        $lector = User::factory()->create();

        Livewire::actingAs($lector)->test(PostList::class, ['feed' => 'following'])
            ->assertSee('Aún no sigues a nadie')
            ->assertSee('Buscar en el ranking');

        app(FollowUser::class)->follow($lector, User::factory()->create());

        Livewire::actingAs($lector)->test(PostList::class, ['feed' => 'following'])
            ->assertSee('Sin crónicas de quien sigues');
    }

    public function test_cambiar_de_pestana_vuelve_a_la_primera_pagina(): void
    {
        $lector = User::factory()->create();

        Livewire::actingAs($lector)->test(PostFilters::class)
            ->call('setFeed', 'following')
            ->assertSet('feed', 'following')
            ->assertDispatched('filter-changed');

        // Limpiar filtros respeta la pestaña (no es un filtro)
        Livewire::actingAs($lector)->test(PostFilters::class, ['feed' => 'following'])
            ->set('search', 'algo')
            ->call('resetFilters')
            ->assertSet('feed', 'following');
    }

    public function test_la_pestana_siguiendo_no_lanza_mas_consultas_con_mas_posts(): void
    {
        $lector = User::factory()->create();
        $seguidos = User::factory()->count(2)->create();
        $seguidos->each(fn (User $seguido) => app(FollowUser::class)->follow($lector, $seguido));
        $this->postDe($seguidos[0]);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($lector)->test(PostList::class, ['feed' => 'following']),
            function () use ($lector) {
                foreach (range(1, 6) as $i) {
                    $autor = User::factory()->create();
                    app(FollowUser::class)->follow($lector, $autor);
                    $this->comentarioDe($lector, $this->postDe($autor, ['title' => "Crónica {$i}"]));
                }
            },
        );
    }

    public function test_el_perfil_no_lanza_mas_consultas_con_mas_seguidores(): void
    {
        $perfil = User::factory()->create();
        $lector = User::factory()->create();

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('users.show', $perfil->username))->assertOk(),
            fn () => User::factory()->count(6)->create()->each(fn (User $fan) => app(FollowUser::class)->follow($fan, $perfil)),
        );
    }
}
