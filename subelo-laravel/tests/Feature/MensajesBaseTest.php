<?php

namespace Tests\Feature;

use App\Actions\Messages\BlockUser;
use App\Actions\Messages\DeleteMessage;
use App\Actions\Messages\MarkConversationRead;
use App\Actions\Messages\SendMessage;
use App\Actions\Messages\StartConversation;
use App\Actions\Messages\UnblockUser;
use App\Actions\Signups\SignUpForPost;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\PostSignup;
use App\Models\Sanction;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Mensajes;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Mensajería: modelos, policies, acciones, límites antispam, bloqueos y limpieza en cascada
class MensajesBaseTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function sancionar(User $usuario, string $tipo, ?int $dias = 7): void
    {
        $admin = User::factory()->admin()->create();

        Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => $admin->id,
            'sanction_type' => $tipo,
            'reason' => 'Prueba de sanción',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDays($dias) : null,
        ]);
    }

    public function test_start_conversation_es_idempotente_y_unica_por_pareja(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $accion = app(StartConversation::class);

        $c1 = $accion->handle($ana, $marcos);
        $c2 = $accion->handle($ana, $marcos);
        $c3 = $accion->handle($marcos, $ana);

        $this->assertSame($c1->id, $c2->id);
        $this->assertSame($c1->id, $c3->id);
        $this->assertSame(1, Conversation::count());
        $this->assertSame(Conversation::pairKey($ana->id, $marcos->id), $c1->pair_key);
        $this->assertCount(2, $c1->participants);

        // El índice único de pair_key impide duplicados incluso insertando a mano
        $this->expectException(QueryException::class);
        Conversation::create([
            'kind' => Conversation::KIND_DIRECT,
            'pair_key' => $c1->pair_key,
        ]);
    }

    public function test_nadie_se_escribe_a_si_mismo_ni_a_una_cuenta_baneada(): void
    {
        $ana = User::factory()->create();
        $baneado = User::factory()->create();
        $this->sancionar($baneado, 'BAN');

        $accion = app(StartConversation::class);

        $this->assertFalse(Gate::forUser($ana)->allows('start', [Conversation::class, $ana]));
        $this->assertFalse(Gate::forUser($ana)->allows('start', [Conversation::class, $baneado]));

        try {
            $accion->handle($ana, $ana);
            $this->fail('Se esperaba AuthorizationException al escribirse a sí mismo.');
        } catch (AuthorizationException) {
            $this->assertSame(0, Conversation::count());
        }

        $this->expectException(AuthorizationException::class);
        $accion->handle($ana, $baneado);
    }

    public function test_enviar_mensaje_recorta_valida_contexto_y_actualiza_lectura(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $post = $this->postDe($marcos, ['title' => 'Partido en El Soto']);

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $msg = app(SendMessage::class)->handle($ana, $conv, "  Hola Marcos\r\n¿Jugamos hoy?  ", $post);

        $this->assertSame("Hola Marcos\n¿Jugamos hoy?", $msg->body);
        $this->assertSame($post->post_id, $msg->post_id);
        $this->assertNotNull($conv->fresh()->last_message_at);

        // Para quien envía no cuenta como no leído; para quien recibe sí
        $this->assertSame(0, Mensajes::noLeidasDe($ana));
        $this->assertSame(1, Mensajes::noLeidasDe($marcos));

        // El contador de no leídos siempre es UNA sola consulta
        $consultas = $this->contarConsultas(fn () => Mensajes::noLeidasDe($marcos));
        $this->assertSame(1, $consultas);

        // Al marcar como leída, baja a 0
        app(MarkConversationRead::class)->handle($marcos, $conv);
        $this->assertSame(0, Mensajes::noLeidasDe($marcos));

        // Vacío o > 1000 caracteres se rechaza en servidor
        try {
            app(SendMessage::class)->handle($ana, $conv, '    ');
            $this->fail('Se esperaba ValidationException para mensaje vacío.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('body', $e->errors());
        }

        try {
            app(SendMessage::class)->handle($ana, $conv, str_repeat('a', Message::MAX_LENGTH + 1));
            $this->fail('Se esperaba ValidationException para mensaje demasiado largo.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('body', $e->errors());
        }
    }

    public function test_quien_no_participa_ni_admin_ni_moderador_recibe_404(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $extrano = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);

        foreach ([$extrano, $mod, $admin] as $ajeno) {
            $this->assertFalse(Gate::forUser($ajeno)->allows('view', $conv));
            $this->assertFalse(Gate::forUser($ajeno)->allows('send', $conv));

            try {
                app(SendMessage::class)->handle($ajeno, $conv, 'Intento entrar');
                $this->fail('Se esperaba 404 para quien no participa.');
            } catch (NotFoundHttpException) {
                $this->assertTrue(true);
            }

            try {
                app(MarkConversationRead::class)->handle($ajeno, $conv);
                $this->fail('Se esperaba 404 al marcar leída una conversación ajena.');
            } catch (NotFoundHttpException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_suspendido_puede_leer_y_borrar_lo_suyo_pero_no_enviar_ni_iniciar(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $tercero = User::factory()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $msgAna = app(SendMessage::class)->handle($ana, $conv, 'Antes de la suspensión');
        $msgMarcos = app(SendMessage::class)->handle($marcos, $conv, 'Mensaje de Marcos');

        $this->sancionar($ana, 'SUSPENSION', 7);
        $ana = $ana->fresh();

        // Puede leer y borrar su propio mensaje
        $this->assertTrue(Gate::forUser($ana)->allows('view', $conv));
        $this->assertTrue(Gate::forUser($ana)->allows('delete', $msgAna));
        $this->assertFalse(Gate::forUser($ana)->allows('delete', $msgMarcos));

        app(DeleteMessage::class)->handle($ana, $msgAna);
        $msgAna->refresh();
        $this->assertTrue($msgAna->isDeleted());
        $this->assertFalse($msgAna->isRemovedByModeration());
        $this->assertSame('Mensaje eliminado', $msgAna->textoVisible());

        // Ya borrado no se puede volver a borrar
        $this->assertFalse(Gate::forUser($ana)->allows('delete', $msgAna));

        // No puede enviar ni iniciar conversaciones nuevas
        $this->assertFalse(Gate::forUser($ana)->allows('send', $conv));
        $this->assertFalse(Gate::forUser($ana)->allows('start', [Conversation::class, $tercero]));

        $this->expectException(AuthorizationException::class);
        app(SendMessage::class)->handle($ana, $conv, 'No debería salir');
    }

    public function test_baneado_no_accede_ni_recibe_mensajes(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $msg = app(SendMessage::class)->handle($ana, $conv, 'Hola');

        $this->sancionar($ana, 'BAN');
        $ana = $ana->fresh();

        $this->assertFalse(Gate::forUser($ana)->allows('view', $conv));
        $this->assertFalse(Gate::forUser($ana)->allows('send', $conv));
        $this->assertFalse(Gate::forUser($ana)->allows('delete', $msg));

        // Marcos puede seguir leyendo el historial, pero no enviar mensajes a la cuenta baneada
        $this->assertTrue(Gate::forUser($marcos)->allows('view', $conv));
        $this->assertFalse(Gate::forUser($marcos)->allows('send', $conv));

        $this->expectException(AuthorizationException::class);
        app(SendMessage::class)->handle($marcos, $conv, '¿Sigues ahí?');
    }

    public function test_bloqueo_funciona_en_ambos_sentidos_y_es_idempotente(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $conv = app(StartConversation::class)->handle($ana, $marcos);

        $bloquear = app(BlockUser::class);
        $desbloquear = app(UnblockUser::class);

        // Bloquear dos veces no duplica
        $bloquear->handle($ana, $marcos);
        $bloquear->handle($ana, $marcos);
        $this->assertSame(1, UserBlock::count());

        // Los dos conservan lectura, pero ninguno puede enviar ni iniciar
        $this->assertTrue(Gate::forUser($ana)->allows('view', $conv));
        $this->assertTrue(Gate::forUser($marcos)->allows('view', $conv));
        $this->assertFalse(Gate::forUser($ana)->allows('send', $conv));
        $this->assertFalse(Gate::forUser($marcos)->allows('send', $conv));
        $this->assertFalse(Gate::forUser($marcos)->allows('start', [Conversation::class, $ana]));

        // Nadie puede bloquearse a sí mismo
        try {
            $bloquear->handle($ana, $ana);
            $this->fail('Se esperaba InvalidArgumentException al autobloquearse.');
        } catch (InvalidArgumentException) {
            $this->assertSame(1, UserBlock::count());
        }

        // Al desbloquear (idempotente), ambos pueden volver a escribirse
        $desbloquear->handle($ana, $marcos);
        $desbloquear->handle($ana, $marcos);
        $this->assertSame(0, UserBlock::count());
        $this->assertTrue(Gate::forUser($ana)->allows('send', $conv));
        $this->assertTrue(Gate::forUser($marcos)->allows('send', $conv));
    }

    public function test_limites_antispam_de_mensajes_por_minuto_y_conversaciones_por_dia(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        RateLimiter::clear(Mensajes::claveLimiteEnvio($ana->id));
        RateLimiter::clear(Mensajes::claveLimiteConversaciones($ana->id));

        $start = app(StartConversation::class);
        $send = app(SendMessage::class);

        $conv = $start->handle($ana, $marcos);

        // 20 mensajes en un minuto pasan; el 21.º falla con mensaje en español
        for ($i = 1; $i <= Mensajes::MAX_MENSAJES_POR_MINUTO; $i++) {
            $send->handle($ana, $conv, "Mensaje {$i}");
        }

        try {
            $send->handle($ana, $conv, 'Mensaje 21');
            $this->fail('Se esperaba límite de mensajes por minuto.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('body', $e->errors());
        }

        // Ya consumió 1 conversación nueva (con Marcos); creamos las 14 restantes hasta 15
        for ($i = 2; $i <= Mensajes::MAX_CONVERSACIONES_POR_DIA; $i++) {
            $start->handle($ana, User::factory()->create());
        }

        // Reabrir una existente NO falla ni consume límite
        $reabierta = $start->handle($ana, $marcos);
        $this->assertSame($conv->id, $reabierta->id);

        // La 16.ª conversación NUEVA del día falla con mensaje claro
        try {
            $start->handle($ana, User::factory()->create());
            $this->fail('Se esperaba límite de conversaciones nuevas por día.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('conversation', $e->errors());
        }
    }

    public function test_chat_de_convocatoria_comprueba_participacion_en_vivo(): void
    {
        $autor = User::factory()->create();
        $apuntado = User::factory()->create();
        $extrano = User::factory()->create();

        $post = $this->postDe($autor, [
            'kind' => 'faltan-jugadores',
            'slots' => 4,
            'match_at' => now()->addDays(2),
            'location' => 'Polideportivo Sur',
        ]);
        app(SignUpForPost::class)->join($post, $apuntado);

        $chat = Conversation::create([
            'kind' => Conversation::KIND_SIGNUP,
            'post_id' => $post->post_id,
            'pair_key' => null,
        ]);

        $this->assertTrue(Gate::forUser($autor)->allows('view', $chat));
        $this->assertTrue(Gate::forUser($autor)->allows('send', $chat));
        $this->assertTrue(Gate::forUser($apuntado)->allows('view', $chat));
        $this->assertTrue(Gate::forUser($apuntado)->allows('send', $chat));
        $this->assertFalse(Gate::forUser($extrano)->allows('view', $chat));
        $this->assertFalse(Gate::forUser($extrano)->allows('send', $chat));

        // Si el jugador se baja, pierde el acceso al instante
        PostSignup::where('post_id', $post->post_id)->where('user_id', $apuntado->id)->delete();

        $this->assertFalse(Gate::forUser($apuntado)->allows('view', $chat));
        $this->assertFalse(Gate::forUser($apuntado)->allows('send', $chat));
    }

    public function test_borrar_post_o_usuario_limpia_mensajes_chats_y_bloqueos_en_bloque(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $tercero = User::factory()->create();

        // Post de convocatoria con chat + mensaje
        $convocatoria = $this->postDe($ana, [
            'kind' => 'faltan-jugadores',
            'slots' => 4,
            'match_at' => now()->addDays(2),
            'location' => 'Pista 2',
        ]);
        app(SignUpForPost::class)->join($convocatoria, $marcos);
        $chatGrupo = Conversation::create([
            'kind' => Conversation::KIND_SIGNUP,
            'post_id' => $convocatoria->post_id,
        ]);
        app(SendMessage::class)->handle($marcos, $chatGrupo, 'Llevo balón');

        // DM entre Marcos y Tercero citando la convocatoria como contexto
        $dmMarcosTercero = app(StartConversation::class)->handle($marcos, $tercero);
        $msgConContexto = app(SendMessage::class)->handle($marcos, $dmMarcosTercero, '¿Vienes?', $convocatoria);

        // Al borrar el post se va su chat de grupo, pero el DM conserva su mensaje sin post_id
        $convocatoria->delete();
        $this->assertNull($chatGrupo->fresh());
        $this->assertNotNull($msgConContexto->fresh());
        $this->assertNull($msgConContexto->fresh()->post_id);

        // DM y bloqueo de Ana con Marcos
        $dmAnaMarcos = app(StartConversation::class)->handle($ana, $marcos);
        app(SendMessage::class)->handle($ana, $dmAnaMarcos, 'Nos vemos luego');
        app(BlockUser::class)->handle($ana, $tercero);

        // Al borrar a Ana se limpian su DM, sus mensajes y su bloqueo, sin tocar el DM de Marcos y Tercero
        $ana->delete();
        $this->assertNull($dmAnaMarcos->fresh());
        $this->assertSame(0, UserBlock::count());
        $this->assertNotNull($dmMarcosTercero->fresh());
        $this->assertSame(1, Message::count());
    }
}
