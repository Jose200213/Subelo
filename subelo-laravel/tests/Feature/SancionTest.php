<?php

namespace Tests\Feature;

use App\Livewire\ReportItem;
use App\Livewire\ReportQueue;
use App\Livewire\SanctionUser;
use App\Livewire\SendComment;
use App\Livewire\SendPost;
use App\Livewire\UserSanctions;
use App\Livewire\VoteButton;
use App\Models\Category;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\SanctionLifted;
use App\Notifications\UserSanctioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

class SancionTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function sancionar(User $quien, User $a, string $tipo, ?int $dias = null, string $motivo = 'Insultos')
    {
        return Livewire::actingAs($quien)
            ->test(SanctionUser::class, ['userId' => $a->id])
            ->set('form.type', $tipo)
            ->set('form.days', $dias)
            ->set('form.reason', $motivo)
            ->call('sanction');
    }

    private function sancionDirecta(User $a, string $tipo, array $extra = []): Sanction
    {
        return Sanction::create($extra + [
            'user_id' => $a->id,
            'moderator_id' => User::factory()->admin()->create()->id,
            'sanction_type' => $tipo,
            'reason' => 'Motivo',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDays(3) : null,
        ]);
    }

    // ——— Quién puede sancionar ———

    public function test_un_moderador_sanciona_a_un_usuario_y_se_guarda_quien_fue(): void
    {
        $moderador = User::factory()->moderator()->create();
        $usuario = User::factory()->create();

        $this->sancionar($moderador, $usuario, 'SUSPENSION', 7)->assertHasNoErrors();

        $sancion = Sanction::first();
        $this->assertSame('SUSPENSION', $sancion->sanction_type);
        $this->assertSame($moderador->id, $sancion->moderator_id);
        $this->assertTrue($sancion->expires_at->between(now()->addDays(7)->subMinute(), now()->addDays(7)->addMinute()));
        $this->assertSame(1, $usuario->notifications()->where('type', UserSanctioned::class)->count());
    }

    public function test_un_moderador_no_sanciona_a_otros_moderadores_ni_admins(): void
    {
        $moderador = User::factory()->moderator()->create();

        $this->sancionar($moderador, User::factory()->moderator()->create(), 'WARNING')->assertForbidden();
        $this->sancionar($moderador, User::factory()->admin()->create(), 'WARNING')->assertForbidden();
        $this->assertSame(0, Sanction::count());
    }

    public function test_un_usuario_normal_no_puede_sancionar(): void
    {
        $this->sancionar(User::factory()->create(), User::factory()->create(), 'WARNING')->assertForbidden();
    }

    public function test_un_admin_sanciona_a_otro_admin_pero_no_a_si_mismo(): void
    {
        $admin = User::factory()->admin()->create();

        $this->sancionar($admin, User::factory()->admin()->create(), 'WARNING')->assertHasNoErrors();
        $this->sancionar($admin, $admin, 'WARNING')->assertForbidden();
        $this->assertSame(1, Sanction::count());
    }

    public function test_el_ultimo_admin_no_se_puede_sancionar(): void
    {
        $ultimo = User::factory()->admin()->create();

        $this->assertFalse(User::factory()->admin()->make()->can('create', [Sanction::class, $ultimo]));
    }

    public function test_validaciones_de_la_sancion(): void
    {
        $admin = User::factory()->admin()->create();
        $usuario = User::factory()->create();

        $this->sancionar($admin, $usuario, 'SUSPENSION', null)->assertHasErrors(['form.days']);
        $this->sancionar($admin, $usuario, 'SUSPENSION', 5)->assertHasErrors(['form.days']);
        $this->sancionar($admin, $usuario, 'BAN', null, '')->assertHasErrors(['form.reason']);
        $this->sancionar($admin, $usuario, 'EXPULSION')->assertHasErrors(['form.type']);
        $this->assertSame(0, Sanction::count());
    }

    // ——— Aviso ———

    public function test_un_aviso_solo_notifica_y_no_bloquea(): void
    {
        $usuario = User::factory()->create();

        $this->sancionar(User::factory()->admin()->create(), $usuario, 'WARNING');

        $this->assertSame(1, $usuario->notifications()->count());
        $this->assertTrue($usuario->fresh()->canParticipate());
    }

    // ——— Suspensión ———

    public function test_un_suspendido_no_publica_ni_comenta_ni_vota_ni_reporta(): void
    {
        $usuario = User::factory()->create();
        $post = $this->postDe(User::factory()->create());
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);
        $this->sancionDirecta($usuario, 'SUSPENSION');

        Livewire::actingAs($usuario)->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)->set('form.title', 'Hola')->set('form.content', 'x')
            ->call('sendPost')->assertForbidden();
        Livewire::actingAs($usuario)->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Hola')->call('sendComment')->assertForbidden();
        Livewire::actingAs($usuario)->test(VoteButton::class, ['item' => $post])
            ->call('voteItem')->assertForbidden();
        Livewire::actingAs($usuario)->test(ReportItem::class, ['type' => 'post', 'itemId' => $post->post_id])
            ->set('reason', 'Spam')->call('report')->assertForbidden();

        $this->assertSame(1, \App\Models\Post::count());
        $this->assertSame(0, $post->comments()->count() + $post->votes()->count() + Report::count());
    }

    public function test_el_suspendido_puede_leer_y_ve_el_aviso_con_la_fecha_de_fin(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancionDirecta($usuario, 'SUSPENSION');

        $this->actingAs($usuario)->get('/')
            ->assertOk()
            ->assertSee('Tu cuenta está suspendida hasta el '.$sancion->expires_at->format('d/m/Y H:i'));
    }

    public function test_una_suspension_caducada_ya_no_bloquea(): void
    {
        $usuario = User::factory()->create();
        $this->sancionDirecta($usuario, 'SUSPENSION', ['expires_at' => now()->subMinute()]);

        $this->assertTrue($usuario->canParticipate());
    }

    // ——— Baneo ———

    public function test_un_baneado_no_puede_iniciar_sesion_y_el_mensaje_esta_en_espanol(): void
    {
        $usuario = User::factory()->create();
        $this->sancionDirecta($usuario, 'BAN');

        $this->from('/login')
            ->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.banned')]);

        $this->assertGuest();
    }

    public function test_a_un_baneado_con_sesion_abierta_se_le_cierra(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->get('/')->assertOk();

        $this->sancionDirecta($usuario, 'BAN');

        $this->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    // ——— Levantar e historial ———

    public function test_solo_un_admin_levanta_una_sancion_y_queda_en_el_historial(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancionDirecta($usuario, 'BAN');

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->call('revoke', $sancion->id)
            ->assertForbidden();
        $this->assertFalse($usuario->canParticipate());

        $admin = User::factory()->admin()->create();
        Livewire::actingAs($admin)
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->call('revoke', $sancion->id);

        $sancion->refresh();
        $this->assertNotNull($sancion->revoked_at);
        $this->assertSame($admin->id, $sancion->revoked_by);
        $this->assertTrue($usuario->fresh()->canParticipate());
    }

    public function test_al_levantar_una_sancion_se_avisa_al_usuario(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancionDirecta($usuario, 'SUSPENSION');

        Livewire::actingAs(User::factory()->admin()->create())
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->call('revoke', $sancion->id);

        $aviso = $usuario->notifications()->where('type', SanctionLifted::class)->sole();
        $this->assertSame('sanction-lifted', $aviso->data['kind']);
        $this->assertSame('SUSPENSION', $aviso->data['sanction_type']);
        $this->assertSame(route('notifications.index'), $aviso->data['url']);
        $this->assertStringContainsString('suspensión', $aviso->data['message']);
        $this->assertStringContainsString('levantado', $aviso->data['message']);

        // Su icono propio en la campana y en la lista
        $this->actingAs($usuario)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('fa-unlock', false);
    }

    public function test_el_historial_lo_ven_moderadores_y_admins_pero_no_usuarios(): void
    {
        $usuario = User::factory()->create();
        $this->sancionDirecta($usuario, 'WARNING', ['reason' => 'Lenguaje inapropiado']);

        Livewire::actingAs(User::factory()->moderator()->create())
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->set('showing', true)
            ->assertSee('Lenguaje inapropiado');

        Livewire::actingAs(User::factory()->create())
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->assertForbidden();
    }

    // ——— Desde un reporte ———

    public function test_aceptar_un_reporte_puede_sancionar_al_autor(): void
    {
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $reporte = Report::create([
            'reporter_id' => User::factory()->create()->id,
            'reportable_type' => 'POST',
            'reportable_id' => $post->post_id,
            'reason' => 'Spam',
        ]);

        Livewire::actingAs($moderador)->test(ReportQueue::class)
            ->call('openAccept', $reporte->id)
            ->set('sanctionAuthor', true)
            ->set('sanctionForm.type', 'SUSPENSION')
            ->set('sanctionForm.days', 3)
            ->set('sanctionForm.reason', 'Spam repetido')
            ->call('accept')
            ->assertHasNoErrors();

        $this->assertSame('ACCEPTED', $reporte->fresh()->status);
        $this->assertSame('SUSPENSION', $autor->sanctions()->first()->sanction_type);
        $this->assertFalse($autor->fresh()->canParticipate());
    }

    public function test_si_la_sancion_del_reporte_no_es_valida_no_se_resuelve_nada(): void
    {
        $post = $this->postDe(User::factory()->create());
        $reporte = Report::create([
            'reporter_id' => User::factory()->create()->id,
            'reportable_type' => 'POST',
            'reportable_id' => $post->post_id,
            'reason' => 'Spam',
        ]);

        Livewire::actingAs(User::factory()->moderator()->create())->test(ReportQueue::class)
            ->call('openAccept', $reporte->id)
            ->set('sanctionAuthor', true)
            ->set('sanctionForm.type', 'SUSPENSION')
            ->set('sanctionForm.reason', '')
            ->call('accept')
            ->assertHasErrors(['sanctionForm.days', 'sanctionForm.reason']);

        $this->assertSame('PENDING', $reporte->fresh()->status);
        $this->assertSame(0, Sanction::count());
    }
}
