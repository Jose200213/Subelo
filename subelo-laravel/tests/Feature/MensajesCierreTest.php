<?php

namespace Tests\Feature;

use App\Actions\Messages\SendMessage;
use App\Actions\Messages\StartConversation;
use App\Actions\Signups\SignUpForPost;
use App\Livewire\ConversationList;
use App\Livewire\ConversationView;
use App\Livewire\UnreadMessagesBadge;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use App\Support\Asistente\GuiaSubelo;
use Database\Seeders\MessageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Mensajería: guía por rol, seeder idempotente y rendimiento sin N+1
class MensajesCierreTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_guia_subelo_incluye_mensajes_respetando_la_separacion_de_roles(): void
    {
        $user = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        // Palabras clave reconocidas como dudas de la web
        $this->assertTrue(GuiaSubelo::esDudaDeWeb('¿Cómo envío un mensaje privado?'));
        $this->assertTrue(GuiaSubelo::esDudaDeWeb('¿Cómo bloqueo a un usuario en el chat?'));

        // Enlace a /mensajes permitido para los tres roles, sin filtrar paneles a USER ni /moderation-panel a ADMIN
        $this->assertArrayHasKey('mensajes', GuiaSubelo::enlacesPermitidos($user));
        $this->assertArrayNotHasKey('moderacion', GuiaSubelo::enlacesPermitidos($user));
        $this->assertArrayNotHasKey('administracion', GuiaSubelo::enlacesPermitidos($user));

        $this->assertArrayHasKey('mensajes', GuiaSubelo::enlacesPermitidos($mod));
        $this->assertArrayHasKey('moderacion', GuiaSubelo::enlacesPermitidos($mod));
        $this->assertArrayNotHasKey('administracion', GuiaSubelo::enlacesPermitidos($mod));

        $this->assertArrayHasKey('mensajes', GuiaSubelo::enlacesPermitidos($admin));
        $this->assertArrayHasKey('administracion', GuiaSubelo::enlacesPermitidos($admin));
        $this->assertArrayNotHasKey('moderacion', GuiaSubelo::enlacesPermitidos($admin));

        $this->assertStringContainsString('/mensajes', GuiaSubelo::paraRol('USER'));
        $this->assertStringNotContainsString('/moderation-panel', GuiaSubelo::paraRol('USER'));
        $this->assertStringNotContainsString('/admin-panel', GuiaSubelo::paraRol('USER'));
        $this->assertStringNotContainsString('/moderation-panel', GuiaSubelo::paraRol('ADMIN'));
        $this->assertStringContainsString('dos anteriores', GuiaSubelo::paraRol('MODERATOR'));
        $this->assertStringContainsString('dos anteriores', GuiaSubelo::paraRol('ADMIN'));
    }

    public function test_message_seeder_crea_conversaciones_de_demo_y_es_idempotente(): void
    {
        $marcos = User::factory()->create(['username' => 'marcos_basket', 'email' => 'marcos@subelo.test']);
        $ana = User::factory()->create(['username' => 'ana_tenis', 'email' => 'ana@subelo.test']);
        $irene = User::factory()->create(['username' => 'irene_balonmano', 'email' => 'irene@subelo.test']);
        User::factory()->moderator()->create(['username' => 'lucia_ferrer', 'email' => 'lucia@subelo.test']);

        $this->postDe($marcos, ['title' => 'Crónica inicial de Marcos']);

        $convocatoria = $this->postDe($marcos, [
            'title' => 'Pachanga de prueba',
            'kind' => Post::KIND_SIGNUPS,
            'slots' => 4,
            'match_at' => now()->addDays(2),
            'location' => 'Polideportivo',
        ]);
        app(SignUpForPost::class)->join($convocatoria, $ana);
        app(SignUpForPost::class)->join($convocatoria, $irene);
        DB::table('notifications')->delete();

        (new MessageSeeder)->run();

        $convAntes = Conversation::count();
        $msgAntes = Message::count();

        $this->assertSame(4, $convAntes);
        $this->assertSame(3, Conversation::where('kind', Conversation::KIND_DIRECT)->count());
        $this->assertSame(1, Conversation::where('kind', Conversation::KIND_SIGNUP)->count());
        $this->assertGreaterThanOrEqual(10, $msgAntes);
        $this->assertSame(1, Message::whereNotNull('post_id')->count());
        $this->assertSame(0, DB::table('notifications')->count());

        // Volver a ejecutar el seeder no duplica nada
        (new MessageSeeder)->run();

        $this->assertSame($convAntes, Conversation::count());
        $this->assertSame($msgAntes, Message::count());
    }

    public function test_rendimiento_sin_n_mas_1_en_lista_conversacion_y_contador_de_cabecera(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $start = app(StartConversation::class);
        $send = app(SendMessage::class);

        // 1) Conversación con mensajes crecientes (2 frente a 12): consultas constantes
        $conv = $start->handle($ana, $marcos);
        $anadirMensajes = function (int $cuantos) use ($ana, $marcos, $conv, $send) {
            for ($i = 0; $i < $cuantos; $i++) {
                $post = $i % 3 === 0 ? $this->postDe($marcos) : null;
                $send->handle($i % 2 === 0 ? $marcos : $ana, $conv, "Mensaje {$i}", $post);
            }
        };
        $anadirMensajes(2);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($ana)->test(ConversationView::class, ['conversationId' => $conv->id])->assertOk(),
            fn () => $anadirMensajes(10),
            maximo: 10,
        );

        // 2) Lista y contador de la cabecera con más conversaciones (2 frente a 8): constantes
        $crearConversaciones = function (int $cuantas) use ($ana, $start, $send) {
            for ($i = 0; $i < $cuantas; $i++) {
                $otro = User::factory()->create();
                $c = $start->handle($otro, $ana);
                $send->handle($otro, $c, "Hola {$i}");
            }
        };
        $crearConversaciones(2);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($ana)->test(ConversationList::class)->assertOk(),
            fn () => $crearConversaciones(6),
            maximo: 2,
        );

        $badge = Livewire::actingAs($ana)->test(UnreadMessagesBadge::class, ['initialCount' => 0]);
        $this->assertConsultasNoCrecen(
            fn () => $badge->call('refreshCount')->assertOk(),
            fn () => $crearConversaciones(4),
            maximo: 1,
        );
    }
}
