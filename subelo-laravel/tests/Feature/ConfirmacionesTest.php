<?php

namespace Tests\Feature;

use App\Actions\Confirmations\TogglePostConfirmation;
use App\Livewire\ConfirmPresence;
use App\Models\Post;
use App\Models\PostConfirmation;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\PostVerified;
use App\Support\Reputacion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «Yo estuve allí» y el sello «Resultado verificado»
class ConfirmacionesTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function boton(?User $usuario, Post $post)
    {
        $componente = $usuario ? Livewire::actingAs($usuario) : Livewire::withQueryParams([]);

        return $componente->test(ConfirmPresence::class, [
            'postId' => $post->post_id,
            'authorId' => $post->user_id,
            'confirmed' => false,
            'count' => 0,
        ]);
    }

    private function confirmar(Post $post, int $cuantas): void
    {
        foreach (User::factory()->count($cuantas)->create() as $vecino) {
            app(TogglePostConfirmation::class)->handle($post, $vecino);
        }
    }

    private function avisos(User $autor): int
    {
        return $autor->notifications()->where('type', PostVerified::class)->count();
    }

    public function test_confirmar_y_quitar_la_confirmacion(): void
    {
        $vecino = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        $this->boton($vecino, $post)
            ->assertSee('Estuve allí')
            ->assertSee('Confirma que viste este partido')
            ->call('toggle')
            ->assertSet('confirmed', true)
            ->assertSet('count', 1)
            ->assertSee('Estuve allí')
            ->assertSee('Quitar mi confirmación')
            ->assertDispatched('post-confirmation-changed', postId: $post->post_id, verified: false, count: 1)
            ->call('toggle')
            ->assertSet('confirmed', false)
            ->assertSet('count', 0);

        $this->assertSame(0, PostConfirmation::count());
    }

    public function test_el_autor_no_puede_confirmar_su_cronica(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->boton($autor, $post)
            ->assertSee('Nadie ha confirmado aún')
            ->assertDontSeeHtml('wire:click="toggle"')
            ->call('toggle')
            ->assertForbidden();

        $this->assertSame(0, PostConfirmation::count());
    }

    public function test_un_visitante_va_al_login(): void
    {
        $post = $this->postDe(User::factory()->create());

        $this->boton(null, $post)
            ->assertSeeHtml('href="'.route('login').'"')
            ->call('toggle')
            ->assertRedirect(route('login'));

        $this->assertSame(0, PostConfirmation::count());
    }

    public function test_un_suspendido_no_puede(): void
    {
        $admin = User::factory()->admin()->create();
        $suspendido = User::factory()->create();
        Sanction::create(['user_id' => $suspendido->id, 'moderator_id' => $admin->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'x', 'expires_at' => now()->addDay()]);
        $post = $this->postDe(User::factory()->create());

        $this->boton($suspendido, $post)
            ->assertSeeHtml('disabled')
            ->assertSeeHtml('aria-pressed="false"')
            ->assertSeeHtml('fa-hand')
            ->assertSee('Tu cuenta está suspendida')
            ->call('toggle')
            ->assertForbidden();

        // Si ya había confirmado antes de la suspensión, conserva su estado e icono
        Livewire::actingAs($suspendido)->test(ConfirmPresence::class, [
            'postId' => $post->post_id,
            'authorId' => $post->user_id,
            'confirmed' => true,
            'count' => 1,
        ])
            ->assertSeeHtml('disabled')
            ->assertSeeHtml('aria-pressed="true"')
            ->assertSeeHtml('fa-circle-check')
            ->assertSee('Estuve allí');

        $this->assertSame(0, PostConfirmation::count());
    }

    public function test_tres_confirmaciones_ponen_el_sello_y_avisan_al_autor_una_vez(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['title' => 'Final de barrio']);

        $this->confirmar($post, 2);
        $this->assertFalse(Post::forCards()->find($post->post_id)->isVerified());
        $this->assertSame(0, $this->avisos($autor));
        $this->get(route('homepage'))->assertDontSee('Resultado verificado');

        $tercera = User::factory()->create();
        $resultado = app(TogglePostConfirmation::class)->handle($post, $tercera);
        $this->assertSame(['confirmed' => true, 'count' => 3, 'verified' => true], $resultado);
        $this->assertTrue(Post::forCards()->find($post->post_id)->isVerified());
        $this->assertNotNull($post->fresh()->verified_at);
        $this->assertSame(1, $this->avisos($autor));
        $this->assertSame('verified', $autor->notifications()->first()->data['kind']);

        // El sello sale en la fila y en el detalle
        $this->get(route('homepage'))->assertSee('Resultado verificado');
        $this->get(route('post.show', $post->post_id))->assertSee('Resultado verificado');

        // Si alguien la quita, el sello se va; volver a llegar a tres no avisa otra vez
        app(TogglePostConfirmation::class)->handle($post, $tercera);
        $this->assertFalse(Post::forCards()->find($post->post_id)->isVerified());
        $this->get(route('homepage'))->assertDontSee('Resultado verificado');
        app(TogglePostConfirmation::class)->handle($post, $tercera);
        $this->confirmar($post, 1);
        $this->assertSame(1, $this->avisos($autor));
    }

    public function test_un_doble_clic_no_duplica(): void
    {
        $vecino = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        // Otra pestaña la guarda justo después de que esta comprobara que no existía
        $hecho = false;
        DB::listen(function ($consulta) use (&$hecho, $vecino, $post) {
            if (! $hecho && str_starts_with(strtolower($consulta->sql), 'select') && str_contains($consulta->sql, 'post_confirmations')) {
                $hecho = true;
                DB::table('post_confirmations')->insert([
                    'user_id' => $vecino->id, 'post_id' => $post->post_id, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        $resultado = app(TogglePostConfirmation::class)->handle($post, $vecino);

        $this->assertSame(1, PostConfirmation::count());
        $this->assertSame(['confirmed' => true, 'count' => 1, 'verified' => false], $resultado);
    }

    public function test_no_da_reputacion(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->confirmar($post, 5);

        $this->assertSame(0, Reputacion::puntosDe([$autor->id])[$autor->id]);
        $this->assertSame(0, Reputacion::ranking()->count());
    }

    public function test_el_detalle_monta_el_boton_con_el_estado_cargado(): void
    {
        $vecino = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        app(TogglePostConfirmation::class)->handle($post, $vecino);

        $this->actingAs($vecino)->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSeeInOrder(['class="presence-btn"', 'aria-pressed="true"', 'Estuve allí', '<span class="presence-count">1</span>'], false);
    }

    public function test_el_contador_no_anade_consultas_a_las_listas(): void
    {
        $lector = User::factory()->create();
        $this->confirmar($this->postDe(User::factory()->create()), 3);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('homepage'))->assertOk(),
            function () {
                foreach (range(1, 4) as $i) {
                    $this->confirmar($this->postDe(User::factory()->create()), $i);
                }
            },
        );
    }

    public function test_borrar_el_post_o_el_usuario_borra_sus_confirmaciones_y_el_aviso(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->confirmar($post, 3);
        $vecino = User::factory()->create();
        $otro = $this->postDe(User::factory()->create());
        app(TogglePostConfirmation::class)->handle($otro, $vecino);

        $vecino->delete();
        $this->assertSame(3, PostConfirmation::count());

        $post->delete();
        $this->assertSame(0, PostConfirmation::count());
        $this->assertSame(0, $this->avisos($autor));
    }
}
