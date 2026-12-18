<?php

namespace Tests\Feature;

use App\Actions\Reputation\NotifyLevelUp;
use App\Livewire\VoteButton;
use App\Models\User;
use App\Notifications\LevelUp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Aviso y felicitación al subir de nivel
class SubidaDeNivelTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function avisos(User $autor): int
    {
        return $autor->notifications()->where('type', LevelUp::class)->count();
    }

    // Deja al autor con $puntos votos recibidos en un post suyo (sin pasar por el botón)
    private function conPuntos(User $autor, int $puntos)
    {
        $post = $this->postDe($autor);
        foreach (User::factory()->count($puntos)->create() as $votante) {
            $this->votoDe($votante, $post);
        }

        return $post;
    }

    private function votar(User $votante, $item): void
    {
        Livewire::actingAs($votante)->test(VoteButton::class, ['item' => $item])->call('voteItem');
    }

    public function test_cruzar_un_umbral_avisa_al_autor(): void
    {
        $autor = User::factory()->create();
        $post = $this->conPuntos($autor, 9);

        $this->votar(User::factory()->create(), $post);

        $aviso = $autor->notifications()->where('type', LevelUp::class)->sole();
        $this->assertSame('suplente', $aviso->data['level']);
        $this->assertSame(10, $aviso->data['points']);
        $this->assertSame($post->post_id, $aviso->data['post_id']);
    }

    public function test_el_aviso_lleva_al_post_del_voto_o_a_la_reputacion(): void
    {
        $autor = User::factory()->create(['username' => 'goleador']);
        $nivel = ['slug' => 'suplente', 'nombre' => 'Suplente', 'minimo' => 10, 'icono' => 'fa-shirt'];
        $post = $this->postDe($autor);

        $autor->notify(new LevelUp($nivel, 10, $post->post_id));
        $autor->notify(new LevelUp($nivel, 10));
        [$conPost, $sinPost] = $autor->notifications()->oldest()->get()->all();

        $this->assertSame(route('post.show', $post->post_id), $conPost->data['url']);
        $this->assertSame(route('users.show', 'goleador').'#reputacion', $sinPost->data['url']);
        $this->actingAs($autor)->get(route('notifications.redirect', $sinPost->id))
            ->assertRedirect(route('users.show', 'goleador').'#reputacion');
    }

    public function test_un_aviso_sin_post_ni_enlace_vuelve_a_la_lista_de_avisos(): void
    {
        $usuario = User::factory()->create();
        $aviso = $usuario->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => LevelUp::class,
            'data' => ['kind' => 'level-up', 'message' => 'Aviso antiguo sin enlace'],
        ]);

        $this->actingAs($usuario)->get(route('notifications.redirect', $aviso->id))
            ->assertRedirect(route('notifications.index'));
        $this->assertNotNull($aviso->fresh()->read_at);
    }

    public function test_sin_cruzar_un_umbral_no_avisa(): void
    {
        $autor = User::factory()->create();
        $post = $this->conPuntos($autor, 3);

        $this->votar(User::factory()->create(), $post);

        $this->assertSame(0, $this->avisos($autor));
    }

    public function test_un_voto_a_un_comentario_tambien_sube(): void
    {
        $autor = User::factory()->create();
        $this->conPuntos($autor, 9);
        $comentario = $this->comentarioDe($autor, $this->postDe(User::factory()->create()));

        $this->votar(User::factory()->create(), $comentario);

        $this->assertSame(1, $this->avisos($autor));
    }

    public function test_quitar_un_voto_no_avisa_y_volver_a_darlo_no_repite(): void
    {
        $autor = User::factory()->create();
        $post = $this->conPuntos($autor, 9);
        $votante = User::factory()->create();

        $boton = Livewire::actingAs($votante)->test(VoteButton::class, ['item' => $post]);
        $boton->call('voteItem'); // sube a Suplente
        $boton->call('voteItem'); // baja: sin aviso
        $boton->call('voteItem'); // vuelve a subir: ya avisado

        $this->assertSame(1, $this->avisos($autor));
    }

    public function test_comprobarlo_es_una_consulta_si_no_sube(): void
    {
        $autor = User::factory()->create();
        $this->conPuntos($autor, 3);

        $this->assertSame(1, $this->contarConsultas(fn () => app(NotifyLevelUp::class)->handle($autor)));
    }

    public function test_el_inicio_felicita_una_vez_y_la_marca_leida(): void
    {
        $autor = User::factory()->create();
        $this->votar(User::factory()->create(), $this->conPuntos($autor, 9));

        $this->actingAs($autor)->get(route('homepage'))
            ->assertOk()
            ->assertSee('Ahora eres Suplente')
            ->assertSee('Ver tu reputación');

        $this->assertSame(0, $autor->unreadNotifications()->where('type', LevelUp::class)->count());

        $this->actingAs($autor)->get(route('homepage'))->assertOk()->assertDontSee('Ahora eres Suplente');
    }

    public function test_no_felicita_fuera_de_la_primera_pagina(): void
    {
        $autor = User::factory()->create();
        $this->votar(User::factory()->create(), $this->conPuntos($autor, 9));

        $this->actingAs($autor)->get(route('homepage', ['page' => 2]))->assertOk()->assertDontSee('Ahora eres Suplente');
        $this->assertSame(1, $autor->unreadNotifications()->where('type', LevelUp::class)->count());
    }

    public function test_borrar_el_post_borra_el_aviso(): void
    {
        $autor = User::factory()->create();
        $post = $this->conPuntos($autor, 9);
        $this->votar(User::factory()->create(), $post);

        $post->delete();

        $this->assertSame(0, $this->avisos($autor));
    }
}
