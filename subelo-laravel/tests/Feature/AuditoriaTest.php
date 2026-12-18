<?php

namespace Tests\Feature;

use App\Actions\Appeals\ResolveAppeal;
use App\Actions\Reports\ResolveReport;
use App\Actions\Sanctions\ApplySanction;
use App\Actions\Sanctions\RevokeSanction;
use App\Livewire\AuditLogTable;
use App\Livewire\ChangeRole;
use App\Livewire\DeleteItem;
use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Auditoria;
use Carbon\CarbonInterface;
use Database\Seeders\ModerationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use LogicException;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Registro de actividad de moderación y administración (solo inserción, solo ADMIN)
class AuditoriaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_cambio_de_rol_registra_fila_y_repetir_el_mismo_rol_no_registra(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_jefe']);
        $objetivo = User::factory()->create(['username' => 'pepe_futbol', 'role' => 'USER']);

        Livewire::actingAs($admin)
            ->test(ChangeRole::class, ['user' => $objetivo])
            ->call('updateRole', 'MODERATOR')
            ->assertHasNoErrors();

        $entrada = AuditLog::sole();
        $this->assertSame($admin->id, $entrada->actor_id);
        $this->assertSame('admin_jefe', $entrada->actor_name);
        $this->assertSame(AuditLog::ROLE_CHANGED, $entrada->action);
        $this->assertSame(AuditLog::SUBJECT_USER, $entrada->subject_type);
        $this->assertSame($objetivo->id, $entrada->subject_id);
        $this->assertSame('pepe_futbol', $entrada->subject_label);
        $this->assertSame(['from' => 'USER', 'to' => 'MODERATOR'], $entrada->metadata);
        $this->assertSame('De Usuario a Moderador', $entrada->resumenDetalles());

        // Volver a seleccionar el mismo rol no añade otra fila
        Livewire::actingAs($admin)
            ->test(ChangeRole::class, ['user' => $objetivo->fresh()])
            ->call('updateRole', 'MODERATOR');

        $this->assertSame(1, AuditLog::count());
    }

    public function test_resolver_reportes_registra_aceptados_y_rechazados_sin_duplicados(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create(['username' => 'infractor_99']);
        $reportador = User::factory()->create();
        $resolver = app(ResolveReport::class);

        // 1. Reporte aceptado sin borrar ni sancionar
        $post1 = $this->postDe($autor, ['title' => 'Crónica dudosa']);
        $rep1 = Report::create([
            'reporter_id' => $reportador->id,
            'reportable_type' => 'POST',
            'reportable_id' => $post1->post_id,
            'reason' => 'Motivo 1',
        ]);
        $this->assertTrue($resolver->handle($rep1, $moderador, accept: true));

        $log1 = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::REPORT_ACCEPTED, $log1->action);
        $this->assertSame('Crónica dudosa', $log1->subject_label);
        $this->assertSame([
            'content_type' => 'post',
            'deleted' => false,
            'sanctioned' => false,
        ], $log1->metadata);

        // 2. Reporte aceptado borrando contenido Y aplicando sanción: UNA sola fila, sin duplicados
        $post2 = $this->postDe($autor, ['title' => 'Spam repetido en baloncesto']);
        $rep2 = Report::create([
            'reporter_id' => $reportador->id,
            'reportable_type' => 'POST',
            'reportable_id' => $post2->post_id,
            'reason' => 'Spam',
        ]);
        $this->assertTrue($resolver->handle($rep2, $admin, accept: true, deleteContent: true, sanction: [
            'user' => $autor,
            'type' => 'SUSPENSION',
            'reason' => 'Spam reiterado',
            'days' => 5,
        ]));

        // Exactamente 2 filas en total (no hay fila extra de sanction_applied ni content_deleted)
        $this->assertSame(2, AuditLog::count());
        $log2 = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::REPORT_ACCEPTED, $log2->action);
        $this->assertSame('Spam repetido en baloncesto', $log2->subject_label);
        $this->assertTrue($log2->metadata['deleted']);
        $this->assertTrue($log2->metadata['sanctioned']);
        $this->assertSame('SUSPENSION', $log2->metadata['sanction_type']);
        $this->assertSame(5, $log2->metadata['days']);
        $this->assertSame('Spam reiterado', $log2->metadata['reason']);

        // 3. Reporte rechazado
        $comentario = $this->comentarioDe($autor, $post1);
        $rep3 = Report::create([
            'reporter_id' => $reportador->id,
            'reportable_type' => 'COMMENT',
            'reportable_id' => $comentario->comment_id,
            'reason' => 'No me gusta',
        ]);
        $this->assertTrue($resolver->handle($rep3, $moderador, accept: false));

        $this->assertSame(3, AuditLog::count());
        $log3 = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::REPORT_REJECTED, $log3->action);
        $this->assertSame(['content_type' => 'comment'], $log3->metadata);

        // 4. Intentar resolver de nuevo un reporte ya resuelto devuelve false y NO registra nada
        $this->assertFalse($resolver->handle($rep3->fresh(), $admin, accept: true));
        $this->assertSame(3, AuditLog::count());
    }

    public function test_aplicar_y_levantar_sancion_registran_sus_filas(): void
    {
        $admin = User::factory()->admin()->create();
        $objetivo = User::factory()->create(['username' => 'carlos_run']);

        $sancion = app(ApplySanction::class)->handle($admin, $objetivo, 'SUSPENSION', 'Insultos en el hilo', 7);

        $aplicada = AuditLog::sole();
        $this->assertSame(AuditLog::SANCTION_APPLIED, $aplicada->action);
        $this->assertSame(AuditLog::SUBJECT_SANCTION, $aplicada->subject_type);
        $this->assertSame($sancion->id, $aplicada->subject_id);
        $this->assertSame('carlos_run', $aplicada->subject_label);
        $this->assertSame([
            'sanction_type' => 'SUSPENSION',
            'days' => 7,
            'reason' => 'Insultos en el hilo',
        ], $aplicada->metadata);

        app(RevokeSanction::class)->handle($sancion, $admin);

        $this->assertSame(2, AuditLog::count());
        $levantada = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::SANCTION_REVOKED, $levantada->action);
        $this->assertSame('carlos_run', $levantada->subject_label);
        $this->assertSame(['sanction_type' => 'SUSPENSION', 'closed_appeal' => false], $levantada->metadata);

        // Volver a intentar levantar una sanción ya levantada no duplica fila
        app(RevokeSanction::class)->handle($sancion->fresh(), $admin);
        $this->assertSame(2, AuditLog::count());
    }

    public function test_resolver_apelacion_registra_una_sola_fila_sin_duplicar_levantamiento(): void
    {
        $admin1 = User::factory()->admin()->create();
        $admin2 = User::factory()->admin()->create();
        $usuario = User::factory()->create(['username' => 'marta_padel']);

        // Sanción directa para preparar la apelación (creada directamente en BD para aislar la cuenta)
        $sancion1 = Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => $admin1->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Motivo 1',
            'expires_at' => now()->addDays(4),
        ]);
        $apelacion1 = Appeal::create([
            'sanction_id' => $sancion1->id,
            'user_id' => $usuario->id,
            'message' => 'Fue un malentendido',
        ]);

        // Aceptar apelación levanta la suspensión internamente, pero genera EXACTAMENTE 1 fila (appeal_accepted)
        $this->assertTrue(app(ResolveAppeal::class)->handle($apelacion1, $admin2, accept: true, note: 'Revisado'));
        $this->assertSame(1, AuditLog::count());

        $logAceptada = AuditLog::sole();
        $this->assertSame(AuditLog::APPEAL_ACCEPTED, $logAceptada->action);
        $this->assertSame(AuditLog::SUBJECT_APPEAL, $logAceptada->subject_type);
        $this->assertSame('marta_padel', $logAceptada->subject_label);
        $this->assertTrue($logAceptada->metadata['lifted']);
        $this->assertNotNull($sancion1->fresh()->revoked_at);

        // Reintentar resolver la misma apelación (copia obsoleta aún pendiente en memoria) devuelve false y no registra nada
        $copiaPendiente = $apelacion1->replicate();
        $copiaPendiente->id = $apelacion1->id;
        $copiaPendiente->exists = true;
        $copiaPendiente->status = 'PENDING';
        $this->assertFalse(app(ResolveAppeal::class)->handle($copiaPendiente, $admin2, accept: false));
        $this->assertSame(1, AuditLog::count());

        // Rechazar otra apelación registra appeal_rejected
        $sancion2 = Sanction::create([
            'user_id' => $usuario->id,
            'moderator_id' => $admin1->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Motivo 2',
            'expires_at' => now()->addDays(4),
        ]);
        $apelacion2 = Appeal::create([
            'sanction_id' => $sancion2->id,
            'user_id' => $usuario->id,
            'message' => 'Otra apelación',
        ]);
        $this->assertTrue(app(ResolveAppeal::class)->handle($apelacion2, $admin2, accept: false));

        $this->assertSame(2, AuditLog::count());
        $logRechazada = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::APPEAL_REJECTED, $logRechazada->action);
        $this->assertFalse($logRechazada->metadata['lifted']);
    }

    public function test_delete_item_registra_contenido_ajeno_y_cuenta_borrada_pero_no_lo_propio_ni_rechazado(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $autor = User::factory()->create(['username' => 'autor_borrado']);
        $intruso = User::factory()->create();

        // 1. Borrar tu propio post y comentario NO registra nada
        $postPropio = $this->postDe($autor, ['title' => 'Mi crónica propia']);
        $comentarioPropio = $this->comentarioDe($autor, $postPropio);
        Livewire::actingAs($autor)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentarioPropio->comment_id])->call('deleteItem');
        Livewire::actingAs($autor)->test(DeleteItem::class, ['type' => 'post', 'postId' => $postPropio->post_id])->call('deleteItem');
        $this->assertSame(0, AuditLog::count());

        // 2. Acción rechazada por permisos (403) NO registra nada
        $postAjeno = $this->postDe($autor, ['title' => 'Post de prueba moderado']);
        $comentarioAjeno = $this->comentarioDe($autor, $postAjeno);
        Livewire::actingAs($intruso)->test(DeleteItem::class, ['type' => 'post', 'postId' => $postAjeno->post_id])->call('deleteItem')->assertForbidden();
        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'user', 'userId' => $autor->id])->call('deleteItem')->assertForbidden();
        $this->assertSame(0, AuditLog::count());

        // 3. Moderador borra comentario y post ajenos -> content_deleted
        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentarioAjeno->comment_id])->call('deleteItem');
        Livewire::actingAs($moderador)->test(DeleteItem::class, ['type' => 'post', 'postId' => $postAjeno->post_id])->call('deleteItem');

        $this->assertSame(2, AuditLog::count());
        $logs = AuditLog::orderBy('id')->get();
        $this->assertSame(AuditLog::CONTENT_DELETED, $logs[0]->action);
        $this->assertSame('comment', $logs[0]->metadata['content_type']);
        $this->assertSame('autor_borrado', $logs[0]->metadata['author_username']);

        $this->assertSame(AuditLog::CONTENT_DELETED, $logs[1]->action);
        $this->assertSame('Post de prueba moderado', $logs[1]->subject_label);
        $this->assertSame('post', $logs[1]->metadata['content_type']);

        // 4. Administrador borra una cuenta -> user_deleted
        Livewire::actingAs($admin)->test(DeleteItem::class, ['type' => 'user', 'userId' => $autor->id])->call('deleteItem');

        $this->assertSame(3, AuditLog::count());
        $logUsuario = AuditLog::latest('id')->first();
        $this->assertSame(AuditLog::USER_DELETED, $logUsuario->action);
        $this->assertSame('autor_borrado', $logUsuario->subject_label);
        $this->assertSame(['role' => 'USER'], $logUsuario->metadata);
    }

    public function test_los_datos_permanecen_si_se_borra_el_actor_o_el_contenido(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create(['username' => 'mod_que_se_va']);
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['title' => 'Post que desaparece']);

        Livewire::actingAs($moderador)
            ->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id])
            ->call('deleteItem');

        $logId = AuditLog::sole()->id;

        // Borramos también la cuenta del moderador (actor)
        $moderador->delete();

        $log = AuditLog::find($logId);
        $this->assertNotNull($log);
        $this->assertNull($log->actor_id);
        $this->assertSame('mod_que_se_va', $log->actor_name);
        $this->assertSame('Post que desaparece', $log->subject_label);

        // En la tabla se muestra el nombre guardado como texto, sin enlace roto al perfil
        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('mod_que_se_va')
            ->assertSee('Post que desaparece')
            ->assertDontSee(route('users.show', 'mod_que_se_va'), false);
    }

    public function test_el_modelo_no_se_puede_editar_ni_borrar_desde_la_aplicacion(): void
    {
        $admin = User::factory()->admin()->create();
        $entrada = Auditoria::registrar($admin, AuditLog::USER_DELETED, null, 'cuenta_x', ['role' => 'USER']);

        $this->assertThrows(function () use ($entrada) {
            $entrada->subject_label = 'manipulado';
            $entrada->save();
        }, LogicException::class);

        $this->assertThrows(function () use ($entrada) {
            $entrada->delete();
        }, LogicException::class);

        $this->assertSame('cuenta_x', $entrada->fresh()->subject_label);
    }

    public function test_permisos_solo_admin_ve_el_registro_y_el_chip(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();
        $usuario = User::factory()->create();

        // Admin ve el chip «Registro» y la sección en /admin-panel
        $this->actingAs($admin)->get(route('admin-panel'))
            ->assertOk()
            ->assertSee('href="#registro"', false)
            ->assertSee('Registro de actividad');

        // Moderador NO ve el chip «Registro» ni la sección en /moderation-panel, y recibe 403 en el componente
        $this->actingAs($moderador)->get(route('moderation-panel'))
            ->assertOk()
            ->assertDontSee('href="#registro"', false)
            ->assertDontSee('Registro de actividad');

        Livewire::actingAs($moderador)->test(AuditLogTable::class)->assertForbidden();
        Livewire::actingAs($usuario)->test(AuditLogTable::class)->assertForbidden();
        Livewire::test(AuditLogTable::class)->assertForbidden();
    }

    public function test_filtros_paginacion_independiente_y_sin_n_mas_1(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_uno']);
        $mod = User::factory()->moderator()->create(['username' => 'mod_dos']);

        Auditoria::registrar($admin, AuditLog::ROLE_CHANGED, null, 'usuario_alfa', ['from' => 'USER', 'to' => 'MODERATOR']);
        Auditoria::registrar($mod, AuditLog::CONTENT_DELETED, null, 'post_beta', ['content_type' => 'post']);

        // Filtro por acción y por actor
        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('usuario_alfa')
            ->assertSee('post_beta')
            ->set('accion', AuditLog::ROLE_CHANGED)
            ->assertSee('usuario_alfa')
            ->assertDontSee('post_beta')
            ->call('limpiarFiltros')
            ->set('actor', (string) $mod->id)
            ->assertSee('post_beta')
            ->assertDontSee('usuario_alfa');

        // Sin N+1: 5 filas frente a 30 filas (además comprueba paginación de 25 con registro_page)
        $añadir = function (int $cuantas) use ($admin, $mod): void {
            for ($i = 0; $i < $cuantas; $i++) {
                $actor = $i % 2 === 0 ? $admin : $mod;
                Auditoria::registrar($actor, AuditLog::SANCTION_APPLIED, null, "cuenta_{$i}", [
                    'sanction_type' => 'WARNING',
                    'reason' => "Aviso {$i}",
                ]);
            }
        };

        $añadir(3); // 5 en total

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($admin)->test(AuditLogTable::class)->assertOk(),
            fn () => $añadir(25), // 30 en total
            maximo: 6,
        );

        // La paginación usa registro_page (25 por página) sin tocar users_page ni posts_page
        $pagina1 = Livewire::actingAs($admin)->test(AuditLogTable::class);
        $this->assertSame(25, $pagina1->viewData('entries')->count());
        $this->assertSame(30, $pagina1->viewData('entries')->total());
        $this->assertSame('registro_page', $pagina1->viewData('entries')->getPageName());

        $pagina2 = $pagina1->call('gotoPage', 2, 'registro_page');
        $this->assertSame(5, $pagina2->viewData('entries')->count());
    }

    public function test_en_el_registro_no_aparecen_correos_contrasenas_ni_textos_completos(): void
    {
        $admin = User::factory()->admin()->create();
        $autor = User::factory()->create([
            'username' => 'victima_privada',
            'email' => 'secreto-privado@ejemplo.test',
        ]);
        $cuerpoLargo = 'TEXTO_COMPLETO_PUBLICACION_PRIVADA_NO_DEBE_SALIR_EN_AUDITORIA_12345';
        $post = $this->postDe($autor, ['title' => 'Título visible', 'content' => $cuerpoLargo]);
        $comentario = $this->comentarioDe($autor, $post);
        $comentario->update(['content' => 'TEXTO_COMPLETO_COMENTARIO_NO_DEBE_SALIR_98765']);

        Livewire::actingAs($admin)->test(DeleteItem::class, ['type' => 'comment', 'commentId' => $comentario->comment_id])->call('deleteItem');
        Livewire::actingAs($admin)->test(DeleteItem::class, ['type' => 'post', 'postId' => $post->post_id])->call('deleteItem');
        Livewire::actingAs($admin)->test(DeleteItem::class, ['type' => 'user', 'userId' => $autor->id])->call('deleteItem');

        // Incluso si alguien intenta pasar claves sensibles a Auditoria::registrar, se descartan
        Auditoria::registrar($admin, AuditLog::SANCTION_APPLIED, null, 'alguien', [
            'sanction_type' => 'WARNING',
            'email' => 'otro-correo@ejemplo.test',
            'password' => 'SuperSecreta123',
            'content' => 'Cuerpo prohibido',
            'reason' => 'Motivo permitido',
        ]);

        $todo = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString('secreto-privado@ejemplo.test', $todo);
        $this->assertStringNotContainsString('otro-correo@ejemplo.test', $todo);
        $this->assertStringNotContainsString('SuperSecreta123', $todo);
        $this->assertStringNotContainsString($cuerpoLargo, $todo);
        $this->assertStringNotContainsString('TEXTO_COMPLETO_COMENTARIO_NO_DEBE_SALIR_98765', $todo);
        $this->assertStringNotContainsString('Cuerpo prohibido', $todo);
    }

    public function test_moderation_seeder_crea_entradas_de_auditoria_de_forma_idempotente(): void
    {
        $this->seed();

        $total = AuditLog::count();
        $this->assertGreaterThanOrEqual(6, $total);
        $this->assertLessThanOrEqual(8, $total);

        // Volver a ejecutar el seeder no duplica filas
        $this->seed(ModerationSeeder::class);
        $this->assertSame($total, AuditLog::count());
    }

    // Helper para sembrar filas de auditoría con fecha concreta en tests de resumen y paginación
    private function crearEntrada(?User $actor, string $actorName, string $accion, string $etiqueta, CarbonInterface $cuando, array $metadata = []): AuditLog
    {
        $log = new AuditLog;
        $log->forceFill([
            'actor_id' => $actor?->id,
            'actor_name' => $actorName,
            'action' => $accion,
            'subject_label' => $etiqueta,
            'metadata' => $metadata === [] ? null : $metadata,
            'created_at' => $cuando,
        ])->save();

        return $log;
    }

    public function test_a1_filtro_quien_incluye_todo_el_equipo_y_actores_previos_con_su_rol(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_jefe']);
        $carlos = User::factory()->moderator()->create(['username' => 'Carlos']);
        $exMod = User::factory()->create(['username' => 'ex_moderador', 'role' => 'USER']);
        User::factory()->create(['username' => 'usuario_normal', 'role' => 'USER']);

        // Carlos no tiene ninguna entrada; ex_moderador actuó antes de perder el rol
        $this->crearEntrada($exMod, $exMod->username, AuditLog::REPORT_ACCEPTED, 'Post antiguo', now()->subDays(5));

        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('admin_jefe · administrador')
            ->assertSee('Carlos · moderador')
            ->assertSee('ex_moderador · ya no es del equipo')
            ->assertDontSee('usuario_normal');
    }

    public function test_a2_resumen_equipo_calcula_pivot_porcentajes_roles_y_orden(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_jefe']);
        $lucia = User::factory()->moderator()->create(['username' => 'lucia_mod']);
        $carlos = User::factory()->moderator()->create(['username' => 'carlos_sin_actividad']);
        $exMod = User::factory()->create(['username' => 'ex_mod', 'role' => 'USER']);

        // Lucia: 4 aceptados + 1 rechazado = 80 % (5 resueltos), 1 apelación aceptada, 2 otras (total 8)
        for ($i = 0; $i < 4; $i++) {
            $this->crearEntrada($lucia, $lucia->username, AuditLog::REPORT_ACCEPTED, "Rep {$i}", now()->subDays(2));
        }
        $this->crearEntrada($lucia, $lucia->username, AuditLog::REPORT_REJECTED, 'Rep rech', now()->subDay());
        $this->crearEntrada($lucia, $lucia->username, AuditLog::APPEAL_ACCEPTED, 'Apel ok', now()->subHours(10));
        $this->crearEntrada($lucia, $lucia->username, AuditLog::SANCTION_APPLIED, 'Sanción', now()->subHours(5));
        $this->crearEntrada($lucia, $lucia->username, AuditLog::CONTENT_DELETED, 'Post borrado', now()->subHours(2));

        // Admin: 2 aceptados + 1 rechazado = < 5 resueltos -> «—», 1 apelación rechazada, 1 cambio de rol (total 5)
        $this->crearEntrada($admin, $admin->username, AuditLog::REPORT_ACCEPTED, 'R1', now()->subDays(3));
        $this->crearEntrada($admin, $admin->username, AuditLog::REPORT_ACCEPTED, 'R2', now()->subDays(3));
        $this->crearEntrada($admin, $admin->username, AuditLog::REPORT_REJECTED, 'R3', now()->subDays(3));
        $this->crearEntrada($admin, $admin->username, AuditLog::APPEAL_REJECTED, 'A1', now()->subDays(2));
        $this->crearEntrada($admin, $admin->username, AuditLog::ROLE_CHANGED, 'Cambio', now()->subDay());

        // Actor cuya cuenta ya fue borrada (actor_id = null): 1 entrada
        $this->crearEntrada(null, 'mod_borrado', AuditLog::USER_DELETED, 'cuenta_z', now()->subDays(4));

        // Actor que ya no es del equipo: 2 entradas
        $this->crearEntrada($exMod, $exMod->username, AuditLog::SANCTION_REVOKED, 'S1', now()->subDays(6));
        $this->crearEntrada($exMod, $exMod->username, AuditLog::CONTENT_DELETED, 'C1', now()->subDays(6));

        $componente = Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('Actividad del equipo')
            ->assertSee('4 aceptados')
            ->assertSee('1 rechazado')
            ->assertSee('80 % aceptados')
            ->assertSee('El porcentaje solo se calcula a partir de 5 reportes resueltos')
            ->assertSee('title="Cuenta eliminada"', false)
            ->assertSee('title="Ya no es del equipo"', false)
            ->assertSee('¿Cómo se cuenta?')
            ->assertSee('las sanciones impuestas al aceptar un reporte cuentan dentro de «Reportes»')
            ->assertSee('no es un veredicto');

        $resumen = $componente->viewData('resumenEquipo');

        // Orden por total descendente: lucia (8), admin (5), ex_mod (2), mod_borrado (1), carlos (0)
        $this->assertSame(
            ['lucia_mod', 'admin_jefe', 'ex_mod', 'mod_borrado', 'carlos_sin_actividad'],
            array_column($resumen, 'nombre'),
        );

        $this->assertSame(4, $resumen[0]['reportes_aceptados']);
        $this->assertSame(1, $resumen[0]['reportes_rechazados']);
        $this->assertSame(80, $resumen[0]['porcentaje_aceptados']);
        $this->assertSame(1, $resumen[0]['apelaciones_aceptadas']);
        $this->assertSame(0, $resumen[0]['apelaciones_rechazadas']);
        $this->assertSame(2, $resumen[0]['otras']);
        $this->assertSame('moderador', $resumen[0]['rol_texto']);

        $this->assertNull($resumen[1]['porcentaje_aceptados']);
        $this->assertSame(1, $resumen[1]['apelaciones_rechazadas']);
        $this->assertSame(1, $resumen[1]['otras']);
        $this->assertSame('administrador', $resumen[1]['rol_texto']);

        // Persona del equipo sin actividad sale con ceros y última actividad nula
        $this->assertSame(0, $resumen[4]['total']);
        $this->assertNull($resumen[4]['ultima']);
        $this->assertNull($resumen[4]['porcentaje_aceptados']);
        $this->assertSame($carlos->username, $resumen[4]['nombre']);
    }

    public function test_a2_periodo_excluye_antiguo_valida_valores_raros_y_muestra_vacio(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_jefe']);
        $mod = User::factory()->moderator()->create(['username' => 'mod_antiguo']);

        // Entrada de hace 40 días: fuera de 30, dentro de 90
        $this->crearEntrada($mod, $mod->username, AuditLog::REPORT_ACCEPTED, 'Viejo', now('Europe/Madrid')->subDays(40));

        $comp = Livewire::actingAs($admin)
            ->withQueryParams(['equipo_dias' => '999'])
            ->test(AuditLogTable::class)
            ->assertSet('equipoDias', 30)
            ->assertSee('Sin actividad del equipo en este periodo.');

        $resumen30 = collect($comp->viewData('resumenEquipo'))->keyBy('nombre');
        $this->assertSame(0, $resumen30['mod_antiguo']['total']);

        // Cambiar a 90 días sí la incluye
        $comp->set('equipoDias', 90)
            ->assertDontSee('Sin actividad del equipo en este periodo.');
        $resumen90 = collect($comp->viewData('resumenEquipo'))->keyBy('nombre');
        $this->assertSame(1, $resumen90['mod_antiguo']['total']);

        // Valor de texto raro cae en 30 sin lanzar error
        $comp->set('equipoDias', 'invalido')
            ->assertSet('equipoDias', 30);
    }

    public function test_a2_resumen_equipo_no_lanza_mas_consultas_con_mas_moderadores(): void
    {
        $admin = User::factory()->admin()->create();
        $crearMods = function (int $cuantos): void {
            for ($i = 0; $i < $cuantos; $i++) {
                $mod = User::factory()->moderator()->create();
                $this->crearEntrada($mod, $mod->username, AuditLog::REPORT_ACCEPTED, "Rep {$mod->id}", now()->subDays(2));
            }
        };

        $crearMods(2);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($admin)->test(AuditLogTable::class)->assertOk(),
            fn () => $crearMods(10), // 2 frente a 12 moderadores
            maximo: 6,
        );
    }

    public function test_a3_registro_lleva_refresco_automatico_visible(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(AuditLogTable::class)
            ->assertSee('wire:poll.30s.visible', false);
    }

    public function test_a4_gramatica_de_sancion_levantada_concuerda_en_genero(): void
    {
        $admin = User::factory()->admin()->create();

        $aviso = Auditoria::registrar($admin, AuditLog::SANCTION_REVOKED, null, 'u1', ['sanction_type' => 'WARNING', 'closed_appeal' => false]);
        $suspension = Auditoria::registrar($admin, AuditLog::SANCTION_REVOKED, null, 'u2', ['sanction_type' => 'SUSPENSION', 'closed_appeal' => true]);
        $baneo = Auditoria::registrar($admin, AuditLog::SANCTION_REVOKED, null, 'u3', ['sanction_type' => 'BAN', 'closed_appeal' => false]);

        $this->assertSame('Aviso levantado', $aviso->resumenDetalles());
        $this->assertSame('Suspensión levantada · cerró apelación pendiente', $suspension->resumenDetalles());
        $this->assertSame('Baneo permanente levantado', $baneo->resumenDetalles());
    }

    public function test_a6_paginacion_de_60_filas_conserva_filtros_resumen_e_independencia(): void
    {
        $admin = User::factory()->admin()->create(['username' => 'admin_pag']);
        $mod = User::factory()->moderator()->create(['username' => 'mod_pag']);

        // Primero con exactamente 25 filas: no hay enlaces de paginación
        for ($i = 1; $i <= 25; $i++) {
            $this->crearEntrada($admin, $admin->username, AuditLog::REPORT_ACCEPTED, "Entrada {$i}", now()->subMinutes(100 - $i));
        }

        $con25 = Livewire::actingAs($admin)->test(AuditLogTable::class);
        $this->assertFalse($con25->viewData('entries')->hasPages());

        // Subimos a 60 filas: 30 de admin (REPORT_ACCEPTED) y 30 de mod (CONTENT_DELETED)
        for ($i = 26; $i <= 30; $i++) {
            $this->crearEntrada($admin, $admin->username, AuditLog::REPORT_ACCEPTED, "Entrada {$i}", now()->subMinutes(100 - $i));
        }
        for ($i = 31; $i <= 60; $i++) {
            $this->crearEntrada($mod, $mod->username, AuditLog::CONTENT_DELETED, "Entrada {$i}", now()->subMinutes(100 - $i));
        }

        $tabla = Livewire::actingAs($admin)->test(AuditLogTable::class);
        $this->assertTrue($tabla->viewData('entries')->hasPages());
        $this->assertSame(60, $tabla->viewData('entries')->total());
        $this->assertSame(25, $tabla->viewData('entries')->count());

        $resumenPagina1 = $tabla->viewData('resumenEquipo');

        // Página 2: 25 filas; resumen del equipo idéntico
        $tabla->call('gotoPage', 2, 'registro_page');
        $this->assertSame(25, $tabla->viewData('entries')->count());
        $this->assertEquals($resumenPagina1, $tabla->viewData('resumenEquipo'));

        // Página 3: 10 filas restantes; cambiar periodo del resumen NO toca la página 3
        $tabla->call('gotoPage', 3, 'registro_page');
        $this->assertSame(10, $tabla->viewData('entries')->count());
        $tabla->set('equipoDias', 7);
        $this->assertSame(3, $tabla->viewData('entries')->currentPage());

        // Cambiar filtro vuelve a página 1 y conserva los filtros al avanzar de página
        $tabla->set('accion', AuditLog::CONTENT_DELETED)
            ->set('actor', (string) $mod->id);
        $this->assertSame(1, $tabla->viewData('entries')->currentPage());
        $this->assertSame(30, $tabla->viewData('entries')->total());
        $this->assertSame(25, $tabla->viewData('entries')->count());

        $tabla->call('gotoPage', 2, 'registro_page');
        $this->assertSame(5, $tabla->viewData('entries')->count());
        $this->assertSame(AuditLog::CONTENT_DELETED, $tabla->get('accion'));
        $this->assertSame((string) $mod->id, $tabla->get('actor'));

        // Independencia en /admin-panel: users_page, posts_page y registro_page no se pisan
        User::factory()->count(12)->create();
        for ($i = 1; $i <= 12; $i++) {
            $this->postDe($mod, ['title' => "Post panel {$i}"]);
        }

        $this->actingAs($admin)
            ->get(route('admin-panel', ['users_page' => 2, 'posts_page' => 2, 'registro_page' => 3]))
            ->assertOk()
            ->assertSee('Entrada 10')
            ->assertDontSee('Entrada 60')
            ->assertSee('Post panel 1')
            ->assertDontSee('Post panel 12');
    }

    public function test_seccion_equipo_separada_con_cinco_columnas_y_chip_solo_para_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $moderador = User::factory()->moderator()->create();

        $htmlAdmin = $this->actingAs($admin)->get(route('admin-panel'))
            ->assertOk()
            ->assertSee('href="#equipo"', false)
            ->assertSee('href="#registro"', false)
            ->assertSee('id="equipo"', false)
            ->assertSee('id="registro"', false)
            ->assertSee('data-equipo-movil', false)
            ->getContent();

        // Exactamente 5 columnas en la tabla de «Actividad del equipo»
        $this->assertMatchesRegularExpression('/id="equipo".*?<thead>\s*<tr>(.*?)<\/tr>\s*<\/thead>/su', $htmlAdmin);
        preg_match('/id="equipo".*?<thead>\s*<tr>(.*?)<\/tr>\s*<\/thead>/su', $htmlAdmin, $m);
        preg_match_all('/<th\b[^>]*>(.*?)<\/th>/su', $m[1], $ths);
        $encabezados = array_map(fn (string $t) => trim(strip_tags($t)), $ths[1]);
        $this->assertSame(['Persona', 'Reportes', 'Apelaciones', 'Otras acciones', 'Última actividad'], $encabezados);

        // El moderador no ve ni el chip «Equipo» ni la sección #equipo
        $this->actingAs($moderador)->get(route('moderation-panel'))
            ->assertOk()
            ->assertDontSee('href="#equipo"', false)
            ->assertDontSee('id="equipo"', false)
            ->assertDontSee('Actividad del equipo');
    }
}
