<?php

namespace Tests\Feature;

use App\Actions\Reports\ResolveReport;
use App\Actions\Reports\SubmitReport;
use App\Livewire\DeleteItem;
use App\Livewire\SanctionUser;
use App\Livewire\SendComment;
use App\Livewire\VoteButton;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\ContentRemoved;
use App\Notifications\NewReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Notificaciones inmediatas y permisos de moderación entre roles
class NotificacionesTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    // ——— Inmediatas: llegan aunque la cola sea real (sin queue:listen) ———

    public function test_las_notificaciones_llegan_sin_procesar_la_cola(): void
    {
        // Con una cola de verdad, una notificación encolada se quedaría en la tabla jobs
        config(['queue.default' => 'database']);

        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $votante = User::factory()->create();

        Livewire::actingAs($votante)->test(VoteButton::class, ['item' => $post])->call('voteItem');
        Livewire::actingAs($votante)->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Buen partido')->call('sendComment');

        $this->assertSame(2, $autor->notifications()->count());
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_ninguna_notificacion_de_base_de_datos_va_por_cola(): void
    {
        foreach (glob(app_path('Notifications/*.php')) as $archivo) {
            $clase = 'App\\Notifications\\'.basename($archivo, '.php');

            if (class_exists($clase)) {
                $this->assertNotContains('Illuminate\Contracts\Queue\ShouldQueue', class_implements($clase), "{$clase} sigue encolándose.");
            }
        }
    }

    // ——— Reportar ———

    public function test_nadie_reporta_su_propio_contenido(): void
    {
        foreach ([User::factory()->create(), User::factory()->moderator()->create(), User::factory()->admin()->create()] as $usuario) {
            $post = $this->postDe($usuario);
            $this->assertFalse($usuario->can('create', [Report::class, $post]));
            $this->assertFalse($usuario->can('create', [Report::class, $this->comentarioDe($usuario, $post)]));
        }
    }

    public function test_un_moderador_reporta_contenido_de_un_admin_y_solo_avisa_a_los_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $otroAdmin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $otroModerador = User::factory()->moderator()->create();
        $post = $this->postDe($admin);

        $this->assertTrue($moderador->can('create', [Report::class, $post]));
        $reporte = app(SubmitReport::class)->handle($moderador, $post, 'Spam');

        // Avisa a los admins (también al autor, que es admin) y a ningún moderador
        Notification::assertSentTo([$admin, $otroAdmin], NewReport::class);
        Notification::assertNotSentTo([$moderador, $otroModerador], NewReport::class);

        // Ningún moderador lo resuelve, ni siquiera quien reportó
        $this->assertFalse($moderador->can('resolve', $reporte));
        $this->assertFalse($otroModerador->can('resolve', $reporte));
        $this->assertTrue($otroAdmin->can('resolve', $reporte));
    }

    public function test_un_moderador_reporta_contenido_de_otro_moderador_y_solo_avisa_a_los_admins(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->moderator()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe(User::factory()->create()));

        $reporte = app(SubmitReport::class)->handle($moderador, $comentario, 'Insultos');

        Notification::assertSentTo($admin, NewReport::class);
        Notification::assertNotSentTo([$moderador, $autor], NewReport::class);
        $this->assertFalse($moderador->can('resolve', $reporte));
        $this->assertFalse($autor->can('resolve', $reporte));
    }

    // ——— Sancionar ———

    public function test_nadie_se_sanciona_a_si_mismo(): void
    {
        User::factory()->admin()->create(); // así el admin de abajo no es el último

        foreach ([User::factory()->create(), User::factory()->moderator()->create(), User::factory()->admin()->create()] as $usuario) {
            $this->assertFalse($usuario->can('create', [Sanction::class, $usuario]));

            Livewire::actingAs($usuario)->test(SanctionUser::class, ['userId' => $usuario->id])
                ->set('form.type', 'WARNING')->set('form.reason', 'Prueba')
                ->call('sanction')->assertForbidden();
        }

        $this->assertDatabaseCount('sanctions', 0);
    }

    public function test_un_moderador_no_sanciona_a_admins_ni_a_otros_moderadores(): void
    {
        $moderador = User::factory()->moderator()->create();

        $this->assertFalse($moderador->can('create', [Sanction::class, User::factory()->admin()->create()]));
        $this->assertFalse($moderador->can('create', [Sanction::class, User::factory()->moderator()->create()]));
        $this->assertTrue($moderador->can('create', [Sanction::class, User::factory()->create()]));
    }

    // ——— Borrar contenido ajeno avisa al autor ———

    public function test_si_un_moderador_borra_un_post_ajeno_avisa_al_autor(): void
    {
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['title' => 'Crónica del derbi']);

        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id])
            ->call('deleteItem');

        $aviso = $autor->notifications()->sole();
        $this->assertSame(ContentRemoved::class, $aviso->type);
        $this->assertSame('content-removed', $aviso->data['kind']);
        $this->assertStringContainsString('«Crónica del derbi»', $aviso->data['message']);
    }

    public function test_si_un_moderador_borra_un_comentario_ajeno_avisa_al_autor_y_enlaza_al_post(): void
    {
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create();
        $post = $this->postDe(User::factory()->create(), ['title' => 'Final de Copa']);
        $comentario = $this->comentarioDe($autor, $post);

        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentario->comment_id])
            ->call('deleteItem');

        $aviso = $autor->notifications()->sole();
        $this->assertStringContainsString('comentario', $aviso->data['message']);
        $this->assertSame(route('post.show', $post->post_id), $aviso->data['url']);
    }

    public function test_al_aceptar_un_reporte_borrando_el_contenido_tambien_se_avisa_al_autor(): void
    {
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $reporte = Report::create(['reporter_id' => User::factory()->create()->id, 'reportable_type' => 'POST', 'reportable_id' => $post->post_id, 'reason' => 'Spam']);

        app(ResolveReport::class)->handle($reporte, $moderador, accept: true, deleteContent: true);

        $this->assertSame(ContentRemoved::class, $autor->notifications()->sole()->type);
        $this->assertStringContainsString('reporte', $autor->notifications()->sole()->data['message']);
    }

    public function test_borrar_lo_propio_no_genera_aviso(): void
    {
        $autor = User::factory()->moderator()->create();
        $post = $this->postDe($autor);

        Livewire::actingAs($autor)->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id])
            ->call('deleteItem');

        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_un_moderador_no_borra_contenido_de_un_admin(): void
    {
        $moderador = User::factory()->moderator()->create();
        $post = $this->postDe(User::factory()->admin()->create());

        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id])
            ->call('deleteItem')->assertForbidden();

        $this->assertNotNull($post->fresh());
    }

    // ——— Campanita ———

    public function test_la_campanita_sondea_cada_10_segundos_solo_con_la_pestana_visible(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('homepage'))->getContent();

        $this->assertStringContainsString('setInterval(() => { if (! document.hidden) $wire.$refresh() }, 10000)', $html);
        $this->assertStringNotContainsString('wire:poll', $html);
    }
}
