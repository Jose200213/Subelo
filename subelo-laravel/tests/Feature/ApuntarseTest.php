<?php

namespace Tests\Feature;

use App\Actions\Signups\SignUpForPost;
use App\Livewire\EditPost;
use App\Livewire\SendPost;
use App\Livewire\SignupRoster;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostConfirmation;
use App\Models\PostSignup;
use App\Models\Province;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\PlayerSignedUp;
use App\Notifications\TeamComplete;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// «Faltan jugadores» con plazas y botón «¡Me apunto!»
class ApuntarseTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function convocatoria(User $autor, int $plazas = 3, array $datos = []): Post
    {
        return $this->postDe($autor, $datos + ['title' => 'Faltan para el sábado', 'kind' => 'faltan-jugadores', 'slots' => $plazas]);
    }

    private function roster(?User $usuario, Post $post)
    {
        $post->load(['signups' => fn ($s) => $s->with('user')->orderBy('id')]);
        $componente = $usuario ? Livewire::actingAs($usuario) : Livewire::withQueryParams([]);

        return $componente->test(SignupRoster::class, ['post' => $post]);
    }

    private function apuntar(Post $post, int $cuantos): void
    {
        foreach (User::factory()->count($cuantos)->create() as $jugador) {
            app(SignUpForPost::class)->join($post, $jugador);
        }
    }

    // ——— Publicar ———

    public function test_publicar_un_faltan_jugadores_pide_las_plazas(): void
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);
        $componente = Livewire::actingAs(User::factory()->create())->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', 'faltan-jugadores')
            ->set('form.title', 'Nos faltan dos')
            ->set('form.content', 'Fútbol 7 el sábado a las 10.')
            // Desde las convocatorias con calendario, cuándo y dónde también son obligatorios
            ->set('form.match_at', now()->addDays(2)->format('Y-m-d\TH:i'))
            ->set('form.location', 'Campo municipal')
            ->set('form.province_id', (string) Province::deSlug('madrid')->id);

        $componente->call('sendPost')->assertHasErrors(['form.slots' => 'required']);
        $componente->set('form.slots', 1)->call('sendPost')->assertHasErrors(['form.slots' => 'min']);
        $componente->set('form.slots', 23)->call('sendPost')->assertHasErrors(['form.slots' => 'max']);
        $componente->set('form.slots', 2)->call('sendPost')->assertHasNoErrors();

        $this->assertSame(2, Post::sole()->slots);
    }

    public function test_en_otros_tipos_las_plazas_se_guardan_vacias(): void
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::actingAs(User::factory()->create())->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', 'debate')
            ->set('form.slots', 7)
            ->set('form.title', 'Debate')
            ->set('form.content', 'Texto')
            ->call('sendPost')
            ->assertHasNoErrors();

        $this->assertNull(Post::sole()->slots);
    }

    public function test_al_editar_no_se_pueden_pedir_menos_plazas_que_apuntados(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, 5);
        $this->apuntar($post, 3);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->assertSet('form.slots', 5)
            ->set('form.slots', 2)
            ->call('save')
            ->assertHasErrors(['form.slots' => 'min'])
            ->assertSee('Ya hay 3 personas apuntadas')
            ->set('form.slots', 3)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(3, $post->fresh()->slots);
    }

    // ——— Apuntarse ———

    public function test_apuntarse_y_bajarse(): void
    {
        $jugador = User::factory()->create();
        $post = $this->convocatoria(User::factory()->create());

        $this->roster($jugador, $post)
            ->assertSee('¡Me apunto!')
            ->assertSee('Faltan 3')
            ->call('join')
            ->assertSee('Me bajo')
            ->assertSee('Faltan 2')
            ->assertSee($jugador->username)
            ->assertDispatched('signup-changed', joined: true, rejected: false, full: false)
            ->call('leave')
            ->assertSee('¡Me apunto!')
            ->assertSee('Faltan 3');

        $this->assertSame(0, PostSignup::count());
    }

    public function test_apuntarse_dos_veces_no_duplica(): void
    {
        $jugador = User::factory()->create();
        $post = $this->convocatoria(User::factory()->create());
        $accion = app(SignUpForPost::class);

        $accion->join($post, $jugador);
        $resultado = $accion->join($post, $jugador);

        $this->assertTrue($resultado['joined']);
        $this->assertSame(1, $resultado['count']);
        $this->assertSame(1, PostSignup::count());
    }

    public function test_no_se_pasa_de_las_plazas_y_se_completa(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, 2);
        $this->apuntar($post, 2);

        // La tercera persona llega tarde: no entra
        $tarde = User::factory()->create();
        $resultado = app(SignUpForPost::class)->join($post, $tarde);
        $this->assertFalse($resultado['joined']);
        $this->assertTrue($resultado['rejected']);
        $this->assertSame(2, PostSignup::count());

        $this->roster($tarde, $post)
            ->assertSee('Equipo completo')
            ->assertDontSeeHtml('wire:click="join"');
    }

    public function test_un_boton_desfasado_no_cuela_a_nadie_en_un_equipo_lleno(): void
    {
        $post = $this->convocatoria(User::factory()->create(), 2);
        $tarde = User::factory()->create();

        // Su pestaña se cargó con plazas libres; mientras tanto se llenó
        $roster = $this->roster($tarde, $post);
        $this->apuntar($post, 2);

        $roster->call('join')
            ->assertDispatched('signup-changed', joined: false, rejected: true, full: true)
            ->assertSee('Equipo completo');

        $this->assertSame(2, PostSignup::count());
    }

    public function test_el_autor_no_se_apunta(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor);

        $this->roster($autor, $post)
            ->assertSee('Es tu convocatoria')
            ->assertDontSeeHtml('wire:click="join"')
            ->call('join')
            ->assertForbidden();

        $this->assertSame(0, PostSignup::count());
    }

    public function test_un_suspendido_no_se_apunta_pero_si_se_baja(): void
    {
        $suspendido = User::factory()->create();
        $post = $this->convocatoria(User::factory()->create());
        $otro = $this->convocatoria(User::factory()->create());
        app(SignUpForPost::class)->join($post, $suspendido);
        Sanction::create([
            'user_id' => $suspendido->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'x',
            'expires_at' => now()->addDay(),
        ]);

        $this->roster($suspendido, $otro)->call('join')->assertForbidden();
        $this->roster($suspendido, $post)->call('leave')->assertSee('¡Me apunto!');

        $this->assertSame(0, PostSignup::count());
    }

    public function test_un_post_que_no_es_faltan_jugadores_no_admite_apuntarse(): void
    {
        $post = $this->postDe(User::factory()->create(), ['kind' => 'debate', 'slots' => 4]);

        $this->assertFalse($post->acceptsSignups());
        $resultado = app(SignUpForPost::class)->join($post, User::factory()->create());
        $this->assertTrue($resultado['rejected']);
        $this->assertSame(0, PostSignup::count());

        $this->get(route('post.show', $post->post_id))->assertOk()->assertDontSee('Convocatoria');
    }

    public function test_yo_estuve_alli_es_solo_para_cronicas(): void
    {
        $post = $this->convocatoria(User::factory()->create());

        $this->assertFalse(User::factory()->create()->can('create', [PostConfirmation::class, $post]));
        $this->actingAs(User::factory()->create())->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertDontSee('Estuve allí')
            ->assertDontSee('Resultado verificado');
    }

    public function test_un_visitante_va_al_login(): void
    {
        $post = $this->convocatoria(User::factory()->create());

        $this->roster(null, $post)
            ->assertSee('Inicia sesión para apuntarte')
            ->call('join')
            ->assertRedirect(route('login'));
    }

    // ——— Avisos ———

    public function test_avisa_al_autor_de_cada_fichaje_y_una_vez_al_completarse(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, 2);
        $this->apuntar($post, 2);

        $this->assertSame(2, $autor->notifications()->where('type', PlayerSignedUp::class)->count());
        $this->assertSame(1, $autor->notifications()->where('type', TeamComplete::class)->count());

        // Repetir o fallar al apuntarse no avisa de nuevo
        app(SignUpForPost::class)->join($post, User::factory()->create());
        $this->assertSame(3, $autor->notifications()->count());
    }

    public function test_bajarse_y_volver_a_apuntarse_no_repite_el_aviso(): void
    {
        $autor = User::factory()->create();
        $jugador = User::factory()->create();
        $post = $this->convocatoria($autor, 4);
        $acciones = app(SignUpForPost::class);

        $acciones->join($post, $jugador);
        $acciones->leave($post, $jugador);
        $acciones->join($post, $jugador);

        $avisos = $autor->notifications()->where('type', PlayerSignedUp::class)->get();
        $this->assertCount(1, $avisos);
        $this->assertSame($jugador->id, $avisos->sole()->data['user_id']);
        $this->assertSame(1, $post->signups()->count());
    }

    public function test_borrar_al_jugador_borra_el_aviso_de_que_se_apunto(): void
    {
        $autor = User::factory()->create();
        $jugador = User::factory()->create();
        $otro = User::factory()->create();
        $post = $this->convocatoria($autor, 4);
        app(SignUpForPost::class)->join($post, $jugador);
        app(SignUpForPost::class)->join($post, $otro);

        $jugador->delete();

        $avisos = $autor->notifications()->where('type', PlayerSignedUp::class)->get();
        $this->assertCount(1, $avisos);
        $this->assertSame($otro->id, $avisos->sole()->data['user_id']);
    }

    // ——— Vistas ———

    public function test_la_fila_dice_cuantos_faltan_y_el_detalle_ensena_la_convocatoria(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, 3);
        $this->apuntar($post, 1);

        $this->get(route('homepage'))->assertOk()->assertSee('Faltan 2 jugadores');

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Convocatoria')
            ->assertSee('Libre');

        $this->apuntar($post, 2);
        $this->get(route('homepage'))->assertOk()->assertSee('Equipo completo');
    }

    // ——— Borrado y rendimiento ———

    public function test_borrar_el_post_o_un_jugador_borra_sus_plazas_y_avisos(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, 3);
        $jugadores = User::factory()->count(2)->create();
        $jugadores->each(fn (User $jugador) => app(SignUpForPost::class)->join($post, $jugador));

        $jugadores->first()->delete();
        $this->assertSame(1, PostSignup::count());

        $post->delete();
        $this->assertSame(0, PostSignup::count());
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_el_detalle_no_lanza_mas_consultas_con_mas_apuntados(): void
    {
        $post = $this->convocatoria(User::factory()->create(), 22);
        $lector = User::factory()->create();
        $this->apuntar($post, 1);

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', $post->post_id))->assertOk(),
            fn () => $this->apuntar($post, 6),
        );
    }

    public function test_la_portada_no_lanza_mas_consultas_con_mas_convocatorias(): void
    {
        $this->apuntar($this->convocatoria(User::factory()->create()), 1);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('homepage'))->assertOk(),
            fn () => collect(range(1, 4))->each(fn () => $this->apuntar($this->convocatoria(User::factory()->create()), 2)),
        );
    }
}
