<?php

namespace Tests\Feature;

use App\Actions\Messages\OpenSignupConversation;
use App\Actions\Messages\SendMessage;
use App\Actions\Signups\SignUpForPost;
use App\Livewire\ConversationView;
use App\Livewire\ReportItem;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use App\Support\Mensajes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Chat de grupo de convocatorias «Faltan jugadores»
class ChatConvocatoriaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function crearConvocatoria(User $autor, int $plazas = 4): Post
    {
        return $this->postDe($autor, [
            'title' => 'Fútbol 7 en El Soto',
            'kind' => 'faltan-jugadores',
            'slots' => $plazas,
            'match_at' => now()->addDays(2),
            'location' => 'Campo municipal',
        ]);
    }

    public function test_autor_y_apuntados_ven_el_boton_y_abren_el_chat_con_creacion_perezosa(): void
    {
        $autor = User::factory()->create(['username' => 'autor_conv']);
        $jugador = User::factory()->create(['username' => 'jugador_conv']);
        $extrano = User::factory()->create(['username' => 'extrano_conv']);
        $post = $this->crearConvocatoria($autor);

        // Antes de apuntarse: solo el autor ve «Chat del equipo»; el extraño y el visitante no
        $this->get(route('post.show', $post->post_id))->assertOk()->assertDontSee('Chat del equipo');
        $this->actingAs($extrano)->get(route('post.show', $post->post_id))->assertOk()->assertDontSee('Chat del equipo');
        $this->actingAs($autor)->get(route('post.show', $post->post_id))->assertOk()->assertSee('Chat del equipo');

        // Aún no existe ninguna fila de conversación hasta abrirla por primera vez
        $this->assertSame(0, Conversation::count());

        // El jugador se apunta y pasa a ver el botón
        app(SignUpForPost::class)->join($post, $jugador);
        $this->actingAs($jugador)->get(route('post.show', $post->post_id))->assertOk()->assertSee('Chat del equipo');

        // El autor abre el chat -> se crea UNA sola conversación 'signup' sin pre-crear conversation_user para todos
        $respuestaAutor = $this->actingAs($autor)->get(route('messages.signup', $post->post_id));
        $chat = Conversation::firstOrFail();
        $respuestaAutor->assertRedirect(route('messages.show', $chat));
        $this->assertSame(Conversation::KIND_SIGNUP, $chat->kind);
        $this->assertSame($post->post_id, $chat->post_id);
        $this->assertNull($chat->pair_key);
        $this->assertSame(0, DB::table('conversation_user')->count());

        // Abrir otra vez desde el jugador reutiliza la misma conversación (idempotente)
        $this->actingAs($jugador)
            ->get(route('messages.signup', $post->post_id))
            ->assertRedirect(route('messages.show', $chat));
        $this->assertSame(1, Conversation::count());
    }

    public function test_quien_no_participa_o_se_baja_recibe_404_y_en_otros_tipos_de_post_da_404(): void
    {
        $autor = User::factory()->create();
        $jugador = User::factory()->create();
        $extrano = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $convocatoria = $this->crearConvocatoria($autor);
        $cronica = $this->postDe($autor, ['kind' => 'cronica']);

        app(SignUpForPost::class)->join($convocatoria, $jugador);
        $chat = app(OpenSignupConversation::class)->handle($autor, $convocatoria);

        // Ni extraños ni admins ajenos pueden abrir /post/{id}/chat ni /mensajes/{chat}
        $this->actingAs($extrano)->get(route('messages.signup', $convocatoria->post_id))->assertNotFound();
        $this->actingAs($extrano)->get(route('messages.show', $chat))->assertNotFound();
        $this->actingAs($admin)->get(route('messages.signup', $convocatoria->post_id))->assertNotFound();
        $this->actingAs($admin)->get(route('messages.show', $chat))->assertNotFound();

        // Una crónica normal no tiene chat de convocatoria (404)
        $this->actingAs($autor)->get(route('messages.signup', $cronica->post_id))->assertNotFound();

        // El jugador se baja -> pierde acceso al instante (tanto en ruta como en Livewire)
        app(SignUpForPost::class)->leave($convocatoria, $jugador);

        $this->actingAs($jugador)->get(route('messages.signup', $convocatoria->post_id))->assertNotFound();
        $this->actingAs($jugador)->get(route('messages.show', $chat))->assertNotFound();
        Livewire::actingAs($jugador)
            ->test(ConversationView::class, ['conversationId' => $chat->id])
            ->assertStatus(404);
    }

    public function test_mensaje_en_chat_de_convocatoria_llega_a_todos_muestra_autor_y_cuenta_en_una_consulta(): void
    {
        $autor = User::factory()->create(['username' => 'capitan_ana']);
        $jugador1 = User::factory()->create(['username' => 'pablo_defensa']);
        $jugador2 = User::factory()->create(['username' => 'sofia_portera']);

        $post = $this->crearConvocatoria($autor);
        app(SignUpForPost::class)->join($post, $jugador1);
        app(SignUpForPost::class)->join($post, $jugador2);

        $chat = app(OpenSignupConversation::class)->handle($autor, $post);

        // El jugador 1 escribe desde ConversationView
        Livewire::actingAs($jugador1)
            ->test(ConversationView::class, ['conversationId' => $chat->id])
            ->set('body', 'Llevo petos verdes')
            ->call('send')
            ->assertSee('Llevo petos verdes');

        // Autor y jugador 2 ven el no leído en UNA sola consulta
        $consultas = $this->contarConsultas(fn () => $this->assertSame(1, Mensajes::noLeidasDe($autor)));
        $this->assertSame(1, $consultas);
        $this->assertSame(1, Mensajes::noLeidasDe($jugador2));
        $this->assertSame(0, Mensajes::noLeidasDe($jugador1));

        // En la lista de mensajes y dentro de la conversación aparece el nombre del autor del mensaje
        $this->actingAs($jugador2)
            ->get(route('messages.show', $chat))
            ->assertOk()
            ->assertSee('Fútbol 7 en El Soto')
            ->assertSee('pablo_defensa')
            ->assertSee('Llevo petos verdes');

        // Al abrirlo se marca como leído (crea su fila en conversation_user)
        $this->assertSame(0, Mensajes::noLeidasDe($jugador2));

        // También se puede reportar un mensaje dentro de un chat de convocatoria
        $msg = Message::firstOrFail();
        Livewire::actingAs($jugador2)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msg->id, 'variant' => 'msg'])
            ->set('reason', 'Spam en el grupo')
            ->call('report')
            ->assertSet('reported', true);

        $this->assertSame(1, Report::where('reportable_type', 'MESSAGE')->count());
    }

    public function test_borrar_el_post_limpia_el_chat_de_convocatoria_y_sus_reportes(): void
    {
        $autor = User::factory()->create();
        $jugador = User::factory()->create();
        $post = $this->crearConvocatoria($autor);
        app(SignUpForPost::class)->join($post, $jugador);

        $chat = app(OpenSignupConversation::class)->handle($autor, $post);
        $msg = app(SendMessage::class)->handle($jugador, $chat, 'Nos vemos a las 19:00');
        Report::create([
            'reporter_id' => $autor->id,
            'reportable_type' => 'MESSAGE',
            'reportable_id' => $msg->id,
            'reason' => 'Prueba',
        ]);

        $post->delete();

        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Message::count());
        $this->assertSame(0, Report::count());
    }
}
