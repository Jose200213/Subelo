<?php

namespace Tests\Feature;

use App\Actions\Mentions\NotifyMentions;
use App\Livewire\CommentBody;
use App\Livewire\EditPost;
use App\Livewire\SendComment;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Mention;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\UserMentioned;
use App\Support\Markdown;
use App\Support\Menciones;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Menciones @usuario en posts y comentarios
class MencionesTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function avisos(User $usuario)
    {
        return $usuario->notifications()->where('type', UserMentioned::class)->get();
    }

    // ——— Qué cuenta como mención ———

    public function test_extrae_como_mucho_cinco_menciones_distintas_y_sin_correos(): void
    {
        $this->assertSame([], Menciones::extraer(null));
        $this->assertSame([], Menciones::extraer('Sin arrobas.'));
        $this->assertSame([], Menciones::extraer('Escríbeme a ana@correo.com o mira /@ruta y @ab (muy corto).'));

        $this->assertSame(['ana', 'Luis_9', 'pe-pe'], Menciones::extraer('Hola @ana, @Luis_9 y @pe-pe. Otra vez @ANA.'));

        $this->assertSame(['uno', 'dos', 'tres', 'cuatro', 'cinco'], Menciones::extraer('@uno @dos @tres @cuatro @cinco @seis'));
    }

    // ——— Render seguro ———

    public function test_el_markdown_enlaza_solo_usuarios_que_existen_y_fuera_del_codigo(): void
    {
        User::factory()->create(['username' => 'ana_tenis']);
        $texto = "Gran partido de @ana_tenis y de @nadie_existe.\n\n`@ana_tenis` en código\n\n    @ana_tenis en bloque\n\n[mira @ana_tenis](https://ejemplo.com) y escríbele a ana_tenis@correo.com";

        $html = Markdown::toHtml($texto, Menciones::resolver([$texto]));

        $this->assertSame(1, substr_count($html, 'class="mention"'));
        $this->assertStringContainsString('<a href="'.route('users.show', 'ana_tenis').'" class="mention">@ana_tenis</a>', $html);
        $this->assertStringContainsString('@nadie_existe', $html);
        $this->assertStringContainsString('<code>@ana_tenis</code>', $html);
        // Dentro de un enlace no se anida otro
        $this->assertStringContainsString('<a href="https://ejemplo.com" rel="nofollow noopener ugc">mira @ana_tenis</a>', $html);
        $this->assertStringContainsString('ana_tenis@correo.com', $html);
    }

    public function test_sin_usuarios_resueltos_no_enlaza_ni_consulta(): void
    {
        User::factory()->create(['username' => 'ana_tenis']);

        $consultas = $this->contarConsultas(function () use (&$html) {
            $html = Markdown::toHtml('Hola @ana_tenis');
            Markdown::excerpt('Hola @ana_tenis');
            Menciones::resolver(['Texto sin ninguna arroba', null]);
        });

        $this->assertSame(0, $consultas);
        $this->assertStringNotContainsString('class="mention"', $html);
    }

    public function test_el_render_no_abre_la_puerta_a_xss(): void
    {
        User::factory()->create(['username' => 'ana_tenis']);
        $texto = '@ana_tenis<script>alert(1)</script> "@ana_tenis" <img src=x onerror=alert(2)> @ana_tenis"onmouseover="x';

        $markdown = Markdown::toHtml($texto, Menciones::resolver([$texto]));
        $plano = (string) Menciones::enlazarTexto($texto, Menciones::resolver([$texto]));

        foreach ([$markdown, $plano] as $html) {
            $this->assertStringNotContainsString('<script>', $html);
            $this->assertStringNotContainsString('<img', $html);
            // Puede quedar como texto, pero nunca como atributo de una etiqueta
            $this->assertDoesNotMatchRegularExpression('/<[^>]*\sonmouseover\s*=/i', $html);
            $this->assertStringContainsString('class="mention">@ana_tenis</a>', $html);
        }
        $this->assertStringContainsString('&lt;script&gt;', $plano);
    }

    public function test_los_comentarios_se_pintan_escapados_con_sus_menciones(): void
    {
        $ana = User::factory()->create(['username' => 'ana_tenis']);
        $post = $this->postDe(User::factory()->create());
        $comentario = $this->comentarioDe(User::factory()->create(), $post);
        $comentario->forceFill(['content' => "Bien jugado @ana_tenis <b>sí</b>\nY @Ana_Tenis otra vez"])->save();

        $html = $this->get(route('post.show', $post->post_id))->assertOk()->getContent();

        // El nombre se enlaza tal cual es, aunque se escriba con otras mayúsculas
        $this->assertSame(2, substr_count($html, 'href="'.route('users.show', 'ana_tenis').'" class="mention">@ana_tenis</a>'));
        $this->assertStringContainsString('&lt;b&gt;sí&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>sí</b>', $html);
        $this->assertNotNull($ana);
    }

    // ——— Avisos ———

    public function test_publicar_un_post_avisa_a_los_mencionados_una_sola_vez(): void
    {
        $autor = User::factory()->create(['username' => 'cronista']);
        $ana = User::factory()->create(['username' => 'ana_tenis']);
        $luis = User::factory()->create(['username' => 'luis']);
        $categoria = Category::firstOrCreate(['name' => 'fútbol']);

        Livewire::actingAs($autor)->test(SendPost::class)
            ->set('form.category_id', $categoria->category_id)
            ->set('form.title', 'Derbi del sábado')
            ->set('form.content', 'Gracias @ana_tenis por las fotos, y @ANA_TENIS otra vez. Hola @cronista.')
            ->call('sendPost')
            ->assertHasNoErrors();

        $aviso = $this->avisos($ana)->sole();
        $this->assertSame('mention', $aviso->data['kind']);
        $this->assertSame('cronista te ha mencionado en «Derbi del sábado».', $aviso->data['message']);
        $this->assertNull($aviso->data['comment_id']);
        $this->assertCount(0, $this->avisos($luis));
        // A uno mismo, nunca
        $this->assertCount(0, $this->avisos($autor));

        // Editar sin cambiar la mención no repite el aviso; añadir a alguien le avisa a él
        $post = $autor->posts()->sole();
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->set('form.content', 'Gracias @ana_tenis por las fotos y a @luis por el balón.')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertCount(1, $this->avisos($ana));
        $this->assertCount(1, $this->avisos($luis));

        // Quitar la mención y volver a ponerla tampoco avisa otra vez
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post->fresh()])->set('form.content', 'Sin menciones.')->call('save');
        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post->fresh()])->set('form.content', 'Otra vez @luis.')->call('save');
        $this->assertCount(1, $this->avisos($luis));
    }

    public function test_un_comentario_avisa_con_enlace_a_ese_comentario(): void
    {
        $ana = User::factory()->create(['username' => 'ana_tenis']);
        $comentarista = User::factory()->create(['username' => 'comentarista']);
        $post = $this->postDe(User::factory()->create(), ['title' => 'Final de Copa']);

        Livewire::actingAs($comentarista)->test(SendComment::class, ['post' => $post])
            ->set('form.content', '¿Estuviste, @ana_tenis?')
            ->call('sendComment');

        $comentario = $post->comments()->sole();
        $aviso = $this->avisos($ana)->sole();
        $this->assertSame('comentarista te ha mencionado en un comentario de «Final de Copa».', $aviso->data['message']);
        $this->assertSame($comentario->comment_id, $aviso->data['comment_id']);
        $this->assertSame(route('post.show', $post->post_id).'#comentario-'.$comentario->comment_id, $aviso->data['url']);

        // La campana lleva hasta el comentario
        $this->actingAs($ana)->get(route('notifications.redirect', $aviso->id))
            ->assertRedirect(route('post.show', $post->post_id).'#comentario-'.$comentario->comment_id);

        // Editar el comentario no repite el aviso
        Livewire::actingAs($comentarista)->test(CommentBody::class, ['comment' => $comentario])
            ->call('startEditing')
            ->set('form.content', 'Editado: ¿estuviste, @ana_tenis?')
            ->call('save')
            ->assertSeeHtml('class="mention">@ana_tenis</a>');
        $this->assertCount(1, $this->avisos($ana));
    }

    public function test_no_avisa_a_baneados_ni_a_usuarios_que_no_existen_y_como_mucho_a_cinco(): void
    {
        $autor = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $baneado = User::factory()->create(['username' => 'baneado']);
        Sanction::create(['user_id' => $baneado->id, 'moderator_id' => $admin->id, 'sanction_type' => 'BAN', 'reason' => 'Spam']);
        $usuarios = collect(range(1, 6))->map(fn ($i) => User::factory()->create(['username' => "jugador_{$i}"]));

        $post = $this->postDe($autor, ['content' => '@baneado @fantasma @jugador_1 @jugador_2 @jugador_3 @jugador_4 @jugador_5 @jugador_6']);
        $avisados = app(NotifyMentions::class)->handle($post, $autor);

        // Las cinco primeras menciones: baneado, fantasma y jugador_1-3 (solo avisan los tres que valen)
        $this->assertSame(['jugador_1', 'jugador_2', 'jugador_3'], $avisados);
        $this->assertCount(0, $this->avisos($baneado));
        $this->assertCount(0, $this->avisos($usuarios[3]));
    }

    public function test_dos_guardados_a_la_vez_avisan_una_sola_vez(): void
    {
        $autor = User::factory()->create();
        $ana = User::factory()->create(['username' => 'ana_tenis']);
        $post = $this->postDe($autor, ['content' => 'Hola @ana_tenis']);

        // La segunda llamada choca con la clave única de `mentions` y no avisa
        app(NotifyMentions::class)->handle($post, $autor);
        app(NotifyMentions::class)->handle($post, $autor);

        $this->assertSame(1, Mention::count());
        $this->assertCount(1, $this->avisos($ana));
    }

    // ——— Limpieza ———

    public function test_borrar_el_contenido_borra_sus_menciones_y_sus_avisos(): void
    {
        $autor = User::factory()->create();
        $ana = User::factory()->create(['username' => 'ana_tenis']);
        $post = $this->postDe($autor, ['content' => 'Hola @ana_tenis']);
        app(NotifyMentions::class)->handle($post, $autor);

        $otro = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $otro);
        $comentario->forceFill(['content' => 'Y aquí @ana_tenis'])->save();
        app(NotifyMentions::class)->handle($comentario, $autor);

        $this->assertSame(2, Mention::count());
        $this->assertCount(2, $this->avisos($ana));

        $comentario->delete();
        $this->assertSame(1, Mention::count());
        $this->assertCount(1, $this->avisos($ana));

        $post->delete();
        $this->assertSame(0, Mention::count());
        $this->assertCount(0, $this->avisos($ana));
    }

    // ——— Rendimiento ———

    public function test_el_detalle_resuelve_las_menciones_de_todos_los_comentarios_en_una_consulta(): void
    {
        $lector = User::factory()->create();
        $post = $this->postDe(User::factory()->create(['username' => 'autora']), ['content' => 'Con @autora']);
        // Uno de partida: sin comentarios no se cargan sus autores y la cuenta no sería comparable
        $this->comentarioDe(User::factory()->create(), $post)->forceFill(['content' => 'Hola @autora'])->save();

        $this->assertConsultasNoCrecen(
            fn () => $this->actingAs($lector)->get(route('post.show', $post->post_id))->assertOk(),
            function () use ($post) {
                foreach (range(1, 6) as $i) {
                    $mencionado = User::factory()->create(['username' => "vecino_{$i}"]);
                    $comentario = $this->comentarioDe(User::factory()->create(), $post);
                    $comentario->forceFill(['content' => "Saludos a @{$mencionado->username} y a @autora"])->save();
                }
            },
        );
    }
}
