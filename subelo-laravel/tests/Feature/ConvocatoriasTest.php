<?php

namespace Tests\Feature;

use App\Actions\Signups\SignUpForPost;
use App\Livewire\EditPost;
use App\Livewire\SendPost;
use App\Livewire\SignupRoster;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostSignup;
use App\Models\Province;
use App\Models\User;
use App\Support\Limpieza;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Convocatorias con calendario (fecha, hora y lugar de un «Faltan jugadores»)
class ConvocatoriasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Jueves 26 de noviembre de 2026, 18:00 en Madrid
        $this->travelTo(CarbonImmutable::parse('2026-11-26 18:00', 'Europe/Madrid'));
    }

    private function convocatoria(User $autor, array $datos = []): Post
    {
        return $this->postDe($autor, $datos + [
            'title' => 'Faltan 3 para el domingo',
            'kind' => Post::KIND_SIGNUPS,
            'slots' => 3,
            'match_at' => now()->addDays(3)->setTime(20, 0),
            'location' => 'Polideportivo Norte',
        ]);
    }

    private function publicar(User $autor)
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        return Livewire::actingAs($autor)->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', Post::KIND_SIGNUPS)
            ->set('form.slots', 4)
            ->set('form.province_id', (string) Province::deSlug('madrid')->id)
            ->set('form.title', 'Faltan 4 para el domingo')
            ->set('form.content', 'Fútbol 7.');
    }

    private function roster(?User $usuario, Post $post)
    {
        $post->load(['signups' => fn ($s) => $s->with('user')->orderBy('id')]);
        $componente = $usuario ? Livewire::actingAs($usuario) : Livewire::withQueryParams([]);

        return $componente->test(SignupRoster::class, ['post' => $post]);
    }

    // ——— Crear ———

    public function test_al_crear_una_convocatoria_la_fecha_y_el_lugar_son_obligatorios(): void
    {
        $this->publicar(User::factory()->create())
            ->call('sendPost')
            ->assertHasErrors(['form.match_at' => 'required', 'form.location' => 'required']);

        $this->assertSame(0, Post::count());
    }

    public function test_la_fecha_tiene_que_ser_futura_con_al_menos_15_minutos(): void
    {
        $componente = $this->publicar(User::factory()->create())->set('form.location', 'Pista 2');

        $componente->set('form.match_at', '2026-11-25T20:00')->call('sendPost')->assertHasErrors('form.match_at');
        $componente->set('form.match_at', '2026-11-26T18:10')->call('sendPost')->assertHasErrors('form.match_at');
        $componente->set('form.match_at', 'mañana')->call('sendPost')->assertHasErrors(['form.match_at' => 'date_format']);
        $componente->set('form.match_at', '2026-11-26T18:15')->call('sendPost')->assertHasNoErrors();

        $this->assertSame('2026-11-26 18:15:00', Post::sole()->match_at->format('Y-m-d H:i:s'));
    }

    public function test_la_hora_se_guarda_en_la_hora_de_madrid(): void
    {
        $this->publicar(User::factory()->create())
            ->set('form.match_at', '2026-11-29T20:00')
            ->set('form.location', '  Campo del colegio  ')
            ->call('sendPost')
            ->assertHasNoErrors();

        $post = Post::sole();
        $this->assertSame('2026-11-29 20:00', $post->match_at->format('Y-m-d H:i'));
        $this->assertSame('Europe/Madrid', $post->match_at->timezoneName);
        $this->assertSame('Campo del colegio', $post->location);
        $this->assertSame('dom 29, 20:00', $post->matchShortLabel());
    }

    public function test_el_lugar_tiene_un_maximo(): void
    {
        $this->publicar(User::factory()->create())
            ->set('form.match_at', '2026-11-29T20:00')
            ->set('form.location', str_repeat('a', 121))
            ->call('sendPost')
            ->assertHasErrors(['form.location' => 'max']);
    }

    public function test_en_otros_tipos_fecha_y_lugar_se_guardan_vacios(): void
    {
        $this->publicar(User::factory()->create())
            ->set('form.kind', 'debate')
            ->set('form.match_at', '2026-11-29T20:00')
            ->set('form.location', 'Pista 2')
            ->call('sendPost')
            ->assertHasNoErrors();

        $post = Post::sole();
        $this->assertNull($post->match_at);
        $this->assertNull($post->location);
        $this->assertFalse($post->hasMatchDate());
    }

    // ——— Editar ———

    public function test_al_editar_se_cambian_fecha_y_lugar_mientras_no_haya_pasado(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->assertSet('form.match_at', '2026-11-29T20:00')
            ->assertSet('form.location', 'Polideportivo Norte')
            ->set('form.match_at', '2026-11-20T20:00')
            ->call('save')
            ->assertHasErrors('form.match_at')
            ->set('form.match_at', '2026-11-30T19:30')
            ->set('form.location', 'Pista cubierta')
            ->call('save')
            ->assertHasNoErrors();

        $post->refresh();
        $this->assertSame('2026-11-30 19:30', $post->match_at->format('Y-m-d H:i'));
        $this->assertSame('Pista cubierta', $post->location);
    }

    public function test_editar_otra_cosa_no_exige_que_la_fecha_guardada_siga_lejos(): void
    {
        $autor = User::factory()->create();
        // Faltan 5 minutos: menos que el margen, pero no se toca la fecha
        $post = $this->convocatoria($autor, ['match_at' => now()->addMinutes(5)]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.title', 'Faltan 3: ¡última llamada!')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Faltan 3: ¡última llamada!', $post->fresh()->title);
    }

    public function test_con_el_partido_jugado_no_se_cambian_ni_la_fecha_ni_el_lugar(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor, ['match_at' => now()->subDay()]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.match_at', '2026-12-05T20:00')
            ->set('form.location', 'Otro sitio')
            ->call('save')
            ->assertHasErrors(['form.match_at', 'form.location'])
            ->assertSee('El partido ya se jugó');

        // Sin tocarlas, el resto del post se sigue pudiendo editar
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.content', 'Ganamos 5-3.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('Polideportivo Norte', $post->fresh()->location);
        $this->assertSame('Ganamos 5-3.', $post->fresh()->content);
    }

    public function test_las_convocatorias_antiguas_sin_fecha_siguen_funcionando(): void
    {
        $autor = User::factory()->create();
        $antigua = $this->postDe($autor, ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);

        // Se editan sin pedir fecha
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $antigua])
            ->set('form.title', 'Faltan 4 (nuevo título)')
            ->call('save')
            ->assertHasNoErrors();

        // Si se pone fecha, va con lugar
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $antigua])
            ->set('form.match_at', '2026-11-29T20:00')
            ->call('save')
            ->assertHasErrors(['form.location' => 'required']);

        // Se puede apuntar, no hay fecha en la ficha ni calendario
        $this->roster(User::factory()->create(), $antigua->fresh())
            ->assertSee('¡Me apunto!')
            ->assertDontSee('Añadir al calendario')
            ->assertDontSee('Ya jugado');

        $this->assertNull($antigua->fresh()->match_at);
        $this->get(route('post.calendar', $antigua))->assertNotFound();
    }

    public function test_pasar_un_post_a_convocatoria_al_editar_pide_fecha(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'debate']);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.kind', Post::KIND_SIGNUPS)
            ->set('form.slots', 4)
            ->call('save')
            ->assertHasErrors(['form.match_at' => 'required', 'form.location' => 'required']);
    }

    // ——— Detalle y apuntarse ———

    public function test_el_detalle_muestra_cuando_y_donde_con_el_boton_de_calendario(): void
    {
        $post = $this->convocatoria(User::factory()->create());

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Domingo 29 de noviembre')
            ->assertSee('20:00')
            ->assertSee('Polideportivo Norte')
            ->assertSee(route('post.calendar', $post->post_id))
            ->assertSee('Añadir al calendario')
            ->assertDontSee('Ya jugado');
    }

    public function test_ya_jugado_sin_calendario_y_sin_nuevos_apuntados(): void
    {
        $post = $this->convocatoria(User::factory()->create(), ['match_at' => now()->subHours(3)]);
        $jugador = User::factory()->create();

        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertSee('Ya jugado')
            ->assertDontSee('Añadir al calendario')
            ->assertSee('no se admiten más apuntados');

        // Desde una pestaña abierta antes de la hora: mensaje claro, sin apuntarse
        $this->roster($jugador, $post)
            ->call('join')
            ->assertOk()
            ->assertDispatched('signup-changed', joined: false, rejected: true, full: false, played: true);
        $this->assertSame(0, PostSignup::count());

        // La acción y la policy también lo rechazan
        $resultado = app(SignUpForPost::class)->join($post, $jugador);
        $this->assertTrue($resultado['played']);
        $this->assertFalse($resultado['joined']);
        $this->assertFalse($jugador->can('create', [PostSignup::class, $post]));
        $this->assertSame(0, PostSignup::count());
    }

    public function test_tras_la_fecha_bajarse_sigue_permitido(): void
    {
        $post = $this->convocatoria(User::factory()->create());
        $jugador = User::factory()->create();
        app(SignUpForPost::class)->join($post, $jugador);

        $this->travel(4)->days();

        $this->roster($jugador, $post)
            ->assertSee('Me bajo')
            ->call('leave')
            ->assertDispatched('signup-changed', joined: false);
        $this->assertSame(0, PostSignup::count());
    }

    public function test_apuntarse_justo_antes_de_la_hora_si_se_puede(): void
    {
        $post = $this->convocatoria(User::factory()->create(), ['match_at' => now()->addMinute()]);

        $this->roster(User::factory()->create(), $post)->call('join')->assertDispatched('signup-changed', joined: true);
        $this->assertSame(1, PostSignup::count());
    }

    // ——— Listas ———

    public function test_la_fila_del_inicio_lleva_la_fecha_corta(): void
    {
        $this->convocatoria(User::factory()->create());
        $this->convocatoria(User::factory()->create(), ['title' => 'Faltan 2 de ayer', 'match_at' => now()->subDay()->setTime(10, 0)]);

        $this->get(route('homepage'))
            ->assertOk()
            ->assertSee('dom 29, 20:00')
            ->assertSee('Partido:')
            ->assertSee('mié 25, 10:00')
            ->assertSee('Ya jugado:');
    }

    public function test_la_fecha_en_las_filas_no_suma_consultas(): void
    {
        $crear = function (int $cuantas) {
            for ($i = 0; $i < $cuantas; $i++) {
                $this->convocatoria(User::factory()->create(), ['match_at' => now()->addDays($i + 1)]);
            }
        };
        $crear(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('homepage'))->assertOk()->assertSee('Partido:'),
            fn () => $crear(6),
            maximo: 8,
        );
    }

    public function test_el_detalle_de_una_convocatoria_con_fecha_no_suma_consultas_con_apuntados(): void
    {
        $post = $this->convocatoria(User::factory()->create(), ['slots' => 12]);
        // Con un apuntado ya se cargan sus usuarios (sin ninguno, Eloquent se ahorra esa consulta)
        app(SignUpForPost::class)->join($post, User::factory()->create());

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('post.show', $post->post_id))->assertOk()->assertSee('Polideportivo Norte'),
            function () use ($post) {
                foreach (User::factory()->count(6)->create() as $jugador) {
                    app(SignUpForPost::class)->join($post, $jugador);
                }
            },
        );
    }

    // ——— Limpieza ———

    public function test_borrar_una_convocatoria_con_fecha_limpia_como_siempre(): void
    {
        $autor = User::factory()->create();
        $post = $this->convocatoria($autor);
        app(SignUpForPost::class)->join($post, User::factory()->create());
        $otro = $this->convocatoria($autor, ['title' => 'Otra']);

        $post->delete();

        $this->assertSame(0, PostSignup::where('post_id', $post->post_id)->count());
        $this->assertSame(0, $autor->notifications()->where('data->post_id', $post->post_id)->count());
        $this->assertNotNull($otro->fresh()->match_at);

        // Limpieza no depende de las columnas nuevas: sin nada que borrar, no falla
        Limpieza::contenido([]);
        $this->assertSame(1, Post::count());
    }
}
