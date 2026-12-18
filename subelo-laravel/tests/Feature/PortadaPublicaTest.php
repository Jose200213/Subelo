<?php

namespace Tests\Feature;

use App\Livewire\NotificationDropdown;
use App\Livewire\ReportItem;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\UserSanctioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// La portada es pública (como /post/{id} y /u/{username}), pero solo para leer
class PortadaPublicaTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_un_visitante_ve_la_portada_con_filtros_y_sin_controles_de_sesion(): void
    {
        $autor = User::factory()->create(['username' => 'autora_ana']);
        $this->postDe($autor, ['title' => 'Final de Copa']);

        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('Final de Copa')
            ->assertSee('autora_ana')
            ->assertSee('Filtros')
            ->assertSee('Iniciar sesión')
            ->assertDontSee('Cerrar sesión')
            ->assertDontSee('Notificaciones');
    }

    public function test_para_un_visitante_el_boton_de_crear_lleva_al_login(): void
    {
        $html = $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('Inicia sesión para publicar')
            ->assertDontSee('Tu cuenta está suspendida')
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="'.preg_quote(route('login'), '/').'"[^>]*>(?:(?!<\/a>).)*Inicia sesión para publicar/s',
            $html
        );
    }

    public function test_un_suspendido_sigue_viendo_el_boton_de_crear_desactivado(): void
    {
        $suspendido = User::factory()->create();
        Sanction::create([
            'user_id' => $suspendido->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Insultos',
            'expires_at' => now()->addDay(),
        ]);

        $this->actingAs($suspendido)->get(route('homepage'))
            ->assertOk()
            ->assertSee('title="Tu cuenta está suspendida"', false)
            ->assertDontSee('Inicia sesión para publicar');
    }

    public function test_un_visitante_no_puede_crear_un_post(): void
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::test(SendPost::class)
            ->set('form.title', 'Post de un visitante')
            ->set('form.content', 'Contenido')
            ->set('form.category_id', $categoria->category_id)
            ->call('sendPost')
            ->assertRedirect(route('login'));

        $this->assertSame(0, Post::count());
    }

    public function test_un_visitante_no_puede_reportar(): void
    {
        $post = $this->postDe(User::factory()->create());

        Livewire::test(ReportItem::class, ['type' => 'post', 'itemId' => $post->post_id])
            ->set('reason', 'Spam')
            ->call('report')
            ->assertRedirect(route('login'));

        $this->assertSame(0, Report::count());
    }

    public function test_en_la_portada_el_visitante_no_ve_botones_de_reportar_ni_borrar(): void
    {
        $this->postDe(User::factory()->create());

        $this->get(route('homepage'))
            ->assertOk()
            ->assertDontSee('title="Reportar"', false)
            ->assertDontSee('title="Eliminar"', false)
            ->assertSee('Inicia sesión para votar');
    }

    public function test_tras_iniciar_sesion_desde_la_portada_vuelve_a_donde_estaba(): void
    {
        $usuario = User::factory()->create();

        $this->get('/?sort=recent')->assertOk();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertRedirect(url('/').'/?sort=recent');
    }

    public function test_con_sesion_la_portada_sigue_mostrando_crear_post(): void
    {
        $this->actingAs(User::factory()->create())->get(route('homepage'))
            ->assertOk()
            ->assertSee('Crear post')
            ->assertDontSee('Inicia sesión para publicar');
    }

    public function test_la_campana_calcula_sus_contadores_en_el_componente(): void
    {
        $usuario = User::factory()->create();
        $sancion = Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => 'WARNING',
            'reason' => 'Aviso uno',
        ]);
        $usuario->notify(new UserSanctioned($sancion));
        $usuario->notify(new UserSanctioned($sancion));
        $usuario->notifications()->first()->markAsRead();

        Livewire::actingAs($usuario)->test(NotificationDropdown::class)
            ->assertSet('unreadCount', 1)
            ->assertViewHas('notifications', fn ($avisos) => $avisos->count() === 1)
            ->assertViewHas('totalCount', 2)
            ->assertSee('Ver todas (2)');
    }

    public function test_la_zona_horaria_de_la_web_es_la_de_madrid(): void
    {
        $this->assertSame('Europe/Madrid', config('app.timezone'));
    }
}
