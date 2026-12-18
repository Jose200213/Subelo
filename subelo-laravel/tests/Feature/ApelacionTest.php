<?php

namespace Tests\Feature;

use App\Actions\Appeals\ResolveAppeal;
use App\Actions\Appeals\SubmitAppeal;
use App\Livewire\AppealQueue;
use App\Livewire\AppealSanction;
use App\Livewire\UserSanctions;
use App\Models\Appeal;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\AppealResolved;
use App\Notifications\NewAppeal;
use App\Notifications\SanctionLifted;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Apelar una suspensión: quién puede apelar, quién puede resolver y qué pasa al resolver
class ApelacionTest extends TestCase
{
    use CuentaConsultas;
    use RefreshDatabase;

    private const MENSAJE = 'El comentario era una cita de otro usuario, no un insulto mío.';

    // Sanción puesta por $por (por defecto, un moderador nuevo)
    private function sancion(User $a, string $tipo = 'SUSPENSION', ?User $por = null, array $extra = []): Sanction
    {
        return Sanction::create($extra + [
            'user_id' => $a->id,
            'moderator_id' => ($por ?? User::factory()->moderator()->create())->id,
            'sanction_type' => $tipo,
            'reason' => 'Insultos',
            'expires_at' => $tipo === 'SUSPENSION' ? now()->addDays(3) : null,
        ]);
    }

    private function apelar(User $quien, Sanction $sancion, string $mensaje = self::MENSAJE)
    {
        return Livewire::actingAs($quien)
            ->test(AppealSanction::class, ['sanction' => $sancion])
            ->set('message', $mensaje)
            ->call('submit');
    }

    // Apelación pendiente ya creada, sin pasar por el formulario ni avisar a nadie
    private function apelacionDe(User $usuario, ?User $sancionadoPor = null): Appeal
    {
        return Appeal::create([
            'sanction_id' => $this->sancion($usuario, por: $sancionadoPor)->id,
            'user_id' => $usuario->id,
            'message' => self::MENSAJE,
        ]);
    }

    private function resolver(User $quien, Appeal $apelacion, bool $aceptar, string $nota = '')
    {
        return Livewire::actingAs($quien)
            ->test(AppealQueue::class)
            ->call('open', $apelacion->id, $aceptar)
            ->set('note', $nota)
            ->call('resolve');
    }

    // Solo abre el modal de resolución (para los casos en los que ya eso está prohibido)
    private function abrir(User $quien, Appeal $apelacion)
    {
        return Livewire::actingAs($quien)->test(AppealQueue::class)->call('open', $apelacion->id, true);
    }

    // ——— Quién puede apelar ———

    public function test_un_suspendido_apela_su_suspension_activa(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancion($usuario);

        $this->apelar($usuario, $sancion)->assertHasNoErrors()->assertSet('appealing', false);

        $apelacion = Appeal::sole();
        $this->assertSame($sancion->id, $apelacion->sanction_id);
        $this->assertSame($usuario->id, $apelacion->user_id);
        $this->assertSame(self::MENSAJE, $apelacion->message);
        $this->assertSame('PENDING', $apelacion->status);
        $this->assertNull($apelacion->resolved_by);
    }

    public function test_el_suspendido_ve_el_boton_de_apelar_en_el_aviso_y_luego_el_estado(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancion($usuario);

        // Las páginas siguen abiertas para un suspendido (el middleware solo corta a los baneados)
        $this->actingAs($usuario)->get(route('homepage'))
            ->assertOk()
            ->assertSee('Tu cuenta está suspendida')
            ->assertSee('Apelar la suspensión');

        $this->apelar($usuario, $sancion);

        $this->actingAs($usuario)->get(route('homepage'))
            ->assertOk()
            ->assertSee('data-appeal-status="PENDING"', false)
            ->assertSee('Apelación enviada')
            ->assertDontSee('wire:click="$set(\'appealing\', true)"', false);
    }

    public function test_quien_no_esta_suspendido_no_ve_nada_de_apelaciones(): void
    {
        $this->actingAs(User::factory()->create())->get(route('homepage'))
            ->assertOk()
            ->assertDontSee('Apelar la suspensión');
    }

    public function test_solo_hay_una_apelacion_por_sancion_aunque_ya_este_resuelta(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancion($usuario);

        $this->apelar($usuario, $sancion)->assertHasNoErrors();
        $this->apelar($usuario, $sancion)->assertForbidden();
        $this->assertSame(1, Appeal::count());

        // Rechazada: la suspensión sigue activa, pero no se puede apelar otra vez
        $this->resolver(User::factory()->admin()->create(), Appeal::sole(), aceptar: false);
        $this->assertSame('REJECTED', Appeal::sole()->status);
        $this->assertTrue($sancion->fresh()->isActive());

        $this->apelar($usuario, $sancion)->assertForbidden();
        $this->assertSame(1, Appeal::count());
        $this->assertFalse($usuario->can('create', [Appeal::class, $sancion]));
    }

    public function test_la_base_de_datos_tampoco_admite_dos_apelaciones_de_la_misma_sancion(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        $this->expectException(UniqueConstraintViolationException::class);
        Appeal::create(['sanction_id' => $apelacion->sanction_id, 'user_id' => $usuario->id, 'message' => self::MENSAJE]);
    }

    public function test_no_se_apela_una_suspension_vencida_ni_una_levantada(): void
    {
        $usuario = User::factory()->create();
        $vencida = $this->sancion($usuario, extra: ['expires_at' => now()->subMinute()]);
        $levantada = $this->sancion($usuario);
        $levantada->forceFill(['revoked_at' => now()])->save();

        $this->apelar($usuario, $vencida)->assertForbidden();
        $this->apelar($usuario, $levantada)->assertForbidden();
        $this->assertSame(0, Appeal::count());
    }

    public function test_no_se_apelan_los_avisos_ni_los_baneos(): void
    {
        $usuario = User::factory()->create();

        $this->assertFalse($usuario->can('create', [Appeal::class, $this->sancion($usuario, 'WARNING')]));
        $this->assertFalse($usuario->can('create', [Appeal::class, $this->sancion($usuario, 'BAN')]));
    }

    public function test_un_baneado_no_puede_apelar_ni_siquiera_su_suspension(): void
    {
        $usuario = User::factory()->create();
        $suspension = $this->sancion($usuario);
        $this->sancion($usuario, 'BAN');

        // No puede iniciar sesión, y con la sesión abierta se le cierra antes de llegar a nada
        $this->actingAs($usuario)->get(route('homepage'))->assertRedirect(route('login'));
        $this->assertGuest();

        // La policy y la acción lo impiden igualmente
        $this->assertFalse($usuario->fresh()->can('create', [Appeal::class, $suspension]));
        $this->expectException(AuthorizationException::class);
        app(SubmitAppeal::class)->handle($usuario->fresh(), $suspension, self::MENSAJE);
    }

    public function test_nadie_apela_la_suspension_de_otro(): void
    {
        $sancion = $this->sancion(User::factory()->create());
        $otro = User::factory()->create();

        $this->assertFalse($otro->can('create', [Appeal::class, $sancion]));
        Livewire::actingAs($otro)->test(AppealSanction::class, ['sanction' => $sancion])->assertForbidden();
        $this->assertSame(0, Appeal::count());
    }

    public function test_el_mensaje_es_obligatorio_con_minimo_y_maximo(): void
    {
        $usuario = User::factory()->create();
        $sancion = $this->sancion($usuario);

        $this->apelar($usuario, $sancion, '   ')->assertHasErrors(['message' => 'required']);
        $this->apelar($usuario, $sancion, str_repeat('a', Appeal::MESSAGE_MIN - 1))->assertHasErrors(['message' => 'min']);
        $this->apelar($usuario, $sancion, str_repeat('a', Appeal::MESSAGE_MAX + 1))->assertHasErrors(['message' => 'max']);
        $this->assertSame(0, Appeal::count());

        $this->apelar($usuario, $sancion, str_repeat('a', Appeal::MESSAGE_MIN))->assertHasNoErrors();
        $this->assertSame(1, Appeal::count());
    }

    // ——— Quién ve y quién resuelve ———

    public function test_un_usuario_normal_no_puede_ver_la_cola(): void
    {
        Livewire::actingAs(User::factory()->create())->test(AppealQueue::class)->assertForbidden();
    }

    public function test_el_moderador_solo_ve_y_resuelve_apelaciones_de_usuarios(): void
    {
        $deUsuario = $this->apelacionDe(User::factory()->create(['username' => 'apela_usuario']));
        $deModerador = $this->apelacionDe(User::factory()->moderator()->create(['username' => 'apela_moderador']), User::factory()->admin()->create());
        $moderador = User::factory()->moderator()->create();

        Livewire::actingAs($moderador)->test(AppealQueue::class)
            ->assertSee('apela_usuario')
            ->assertDontSee('apela_moderador')
            ->call('open', $deModerador->id, true)
            ->assertForbidden();

        $this->assertTrue($moderador->can('resolve', $deUsuario));
        $this->assertFalse($moderador->can('resolve', $deModerador));

        Livewire::actingAs(User::factory()->admin()->create())->test(AppealQueue::class)
            ->assertSee('apela_usuario')
            ->assertSee('apela_moderador');
    }

    public function test_quien_impuso_la_sancion_no_resuelve_su_apelacion(): void
    {
        $moderador = User::factory()->moderator()->create();
        $apelacion = $this->apelacionDe(User::factory()->create(), $moderador);

        $this->assertFalse($moderador->can('resolve', $apelacion));
        Livewire::actingAs($moderador)->test(AppealQueue::class)
            // La ve, pero sin botones y con la explicación
            ->assertSee('La sanción la pusiste tú')
            ->assertDontSee('wire:click="open('.$apelacion->id, false)
            ->call('open', $apelacion->id, true)
            ->assertForbidden();
        $this->assertSame('PENDING', $apelacion->fresh()->status);

        // Otro moderador sí
        $this->assertTrue(User::factory()->moderator()->create()->can('resolve', $apelacion));
    }

    public function test_un_admin_no_resuelve_la_de_su_propia_sancion_si_hay_otro_admin_activo(): void
    {
        $admin = User::factory()->admin()->create();
        $otroAdmin = User::factory()->admin()->create();
        $apelacion = $this->apelacionDe(User::factory()->create(), $admin);

        $this->assertFalse($admin->can('resolve', $apelacion));
        $this->assertTrue($otroAdmin->can('resolve', $apelacion));
        $this->abrir($admin, $apelacion)->assertForbidden();
        $this->assertSame('PENDING', $apelacion->fresh()->status);
    }

    public function test_el_unico_admin_activo_si_resuelve_la_de_su_propia_sancion(): void
    {
        $admin = User::factory()->admin()->create();
        $apelacion = $this->apelacionDe(User::factory()->create(), $admin);

        // Sin más admins
        $this->assertTrue($admin->can('resolve', $apelacion));

        // Con otro admin, pero baneado o suspendido: sigue siendo el único activo
        $this->sancion(User::factory()->admin()->create(), 'BAN');
        $this->sancion(User::factory()->admin()->create(), 'SUSPENSION');
        $this->assertTrue($admin->can('resolve', $apelacion));

        $this->resolver($admin, $apelacion, aceptar: true)->assertHasNoErrors();
        $this->assertSame('ACCEPTED', $apelacion->fresh()->status);

        // La excepción es solo para admins: un moderador nunca resuelve la suya
        $moderador = User::factory()->moderator()->create();
        $this->assertFalse($moderador->can('resolve', $this->apelacionDe(User::factory()->create(), $moderador)));
    }

    public function test_un_moderador_o_admin_suspendido_no_resuelve(): void
    {
        $apelacion = $this->apelacionDe(User::factory()->create());
        $moderador = User::factory()->moderator()->create();
        $admin = User::factory()->admin()->create();
        $this->sancion($moderador);
        $this->sancion($admin);

        $this->assertFalse($moderador->can('resolve', $apelacion));
        $this->assertFalse($admin->can('resolve', $apelacion));
        $this->abrir($admin, $apelacion)->assertForbidden();
    }

    public function test_nadie_resuelve_su_propia_apelacion(): void
    {
        // Un admin suspendido apela; su suspensión caduca con la apelación aún pendiente
        $admin = User::factory()->admin()->create();
        $apelacion = $this->apelacionDe($admin, User::factory()->admin()->create());
        $apelacion->sanction->forceFill(['expires_at' => now()->subMinute()])->save();

        $this->assertTrue($admin->fresh()->canParticipate());
        $this->assertFalse($admin->fresh()->can('resolve', $apelacion->fresh()));
    }

    // ——— Resolver ———

    public function test_aceptar_levanta_la_sancion_sin_borrarla_y_guarda_quien_cuando_y_la_nota(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $moderador = User::factory()->moderator()->create();
        $this->assertFalse($usuario->canParticipate());

        $this->resolver($moderador, $apelacion, aceptar: true, nota: '  Tenías razón, disculpa.  ')
            ->assertHasNoErrors()
            ->assertSet('resolving', false);

        $apelacion->refresh();
        $this->assertSame('ACCEPTED', $apelacion->status);
        $this->assertSame($moderador->id, $apelacion->resolved_by);
        $this->assertSame('Tenías razón, disculpa.', $apelacion->resolution_note);
        $this->assertNotNull($apelacion->resolved_at);

        // La sanción sigue en la tabla, levantada por quien resolvió
        $sancion = Sanction::findOrFail($apelacion->sanction_id);
        $this->assertNotNull($sancion->revoked_at);
        $this->assertSame($moderador->id, $sancion->revoked_by);
        $this->assertSame('Levantada', $sancion->statusLabel());
        $this->assertTrue($usuario->fresh()->canParticipate());
    }

    public function test_rechazar_deja_la_sancion_como_estaba(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $admin = User::factory()->admin()->create();

        $this->resolver($admin, $apelacion, aceptar: false)->assertHasNoErrors();

        $apelacion->refresh();
        $this->assertSame('REJECTED', $apelacion->status);
        $this->assertSame($admin->id, $apelacion->resolved_by);
        $this->assertNull($apelacion->resolution_note);
        $this->assertNotNull($apelacion->resolved_at);

        $this->assertNull($apelacion->sanction->revoked_at);
        $this->assertTrue($apelacion->sanction->isActive());
        $this->assertFalse($usuario->fresh()->canParticipate());
    }

    public function test_una_apelacion_ya_resuelta_no_se_resuelve_otra_vez(): void
    {
        $apelacion = $this->apelacionDe(User::factory()->create());
        $admin = User::factory()->admin()->create();

        $this->resolver($admin, $apelacion, aceptar: false);
        $this->abrir(User::factory()->admin()->create(), $apelacion)->assertForbidden();

        $this->assertSame('REJECTED', $apelacion->fresh()->status);
        $this->assertSame($admin->id, $apelacion->fresh()->resolved_by);
        $this->assertNull($apelacion->sanction->fresh()->revoked_at);
    }

    public function test_la_accion_de_resolver_tambien_autoriza(): void
    {
        $apelacion = $this->apelacionDe(User::factory()->create());

        $this->expectException(AuthorizationException::class);
        app(ResolveAppeal::class)->handle($apelacion, User::factory()->create(), accept: true);
    }

    public function test_la_nota_es_opcional_y_de_maximo_255(): void
    {
        $apelacion = $this->apelacionDe(User::factory()->create());

        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: false, nota: str_repeat('a', Appeal::NOTE_MAX + 1))
            ->assertHasErrors(['note' => 'max']);
        $this->assertSame('PENDING', $apelacion->fresh()->status);
    }

    public function test_el_historial_de_sanciones_muestra_la_apelacion_resuelta(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $admin = User::factory()->admin()->create(['username' => 'la_arbitra']);
        $this->resolver($admin, $apelacion, aceptar: false, nota: 'El insulto está en el comentario.');

        Livewire::actingAs($admin)
            ->test(UserSanctions::class, ['userId' => $usuario->id])
            ->set('showing', true)
            // La respuesta de Livewire es JSON: se comprueba con texto sin tildes
            ->assertSeeInOrder(['fa-scale-balanced', 'rechazada', 'por la_arbitra', 'El insulto est']);
    }

    // ——— Notificaciones ———

    public function test_una_apelacion_avisa_solo_a_quien_puede_resolverla(): void
    {
        $impuso = User::factory()->moderator()->create();
        $moderador = User::factory()->moderator()->create();
        $moderadorSuspendido = User::factory()->moderator()->create();
        $this->sancion($moderadorSuspendido);
        $admin = User::factory()->admin()->create();
        $usuario = User::factory()->create(['username' => 'la_apelante']);
        $otroUsuario = User::factory()->create();

        $this->apelar($usuario, $this->sancion($usuario, por: $impuso));

        $this->assertSame(1, $moderador->notifications()->where('type', NewAppeal::class)->count());
        $this->assertSame(1, $admin->notifications()->where('type', NewAppeal::class)->count());
        // Ni quien impuso la sanción, ni quien no puede participar, ni el apelante, ni otros usuarios
        foreach ([$impuso, $moderadorSuspendido, $usuario, $otroUsuario] as $sinAviso) {
            $this->assertSame(0, $sinAviso->notifications()->where('type', NewAppeal::class)->count());
        }

        $aviso = $moderador->notifications()->where('type', NewAppeal::class)->sole();
        $this->assertSame('appeal', $aviso->data['kind']);
        $this->assertSame(Appeal::sole()->id, $aviso->data['appeal_id']);
        $this->assertSame(route('moderation-panel').'#apelaciones', $aviso->data['url']);
        $this->assertSame('la_apelante ha apelado su suspensión.', $aviso->data['message']);
        $this->assertSame(route('admin-panel').'#apelaciones', $admin->notifications()->sole()->data['url']);

        // Va al panel y tiene su icono
        $this->actingAs($moderador)->get(route('notifications.redirect', $aviso->id))
            ->assertRedirect(route('moderation-panel').'#apelaciones');
        $this->actingAs($moderador)->get(route('notifications.index'))->assertSee('fa-scale-balanced', false);
    }

    public function test_la_apelacion_de_un_moderador_solo_avisa_a_los_admins(): void
    {
        $admin = User::factory()->admin()->create();
        $adminQueSanciono = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $apelante = User::factory()->moderator()->create();

        $this->apelar($apelante, $this->sancion($apelante, por: $adminQueSanciono));

        $this->assertSame(1, $admin->notifications()->where('type', NewAppeal::class)->count());
        $this->assertSame(0, $adminQueSanciono->notifications()->count());
        $this->assertSame(0, $moderador->notifications()->count());
    }

    public function test_aceptar_avisa_al_apelante_una_sola_vez_con_la_nota(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: true, nota: 'Revisado.');

        $aviso = $usuario->notifications()->sole();
        $this->assertSame(AppealResolved::class, $aviso->type);
        $this->assertSame('appeal-resolved', $aviso->data['kind']);
        $this->assertTrue($aviso->data['accepted']);
        $this->assertSame(route('notifications.index'), $aviso->data['url']);
        $this->assertStringContainsString('aceptada', $aviso->data['message']);
        $this->assertStringContainsString('Nota del equipo: «Revisado.»', $aviso->data['message']);
        // No se duplica con el aviso de «sanción levantada»
        $this->assertSame(0, $usuario->notifications()->where('type', SanctionLifted::class)->count());

        $this->actingAs($usuario)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('fa-scale-balanced', false)
            ->assertDontSee('Tu cuenta está suspendida');
    }

    public function test_rechazar_avisa_al_apelante_y_el_aviso_de_suspension_lo_refleja(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: false);

        $aviso = $usuario->notifications()->sole();
        $this->assertSame(AppealResolved::class, $aviso->type);
        $this->assertFalse($aviso->data['accepted']);
        $this->assertStringContainsString('rechazada', $aviso->data['message']);
        $this->assertStringContainsString($apelacion->sanction->expires_at->format('d/m/Y H:i'), $aviso->data['message']);
        $this->assertStringNotContainsString('Nota del equipo', $aviso->data['message']);

        $this->actingAs($usuario)->get(route('homepage'))
            ->assertSee('data-appeal-status="REJECTED"', false)
            ->assertSee('Tu apelación fue rechazada')
            ->assertDontSee('wire:click="$set(\'appealing\', true)"', false);
    }

    public function test_las_notificaciones_de_apelacion_no_van_por_cola(): void
    {
        foreach ([NewAppeal::class, AppealResolved::class] as $clase) {
            $this->assertNotContains(ShouldQueue::class, class_implements($clase));
        }
    }

    public function test_borrar_al_apelante_borra_su_apelacion_y_los_avisos_del_equipo(): void
    {
        $admin = User::factory()->admin()->create();
        $usuario = User::factory()->create();
        $this->apelar($usuario, $this->sancion($usuario));
        $this->assertSame(1, $admin->notifications()->count());

        $usuario->delete();

        $this->assertSame(0, Appeal::count());
        $this->assertSame(0, $admin->notifications()->count());
    }

    // ——— Levantar la sanción con una apelación pendiente ———

    private function levantarDesdeElHistorial(User $admin, Appeal $apelacion)
    {
        return Livewire::actingAs($admin)
            ->test(UserSanctions::class, ['userId' => $apelacion->user_id])
            ->call('revoke', $apelacion->sanction_id);
    }

    public function test_levantar_la_sancion_desde_el_historial_cierra_su_apelacion_pendiente(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $admin = User::factory()->admin()->create();

        $this->levantarDesdeElHistorial($admin, $apelacion);

        $apelacion->refresh();
        $this->assertSame('ACCEPTED', $apelacion->status);
        $this->assertSame($admin->id, $apelacion->resolved_by);
        $this->assertSame(Appeal::NOTE_LIFTED, $apelacion->resolution_note);
        $this->assertNotNull($apelacion->resolved_at);
        $this->assertNotNull($apelacion->sanction->revoked_at);
        $this->assertTrue($usuario->fresh()->canParticipate());

        // Ya no está en la cola ni se puede rechazar después
        Livewire::actingAs(User::factory()->admin()->create())->test(AppealQueue::class)
            ->assertSee('No hay apelaciones pendientes.');
        $this->assertFalse(User::factory()->admin()->create()->can('resolve', $apelacion));
    }

    public function test_levantar_con_apelacion_pendiente_avisa_una_sola_vez(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        $this->levantarDesdeElHistorial(User::factory()->admin()->create(), $apelacion);

        // Un único aviso, el de la apelación, que ya cuenta que se ha levantado
        $aviso = $usuario->notifications()->sole();
        $this->assertSame(AppealResolved::class, $aviso->type);
        $this->assertTrue($aviso->data['accepted']);
        $this->assertStringContainsString('se ha levantado tu suspensión', $aviso->data['message']);
        $this->assertStringContainsString(Appeal::NOTE_LIFTED, $aviso->data['message']);
        $this->assertSame(0, $usuario->notifications()->where('type', SanctionLifted::class)->count());
    }

    public function test_levantar_sin_apelacion_o_con_ella_ya_resuelta_avisa_como_siempre(): void
    {
        $admin = User::factory()->admin()->create();

        // Sin apelación: el aviso de siempre
        $sinApelar = User::factory()->create();
        $sancion = $this->sancion($sinApelar);
        Livewire::actingAs($admin)->test(UserSanctions::class, ['userId' => $sinApelar->id])->call('revoke', $sancion->id);
        $this->assertSame(SanctionLifted::class, $sinApelar->notifications()->sole()->type);

        // Con la apelación ya rechazada: no se reabre ni se cambia
        $rechazado = User::factory()->create();
        $apelacion = $this->apelacionDe($rechazado);
        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: false, nota: 'No procede.');
        $this->levantarDesdeElHistorial($admin, $apelacion);

        $this->assertSame(['REJECTED', 'No procede.'], [$apelacion->fresh()->status, $apelacion->fresh()->resolution_note]);
        $this->assertSame(1, $rechazado->notifications()->where('type', SanctionLifted::class)->count());
    }

    public function test_aceptar_una_apelacion_sigue_dando_un_solo_aviso(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        $this->resolver(User::factory()->moderator()->create(), $apelacion, aceptar: true);

        $this->assertSame(AppealResolved::class, $usuario->notifications()->sole()->type);
        $this->assertNull($apelacion->fresh()->resolution_note);
    }

    public function test_el_aviso_no_dice_que_sigue_una_suspension_que_ya_termino(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $apelacion->sanction->forceFill(['expires_at' => now()->subHour()])->save();

        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: false);

        $mensaje = $usuario->notifications()->sole()->data['message'];
        $this->assertStringContainsString('rechazada', $mensaje);
        $this->assertStringContainsString('ya terminó', $mensaje);
        $this->assertStringNotContainsString('sigue hasta', $mensaje);
    }

    public function test_el_aviso_no_dice_que_se_levanto_una_suspension_que_ya_termino(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);
        $apelacion->sanction->forceFill(['expires_at' => now()->subHour()])->save();

        $this->resolver(User::factory()->admin()->create(), $apelacion, aceptar: true);

        $mensaje = $usuario->notifications()->sole()->data['message'];
        $this->assertStringContainsString('aceptada', $mensaje);
        $this->assertStringContainsString('ya había terminado', $mensaje);
        $this->assertStringNotContainsString('se ha levantado', $mensaje);
        // Y no se marca como levantada una sanción que terminó sola
        $this->assertNull($apelacion->sanction->fresh()->revoked_at);
    }

    // ——— Ajustes de seguridad y del aviso ———

    public function test_la_accion_no_devuelve_la_apelacion_existente_a_otra_persona(): void
    {
        $usuario = User::factory()->create();
        $apelacion = $this->apelacionDe($usuario);

        // Su dueño, en un doble envío: recibe la que ya había, sin crear otra
        $this->assertSame($apelacion->id, app(SubmitAppeal::class)->handle($usuario, $apelacion->sanction, self::MENSAJE)->id);

        $this->expectException(AuthorizationException::class);
        app(SubmitAppeal::class)->handle(User::factory()->create(), $apelacion->sanction, self::MENSAJE);
    }

    public function test_el_navegador_no_puede_cambiar_la_apelacion_ni_la_decision_de_la_cola(): void
    {
        $apelacion = $this->apelacionDe(User::factory()->create());
        $cola = Livewire::actingAs(User::factory()->admin()->create())->test(AppealQueue::class)
            ->call('open', $apelacion->id, false);

        foreach (['selectedAppealId' => 999, 'accepting' => true] as $propiedad => $valor) {
            try {
                $cola->set($propiedad, $valor);
                $this->fail("Se pudo cambiar {$propiedad} desde el navegador.");
            } catch (CannotUpdateLockedPropertyException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_el_aviso_de_suspension_distingue_aceptada_y_rechazada(): void
    {
        // Rechazada
        $rechazado = User::factory()->create();
        $apelacion = $this->apelacionDe($rechazado);
        $apelacion->forceFill(['status' => 'REJECTED', 'resolution_note' => 'No procede.'])->save();
        Livewire::actingAs($rechazado)->test(AppealSanction::class, ['sanction' => $apelacion->sanction])
            ->assertSee('Tu apelación fue rechazada.')
            ->assertSee('Nota del equipo: «No procede.»')
            ->assertDontSee('fue aceptada');

        // Aceptada (con la suspensión aún en vigor, por si el aviso llegara a verse)
        $aceptado = User::factory()->create();
        $apelacion = $this->apelacionDe($aceptado);
        $apelacion->forceFill(['status' => 'ACCEPTED'])->save();
        Livewire::actingAs($aceptado)->test(AppealSanction::class, ['sanction' => $apelacion->sanction])
            ->assertSee('Tu apelación fue aceptada.')
            ->assertDontSee('rechazada')
            ->assertDontSee('sigue en vigor');
    }

    // ——— Paneles y rendimiento ———

    public function test_los_dos_paneles_muestran_la_cola_de_apelaciones(): void
    {
        $this->apelacionDe(User::factory()->create(['username' => 'la_apelante']));

        foreach (['admin-panel' => User::factory()->admin()->create(), 'moderation-panel' => User::factory()->moderator()->create()] as $panel => $quien) {
            $this->actingAs($quien)->get(route($panel))
                ->assertOk()
                ->assertSee('href="#apelaciones"', false)
                ->assertSee('Apelaciones pendientes')
                ->assertSee('Total: 1 apelación')
                ->assertSee('la_apelante')
                ->assertSee(self::MENSAJE);
        }
    }

    public function test_la_cola_vacia_lo_dice(): void
    {
        Livewire::actingAs(User::factory()->moderator()->create())->test(AppealQueue::class)
            ->assertSee('No hay apelaciones pendientes.');
    }

    public function test_la_cola_no_lanza_mas_consultas_con_mas_apelaciones(): void
    {
        $admin = User::factory()->admin()->create();
        $crecer = function (int $cuantas) {
            for ($i = 0; $i < $cuantas; $i++) {
                $this->apelacionDe(User::factory()->create());
            }
        };
        $crecer(2);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($admin)->test(AppealQueue::class)->assertOk(),
            fn () => $crecer(6),
            maximo: 8,
        );
    }
}
