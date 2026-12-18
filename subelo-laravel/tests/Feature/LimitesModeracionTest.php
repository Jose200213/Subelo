<?php

namespace Tests\Feature;

use App\Actions\Reports\ResolveReport;
use App\Actions\Reports\SubmitReport;
use App\Livewire\CommentBody;
use App\Livewire\DeleteItem;
use App\Livewire\EditPost;
use App\Livewire\ReportQueue;
use App\Livewire\SanctionUser;
use App\Livewire\UserSanctions;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\NewReport;
use App\Notifications\ReportResolved;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Casos límite de moderación y concurrencia entre moderadores
class LimitesModeracionTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function sancionar(User $usuario, string $tipo = 'SUSPENSION'): Sanction
    {
        return Sanction::create([
            'user_id' => $usuario->id,
            'sanction_type' => $tipo,
            'reason' => 'Prueba',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDay() : null,
        ]);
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

    // ——— 1. Un moderador o admin suspendido no modera ———

    public function test_un_moderador_suspendido_no_borra_contenido_ajeno_pero_si_el_suyo(): void
    {
        $moderador = User::factory()->moderator()->create();
        $ajeno = $this->postDe(User::factory()->create());
        $propio = $this->postDe($moderador);
        $comentarioAjeno = $this->comentarioDe(User::factory()->create(), $ajeno);
        $this->sancionar($moderador);

        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'post', 'postId' => $ajeno->post_id])
            ->call('deleteItem')->assertForbidden();
        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentarioAjeno->comment_id])
            ->call('deleteItem')->assertForbidden();
        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'post', 'postId' => $propio->post_id])
            ->call('deleteItem')->assertRedirect();

        $this->assertNotNull($ajeno->fresh());
        $this->assertNull($propio->fresh());
    }

    public function test_un_admin_suspendido_no_borra_contenido_ajeno(): void
    {
        $admin = User::factory()->admin()->create();
        $ajeno = $this->postDe(User::factory()->create());
        $this->sancionar($admin);

        $this->assertFalse($admin->can('delete', $ajeno));
    }

    public function test_un_moderador_suspendido_no_sanciona_ni_resuelve_reportes(): void
    {
        $moderador = User::factory()->moderator()->create();
        $reporte = $this->reporteSobre($this->postDe(User::factory()->create()));
        $this->sancionar($moderador);

        Livewire::actingAs($moderador)->test(SanctionUser::class, ['userId' => User::factory()->create()->id])
            ->set('form.type', 'WARNING')->set('form.reason', 'x')
            ->call('sanction')->assertForbidden();
        Livewire::actingAs($moderador)->test(ReportQueue::class)
            ->call('reject', $reporte->id)->assertForbidden();

        $this->assertSame('PENDING', $reporte->fresh()->status);
    }

    public function test_un_admin_suspendido_no_levanta_sanciones(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->admin()->create();
        $sancion = $this->sancionar(User::factory()->create(), 'BAN');
        $this->sancionar($admin);

        $this->assertFalse($admin->can('revoke', $sancion));
    }

    public function test_los_botones_del_panel_respetan_la_suspension_del_moderador(): void
    {
        $moderador = User::factory()->moderator()->create();
        $this->postDe(User::factory()->create(), ['title' => 'Post de un usuario']);
        $this->reporteSobre($this->postDe(User::factory()->create()));

        $libre = $this->actingAs($moderador)->get(route('moderation-panel'))->getContent();
        $this->assertStringContainsString('title="Sancionar"', $libre);
        $this->assertStringContainsString('title="Eliminar"', $libre);
        $this->assertStringContainsString('Rechazar', $libre);

        $this->sancionar($moderador);
        $suspendido = $this->actingAs($moderador->fresh())->get(route('moderation-panel'))->getContent();
        $this->assertStringNotContainsString('title="Sancionar"', $suspendido);
        $this->assertStringNotContainsString('title="Eliminar"', $suspendido);
        $this->assertStringNotContainsString('Rechazar', $suspendido);
    }

    // ——— 2. El último admin cuenta solo admins sin baneo ———

    public function test_un_admin_baneado_no_cuenta_como_admin_disponible(): void
    {
        $activo = User::factory()->admin()->create();
        $baneado = User::factory()->admin()->create();
        $this->sancionar($baneado, 'BAN');

        // Si se pudiera borrar o sancionar a $activo, no quedaría ningún admin usable
        $this->assertTrue($activo->isLastAdmin());
        $this->assertFalse($baneado->isLastAdmin());
        $this->assertTrue($activo->can('delete', $baneado));
    }

    // ——— 3. Historial de sanciones según el usuario objetivo ———

    public function test_un_moderador_solo_ve_el_historial_de_usuarios(): void
    {
        $moderador = User::factory()->moderator()->create();

        Livewire::actingAs($moderador)->test(UserSanctions::class, ['userId' => User::factory()->create()->id])->assertOk();
        Livewire::actingAs($moderador)->test(UserSanctions::class, ['userId' => User::factory()->admin()->create()->id])->assertForbidden();
        Livewire::actingAs($moderador)->test(UserSanctions::class, ['userId' => User::factory()->moderator()->create()->id])->assertForbidden();

        $admin = User::factory()->admin()->create();
        Livewire::actingAs($admin)->test(UserSanctions::class, ['userId' => User::factory()->moderator()->create()->id])->assertOk();
    }

    public function test_en_el_perfil_publico_el_moderador_no_ve_el_historial_de_un_admin(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'jefa']);

        $this->actingAs(User::factory()->moderator()->create())
            ->get(route('users.show', 'jefa'))
            ->assertDontSee('Historial de sanciones');
    }

    public function test_los_paneles_no_muestran_el_nombre_real_de_nadie(): void
    {
        $usuario = User::factory()->create(['name' => 'Nombre Secreto Usuario']);
        $otroMod = User::factory()->moderator()->create(['name' => 'Nombre Secreto Moderador']);
        $this->postDe($usuario);
        $this->postDe($otroMod);
        $this->reporteSobre($this->postDe($usuario));

        $paneles = [
            [User::factory()->admin()->create(), 'admin-panel'],
            [User::factory()->moderator()->create(), 'moderation-panel'],
        ];

        foreach ($paneles as [$quien, $panel]) {
            $this->actingAs($quien)->get(route($panel))
                ->assertOk()
                ->assertDontSee('Nombre Secreto Usuario')
                ->assertDontSee('Nombre Secreto Moderador');
        }
    }

    // ——— 4. Concurrencia en reportes ———

    public function test_reportar_dos_veces_a_la_vez_crea_un_solo_reporte_y_un_solo_aviso(): void
    {
        $admin = User::factory()->admin()->create();
        $quien = User::factory()->create();
        $post = $this->postDe(User::factory()->create());

        // Las dos peticiones pasaron la policy antes de que existiera el reporte
        $primero = app(SubmitReport::class)->handle($quien, $post, 'Spam');
        $segundo = app(SubmitReport::class)->handle($quien, $post, 'Spam otra vez');

        $this->assertSame($primero->id, $segundo->id);
        $this->assertSame(1, Report::count());
        $this->assertSame(1, $admin->notifications()->where('type', NewReport::class)->count());
    }

    public function test_resolver_dos_veces_a_la_vez_no_avisa_ni_sanciona_dos_veces(): void
    {
        $moderador = User::factory()->moderator()->create();
        $quien = User::factory()->create();
        $autor = User::factory()->create();
        $reporte = $this->reporteSobre($this->postDe($autor), $quien);

        // Dos moderadores cargaron el mismo reporte aún pendiente
        $copiaA = Report::find($reporte->id);
        $copiaB = Report::find($reporte->id);
        $sancion = ['user' => $autor, 'type' => 'WARNING', 'reason' => 'Spam', 'days' => null];

        $primera = app(ResolveReport::class)->handle($copiaA, $moderador, accept: true, sanction: $sancion);
        $segunda = app(ResolveReport::class)->handle($copiaB, $moderador, accept: true, sanction: $sancion);

        $this->assertTrue($primera);
        $this->assertFalse($segunda);
        $this->assertSame(1, $quien->notifications()->where('type', ReportResolved::class)->count());
        $this->assertSame(1, Sanction::where('user_id', $autor->id)->count());
    }

    // ——— 5. Edición: moderador y suspensión a mitad ———

    public function test_un_moderador_no_edita_un_comentario_ajeno(): void
    {
        $comentario = $this->comentarioDe(User::factory()->create(), $this->postDe(User::factory()->create()));

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(CommentBody::class, ['comment' => $comentario])
            ->call('startEditing')
            ->assertForbidden();
    }

    public function test_si_le_suspenden_con_el_formulario_abierto_no_puede_guardar(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);

        $editarPost = Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post]);
        $editarComentario = Livewire::actingAs($autor)->test(CommentBody::class, ['comment' => $comentario])->call('startEditing');

        $this->sancionar($autor);
        // Cada petición real carga el usuario de nuevo: lo simulamos con una instancia fresca
        $this->actingAs($autor->fresh());

        $editarPost->set('form.title', 'Cambio')->call('save')->assertForbidden();
        $editarComentario->set('form.content', 'Cambio')->call('save')->assertForbidden();

        $this->assertNotSame('Cambio', $post->fresh()->title);
        $this->assertSame('Comentario', $comentario->fresh()->content);
    }
}
