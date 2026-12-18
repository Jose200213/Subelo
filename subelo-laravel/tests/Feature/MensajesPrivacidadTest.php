<?php

namespace Tests\Feature;

use App\Actions\Messages\SendMessage;
use App\Actions\Messages\StartConversation;
use App\Livewire\ReportQueue;
use App\Models\Report;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Revisión de la mensajería: el texto de un mensaje privado nunca sale de la web (ni hacia el «Árbitro IA»)
class MensajesPrivacidadTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->travelTo(CarbonImmutable::parse('2026-12-12 18:30', 'Europe/Madrid'));

        config([
            'ayudante.gemini.key' => 'clave-privacidad-NO-REAL-123',
            'ayudante.falso' => false,
            'ayudante.limite_usuario' => 5,
            'ayudante.limite_moderacion' => 5,
            'ayudante.limite_global' => 150,
        ]);
    }

    private function reporteDeMensaje(string $texto): Report
    {
        $ana = User::factory()->create();
        $marcos = User::factory()->create();

        $conversacion = app(StartConversation::class)->handle($ana, $marcos);
        $mensaje = app(SendMessage::class)->handle($marcos, $conversacion, $texto);

        return Report::create([
            'reporter_id' => $ana->id,
            'reportable_type' => 'MESSAGE',
            'reportable_id' => $mensaje->id,
            'reason' => 'Insultos por mensaje directo',
        ]);
    }

    public function test_pedir_opinion_a_la_ia_sobre_un_mensaje_privado_no_envia_nada_a_google(): void
    {
        Http::fake();
        $admin = User::factory()->admin()->create();
        $reporte = $this->reporteDeMensaje('Texto privado que no debe salir de la web');

        Livewire::actingAs($admin)
            ->test(ReportQueue::class)
            ->assertSee('Texto privado que no debe salir de la web')
            ->assertDontSee('Pedir opinión')
            ->call('pedirOpinion', $reporte->id)
            ->assertSee('Los mensajes privados no se envían a la IA');

        Http::assertNothingSent();
    }

    public function test_el_boton_de_opinion_sigue_en_posts_aunque_haya_reportes_de_mensajes(): void
    {
        Http::fake();
        $admin = User::factory()->admin()->create();
        $this->reporteDeMensaje('Mensaje privado reportado');

        $post = $this->postDe(User::factory()->create());
        Report::create([
            'reporter_id' => User::factory()->create()->id,
            'reportable_type' => 'POST',
            'reportable_id' => $post->post_id,
            'reason' => 'Publicidad encubierta',
        ]);

        // Un solo botón «Pedir opinión»: el del reporte del post, no el del mensaje
        $html = Livewire::actingAs($admin)->test(ReportQueue::class)->html();
        $this->assertSame(1, substr_count($html, 'wire:click="pedirOpinion('));
    }
}
