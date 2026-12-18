<?php

namespace Tests\Feature;

use App\Actions\Messages\BlockUser;
use App\Actions\Messages\SendMessage;
use App\Actions\Messages\StartConversation;
use App\Livewire\ConversationList;
use App\Livewire\ConversationView;
use App\Livewire\StartConversationButton;
use App\Livewire\UnreadMessagesBadge;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Mensajes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Mensajería: rutas, componentes Livewire, XSS, estados vacíos/bloqueo/baneo, cabecera y N+1
class MensajesInterfazTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function sancionar(User $usuario, string $tipo): void
    {
        $admin = User::factory()->admin()->create();

        Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => $admin->id,
            'sanction_type' => $tipo,
            'reason' => 'Motivo de prueba',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDays(5) : null,
        ]);
    }

    public function test_visitante_es_redirigido_al_login_en_mensajes(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $conv = app(StartConversation::class)->handle($ana, $marcos);

        $this->get(route('messages.index'))->assertRedirect(route('login'));
        $this->get(route('messages.show', $conv))->assertRedirect(route('login'));
    }

    public function test_lista_vacia_y_conversacion_sin_mensajes_muestran_estados_vacios(): void
    {
        $ana = User::factory()->create(['username' => 'ana_chat']);
        $marcos = User::factory()->create(['username' => 'marcos_chat']);

        $this->actingAs($ana)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('Todavía no tienes mensajes');

        $conv = app(StartConversation::class)->handle($ana, $marcos);

        $this->actingAs($ana)
            ->get(route('messages.show', $conv))
            ->assertOk()
            ->assertSee('marcos_chat')
            ->assertSee('Conversación sin mensajes');
    }

    public function test_enviar_mensaje_contexto_borrado_y_escape_xss(): void
    {
        $ana = User::factory()->create(['username' => 'ana_envio']);
        $marcos = User::factory()->create(['username' => 'marcos_envio']);
        $post = $this->postDe($marcos, ['title' => 'Derbi del sábado']);
        $conv = app(StartConversation::class)->handle($ana, $marcos);

        $payload = '<script>alert("xss")</script> **negrita** https://phishing.test';

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id, 'contextPostId' => $post->post_id])
            ->assertSee('Sobre:')
            ->assertSee('Derbi del sábado')
            ->set('body', $payload)
            ->call('send')
            ->assertSet('body', '')
            ->assertSet('contextPostId', null)
            ->assertSee('Sobre:')
            ->assertSee('Derbi del sábado')
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<strong>negrita</strong>', false)
            ->assertDontSee('href="https://phishing.test"', false);

        // El mensaje queda guardado con el post de contexto y Marcos lo ve y lo lee
        $mensaje = Message::firstOrFail();
        $this->assertSame($post->post_id, $mensaje->post_id);
        $this->assertSame(1, Mensajes::noLeidasDe($marcos));

        Livewire::actingAs($marcos)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->assertSee('Derbi del sábado')
            ->assertDontSee('<script>', false);

        // Al abrirlo, Marcos deja de tenerlo como no leído
        $this->assertSame(0, Mensajes::noLeidasDe($marcos));

        // Marcos no puede borrar el mensaje de Ana (403)
        Livewire::actingAs($marcos)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->call('deleteMessage', $mensaje->id)
            ->assertForbidden();
        $this->assertFalse($mensaje->fresh()->isDeleted());

        // Ana sí borra su propio mensaje y pasa a mostrar «Mensaje eliminado»
        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->call('deleteMessage', $mensaje->id)
            ->assertSee('Mensaje eliminado');
    }

    // El chat se refresca solo cada 5 s: el botón Enviar solo se apaga mientras se envía, no en cada refresco
    public function test_el_boton_enviar_solo_se_deshabilita_al_enviar_no_en_los_refrescos(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $conv = app(StartConversation::class)->handle($ana, $marcos);

        $html = Livewire::actingAs($ana)->test(ConversationView::class, ['conversationId' => $conv->id])->html();

        $this->assertMatchesRegularExpression('/<button type="submit"[^>]*msg-send-btn[^>]*wire:target="send"/', $html);
    }

    public function test_validacion_y_limite_en_conversation_view(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        RateLimiter::clear(Mensajes::claveLimiteEnvio($ana->id));

        $conv = app(StartConversation::class)->handle($ana, $marcos);

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->set('body', '   ')
            ->call('send')
            ->assertHasErrors(['body']);

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->set('body', str_repeat('x', Message::MAX_LENGTH + 5))
            ->call('send')
            ->assertHasErrors(['body']);

        // Al agotar los 20 mensajes por minuto, muestra error de validación claro
        for ($i = 0; $i < Mensajes::MAX_MENSAJES_POR_MINUTO; $i++) {
            RateLimiter::hit(Mensajes::claveLimiteEnvio($ana->id), Mensajes::VENTANA_MENSAJES_SEGUNDOS);
        }

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->set('body', 'Uno más')
            ->call('send')
            ->assertHasErrors(['body']);
    }

    public function test_ajenos_moderadores_y_admins_reciben_404_en_ruta_y_componente(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $extrano = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);

        foreach ([$extrano, $mod, $admin] as $ajeno) {
            $this->actingAs($ajeno)
                ->get(route('messages.show', $conv))
                ->assertNotFound();

            Livewire::actingAs($ajeno)
                ->test(ConversationView::class, ['conversationId' => $conv->id])
                ->assertStatus(404);
        }
    }

    public function test_estados_de_cuenta_baneada_bloqueada_y_suspendida_ocultan_la_caja(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $conv = app(StartConversation::class)->handle($ana, $marcos);
        app(SendMessage::class)->handle($ana, $conv, 'Hola');

        // Bloqueado: sin revelar quién bloqueó a quién
        app(BlockUser::class)->handle($ana, $marcos);

        Livewire::actingAs($marcos)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->assertSee('No puedes enviar mensajes a esta persona')
            ->assertDontSee('id="mensaje-cuerpo"', false);

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->assertSee('No puedes enviar mensajes a esta persona')
            ->assertDontSee('id="mensaje-cuerpo"', false);

        // Interlocutor baneado: «Cuenta no disponible» y sin caja
        $otro = User::factory()->create();
        $convBan = app(StartConversation::class)->handle($ana, $otro);
        $this->sancionar($otro, 'BAN');

        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $convBan->id])
            ->assertSee('Cuenta no disponible')
            ->assertDontSee('id="mensaje-cuerpo"', false);

        // Lector suspendido: lee historial pero no tiene caja de envío
        $tercero = User::factory()->create();
        $convSusp = app(StartConversation::class)->handle($ana, $tercero);
        $this->sancionar($tercero, 'SUSPENSION');

        Livewire::actingAs($tercero->fresh())
            ->test(ConversationView::class, ['conversationId' => $convSusp->id])
            ->assertSee('suspendida')
            ->assertDontSee('id="mensaje-cuerpo"', false);
    }

    public function test_boton_enviar_mensaje_en_perfil_y_post_con_contexto(): void
    {
        $ana = User::factory()->create(['username' => 'ana_btn']);
        $marcos = User::factory()->create(['username' => 'marcos_btn']);
        $baneado = User::factory()->create(['username' => 'baneado_btn']);
        $this->sancionar($baneado, 'BAN');

        $postMarcos = $this->postDe($marcos, ['title' => 'Pista libre hoy']);
        $postBaneado = $this->postDe($baneado, ['title' => 'Post de baneado']);

        // Perfil ajeno: aparece para visitantes (al login) y autenticados; no en propio ni en baneado
        $this->get(route('users.show', $marcos->username))->assertOk()->assertSee('Enviar mensaje');
        $this->actingAs($ana)->get(route('users.show', $marcos->username))->assertOk()->assertSee('Enviar mensaje');
        $this->actingAs($marcos)->get(route('users.show', $marcos->username))->assertOk()->assertDontSee('Enviar mensaje');
        $this->actingAs($ana)->get(route('users.show', $baneado->username))->assertOk()->assertDontSee('Enviar mensaje');

        // Post ajeno: aparece botón «Mensaje»; no en propio ni de baneado
        $this->actingAs($ana)->get(route('post.show', $postMarcos->post_id))->assertOk()->assertSee('Enviar mensaje a marcos_btn');
        $this->actingAs($marcos)->get(route('post.show', $postMarcos->post_id))->assertOk()->assertDontSee('Enviar mensaje a marcos_btn');
        $this->actingAs($ana)->get(route('post.show', $postBaneado->post_id))->assertOk()->assertDontSee('Enviar mensaje a baneado_btn');

        // Pulsar desde un post crea/abre la conversación y pasa ?post= como contexto
        Livewire::actingAs($ana)
            ->test(StartConversationButton::class, [
                'targetUserId' => $marcos->id,
                'targetUsername' => $marcos->username,
                'postId' => $postMarcos->post_id,
                'variant' => 'post',
            ])
            ->call('start')
            ->assertRedirect(route('messages.show', [
                'conversation' => Conversation::firstOrFail()->id,
                'post' => $postMarcos->post_id,
            ]));
    }

    public function test_cabecera_quick_search_y_asistente_flotante_oculto_en_mensajes(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $conv = app(StartConversation::class)->handle($marcos, $ana);
        app(SendMessage::class)->handle($marcos, $conv, '¿Vamos?');

        // El componente de insignia refresca en UNA sola consulta
        $badge = Livewire::actingAs($ana)->test(UnreadMessagesBadge::class, ['initialCount' => 0]);
        $consultas = $this->contarConsultas(fn () => $badge->call('refreshCount'));
        $this->assertSame(1, $consultas);
        $badge->assertSet('unreadCount', 1);

        // Con IA activa en modo falso, el asistente flotante se oculta en /mensajes y /mensajes/{id}
        config(['app.env' => 'local', 'ayudante.falso' => true]);

        $this->actingAs($ana)
            ->get(route('messages.index'))
            ->assertOk()
            ->assertSee('data-go="c"', false)
            ->assertDontSee('asistente-fab', false);

        $this->actingAs($ana)
            ->get(route('messages.show', $conv))
            ->assertOk()
            ->assertDontSee('asistente-fab', false);
    }

    public function test_lista_de_conversaciones_no_crece_en_consultas_con_mas_conversaciones(): void
    {
        $ana = User::factory()->create();
        $start = app(StartConversation::class);
        $send = app(SendMessage::class);

        $crear = function (int $cuantas) use ($ana, $start, $send) {
            for ($i = 0; $i < $cuantas; $i++) {
                $otro = User::factory()->create();
                $conv = $start->handle($otro, $ana);
                $send->handle($otro, $conv, "Hola {$i}");
            }
        };

        $crear(2);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($ana)->test(ConversationList::class)->assertOk(),
            fn () => $crear(6),
            maximo: 2,
        );
    }
}
