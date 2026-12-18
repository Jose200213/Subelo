<?php

namespace Tests\Feature;

use App\Actions\Messages\SendMessage;
use App\Actions\Messages\StartConversation;
use App\Livewire\BlockUserButton;
use App\Livewire\ConversationView;
use App\Livewire\ReportItem;
use App\Livewire\ReportQueue;
use App\Models\AuditLog;
use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ContentRemoved;
use App\Notifications\NewReport;
use App\Notifications\ReportResolved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Mensajería: bloqueos en interfaz, reportes de mensajes, contexto acotado (máx. 3) y privacidad
class MensajesModeracionTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    public function test_bloquear_y_desbloquear_desde_conversacion_y_perfil_conserva_historial_sin_delatar_quien_bloqueo(): void
    {
        $ana = User::factory()->create(['username' => 'ana_mod']);
        $marcos = User::factory()->create(['username' => 'marcos_mod']);

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        app(SendMessage::class)->handle($ana, $conv, 'Historial previo visible');

        // Ana bloquea desde la conversación
        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->call('toggleBlock')
            ->assertSee('Desbloquear')
            ->assertSee('Historial previo visible')
            ->assertSee('No puedes enviar mensajes a esta persona')
            ->assertDontSee('id="mensaje-cuerpo"', false);

        // Marcos conserva el historial, ve el aviso neutro y NO ve «Desbloquear» (no se revela que Ana le bloqueó)
        Livewire::actingAs($marcos)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->assertSee('Historial previo visible')
            ->assertSee('No puedes enviar mensajes a esta persona')
            ->assertSee('Bloquear')
            ->assertDontSee('Desbloquear')
            ->assertDontSee('id="mensaje-cuerpo"', false);

        // Ana desbloquea desde el perfil de Marcos
        $this->actingAs($ana)
            ->get(route('users.show', $marcos->username))
            ->assertOk()
            ->assertSee('Desbloquear');

        Livewire::actingAs($ana)
            ->test(BlockUserButton::class, [
                'targetUserId' => $marcos->id,
                'targetUsername' => $marcos->username,
                'blocked' => true,
            ])
            ->call('toggle')
            ->assertSet('blocked', false);

        // Vuelve a poder escribirse en ambos sentidos
        Livewire::actingAs($marcos)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->set('body', 'Gracias por desbloquear')
            ->call('send')
            ->assertSee('Gracias por desbloquear');
    }

    public function test_reportar_mensaje_muestra_aviso_de_privacidad_y_respeta_reglas(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $extrano = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $msgMarcos = app(SendMessage::class)->handle($marcos, $conv, 'Texto ofensivo de prueba');

        // Aviso previo obligatorio al abrir el reporte de un mensaje
        Livewire::actingAs($ana)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msgMarcos->id, 'variant' => 'msg'])
            ->assertSee('El equipo de moderación verá este mensaje y los dos anteriores.')
            ->set('reason', 'Insultos por mensaje directo')
            ->call('report')
            ->assertSet('reported', true);

        $report = Report::firstOrFail();
        $this->assertSame('MESSAGE', $report->reportable_type);
        $this->assertSame($msgMarcos->id, $report->reportable_id);
        $this->assertSame('mensaje', $report->contentLabel());
        $this->assertNull($report->contentUrl());

        // Avisa tanto a moderador como a admin (autor es USER)
        $this->assertSame(1, $mod->notifications()->where('type', NewReport::class)->count());
        $this->assertSame(1, $admin->notifications()->where('type', NewReport::class)->count());

        // Un extraño que no participa en la conversación NO puede reportar el mensaje (403)
        Livewire::actingAs($extrano)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msgMarcos->id, 'variant' => 'msg'])
            ->set('reason', 'Intento ajeno')
            ->call('report')
            ->assertForbidden();

        // El propio autor no puede reportar su mensaje (403)
        Livewire::actingAs($marcos)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msgMarcos->id, 'variant' => 'msg'])
            ->set('reason', 'Autoreporte')
            ->call('report')
            ->assertForbidden();
    }

    public function test_contexto_de_reporte_no_filtra_mas_de_tres_mensajes_ni_da_acceso_al_chat(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $mod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $send = app(SendMessage::class);

        $send->handle($ana, $conv, 'SECRETO-UNO-ANTERIOR');
        $send->handle($marcos, $conv, 'CONTEXTO-DOS-ANTERIOR');
        $send->handle($ana, $conv, 'CONTEXTO-TRES-ANTERIOR');
        $reportado = $send->handle($marcos, $conv, 'MENSAJE-CUATRO-REPORTADO');
        $send->handle($ana, $conv, 'SECRETO-CINCO-POSTERIOR');
        $send->handle($marcos, $conv, 'SECRETO-SEIS-POSTERIOR');

        Livewire::actingAs($ana)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $reportado->id, 'variant' => 'msg'])
            ->set('reason', 'Acoso')
            ->call('report');

        $report = Report::firstOrFail();

        // Ni moderador ni admin pueden abrir /mensajes/{id} (404)
        $this->actingAs($mod)->get(route('messages.show', $conv))->assertNotFound();
        $this->actingAs($admin)->get(route('messages.show', $conv))->assertNotFound();

        // En la cola de reportes: sin enlace a /mensajes/{id} y el contexto muestra SOLO 4 y los 2 anteriores (2 y 3)
        Livewire::actingAs($mod)
            ->test(ReportQueue::class)
            ->assertDontSee(route('messages.show', $conv), false)
            ->call('verContextoMensaje', $report->id)
            ->assertSee('CONTEXTO-DOS-ANTERIOR')
            ->assertSee('CONTEXTO-TRES-ANTERIOR')
            ->assertSee('MENSAJE-CUATRO-REPORTADO')
            ->assertDontSee('SECRETO-UNO-ANTERIOR')
            ->assertDontSee('SECRETO-CINCO-POSTERIOR')
            ->assertDontSee('SECRETO-SEIS-POSTERIOR');

        $this->assertCount(3, $report->contextoMensaje());
    }

    public function test_reporte_sobre_mensaje_de_moderador_o_admin_solo_avisa_y_lo_resuelve_un_admin(): void
    {
        $usuario = User::factory()->create();
        $modAutor = User::factory()->moderator()->create();
        $otroMod = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();

        $conv = app(StartConversation::class)->handle($usuario, $modAutor);
        $msgMod = app(SendMessage::class)->handle($modAutor, $conv, 'Mensaje de un moderador');

        Livewire::actingAs($usuario)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msgMod->id, 'variant' => 'msg'])
            ->set('reason', 'Trato inapropiado')
            ->call('report');

        $report = Report::firstOrFail();

        // Solo el admin recibe notificación y lo ve en su cola
        $this->assertSame(1, $admin->notifications()->where('type', NewReport::class)->count());
        $this->assertSame(0, $otroMod->notifications()->where('type', NewReport::class)->count());

        Livewire::actingAs($otroMod)
            ->test(ReportQueue::class)
            ->assertDontSee('Trato inapropiado')
            ->call('verContextoMensaje', $report->id)
            ->assertForbidden();

        Livewire::actingAs($admin)
            ->test(ReportQueue::class)
            ->assertSee('Trato inapropiado')
            ->call('reject', $report->id);

        $this->assertSame('REJECTED', $report->fresh()->status);
        $this->assertSame(1, $usuario->notifications()->where('type', ReportResolved::class)->count());
    }

    public function test_aceptar_reporte_retira_mensaje_avisa_al_autor_y_audita_sin_guardar_texto(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $mod = User::factory()->moderator()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $secreto = 'PALABRA-PRIVADA-NO-AUDITAR-991';
        $msg = app(SendMessage::class)->handle($marcos, $conv, $secreto);

        Livewire::actingAs($ana)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msg->id, 'variant' => 'msg'])
            ->set('reason', 'Insulto directo')
            ->call('report');

        $report = Report::firstOrFail();

        Livewire::actingAs($mod)
            ->test(ReportQueue::class)
            ->call('openAccept', $report->id)
            ->assertSee($secreto)
            ->set('deleteContent', true)
            ->call('accept');

        $msg->refresh();
        $this->assertTrue($msg->isDeleted());
        $this->assertTrue($msg->isRemovedByModeration());
        $this->assertSame($mod->id, $msg->deleted_by);
        $this->assertSame('Mensaje retirado por moderación', $msg->textoVisible());

        // En la conversación se ve «Mensaje retirado por moderación» y no el texto original
        Livewire::actingAs($ana)
            ->test(ConversationView::class, ['conversationId' => $conv->id])
            ->assertSee('Mensaje retirado por moderación')
            ->assertDontSee($secreto);

        // Avisos a autor (ContentRemoved) y denunciante (ReportResolved)
        $this->assertSame(1, $marcos->notifications()->where('type', ContentRemoved::class)->count());
        $this->assertSame(1, $ana->notifications()->where('type', ReportResolved::class)->count());

        // Una sola fila de auditoría, sin duplicar y sin guardar el texto del mensaje
        $this->assertSame(1, AuditLog::count());
        $log = AuditLog::firstOrFail();
        $this->assertSame(AuditLog::REPORT_ACCEPTED, $log->action);
        $this->assertSame('message', $log->metadata['content_type']);
        $this->assertStringNotContainsString($secreto, (string) $log->subject_label);
        $this->assertStringNotContainsString($secreto, json_encode($log->metadata));
    }

    public function test_borrar_usuario_limpia_reportes_de_mensajes_y_sus_avisos(): void
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();
        $mod = User::factory()->moderator()->create();

        $conv = app(StartConversation::class)->handle($ana, $marcos);
        $msg = app(SendMessage::class)->handle($marcos, $conv, 'Mensaje luego borrado con usuario');

        Livewire::actingAs($ana)
            ->test(ReportItem::class, ['type' => 'message', 'itemId' => $msg->id, 'variant' => 'msg'])
            ->set('reason', 'Spam')
            ->call('report');

        $this->assertSame(1, Report::count());
        $this->assertSame(1, $mod->notifications()->count());

        $marcos->delete();

        $this->assertSame(0, Message::count());
        $this->assertSame(0, Report::count());
        $this->assertSame(0, DB::table('notifications')->count());
    }
}
