<?php

namespace Tests\Feature;

use App\Actions\Polls\VoteInPoll;
use App\Actions\Signups\SignUpForPost;
use App\Livewire\EditPost;
use App\Livewire\PollCard;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\Post;
use App\Models\Sanction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Encuestas integradas en cualquier tipo de post
class EncuestasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-11-26 18:00', 'Europe/Madrid'));
    }

    /**
     * Un post con encuesta y, si se piden, votos: [índice de opción => cuántos].
     */
    private function encuesta(?User $autor = null, array $opciones = ['Por 3', 'Por 4'], array $votos = [], ?string $cierra = null): Poll
    {
        $post = $this->postDe($autor ?? User::factory()->create(), ['kind' => 'debate', 'title' => '¿Por 3 o por 4?']);
        $poll = Poll::create(['post_id' => $post->post_id, 'closes_at' => $cierra ? CarbonImmutable::parse($cierra, 'Europe/Madrid') : null]);
        foreach (array_values($opciones) as $i => $texto) {
            PollOption::create(['poll_id' => $poll->id, 'text' => $texto, 'position' => $i + 1]);
        }
        $ids = $poll->options()->pluck('id')->all();
        foreach ($votos as $indice => $cuantos) {
            foreach (User::factory()->count($cuantos)->create() as $votante) {
                PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $ids[$indice], 'user_id' => $votante->id]);
            }
        }

        return $poll->fresh();
    }

    private function publicar(User $autor)
    {
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        return Livewire::actingAs($autor)->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.kind', 'debate')
            ->set('form.title', '¿Por 3 o por 4?')
            ->set('form.content', 'Abrimos el debate.');
    }

    // Como PostController: opciones con recuento y el voto de quien mira
    private function tarjeta(?User $usuario, Poll $poll)
    {
        $poll = Poll::whereKey($poll->id)
            ->addSelect(['viewer_option_id' => PollVote::select('poll_option_id')
                ->whereColumn('poll_votes.poll_id', 'polls.id')
                ->where('poll_votes.user_id', $usuario?->id ?? 0)
                ->limit(1)])
            ->with(['options' => fn ($o) => $o->withCount('votes')])
            ->first();
        $componente = $usuario ? Livewire::actingAs($usuario) : Livewire::withQueryParams([]);

        return $componente->test(PollCard::class, ['poll' => $poll, 'authorId' => $poll->post->user_id]);
    }

    private function suspender(User $usuario): void
    {
        Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'x',
            'expires_at' => now()->addDay(),
        ]);
    }

    // ——— Crear ———

    public function test_publicar_con_encuesta(): void
    {
        $this->publicar(User::factory()->create())
            ->set('poll.enabled', true)
            ->set('poll.options', [' Por 3 ', 'Por 4'])
            ->set('poll.closes_at', '2026-11-30T20:00')
            ->call('sendPost')
            ->assertHasNoErrors();

        $poll = Post::sole()->poll;
        $this->assertSame(['Por 3', 'Por 4'], $poll->options->pluck('text')->all());
        $this->assertSame([1, 2], $poll->options->pluck('position')->all());
        $this->assertSame('2026-11-30 20:00', $poll->closes_at->format('Y-m-d H:i'));
    }

    public function test_sin_marcar_la_casilla_no_se_crea_encuesta(): void
    {
        $this->publicar(User::factory()->create())
            ->set('poll.options', ['A', 'B'])
            ->call('sendPost')
            ->assertHasNoErrors();

        $this->assertSame(0, Poll::count());
        $this->assertNull(Post::sole()->poll);
    }

    public function test_de_dos_a_cinco_opciones(): void
    {
        $componente = $this->publicar(User::factory()->create())->set('poll.enabled', true);

        $componente->set('poll.options', ['Solo una'])->call('sendPost')->assertHasErrors(['poll.options' => 'min']);
        $componente->set('poll.options', ['1', '2', '3', '4', '5', '6'])->call('sendPost')->assertHasErrors(['poll.options' => 'max']);
        $this->assertSame(0, Post::count());

        // Los botones no pasan de los límites
        $componente->set('poll.options', ['A', 'B'])
            ->call('removePollOption', 0)->assertCount('poll.options', 2)
            ->call('addPollOption')->call('addPollOption')->call('addPollOption')->call('addPollOption')
            ->assertCount('poll.options', 5)
            ->call('removePollOption', 4)->assertCount('poll.options', 4);
    }

    public function test_las_opciones_no_van_vacias_ni_repetidas_ni_largas(): void
    {
        $componente = $this->publicar(User::factory()->create())->set('poll.enabled', true);

        $componente->set('poll.options', ['Sí', '  '])->call('sendPost')->assertHasErrors(['poll.options.1' => 'required']);
        $componente->set('poll.options', ['Sí', 'sí'])->call('sendPost')->assertHasErrors(['poll.options.1' => 'distinct']);
        $componente->set('poll.options', ['Sí', str_repeat('a', 81)])->call('sendPost')->assertHasErrors(['poll.options.1' => 'max']);

        $this->assertSame(0, Post::count());
    }

    public function test_el_cierre_es_opcional_pero_futuro(): void
    {
        $this->publicar(User::factory()->create())
            ->set('poll.enabled', true)
            ->set('poll.options', ['A', 'B'])
            ->set('poll.closes_at', '2026-11-26T17:00')
            ->call('sendPost')
            ->assertHasErrors('poll.closes_at')
            ->assertSee('El cierre tiene que ser una fecha futura');

        $this->assertSame(0, Post::count());
    }

    public function test_los_errores_del_post_y_de_la_encuesta_salen_juntos(): void
    {
        $this->publicar(User::factory()->create())
            ->set('form.title', '')
            ->set('poll.enabled', true)
            ->set('poll.options', ['A', ''])
            ->call('sendPost')
            ->assertHasErrors(['form.title', 'poll.options.1']);

        $this->assertSame(0, Post::count());
    }

    public function test_un_suspendido_no_publica_encuestas(): void
    {
        $suspendido = User::factory()->create();
        $this->suspender($suspendido);

        $this->publicar($suspendido)->set('poll.enabled', true)->set('poll.options', ['A', 'B'])
            ->call('sendPost')->assertForbidden();

        $this->assertSame(0, Poll::count());
    }

    // ——— Editar ———

    public function test_sin_votos_el_autor_cambia_opciones_y_cierre(): void
    {
        $poll = $this->encuesta();
        $autor = $poll->post->user;

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $poll->post])
            ->assertSet('poll.enabled', true)
            ->assertSet('poll.options', ['Por 3', 'Por 4'])
            ->call('addPollOption')
            ->set('poll.options.2', 'Depende del rival')
            ->set('poll.closes_at', '2026-12-01T21:00')
            ->call('save')
            ->assertHasNoErrors();

        $poll->refresh();
        $this->assertSame(['Por 3', 'Por 4', 'Depende del rival'], $poll->options->pluck('text')->all());
        $this->assertSame('2026-12-01 21:00', $poll->closes_at->format('Y-m-d H:i'));
    }

    public function test_sin_votos_se_quita_y_se_anade(): void
    {
        $poll = $this->encuesta();
        $post = $poll->post;

        Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post])
            ->set('poll.enabled', false)
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(0, Poll::count());
        $this->assertSame(0, PollOption::count());

        Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post->fresh()])
            ->assertSet('poll.enabled', false)
            ->set('poll.enabled', true)
            ->set('poll.options', ['Sí', 'No'])
            ->call('save')
            ->assertHasNoErrors();
        $this->assertSame(['Sí', 'No'], $post->fresh()->poll->options->pluck('text')->all());
    }

    public function test_con_votos_no_se_cambian_las_opciones_ni_se_quita(): void
    {
        $poll = $this->encuesta(votos: [0 => 2]);
        $post = $poll->post;

        Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post])
            ->assertSet('poll.votes', 2)
            ->assertSee('Ya tiene 2 votos')
            ->set('poll.options.1', 'Por 5')
            ->call('save')
            ->assertHasErrors('poll.options')
            ->set('poll.options.1', 'Por 4')
            ->set('poll.enabled', false)
            ->call('save')
            ->assertHasErrors('poll.enabled');

        $this->assertSame(['Por 3', 'Por 4'], $poll->fresh()->options->pluck('text')->all());
        $this->assertSame(2, PollVote::count());
    }

    public function test_con_votos_solo_se_adelanta_el_cierre(): void
    {
        $poll = $this->encuesta(votos: [1 => 1], cierra: '2026-12-10 20:00');
        $post = $poll->post;
        $editar = fn () => Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post->fresh()]);

        $editar()->set('poll.closes_at', '2026-12-20T20:00')->call('save')->assertHasErrors('poll.closes_at')
            ->assertSee('solo puedes adelantar el cierre');
        $editar()->set('poll.closes_at', '')->call('save')->assertHasErrors('poll.closes_at');
        $editar()->set('poll.closes_at', '2026-11-26T17:00')->call('save')->assertHasErrors('poll.closes_at');
        $editar()->set('poll.closes_at', '2026-12-01T20:00')->call('save')->assertHasNoErrors();

        $this->assertSame('2026-12-01 20:00', $poll->fresh()->closes_at->format('Y-m-d H:i'));
        // Sin fecha de cierre, poner una cuenta como adelantar
        $abierta = $this->encuesta(votos: [0 => 1]);
        Livewire::actingAs($abierta->post->user)->test(EditPost::class, ['post' => $abierta->post])
            ->set('poll.closes_at', '2026-11-28T12:00')->call('save')->assertHasNoErrors();
        $this->assertNotNull($abierta->fresh()->closes_at);
    }

    public function test_solo_el_autor_del_post_gestiona_su_encuesta(): void
    {
        $poll = $this->encuesta();
        $otro = User::factory()->create();

        Livewire::actingAs($otro)->test(EditPost::class, ['post' => $poll->post])->assertForbidden();
        $this->assertFalse($otro->can('create', [Poll::class, $poll->post]));
        $this->assertFalse($otro->can('update', [$poll, $poll->post]));
        $this->assertTrue($poll->post->user->can('update', [$poll, $poll->post]));
    }

    public function test_al_editar_no_baja_las_plazas_por_debajo_de_apuntados_nuevos(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, [
            'kind' => Post::KIND_SIGNUPS,
            'title' => 'Faltan para el sábado',
            'slots' => 5,
            'match_at' => CarbonImmutable::parse('2026-12-01 20:00', 'Europe/Madrid'),
            'location' => 'Polideportivo Norte',
        ]);
        $poll = Poll::create(['post_id' => $post->post_id]);
        PollOption::create(['poll_id' => $poll->id, 'text' => 'Pista 1', 'position' => 1]);
        PollOption::create(['poll_id' => $poll->id, 'text' => 'Pista 2', 'position' => 2]);

        app(SignUpForPost::class)->join($post, User::factory()->create());

        // Se monta con 1 apuntado y provoca una validación previa antes de que entren más jugadores
        $editor = Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post->fresh()])
            ->set('form.title', '')
            ->set('form.slots', 3)
            ->call('save')
            ->assertHasErrors('form.title');

        // Simula 3 fichajes nuevos en BD entre el montaje y el guardado (total: 4 apuntados)
        foreach (User::factory()->count(3)->create() as $jugador) {
            app(SignUpForPost::class)->join($post->fresh(), $jugador);
        }

        $editor->set('form.title', 'Faltan para el sábado')
            ->set('form.slots', 3)
            ->call('save')
            ->assertHasErrors(['form.slots' => 'min'])
            ->assertSee('Ya hay 4 personas apuntadas');

        $this->assertSame(5, $post->fresh()->slots);
    }

    public function test_guardar_con_encuesta_borrada_en_otra_pestana_no_falla(): void
    {
        $poll = $this->encuesta();
        $post = $poll->post;

        // Otra pestaña borra la encuesta; aquí el autor guarda manteniéndola activa → se vuelve a crear
        $editor = Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post]);
        $poll->delete();

        $editor->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('post.show', $post->post_id));

        $recreada = $post->fresh()->poll;
        $this->assertNotNull($recreada);
        $this->assertSame(['Por 3', 'Por 4'], $recreada->options->pluck('text')->all());

        // Otra pestaña la vuelve a borrar; aquí el autor también la desmarca → guarda sin error
        $segundoEditor = Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post->fresh()]);
        $recreada->delete();

        $segundoEditor->set('poll.enabled', false)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('post.show', $post->post_id));

        $this->assertSame(0, Poll::where('post_id', $post->post_id)->count());
    }

    public function test_guardar_con_encuesta_creada_en_otra_pestana_usa_el_estado_real(): void
    {
        $autor = User::factory()->create();

        // Caso 1: encuesta sin votos creada en otra pestaña → actualiza sin choque de clave única
        $postSinVotos = $this->postDe($autor, ['kind' => 'debate', 'title' => '¿Qué día?']);
        $editor = Livewire::actingAs($autor)->test(EditPost::class, ['post' => $postSinVotos]);

        $otraPestana = Poll::create(['post_id' => $postSinVotos->post_id]);
        PollOption::create(['poll_id' => $otraPestana->id, 'text' => 'Viernes', 'position' => 1]);
        PollOption::create(['poll_id' => $otraPestana->id, 'text' => 'Sábado', 'position' => 2]);

        $editor->set('poll.enabled', true)
            ->set('poll.options', ['Sábado', 'Domingo'])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('post.show', $postSinVotos->post_id));

        $this->assertSame(1, Poll::where('post_id', $postSinVotos->post_id)->count());
        $this->assertSame(['Sábado', 'Domingo'], $postSinVotos->fresh()->poll->options->pluck('text')->all());

        // Caso 2: encuesta creada en otra pestaña que ya tiene votos → ni la pisa ni la borra
        $postConVotos = $this->postDe($autor, ['kind' => 'debate', 'title' => '¿Dónde cenamos?']);
        $editorConVotos = Livewire::actingAs($autor)->test(EditPost::class, ['post' => $postConVotos]);

        $pollVotada = Poll::create(['post_id' => $postConVotos->post_id]);
        $opA = PollOption::create(['poll_id' => $pollVotada->id, 'text' => 'Centro', 'position' => 1]);
        PollOption::create(['poll_id' => $pollVotada->id, 'text' => 'Playa', 'position' => 2]);
        PollVote::create(['poll_id' => $pollVotada->id, 'poll_option_id' => $opA->id, 'user_id' => User::factory()->create()->id]);

        $editorConVotos->set('poll.enabled', true)
            ->set('poll.options', ['Otra A', 'Otra B'])
            ->call('save')
            ->assertHasErrors('poll.options');

        $editorConVotos->set('poll.enabled', false)
            ->call('save')
            ->assertHasErrors('poll.enabled');

        $this->assertSame(['Centro', 'Playa'], $pollVotada->fresh()->options->pluck('text')->all());
        $this->assertSame(1, PollVote::where('poll_id', $pollVotada->id)->count());
    }

    public function test_con_votos_no_se_alarga_un_cierre_adelantado_en_otra_pestana(): void
    {
        $poll = $this->encuesta(votos: [0 => 1], cierra: '2026-12-10 20:00');
        $post = $poll->post;

        // Se monta viendo el cierre del 10 de diciembre
        $editor = Livewire::actingAs($post->user)->test(EditPost::class, ['post' => $post]);

        // Otra pestaña adelanta el cierre en BD al 1 de diciembre
        Poll::whereKey($poll->id)->update([
            'closes_at' => CarbonImmutable::parse('2026-12-01 20:00', 'Europe/Madrid'),
        ]);

        // Intentar guardar el 5 de diciembre (antes que el 10, pero después que el 1) falla
        $editor->set('poll.closes_at', '2026-12-05T20:00')
            ->call('save')
            ->assertHasErrors('poll.closes_at')
            ->assertSee('solo puedes adelantar el cierre');

        $this->assertSame('2026-12-01 20:00', $poll->fresh()->closes_at->format('Y-m-d H:i'));

        // Adelantar por debajo del cierre real (30 de noviembre) sí se acepta
        $editor->set('poll.closes_at', '2026-11-30T20:00')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('2026-11-30 20:00', $poll->fresh()->closes_at->format('Y-m-d H:i'));
    }

    // ——— Votar ———

    public function test_votar_y_cambiar_de_opcion(): void
    {
        $poll = $this->encuesta();
        [$a, $b] = $poll->options->pluck('id')->all();
        $votante = User::factory()->create();

        $this->tarjeta($votante, $poll)
            ->assertSee('Por 3')
            ->assertDontSee('%')
            ->set('selected', $a)
            ->call('vote')
            ->assertDispatched('poll-voted', voted: true, changed: false, closed: false)
            ->assertSee('100')
            ->assertSee('Tu voto')
            ->call('changeVote')
            ->set('selected', $b)
            ->call('vote')
            ->assertDispatched('poll-voted', voted: true, changed: true, closed: false);

        $this->assertSame(1, PollVote::count());
        $this->assertSame($b, PollVote::sole()->poll_option_id);
    }

    public function test_un_voto_por_persona_aunque_se_repita(): void
    {
        $poll = $this->encuesta();
        $votante = User::factory()->create();
        $opcion = $poll->options->first()->id;

        app(VoteInPoll::class)->handle($poll, $opcion, $votante);
        $resultado = app(VoteInPoll::class)->handle($poll, $opcion, $votante);

        $this->assertSame(['voted' => true, 'changed' => false, 'closed' => false], $resultado);
        $this->assertSame(1, PollVote::count());
    }

    public function test_no_se_vota_con_una_opcion_de_otra_encuesta(): void
    {
        $poll = $this->encuesta();
        $otra = $this->encuesta();

        $this->expectException(ModelNotFoundException::class);
        app(VoteInPoll::class)->handle($poll, $otra->options->first()->id, User::factory()->create());
    }

    public function test_la_tarjeta_rechaza_una_opcion_inventada(): void
    {
        $poll = $this->encuesta();

        $this->tarjeta(User::factory()->create(), $poll)
            ->set('selected', 999999)
            ->call('vote')
            ->assertHasErrors('selected');

        $this->assertSame(0, PollVote::count());
    }

    public function test_el_autor_puede_votar_la_suya(): void
    {
        $poll = $this->encuesta();
        $autor = $poll->post->user;

        $this->tarjeta($autor, $poll)
            ->assertSee('0 votos', false)
            ->assertSee('Es tu encuesta')
            ->call('changeVote')
            ->set('selected', $poll->options->first()->id)
            ->call('vote')
            ->assertDispatched('poll-voted', voted: true);

        $this->assertSame($autor->id, PollVote::sole()->user_id);
    }

    public function test_cierre_por_fecha(): void
    {
        $poll = $this->encuesta(votos: [0 => 1], cierra: '2026-11-27 12:00');
        $votante = User::factory()->create();
        $tarjeta = $this->tarjeta($votante, $poll)->assertSee('27/11 a las 12:00');

        $this->travelTo(CarbonImmutable::parse('2026-11-27 12:00', 'Europe/Madrid'));

        // Pestaña abierta antes del cierre: aviso, sin votar
        $tarjeta->set('selected', $poll->options->last()->id)
            ->call('vote')
            ->assertDispatched('poll-voted', voted: false, closed: true)
            ->assertSee('Cerrada');
        $this->assertSame(1, PollVote::count());

        // La acción y la policy también la dan por cerrada
        $this->assertFalse($votante->can('vote', $poll->fresh()));
        $this->expectException(AuthorizationException::class);
        app(VoteInPoll::class)->handle($poll->fresh(), $poll->options->last()->id, $votante);
    }

    public function test_un_suspendido_no_vota(): void
    {
        $poll = $this->encuesta();
        $suspendido = User::factory()->create();
        $this->suspender($suspendido);

        $this->tarjeta($suspendido, $poll)
            ->assertSee('No puedes votar mientras tu cuenta esté suspendida')
            ->set('selected', $poll->options->first()->id)
            ->call('vote')
            ->assertForbidden();

        $this->assertSame(0, PollVote::count());
    }

    public function test_un_visitante_ve_las_opciones_y_va_al_login(): void
    {
        $poll = $this->encuesta(votos: [0 => 3]);

        $this->get(route('post.show', $poll->post_id))
            ->assertOk()
            ->assertSee('Encuesta')
            ->assertSee('Por 3')
            ->assertSee('Inicia sesión</a> para votar', false)
            ->assertDontSee('aria-valuenow', false);

        $this->tarjeta(null, $poll)
            ->set('selected', $poll->options->first()->id)
            ->call('vote')
            ->assertRedirect(route('login'));
        $this->assertSame(3, PollVote::count());
    }

    // ——— Quitar mi voto ———

    public function test_quitar_mi_voto_vuelve_a_las_opciones_y_recalcula_porcentajes(): void
    {
        $poll = $this->encuesta(votos: [0 => 2, 1 => 1]);
        [$a, $b] = $poll->options->pluck('id')->all();
        $votante = User::factory()->create();

        // Con su voto en B: 2 vs 2 (50 % / 50 %, 4 votos)
        $this->tarjeta($votante, $poll)
            ->set('selected', $b)
            ->call('vote')
            ->assertSee('aria-valuenow="50"', false)
            ->assertSee('Quitar mi voto')
            ->call('removeVote')
            ->assertDispatched('poll-vote-removed', removed: true, closed: false)
            ->assertSee('Votar')
            ->assertDontSee('aria-valuenow', false)
            ->assertDontSee('Quitar mi voto');

        $this->assertSame(3, PollVote::where('poll_id', $poll->id)->count());
        $this->assertDatabaseMissing('poll_votes', ['poll_id' => $poll->id, 'user_id' => $votante->id]);

        // El autor ve los porcentajes y el recuento recalculados (2 de 3 = 67 %, 1 de 3 = 33 %)
        $this->tarjeta($poll->post->user, $poll)
            ->assertSee('aria-valuenow="67"', false)
            ->assertSee('aria-valuenow="33"', false)
            ->assertSee('3</span> votos', false)
            ->assertDontSee('Quitar mi voto');

        // Si el autor vota y luego quita su voto, sigue viendo los resultados (es su encuesta)
        $this->tarjeta($poll->post->user, $poll)
            ->call('changeVote')
            ->set('selected', $a)
            ->call('vote')
            ->assertSee('aria-valuenow="75"', false)
            ->assertSee('Quitar mi voto')
            ->call('removeVote')
            ->assertDispatched('poll-vote-removed', removed: true, closed: false)
            ->assertSee('aria-valuenow="67"', false)
            ->assertSee('Votar')
            ->assertDontSee('Quitar mi voto');
    }

    public function test_quitar_voto_sin_haber_votado_es_seguro_y_no_toca_otros_votos(): void
    {
        $poll = $this->encuesta(votos: [0 => 2]);
        $sinVoto = User::factory()->create();

        $resultado = app(VoteInPoll::class)->remove($poll, $sinVoto);
        $this->assertSame(['removed' => false, 'closed' => false], $resultado);

        $this->tarjeta($sinVoto, $poll)
            ->assertDontSee('Quitar mi voto')
            ->call('removeVote')
            ->assertNotDispatched('poll-vote-removed');

        $this->assertSame(2, PollVote::where('poll_id', $poll->id)->count());
    }

    public function test_no_se_puede_quitar_el_voto_en_una_encuesta_cerrada(): void
    {
        $poll = $this->encuesta(cierra: '2026-11-27 12:00');
        $votante = User::factory()->create();
        $tarjeta = $this->tarjeta($votante, $poll)
            ->set('selected', $poll->options->first()->id)
            ->call('vote')
            ->assertSee('Quitar mi voto');

        $this->travelTo(CarbonImmutable::parse('2026-11-27 12:00', 'Europe/Madrid'));

        // Pestaña abierta desde antes del cierre: aviso claro, sin borrar
        $tarjeta->call('removeVote')
            ->assertDispatched('poll-vote-removed', removed: false, closed: true)
            ->assertSee('Cerrada')
            ->assertDontSee('Quitar mi voto');
        $this->assertSame(1, PollVote::where('poll_id', $poll->id)->count());

        // La acción también lo rechaza por PollPolicy
        $this->expectException(AuthorizationException::class);
        app(VoteInPoll::class)->remove($poll->fresh(), $votante);
    }

    public function test_un_suspendido_no_puede_quitar_su_voto(): void
    {
        $poll = $this->encuesta();
        $votante = User::factory()->create();
        app(VoteInPoll::class)->handle($poll, $poll->options->first()->id, $votante);

        $this->suspender($votante);
        $votante = $votante->fresh();

        $this->tarjeta($votante, $poll)
            ->assertDontSee('Quitar mi voto')
            ->call('removeVote')
            ->assertForbidden();

        $this->assertSame(1, PollVote::where('poll_id', $poll->id)->where('user_id', $votante->id)->count());

        $this->expectException(AuthorizationException::class);
        app(VoteInPoll::class)->remove($poll, $votante);
    }

    public function test_quitar_el_voto_solo_borra_el_propio_y_no_el_de_otro_usuario(): void
    {
        $poll = $this->encuesta();
        $opcion = $poll->options->first()->id;
        $primero = User::factory()->create();
        $segundo = User::factory()->create();

        app(VoteInPoll::class)->handle($poll, $opcion, $primero);
        app(VoteInPoll::class)->handle($poll, $opcion, $segundo);

        $this->tarjeta($segundo, $poll)
            ->call('removeVote')
            ->assertDispatched('poll-vote-removed', removed: true, closed: false);

        $this->assertDatabaseHas('poll_votes', ['poll_id' => $poll->id, 'user_id' => $primero->id, 'poll_option_id' => $opcion]);
        $this->assertDatabaseMissing('poll_votes', ['poll_id' => $poll->id, 'user_id' => $segundo->id]);
        $this->assertSame(1, PollVote::where('poll_id', $poll->id)->count());
    }

    // ——— Resultados según quién mira ———

    public function test_los_resultados_segun_quien_mira(): void
    {
        $poll = $this->encuesta(votos: [0 => 3, 1 => 1]);
        $votante = User::factory()->create();
        PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $poll->options->first()->id, 'user_id' => $votante->id]);

        // Quien no ha votado: solo opciones
        $this->actingAs(User::factory()->create())->get(route('post.show', $poll->post_id))
            ->assertSee('Votar')->assertDontSee('aria-valuenow', false);

        // Quien votó: porcentajes y recuento (4 de 5 = 80 %)
        $this->actingAs($votante)->get(route('post.show', $poll->post_id))
            ->assertSee('aria-valuenow="80"', false)
            ->assertSee('aria-valuenow="20"', false)
            ->assertSee('Tu voto')
            ->assertSee('Cambiar mi voto');

        // El autor: resultados desde el principio
        $this->actingAs($poll->post->user)->get(route('post.show', $poll->post_id))
            ->assertSee('aria-valuenow="80"', false);

        // Cerrada: todos, también los visitantes
        $poll->update(['closes_at' => now()->subMinute()]);
        auth()->logout();
        $this->get(route('post.show', $poll->post_id))
            ->assertSee('aria-valuenow="80"', false)
            ->assertSee('Cerrada')
            ->assertDontSee('Cambiar mi voto');
    }

    // ——— Listas y consultas ———

    public function test_la_lista_no_muestra_ficha_de_encuesta_ni_suma_consultas_por_fila(): void
    {
        $crear = function (int $cuantas) {
            for ($i = 0; $i < $cuantas; $i++) {
                $this->encuesta(votos: [0 => 1]);
            }
        };
        $crear(2);

        $this->get(route('homepage'))
            ->assertOk()
            ->assertDontSee('poll-chip', false);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('homepage'))->assertOk(),
            fn () => $crear(6),
            maximo: 8,
        );
    }

    public function test_el_detalle_con_encuesta_no_suma_consultas_con_votos_ni_opciones(): void
    {
        $poll = $this->encuesta(votos: [0 => 1]);
        $lector = User::factory()->create();

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', $poll->post_id))->assertOk()->assertSee('Por 3'),
            function () use ($poll) {
                PollOption::create(['poll_id' => $poll->id, 'text' => 'Depende', 'position' => 3]);
                foreach (User::factory()->count(5)->create() as $votante) {
                    PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $poll->options->first()->id, 'user_id' => $votante->id]);
                }
            },
        );
    }

    public function test_un_post_sin_encuesta_no_la_consulta_en_el_detalle(): void
    {
        $post = $this->postDe(User::factory()->create());
        $conEncuesta = $this->encuesta();

        $sin = $this->contarConsultas(fn () => $this->get(route('post.show', $post->post_id))->assertOk());
        $con = $this->contarConsultas(fn () => $this->get(route('post.show', $conEncuesta->post_id))->assertOk());

        $this->assertSame($sin + 2, $con);
    }

    // ——— Limpieza ———

    public function test_borrar_el_post_se_lleva_la_encuesta_en_bloque(): void
    {
        $poll = $this->encuesta(votos: [0 => 2, 1 => 1]);
        $otra = $this->encuesta(votos: [0 => 1]);

        $poll->post->delete();

        $this->assertSame(0, Poll::whereKey($poll->id)->count());
        $this->assertSame(0, PollOption::where('poll_id', $poll->id)->count());
        $this->assertSame(0, PollVote::where('poll_id', $poll->id)->count());
        $this->assertSame(1, PollVote::where('poll_id', $otra->id)->count());
    }

    public function test_borrar_un_usuario_se_lleva_sus_votos_y_sus_encuestas(): void
    {
        $autor = User::factory()->create();
        $suya = $this->encuesta($autor, votos: [0 => 2]);
        $ajena = $this->encuesta(votos: [1 => 2]);
        PollVote::create(['poll_id' => $ajena->id, 'poll_option_id' => $ajena->options->first()->id, 'user_id' => $autor->id]);

        $autor->delete();

        $this->assertSame(0, Poll::whereKey($suya->id)->count());
        $this->assertSame(0, PollVote::where('user_id', $autor->id)->count());
        // Los recuentos de la ajena salen solos de las filas que quedan
        $this->assertSame([0, 2], $ajena->options()->withCount('votes')->get()->pluck('votes_count')->all());
    }

    public function test_borrar_un_usuario_cuesta_las_mismas_consultas_con_mas_votos_en_encuestas(): void
    {
        $crear = function (int $encuestas) {
            $usuario = User::factory()->create();
            for ($i = 0; $i < $encuestas; $i++) {
                $this->encuesta($usuario, votos: [0 => 1]);
                $ajena = $this->encuesta();
                PollVote::create(['poll_id' => $ajena->id, 'poll_option_id' => $ajena->options->first()->id, 'user_id' => $usuario->id]);
            }

            return $usuario;
        };

        $poco = $crear(1);
        $mucho = $crear(5);

        $this->assertSame(
            $this->contarConsultas(fn () => $poco->delete()),
            $this->contarConsultas(fn () => $mucho->delete()),
        );
        $this->assertSame(0, PollVote::whereIn('user_id', [$poco->id, $mucho->id])->count());
    }
}
