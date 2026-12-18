<?php

namespace Tests\Feature;

use App\Livewire\ReportItem;
use App\Livewire\ReportQueue;
use App\Models\Report;
use App\Models\User;
use App\Notifications\NewReport;
use App\Notifications\ReportResolved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class ReporteTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function reportar(User $quien, string $tipo, int $id, string $motivo = 'Contenido ofensivo')
    {
        return Livewire::actingAs($quien)
            ->test(ReportItem::class, ['type' => $tipo, 'itemId' => $id])
            ->set('reason', $motivo)
            ->call('report');
    }

    private function reporteSobre($contenido, ?User $quien = null): Report
    {
        return Report::create([
            'reporter_id' => ($quien ?? User::factory()->create())->id,
            'reportable_type' => $contenido->getMorphClass(),
            'reportable_id' => $contenido->getKey(),
            'reason' => 'Spam',
        ]);
    }

    // ——— Crear reportes ———

    public function test_un_usuario_reporta_un_post_y_un_comentario_ajenos(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);
        $usuario = User::factory()->create();

        $this->reportar($usuario, 'post', $post->post_id)->assertHasNoErrors();
        $this->reportar($usuario, 'comment', $comentario->comment_id)->assertHasNoErrors();

        $this->assertSame(1, $post->reports()->where('status', 'PENDING')->count());
        $this->assertSame(1, $comentario->reports()->count());
        $this->assertSame($usuario->id, $post->reports()->first()->reporter_id);
    }

    public function test_el_motivo_es_obligatorio_y_de_maximo_255(): void
    {
        $post = $this->postDe(User::factory()->create());
        $usuario = User::factory()->create();

        $this->reportar($usuario, 'post', $post->post_id, '')->assertHasErrors(['reason' => 'required']);
        $this->reportar($usuario, 'post', $post->post_id, str_repeat('a', 256))->assertHasErrors(['reason' => 'max']);
        $this->assertSame(0, Report::count());
    }

    public function test_no_se_puede_reportar_lo_propio(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->reportar($autor, 'post', $post->post_id)->assertForbidden();
        $this->assertSame(0, Report::count());
    }

    public function test_no_se_puede_reportar_dos_veces_mientras_este_pendiente(): void
    {
        $post = $this->postDe(User::factory()->create());
        $usuario = User::factory()->create();

        $this->reportar($usuario, 'post', $post->post_id);
        $this->reportar($usuario, 'post', $post->post_id)->assertForbidden();
        $this->assertSame(1, Report::count());

        // Una vez resuelto, sí puede volver a reportarlo
        Report::query()->update(['status' => 'REJECTED']);
        $this->reportar($usuario, 'post', $post->post_id)->assertHasNoErrors();
        $this->assertSame(2, Report::count());
    }

    public function test_un_visitante_no_puede_reportar(): void
    {
        $post = $this->postDe(User::factory()->create());

        Livewire::test(ReportItem::class, ['type' => 'post', 'itemId' => $post->post_id])
            ->set('reason', 'Spam')
            ->call('report')
            ->assertRedirect(route('login'));

        $this->assertSame(0, Report::count());
    }

    // ——— Avisos al llegar un reporte ———

    public function test_un_reporte_de_contenido_de_usuario_avisa_a_moderadores_y_admins(): void
    {
        $moderador = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();
        $post = $this->postDe(User::factory()->create());

        $this->reportar(User::factory()->create(), 'post', $post->post_id);

        $this->assertSame(1, $moderador->notifications()->where('type', NewReport::class)->count());
        $this->assertSame(1, $admin->notifications()->where('type', NewReport::class)->count());
    }

    public function test_un_reporte_sobre_un_moderador_solo_avisa_a_los_admins(): void
    {
        $moderador = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();
        $post = $this->postDe(User::factory()->moderator()->create());

        $this->reportar(User::factory()->create(), 'post', $post->post_id);

        $this->assertSame(0, $moderador->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
    }

    // ——— Cola de reportes ———

    public function test_el_moderador_solo_ve_reportes_sobre_contenido_de_usuarios(): void
    {
        $moderador = User::factory()->moderator()->create();
        $this->reporteSobre($this->postDe(User::factory()->create(['username' => 'normalito'])));
        $this->reporteSobre($this->postDe(User::factory()->admin()->create(['username' => 'jefazo'])));

        Livewire::actingAs($moderador)->test(ReportQueue::class)
            ->assertSee('normalito')
            ->assertDontSee('jefazo');

        Livewire::actingAs(User::factory()->admin()->create())->test(ReportQueue::class)
            ->assertSee('normalito')
            ->assertSee('jefazo');
    }

    public function test_un_usuario_normal_no_puede_ver_la_cola(): void
    {
        Livewire::actingAs(User::factory()->create())->test(ReportQueue::class)->assertForbidden();
    }

    public function test_el_moderador_no_resuelve_reportes_sobre_admins(): void
    {
        $reporte = $this->reporteSobre($this->postDe(User::factory()->admin()->create()));

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(ReportQueue::class)
            ->call('reject', $reporte->id)
            ->assertForbidden();

        $this->assertSame('PENDING', $reporte->fresh()->status);
    }

    // ——— Resolver ———

    public function test_rechazar_un_reporte_avisa_al_que_reporto(): void
    {
        $moderador = User::factory()->moderator()->create();
        $quien = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $reporte = $this->reporteSobre($post, $quien);

        Livewire::actingAs($moderador)->test(ReportQueue::class)->call('reject', $reporte->id);

        $reporte->refresh();
        $this->assertSame('REJECTED', $reporte->status);
        $this->assertSame($moderador->id, $reporte->resolved_by);
        $this->assertNotNull($reporte->resolved_at);
        $this->assertNotNull($post->fresh());
        $this->assertSame(1, $quien->notifications()->where('type', ReportResolved::class)->count());
    }

    public function test_aceptar_sin_borrar_deja_el_contenido(): void
    {
        $post = $this->postDe(User::factory()->create());
        $reporte = $this->reporteSobre($post);

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(ReportQueue::class)
            ->call('openAccept', $reporte->id)
            ->set('deleteContent', false)
            ->call('accept');

        $this->assertSame('ACCEPTED', $reporte->fresh()->status);
        $this->assertNotNull($post->fresh());
    }

    public function test_aceptar_y_borrar_el_contenido_avisa_y_limpia_el_reporte(): void
    {
        $quien = User::factory()->create();
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);
        $reporte = $this->reporteSobre($comentario, $quien);

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(ReportQueue::class)
            ->call('openAccept', $reporte->id)
            ->set('deleteContent', true)
            ->call('accept');

        $this->assertNull($comentario->fresh());
        $this->assertNotNull($post->fresh());
        $this->assertSame(0, Report::count());
        $this->assertSame(1, $quien->notifications()->where('type', ReportResolved::class)->count());
    }

    // ——— Limpieza ———

    public function test_borrar_el_contenido_borra_sus_reportes_y_avisos(): void
    {
        $admin = User::factory()->admin()->create();
        $post = $this->postDe(User::factory()->create());
        $comentario = $this->comentarioDe(User::factory()->create(), $post);
        $this->reportar(User::factory()->create(), 'post', $post->post_id);
        $this->reportar(User::factory()->create(), 'comment', $comentario->comment_id);
        $this->assertSame(2, $admin->notifications()->count());

        $post->delete();

        $this->assertSame(0, Report::count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    public function test_el_aviso_de_reporte_lleva_a_la_cola_del_panel(): void
    {
        $moderador = User::factory()->moderator()->create();
        $this->reportar(User::factory()->create(), 'post', $this->postDe(User::factory()->create())->post_id);
        $aviso = $moderador->notifications()->first();

        $this->actingAs($moderador)
            ->get(route('notifications.redirect', $aviso->id))
            ->assertRedirect(route('moderation-panel').'#reportes');
    }

    public function test_una_url_externa_en_un_aviso_no_se_sigue(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe($usuario);
        $usuario->notifications()->create([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'test',
            'data' => ['url' => 'https://malicioso.example.com', 'post_id' => $post->post_id, 'message' => 'x'],
        ]);

        $this->actingAs($usuario)
            ->get(route('notifications.redirect', $usuario->notifications()->first()->id))
            ->assertRedirect(route('post.show', $post->post_id));
    }

    public function test_si_el_reporte_ya_no_esta_pendiente_no_se_avisa(): void
    {
        $admin = User::factory()->admin()->create();
        $reporte = $this->reporteSobre($this->postDe(User::factory()->create()));
        $aviso = new NewReport($reporte);
        $reporte->update(['status' => 'REJECTED']);

        $admin->notify($aviso);

        $this->assertSame(0, $admin->notifications()->count());
    }
}
