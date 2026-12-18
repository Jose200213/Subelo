<?php

namespace Tests\Feature;

use App\Actions\Confirmations\TogglePostConfirmation;
use App\Actions\Follows\FollowUser;
use App\Actions\Mentions\NotifyMentions;
use App\Actions\Signups\SignUpForPost;
use App\Livewire\DeleteItem;
use App\Livewire\SendComment;
use App\Livewire\VoteButton;
use App\Models\Follow;
use App\Models\Mention;
use App\Models\PostConfirmation;
use App\Models\PostSignup;
use App\Models\Report;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\CommentVoted;
use App\Notifications\NewReport;
use App\Notifications\PostCommented;
use App\Notifications\PostVerified;
use App\Notifications\PostVoted;
use App\Notifications\UserMentioned;
use App\Support\Limpieza;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// S9: al borrar un usuario o un post no deben quedar votos ni notificaciones huérfanos
class BorradoEnCascadaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    public function test_borrar_un_usuario_limpia_sus_votos_y_notificaciones(): void
    {
        $borrado = User::factory()->create();
        $otro = User::factory()->create();
        $postBorrado = $this->postDe($borrado);
        $comentarioEnSuPost = $this->comentarioDe($otro, $postBorrado);
        $postOtro = $this->postDe($otro);
        $comentarioBorrado = $this->comentarioDe($borrado, $postOtro);

        $this->votoDe($otro, $postBorrado);          // voto ajeno a su post
        $this->votoDe($otro, $comentarioEnSuPost);   // voto a un comentario de su post
        $this->votoDe($otro, $comentarioBorrado);    // voto a su comentario
        $this->votoDe($borrado, $postOtro);          // voto suyo
        $this->votoDe($otro, $postOtro);             // este debe quedarse

        $otro->notify(new PostCommented($comentarioBorrado));
        $borrado->notify(new PostCommented($comentarioEnSuPost));

        $borrado->delete();

        $this->assertSame(1, Vote::count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_borrar_un_post_limpia_votos_de_sus_comentarios_y_sus_notificaciones(): void
    {
        $autor = User::factory()->create();
        $otro = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($otro, $post);
        $votoAlPost = $this->votoDe($otro, $post);
        $this->votoDe($autor, $comentario);
        $autor->notify(new PostVoted($votoAlPost));

        $post->delete();

        $this->assertSame(0, Vote::count());
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_borrar_un_usuario_limpia_las_notificaciones_que_otros_recibieron_por_sus_votos(): void
    {
        $borrado = User::factory()->create();
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);

        // Votos reales desde la interfaz: generan PostVoted y CommentVoted
        Livewire::actingAs($borrado)->test(VoteButton::class, ['item' => $post])->call('voteItem');
        Livewire::actingAs($borrado)->test(VoteButton::class, ['item' => $comentario])->call('voteItem');
        $this->assertSame(1, $autor->notifications()->where('type', PostVoted::class)->count());
        $this->assertSame(1, $autor->notifications()->where('type', CommentVoted::class)->count());

        $borrado->delete();

        $this->assertSame(0, $autor->notifications()->count());
        $this->assertNotNull($post->fresh());
    }

    public function test_borrar_un_comentario_suelto_limpia_sus_votos_y_notificaciones(): void
    {
        $autorPost = User::factory()->create();
        $autorComentario = User::factory()->create();
        $votante = User::factory()->create();
        $post = $this->postDe($autorPost);

        Livewire::actingAs($autorComentario)
            ->test(SendComment::class, ['post' => $post])
            ->set('form.content', 'Hola')
            ->call('sendComment');
        $comentario = $post->comments()->first();
        Livewire::actingAs($votante)->test(VoteButton::class, ['item' => $comentario])->call('voteItem');
        $this->assertSame(1, $autorPost->notifications()->count());
        $this->assertSame(1, $autorComentario->notifications()->count());

        $comentario->delete();

        $this->assertSame(0, Vote::count());
        $this->assertSame(0, $autorPost->notifications()->count());
        $this->assertSame(0, $autorComentario->notifications()->count());
        $this->assertNotNull($post->fresh());
    }

    public function test_borrar_un_usuario_limpia_los_reportes_sobre_su_contenido_y_sus_avisos(): void
    {
        $borrado = User::factory()->create();
        $moderador = User::factory()->moderator()->create();
        $denunciante = User::factory()->create();
        $post = $this->postDe($borrado);
        $comentario = $this->comentarioDe($borrado, $this->postDe($denunciante));

        foreach ([['POST', $post->post_id], ['COMMENT', $comentario->comment_id]] as [$tipo, $id]) {
            $reporte = Report::create(['reporter_id' => $denunciante->id, 'reportable_type' => $tipo, 'reportable_id' => $id, 'reason' => 'Spam']);
            $moderador->notify(new NewReport($reporte));
        }
        // Y un reporte que hizo él, con su aviso
        $suyo = Report::create(['reporter_id' => $borrado->id, 'reportable_type' => 'POST', 'reportable_id' => $comentario->post_id, 'reason' => 'Spam']);
        $moderador->notify(new NewReport($suyo));
        $this->assertSame(3, $moderador->notifications()->count());

        $borrado->delete();

        $this->assertSame(0, Report::count());
        $this->assertSame(0, $moderador->notifications()->count());
    }

    public function test_borrar_un_usuario_cuesta_las_mismas_consultas_tenga_lo_que_tenga(): void
    {
        $crearConContenido = function (int $posts) {
            $usuario = User::factory()->create();
            $otro = User::factory()->create();
            for ($i = 0; $i < $posts; $i++) {
                $post = $this->postDe($usuario);
                $this->votoDe($otro, $this->comentarioDe($otro, $post));
                $this->votoDe($otro, $post);
                $this->votoDe($usuario, $this->postDe($otro));
                $this->comentarioDe($usuario, $this->postDe($otro));
            }

            return $usuario;
        };

        $poco = $crearConContenido(1);
        $mucho = $crearConContenido(8);

        $consultasPoco = $this->contarConsultas(fn () => $poco->delete());
        $consultasMucho = $this->contarConsultas(fn () => $mucho->delete());

        // Antes eran varias consultas por cada post y comentario (y una pasada por los avisos cada vez)
        $this->assertSame($consultasPoco, $consultasMucho);
        $this->assertSame(0, Vote::whereIn('user_id', [$poco->id, $mucho->id])->count());
    }

    public function test_una_limpieza_sin_nada_que_borrar_no_toca_los_avisos(): void
    {
        $autor = User::factory()->create();
        $autor->notify(new PostVoted($this->votoDe(User::factory()->create(), $this->postDe($autor))));

        Limpieza::contenido([], []);

        $this->assertSame(1, DB::table('notifications')->count());
    }

    public function test_el_admin_al_borrar_un_usuario_tambien_borra_su_foto_de_perfil(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $usuario = User::factory()->create(['profile_photo_path' => 'profile-photos/foto.png']);
        Storage::disk('public')->put('profile-photos/foto.png', 'imagen');

        Livewire::actingAs($admin)
            ->test(DeleteItem::class, ['type' => 'user', 'userId' => $usuario->id])
            ->call('deleteItem')
            ->assertRedirect(route('admin-panel'));

        $this->assertNull($usuario->fresh());
        Storage::disk('public')->assertMissing('profile-photos/foto.png');
    }

    // ——— Tablas de comunidad (menciones, confirmaciones, seguidores y plazas) ———

    public function test_borrar_un_usuario_borra_sus_menciones_hechas_y_recibidas(): void
    {
        $autor = User::factory()->create();
        $mencionado = User::factory()->create(['username' => 'mencionado']);
        $otro = User::factory()->create(['username' => 'otro_vecino']);

        // El autor menciona en un post suyo y en un comentario en un post ajeno
        $suyo = $this->postDe($autor, ['content' => 'Hola @mencionado']);
        app(NotifyMentions::class)->handle($suyo, $autor);
        $ajeno = $this->postDe($otro);
        $comentario = $this->comentarioDe($autor, $ajeno);
        $comentario->forceFill(['content' => 'Y @mencionado también'])->save();
        app(NotifyMentions::class)->handle($comentario, $autor);
        // Y a él lo mencionan
        $deOtro = $this->postDe($otro, ['content' => 'Te leo, @mencionado']);
        app(NotifyMentions::class)->handle($deOtro, $otro);

        $this->assertSame(3, Mention::count());

        // Al borrar al autor se van las menciones de su contenido y los avisos que generaron
        $autor->delete();
        $this->assertSame(1, Mention::count());
        $this->assertSame(1, $mencionado->notifications()->where('type', UserMentioned::class)->count());

        // Al borrar al mencionado, la base de datos borra la que le quedaba
        $mencionado->delete();
        $this->assertSame(0, Mention::count());
    }

    public function test_borrar_un_post_o_un_usuario_borra_sus_confirmaciones_y_el_aviso_de_verificado(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $vecinos = User::factory()->count(3)->create();
        $vecinos->each(fn (User $vecino) => app(TogglePostConfirmation::class)->handle($post, $vecino));
        $this->assertSame(1, $autor->notifications()->where('type', PostVerified::class)->count());

        // Quien confirma se borra: su confirmación se va con él (cascada de la BD)
        $vecinos->first()->delete();
        $this->assertSame(2, PostConfirmation::count());

        // El post se borra: sus confirmaciones y el aviso de «Resultado verificado» también
        $post->delete();
        $this->assertSame(0, PostConfirmation::count());
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_borrar_un_usuario_borra_a_quien_sigue_y_quien_le_sigue(): void
    {
        $usuario = User::factory()->create();
        $fan = User::factory()->create();
        $idolo = User::factory()->create();
        $accion = app(FollowUser::class);
        $accion->follow($fan, $usuario);
        $accion->follow($usuario, $idolo);
        $accion->follow($fan, $idolo);

        $usuario->delete();

        // Solo queda la relación entre los otros dos
        $this->assertSame(1, Follow::count());
        $this->assertTrue(Follow::where('follower_id', $fan->id)->where('followed_id', $idolo->id)->exists());
    }

    public function test_borrar_un_post_faltan_jugadores_borra_sus_plazas_y_avisos(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'faltan-jugadores', 'slots' => 2]);
        User::factory()->count(2)->create()->each(fn (User $jugador) => app(SignUpForPost::class)->join($post, $jugador));
        $this->assertSame(3, $autor->notifications()->count());

        $post->delete();

        $this->assertSame(0, PostSignup::count());
        $this->assertSame(0, $autor->notifications()->count());
    }
}
