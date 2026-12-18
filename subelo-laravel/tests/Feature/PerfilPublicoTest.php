<?php

namespace Tests\Feature;

use App\Livewire\UserSanctions;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class PerfilPublicoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function usuarioConContenido(): User
    {
        $usuario = User::factory()->create([
            'name' => 'Nombre Real Privado',
            'username' => 'pepe_futbol',
            'email' => 'pepe@privado.example',
            'registration_date' => '2026-03-15 10:00:00',
        ]);
        $post = $this->postDe($usuario, ['title' => 'Mi crónica del sábado']);
        $this->postDe($usuario, ['title' => 'Otra crónica']);
        $comentario = $this->comentarioDe($usuario, $this->postDe(User::factory()->create()));

        // 3 votos recibidos: 2 en un post y 1 en un comentario
        $this->votoDe(User::factory()->create(), $post);
        $this->votoDe(User::factory()->create(), $post);
        $this->votoDe(User::factory()->create(), $comentario);

        return $usuario;
    }

    public function test_un_visitante_ve_el_perfil_publico(): void
    {
        $this->usuarioConContenido();

        $this->get(route('users.show', 'pepe_futbol'))
            ->assertOk()
            ->assertSee('pepe_futbol')
            ->assertSee('Miembro desde marzo de 2026')
            ->assertSee('Mi crónica del sábado')
            ->assertSee('Otra crónica')
            ->assertSeeInOrder(['2', 'posts'])
            ->assertSeeInOrder(['3', 'votos recibidos']);
    }

    public function test_no_muestra_el_email_ni_el_nombre_real(): void
    {
        $this->usuarioConContenido();

        $this->get(route('users.show', 'pepe_futbol'))
            ->assertDontSee('pepe@privado.example')
            ->assertDontSee('Nombre Real Privado');
    }

    public function test_un_usuario_que_no_existe_da_404(): void
    {
        $this->get('/u/no_existe')->assertNotFound();
    }

    public function test_los_posts_del_perfil_estan_paginados(): void
    {
        $usuario = User::factory()->create(['username' => 'prolifico']);
        for ($i = 1; $i <= 11; $i++) {
            $this->postDe($usuario, ['title' => "Post número $i"]);
        }

        $this->get(route('users.show', 'prolifico'))
            ->assertSee('page=2', false)
            ->assertSee('11', false);
    }

    public function test_el_historial_de_sanciones_solo_lo_ven_moderadores_y_admins(): void
    {
        $usuario = $this->usuarioConContenido();
        Sanction::create([
            'user_id' => $usuario->id,
            'sanction_type' => 'WARNING',
            'reason' => 'Lenguaje inapropiado',
        ]);

        $this->get(route('users.show', 'pepe_futbol'))->assertDontSee('Historial de sanciones');
        $this->actingAs(User::factory()->create())->get(route('users.show', 'pepe_futbol'))
            ->assertDontSee('Historial de sanciones');
        $moderador = User::factory()->moderator()->create();
        $this->actingAs($moderador)->get(route('users.show', 'pepe_futbol'))
            ->assertSee('Historial de sanciones')
            // El historial no se carga hasta abrir el modal (rendimiento)
            ->assertDontSee('Lenguaje inapropiado');

        Livewire::actingAs($moderador)
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->assertSet('sanctionsCount', 1)
            ->set('showing', true)
            ->assertSee('Lenguaje inapropiado');
    }

    public function test_los_usernames_de_posts_y_comentarios_enlazan_al_perfil(): void
    {
        $autor = User::factory()->create(['username' => 'autor_post']);
        $comentarista = User::factory()->create(['username' => 'comentarista']);
        $post = $this->postDe($autor);
        $this->comentarioDe($comentarista, $post);

        $this->get(route('post.show', $post->post_id))
            ->assertSee('href="'.route('users.show', 'autor_post').'"', false)
            ->assertSee('href="'.route('users.show', 'comentarista').'"', false);
    }

    public function test_su_mejor_post_elige_el_post_con_mas_votos_ajenos_y_el_autovoto_no_cuenta(): void
    {
        $autora = User::factory()->create(['username' => 'la_delantera']);
        $postSoloAutovoto = $this->postDe($autora, ['title' => 'Gol en entrenamiento']);
        $postGanador = $this->postDe($autora, [
            'title' => 'Chilena en el descuento',
            'content' => "Lugar: Polideportivo Sur\n\n## Resumen\nTarde inolvidable en el barrio.",
        ]);
        $postSecundario = $this->postDe($autora, ['title' => 'Pase al hueco']);

        // Solo autovoto en el primero: NO debe hacerlo mejor post
        $this->votoDe($autora, $postSoloAutovoto);

        // Con un solo post que solo tiene autovoto, todavía sale el hueco libre
        $this->get(route('users.show', 'la_delantera'))
            ->assertOk()
            ->assertSee('data-best-play-empty', false)
            ->assertSee('Aún sin post destacado');

        // 1 voto ajeno al secundario y 2 votos ajenos al ganador (+ autovoto que no suma)
        $this->votoDe(User::factory()->create(), $postSecundario);
        $this->votoDe(User::factory()->create(), $postGanador);
        $this->votoDe(User::factory()->create(), $postGanador);
        $this->votoDe($autora, $postGanador);

        $this->get(route('users.show', 'la_delantera'))
            ->assertOk()
            ->assertSee('data-best-play', false)
            ->assertDontSee('data-best-play-empty', false)
            ->assertSeeInOrder([
                'Su mejor post',
                '2',
                'votos de otros usuarios',
                'href="'.route('post.show', $postGanador->post_id).'"',
                'Chilena en el descuento',
                'Lugar: Polideportivo Sur · Resumen: Tarde inolvidable en el barrio.',
            ], false);

        // Usuario nuevo sin publicaciones: hueco libre
        $nuevo = User::factory()->create(['username' => 'recien_fichado']);
        $this->get(route('users.show', $nuevo->username))
            ->assertOk()
            ->assertSee('data-best-play-empty', false)
            ->assertSee('Aún sin post destacado');
    }
}
