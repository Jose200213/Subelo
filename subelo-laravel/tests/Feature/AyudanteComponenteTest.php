<?php

namespace Tests\Feature;

use App\Actions\Asistente\GenerarBorrador;
use App\Livewire\AyudanteBorrador;
use App\Models\Category;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Markdown;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Ayudante de crónica: componente, formulario y lo que llega al navegador. Nunca llama a la API real
class AyudanteComponenteTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private const CLAVE = 'clave-de-prueba-NO-REAL-456';

    private const NOTAS = 'Ganamos 3-1 al Atlético Barrio, golazo de falta en la segunda parte.';

    private const URL = 'generativelanguage.googleapis.com/*';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-11-26 18:00', 'Europe/Madrid'));

        config([
            'ayudante.gemini.key' => self::CLAVE,
            'ayudante.falso' => false,
            'ayudante.limite_usuario' => 5,
            'ayudante.limite_global' => 150,
        ]);
    }

    private function fakeOk(string $texto = "## Remontada\n\nGran partido en el barrio."): void
    {
        Http::fake([self::URL => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => $texto]]], 'finishReason' => 'STOP']],
        ])]);
    }

    private function suspendido(string $tipo = 'SUSPENSION'): User
    {
        $user = User::factory()->create();

        Sanction::create([
            'user_id' => $user->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => $tipo,
            'reason' => 'x',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDay() : null,
        ]);

        return $user;
    }

    public function test_con_clave_el_formulario_de_publicar_trae_el_ayudante(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('¿Te ayudo a escribirlo?')
            ->assertSee('Tus notas se envían a Google para generar el borrador (el nivel gratuito puede usarlas para', false)
            ->assertSee('No incluyas datos personales de nadie.')
            ->assertSee('Te quedan 5 usos hoy');
    }

    public function test_sin_clave_el_ayudante_no_se_pinta(): void
    {
        config(['ayudante.gemini.key' => '']);

        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertSee('Crear post')
            ->assertDontSee('¿Te ayudo a escribirlo?')
            ->assertDontSee('ayudante-borrador');
    }

    public function test_sin_clave_el_servidor_rechaza_aunque_se_llame_al_componente(): void
    {
        Http::fake();
        config(['ayudante.gemini.key' => '']);

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertSet('parado', true)
            ->assertSet('aviso', 'El ayudante de crónica no está disponible.')
            ->assertDontSee('Generar borrador')
            ->assertNotDispatched('ayudante-borrador');

        Http::assertNothingSent();
    }

    public function test_el_borrador_llega_al_componente_y_sale_hacia_el_editor(): void
    {
        $this->fakeOk("## Remontada\n\nGran partido.");
        $futbol = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'debate', $futbol->category_id)
            ->assertHasNoErrors()
            // Texto que no es JSON: todo es cuerpo y no hay título
            ->assertDispatched('ayudante-borrador', borrador: "## Remontada\n\nGran partido.", titulo: null, editor: 'postContent')
            ->assertSet('listo', true)
            ->assertSet('restantes', 4)
            ->assertSee('Borrador listo en el editor')
            ->assertSee('Te quedan 4 usos hoy');

        // Tipo y deporte del formulario del padre llegan a la petición
        Http::assertSent(fn (Request $r) => str_contains($r->data()['contents'][0]['parts'][0]['text'], 'Tipo de post: Debate.')
            && str_contains($r->data()['contents'][0]['parts'][0]['text'], 'Deporte: fútbol.'));
    }

    public function test_el_titulo_sugerido_viaja_con_el_borrador(): void
    {
        $this->fakeOk(json_encode(['titulo' => '«Remontada en el polideportivo»', 'cuerpo' => "Gran **partido**.\n\n- Lo mejor: la defensa."]));

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertDispatched('ayudante-borrador', borrador: "Gran **partido**.\n\n- Lo mejor: la defensa.", titulo: 'Remontada en el polideportivo', editor: 'postContent');
    }

    public function test_las_notas_no_salen_en_el_registro(): void
    {
        $registro = [];
        Event::listen(MessageLogged::class, function ($e) use (&$registro) {
            $registro[] = json_encode([$e->message, $e->context], JSON_UNESCAPED_UNICODE);
        });
        $this->fakeOk(json_encode(['titulo' => 'Título privado', 'cuerpo' => 'Cuerpo privado']));

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica');

        $this->assertNotEmpty($registro);
        foreach ($registro as $linea) {
            $this->assertStringNotContainsString('Atlético Barrio', $linea);
            $this->assertStringNotContainsString('privado', $linea);
            $this->assertStringNotContainsString(self::CLAVE, $linea);
        }
    }

    public function test_la_clave_no_aparece_ni_en_el_html_ni_en_la_respuesta_de_livewire(): void
    {
        $this->fakeOk();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertDontSee(self::CLAVE)->assertDontSee('x-goog-api-key');

        $componente = Livewire::actingAs($user)
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica');

        $todo = $componente->html().json_encode($componente->snapshot).json_encode($componente->effects);

        $this->assertStringNotContainsString(self::CLAVE, $todo);
        $this->assertStringNotContainsString('generativelanguage', $todo);
    }

    public function test_notas_cortas_o_largas_dan_error_de_validacion(): void
    {
        Http::fake();

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', 'Ganamos')
            ->call('generar', 'cronica')
            ->assertHasErrors(['notas' => 'min'])
            ->set('notas', str_repeat('Partido. ', 200))
            ->call('generar', 'cronica')
            ->assertHasErrors(['notas' => 'max'])
            ->assertSet('restantes', 5)
            ->assertNotDispatched('ayudante-borrador');

        Http::assertNothingSent();
    }

    public function test_un_intento_valido_borra_el_error_de_validacion_anterior(): void
    {
        $this->fakeOk();

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', '')
            ->call('generar', 'cronica')
            ->assertHasErrors(['notas' => 'required'])
            ->assertSee('Escribe unas notas para que el ayudante tenga algo con lo que trabajar.')
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertHasNoErrors()
            ->assertDispatched('ayudante-borrador')
            ->assertSee('Borrador listo en el editor')
            ->assertDontSee('Escribe unas notas para que el ayudante tenga algo con lo que trabajar.');
    }

    public function test_un_intento_valido_borra_el_aviso_de_fallo_anterior(): void
    {
        Http::fake([self::URL => Http::sequence()
            ->push(['error' => ['code' => 503]], 503)
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'Gran partido.']]], 'finishReason' => 'STOP']]])]);

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertSee('No se ha podido generar ahora')
            ->call('generar', 'cronica')
            ->assertSet('aviso', null)
            ->assertDontSee('No se ha podido generar ahora')
            ->assertSee('Borrador listo en el editor');
    }

    public function test_escribir_oculta_los_errores_sin_pedir_nada_al_servidor(): void
    {
        // Los errores y avisos que no paran el botón se ocultan en el navegador al tocar las notas
        $html = Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', '')
            ->call('generar', 'cronica')
            ->html();

        // Al escribir se marca el textarea y el CSS (:has) oculta lo que lleva .ayudante-ocultable
        $this->assertStringContainsString('x-on:input="$el.dataset.tocado = \'\'"', $html);
        // El servidor nunca pinta la marca: la siguiente respuesta la quita
        $this->assertStringNotContainsString('data-tocado=', $html);
        $envoltorio = strpos($html, '<div class="ayudante-ocultable">');
        $error = strpos($html, 'Escribe unas notas');
        $this->assertNotFalse($envoltorio);
        $this->assertNotFalse($error);
        $this->assertGreaterThan($envoltorio, $error);
        $this->assertLessThan(strpos($html, 'id="ayudantePrivacidad"'), $error);
        // wire:model sin .live: escribir no lanza peticiones
        $this->assertStringContainsString('wire:model="notas"', $html);
    }

    public function test_el_borrador_cancelado_se_guarda_en_el_navegador_y_no_en_el_servidor(): void
    {
        $this->fakeOk('Borrador que se puede cancelar');

        $componente = Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertDispatched('ayudante-borrador', borrador: 'Borrador que se puede cancelar')
            ->assertSet('restantes', 4);

        // El borrador viaja una vez (evento), pero no queda en el estado del componente
        $this->assertStringNotContainsString('Borrador que se puede cancelar', json_encode($componente->snapshot['data']));

        $html = $componente->html();
        // Hueco que pinta easymde.js al cancelar: wire:ignore, Livewire no lo repinta
        $this->assertMatchesRegularExpression('/<div wire:ignore class="ayudante-pendiente-hueco" data-ayudante-pendiente><\/div>/', $html);
        // Generar otro descarta el guardado
        $this->assertStringContainsString("new CustomEvent('ayudante-generando')", $html);
    }

    public function test_al_gastar_los_usos_el_boton_se_para(): void
    {
        $this->fakeOk();
        config(['ayudante.limite_usuario' => 1]);
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertSet('restantes', 0)
            ->assertSet('parado', true)
            ->assertSee('Te quedan 0 usos hoy');

        // Al volver a abrir el formulario, parado y con el motivo
        Livewire::actingAs($user)
            ->test(AyudanteBorrador::class)
            ->assertSet('parado', true)
            ->assertSee('Ya has usado el ayudante 1 vez hoy');
    }

    public function test_un_429_desactiva_el_boton_para_todos(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['code' => 429]], 429)]);

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertSet('parado', true)
            ->assertSet('restantes', 5)
            ->assertSee('El ayudante ha llegado a su límite por ahora; escribe tú la crónica.');

        // Otra persona abre el formulario: botón desactivado y el mismo aviso
        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->assertSet('parado', true)
            ->assertSee('El ayudante ha llegado a su límite por ahora');

        Http::assertSentCount(1);
    }

    public function test_un_5xx_avisa_y_deja_volver_a_intentarlo(): void
    {
        Http::fake([self::URL => Http::response(['error' => ['code' => 503]], 503)]);

        Livewire::actingAs(User::factory()->create())
            ->test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertSet('parado', false)
            ->assertSet('restantes', 5)
            ->assertSee('No se ha podido generar ahora; inténtalo más tarde');
    }

    public function test_un_visitante_va_al_login(): void
    {
        Http::fake();

        Livewire::test(AyudanteBorrador::class)
            ->set('notas', self::NOTAS)
            ->call('generar', 'cronica')
            ->assertRedirect(route('login'));

        $this->get('/')->assertDontSee('¿Te ayudo a escribirlo?');
        Http::assertNothingSent();
    }

    public function test_un_suspendido_o_baneado_no_puede_usarlo(): void
    {
        Http::fake();

        foreach (['SUSPENSION', 'BAN'] as $tipo) {
            $user = $this->suspendido($tipo);

            Livewire::actingAs($user)
                ->test(AyudanteBorrador::class)
                ->set('notas', self::NOTAS)
                ->call('generar', 'cronica')
                ->assertForbidden();
        }

        // Al suspendido ni siquiera se le pinta
        $this->actingAs($this->suspendido())->get('/')->assertDontSee('¿Te ayudo a escribirlo?');
        Http::assertNothingSent();
    }

    public function test_al_editar_solo_sale_con_el_cuerpo_vacio(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['content' => 'Texto que ya estaba']);

        $this->actingAs($autor)->get(route('post.edit', $post->post_id))
            ->assertOk()
            ->assertDontSee('¿Te ayudo a escribirlo?');

        // Un post antiguo sin cuerpo (no se puede crear así hoy, pero puede existir)
        $vacio = $this->postDe($autor);
        DB::table('posts')->where('post_id', $vacio->post_id)->update(['content' => '']);

        $this->actingAs($autor)->get(route('post.edit', $vacio->post_id))
            ->assertOk()
            ->assertSee('¿Te ayudo a escribirlo?');
    }

    public function test_un_borrador_con_html_se_ve_escapado(): void
    {
        $malicioso = "## Crónica\n\n<script>alert('x')</script>\n\n<img src=x onerror=alert(1)> **Golazo**";
        $this->fakeOk($malicioso);
        $autor = User::factory()->create();

        $borrador = app(GenerarBorrador::class)->handle($autor, 'cronica', null, self::NOTAS)->cuerpo;
        $this->assertSame($malicioso, $borrador);

        // Publicado tal cual, se pinta con App\Support\Markdown (modo seguro)
        $html = Markdown::toHtml($borrador);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringContainsString('<strong>Golazo</strong>', $html);

        $post = $this->postDe($autor, ['content' => $borrador]);
        $this->get(route('post.show', $post->post_id))
            ->assertOk()
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertDontSee('<img src=x onerror', false);
    }

    public function test_el_ayudante_no_suma_consultas_al_inicio(): void
    {
        $user = User::factory()->create();

        // Calentamiento: la primera petición del test carga sanciones que las siguientes ya tienen
        config(['ayudante.gemini.key' => '']);
        $this->actingAs($user)->get('/')->assertOk();

        DB::enableQueryLog();
        $this->actingAs($user)->get('/')->assertOk()->assertDontSee('¿Te ayudo a escribirlo?');
        $sin = count(DB::getQueryLog());
        DB::flushQueryLog();

        config(['ayudante.gemini.key' => self::CLAVE]);
        $this->actingAs($user)->get('/')->assertOk()->assertSee('¿Te ayudo a escribirlo?');
        $con = count(DB::getQueryLog());

        $this->assertSame($sin, $con);
    }
}
