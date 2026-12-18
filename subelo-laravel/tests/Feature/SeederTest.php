<?php

namespace Tests\Feature;

use App\Livewire\AppealQueue;
use App\Livewire\PostList;
use App\Livewire\ReportQueue;
use App\Models\Appeal;
use App\Models\Comment;
use App\Models\Poll;
use App\Models\Post;
use App\Models\Province;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\Season;
use App\Models\SeasonResult;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\SeasonTrophy;
use App\Support\Mapa;
use App\Support\Temporada;
use App\Support\Temporadas;
use Database\Seeders\CanteraSeeder;
use Database\Seeders\CargaSeeder;
use Database\Seeders\CiudadesDemoSeeder;
use Database\Seeders\ComunidadSeeder;
use Database\Seeders\LigaNacionalSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function contar(): array
    {
        return [
            'users' => User::count(),
            'posts' => Post::count(),
            'comments' => Comment::count(),
            'votes' => Vote::count(),
            'reports' => Report::count(),
            'sanctions' => Sanction::count(),
            'appeals' => Appeal::count(),
            'bookmarks' => DB::table('bookmarks')->count(),
            'notifications' => DB::table('notifications')->count(),
        ];
    }

    public function test_el_seeder_crea_datos_de_demo_realistas(): void
    {
        $this->seed();

        // Las 6 cuentas de demo siguen ahí con sus roles
        $this->assertSame(6, User::whereIn('email', UserSeeder::SEEDED_EMAILS)->count());
        $this->assertSame('ADMIN', User::where('email', 'admin@admin.com')->value('role'));
        $this->assertSame(1, User::where('role', 'MODERATOR')->count());

        // 13 posts de demo (3 de bienvenida + 10 de ejemplo) + la comunidad generada + cantera + ciudades + liga nacional
        $this->assertSame(6 + ComunidadSeeder::USUARIOS + CanteraSeeder::cuentas() + CiudadesDemoSeeder::cuentas() + LigaNacionalSeeder::cuentas(), User::count());
        // La prueba de carga no entra en db:seed
        $this->assertSame(0, User::where('email', 'like', '%@'.CargaSeeder::DOMINIO)->count());
        $this->assertSame(13 + ComunidadSeeder::POSTS + CanteraSeeder::posts() + CiudadesDemoSeeder::posts() + LigaNacionalSeeder::posts(), Post::count());
        $this->assertGreaterThan(Post::count(), Comment::count());
        $this->assertGreaterThan(Post::count() * 6, Vote::count());

        // Ningún voto a uno mismo, ni a posts ni a comentarios: excluir los autovotos de la
        // reputación no cambia los puntos ni el reparto de niveles de la base sembrada
        $this->assertSame(0, Vote::where('type', 'POST')
            ->whereIn('object_id', fn ($q) => $q->select('post_id')->from('posts')->whereColumn('posts.user_id', 'votes.user_id'))
            ->count());
        $this->assertSame(0, Vote::where('type', 'COMMENT')
            ->whereIn('object_id', fn ($q) => $q->select('comment_id')->from('comments')->whereColumn('comments.user_id', 'votes.user_id'))
            ->count());
    }

    public function test_la_comunidad_generada_parece_real(): void
    {
        $this->seed();

        // Unas 20 páginas en el Inicio (demo, comunidad, cantera, ciudades y liga nacional)
        $this->assertSame((int) ceil(Post::count() / PostList::PER_PAGE), (int) ceil((13 + ComunidadSeeder::POSTS + CanteraSeeder::posts() + CiudadesDemoSeeder::posts() + LigaNacionalSeeder::posts()) / PostList::PER_PAGE));
        $this->assertGreaterThanOrEqual(18, (int) ceil(Post::count() / PostList::PER_PAGE));

        // Las 8 categorías con posts: las 5 clásicas, con la comunidad, de 15 en adelante; pádel,
        // running y otros deportes, con la cantera
        $porCategoria = Post::query()->join('categories', 'categories.category_id', '=', 'posts.category_id')
            ->selectRaw('categories.name as nombre, COUNT(*) as total')->groupBy('categories.name')->pluck('total', 'nombre');
        $this->assertCount(8, $porCategoria);
        $this->assertGreaterThanOrEqual(15, $porCategoria->only(['fútbol', 'baloncesto', 'tenis', 'balonmano', 'voleibol'])->min());
        $this->assertGreaterThanOrEqual(10, $porCategoria['pádel']);
        $this->assertGreaterThanOrEqual(10, $porCategoria['running']);
        $this->assertGreaterThanOrEqual(6, $porCategoria['otros deportes']);

        // Votos desiguales sin exagerar (en los posts generados): la mayoría con 2-8, algunos con 9-15
        // y nadie por encima de 25
        $votos = Post::forCards()
            ->whereHas('user', fn ($q) => $q->where('email', 'like', '%@'.ComunidadSeeder::DOMINIO))
            ->get()->pluck('votes_count')->map(fn ($n) => (int) $n);
        $this->assertGreaterThan(0.6, $votos->filter(fn ($n) => $n >= 2 && $n <= 8)->count() / $votos->count());
        $this->assertGreaterThan(5, $votos->filter(fn ($n) => $n >= 9 && $n <= 15)->count());
        $this->assertLessThanOrEqual(25, $votos->max());

        // Actividad variada: cuentas sin posts y cuentas con muchos
        $postsPorUsuario = User::withCount('posts')->pluck('posts_count');
        $this->assertGreaterThanOrEqual(10, $postsPorUsuario->filter(fn ($n) => $n === 0)->count());
        $this->assertGreaterThanOrEqual(8, $postsPorUsuario->max());

        // Fechas en las últimas ~8 semanas, nada en el futuro, y votos esta semana: hay MVP
        $this->assertTrue(Post::query()->min('creation_date') >= now()->subDays(ComunidadSeeder::DIAS + 1)->toDateTimeString());
        $this->assertSame(0, Post::where('creation_date', '>', now())->count() + Vote::where('vote_date', '>', now())->count());
        $this->assertNotNull(Post::mvpOfWeek());

        // Las cuentas generadas entran con la contraseña de demo
        $generada = User::where('email', 'like', '%@'.ComunidadSeeder::DOMINIO)->first();
        $this->assertTrue(Hash::check(UserSeeder::DEMO_PASSWORD, $generada->password));

        // Ningún username pasa de lo que permite el registro
        $this->assertLessThanOrEqual(30, User::pluck('username')->map(fn ($u) => mb_strlen($u))->max());
    }

    public function test_la_comunidad_es_reproducible(): void
    {
        // Se siembra dentro de una transacción que luego se deshace, y otra vez desde cero
        DB::beginTransaction();
        $this->seed();
        $titulos = Post::orderBy('post_id')->pluck('title')->all();
        $usuarios = User::orderBy('id')->pluck('username')->all();
        $votos = Vote::count();
        DB::rollBack();

        $this->assertSame(0, User::count());
        $this->seed();

        $this->assertSame($titulos, Post::orderBy('post_id')->pluck('title')->all());
        $this->assertSame($usuarios, User::orderBy('id')->pluck('username')->all());
        $this->assertSame($votos, Vote::count());
    }

    public function test_volver_a_sembrar_no_rehace_lo_borrado_de_la_comunidad(): void
    {
        $this->seed();
        $generado = Post::whereHas('user', fn ($q) => $q->where('email', 'like', '%@'.ComunidadSeeder::DOMINIO))->first();
        $generado->delete();
        $antes = $this->contar();

        $this->seed();

        $this->assertNull(Post::find($generado->post_id));
        $this->assertSame($antes, $this->contar());
    }

    public function test_cada_post_de_ejemplo_tiene_su_categoria(): void
    {
        $this->seed();

        $esperado = [
            'Tarde de remontada en El Olivar' => 'fútbol',
            'Emoción escolar en San Ignacio' => 'baloncesto',
            'Jornada de apertura y clínica formativa' => 'tenis',
            'Torneo al atardecer en La Concha' => 'voleibol',
            'Encuentro vecinal en el Parque Central' => 'balonmano',
            'Triunfo agónico en la Liga Vecinal' => 'fútbol',
            'Encuentro solidario en el Polideportivo Central' => 'voleibol',
            'Liga Interbarrios arranca mañana' => 'balonmano',
        ];

        foreach ($esperado as $titulo => $categoria) {
            $post = Post::with('category')->where('title', $titulo)->first();
            $this->assertNotNull($post, "Falta el post «{$titulo}»");
            $this->assertSame($categoria, $post->category->name, $titulo);
        }

        // El contenido es el Markdown del archivo, sin la línea del título
        $post = Post::where('title', 'Tarde de remontada en El Olivar')->first();
        $this->assertStringStartsWith('**🗓 Fecha:**', $post->content);
        $this->assertStringContainsString('### Resumen', $post->content);
        $this->assertStringNotContainsString('## Baloncesto', $post->content);
    }

    public function test_se_puede_ejecutar_dos_veces_sin_duplicar(): void
    {
        $this->seed();
        $primeraVez = $this->contar();

        $this->seed();

        $this->assertSame($primeraVez, $this->contar());
    }

    public function test_la_moderacion_de_demo_deja_los_paneles_con_vida(): void
    {
        $this->seed();
        $usuario = fn (string $username) => User::where('username', $username)->sole();

        // Cinco reportes pendientes de posts y comentarios: cuatro de usuarios USER y uno sobre
        // un post de la moderadora (ese solo lo gestiona el admin). Ninguno de uno mismo.
        $reportes = Report::pending()->with('reportable.user')->get();
        $this->assertCount(5, $reportes);
        $this->assertSame(['COMMENT', 'COMMENT', 'COMMENT', 'POST', 'POST'], $reportes->pluck('reportable_type')->sort()->values()->all());
        $this->assertSame(['MODERATOR', 'USER', 'USER', 'USER', 'USER'], $reportes->map(fn ($r) => $r->contentAuthor()->role)->sort()->values()->all());
        foreach ($reportes as $reporte) {
            $this->assertNotSame($reporte->reporter_id, $reporte->contentAuthor()->id);
            $this->assertTrue($reporte->created_at->isPast());
        }

        // Y dos resueltos: uno aceptado por la moderadora y otro rechazado por el admin
        $aceptado = Report::where('status', 'ACCEPTED')->sole();
        $this->assertSame($usuario('lucia_ferrer')->id, $aceptado->resolved_by);
        $this->assertTrue($aceptado->resolved_at->greaterThan($aceptado->created_at));
        $this->assertNotNull($aceptado->reportable, 'El aceptado conserva el contenido (se resolvió con un aviso).');
        $rechazado = Report::where('status', 'REJECTED')->sole();
        $this->assertSame($usuario('admin')->id, $rechazado->resolved_by);
        $this->assertTrue($rechazado->resolved_at->greaterThan($rechazado->created_at));

        // pablo_voley: suspendido ahora, con una apelación pendiente posterior a la sanción
        $pablo = $usuario('pablo_voley');
        $suspension = $pablo->activeSuspension();
        $this->assertNotNull($suspension);
        $this->assertSame($usuario('admin')->id, $suspension->moderator_id);
        $apelacion = $suspension->appeal;
        $this->assertSame('PENDING', $apelacion->status);
        $this->assertTrue($apelacion->created_at->between($suspension->created_at, now()));
        $this->assertGreaterThanOrEqual(Appeal::MESSAGE_MIN, mb_strlen($apelacion->message));

        // irene_balonmano: una suspensión antigua, levantada por el admin antes de terminar
        $levantada = Sanction::where('user_id', $usuario('irene_balonmano')->id)->sole();
        $this->assertSame('Levantada', $levantada->statusLabel());
        $this->assertSame($usuario('lucia_ferrer')->id, $levantada->moderator_id);
        $this->assertSame($usuario('admin')->id, $levantada->revoked_by);
        $this->assertTrue($levantada->revoked_at->between($levantada->created_at, $levantada->expires_at));
        $this->assertTrue($usuario('irene_balonmano')->canParticipate());

        // El historial: aviso a marcos por el reporte aceptado, baneo por error levantado a las dos
        // horas y una suspensión antigua y terminada de pablo con su apelación rechazada
        $marcos = $usuario('marcos_basket');
        $this->assertSame(['BAN', 'WARNING'], Sanction::where('user_id', $marcos->id)->orderBy('sanction_type')->pluck('sanction_type')->all());
        $baneo = Sanction::where('user_id', $marcos->id)->where('sanction_type', 'BAN')->sole();
        $this->assertSame('Levantada', $baneo->statusLabel());
        $this->assertTrue($marcos->canParticipate());
        $aviso = Sanction::where('user_id', $marcos->id)->where('sanction_type', 'WARNING')->sole();
        $this->assertTrue($aviso->created_at->equalTo($aceptado->resolved_at));

        $antigua = Sanction::where('user_id', $pablo->id)->whereKeyNot($suspension->id)->sole();
        $this->assertSame('Terminada', $antigua->statusLabel());
        $this->assertSame('REJECTED', $antigua->appeal->status);
        $this->assertNotSame($antigua->moderator_id, $antigua->appeal->resolved_by, 'Quien impuso la sanción no resuelve su apelación.');
        $this->assertTrue($antigua->appeal->resolved_at->between($antigua->created_at, $antigua->expires_at));

        // La suspensión levantada de irene llevaba una apelación, cerrada como aceptada al levantarla
        $this->assertSame('ACCEPTED', $levantada->appeal->status);
        $this->assertSame(Appeal::NOTE_LIFTED, $levantada->appeal->resolution_note);
        $this->assertTrue($levantada->appeal->resolved_at->equalTo($levantada->revoked_at));

        // Las apelaciones, en sus tres estados
        $this->assertSame(['ACCEPTED', 'PENDING', 'REJECTED'], Appeal::orderBy('status')->pluck('status')->all());

        // Cinco sanciones; en vigor solo la suspensión de pablo y el aviso a marcos (un aviso no
        // caduca ni impide participar): solo pablo está fuera del juego
        $this->assertSame(5, Sanction::count());
        $this->assertSame(['SUSPENSION', 'WARNING'], Sanction::active()->orderBy('sanction_type')->pluck('sanction_type')->all());
        $this->assertSame(['pablo_voley'], User::all()->reject->canParticipate()->pluck('username')->all());

        // Las colas lo muestran: la moderadora ve los cuatro reportes de usuarios (el del post de
        // otra moderadora es solo del admin) y puede resolver la apelación
        $lucia = $usuario('lucia_ferrer');
        Livewire::actingAs($lucia)->test(ReportQueue::class)->assertSee('Total: 4 reportes');
        Livewire::actingAs($usuario('admin'))->test(ReportQueue::class)->assertSee('Total: 5 reportes');
        Livewire::actingAs($lucia)->test(AppealQueue::class)
            ->assertSee('pablo_voley')
            ->assertSee('wire:click="open('.$apelacion->id.', true)"', false);
        $this->assertTrue($usuario('admin')->can('resolve', $apelacion));

        // Y pablo ve su aviso de suspensión con la apelación enviada
        $this->actingAs($pablo)->get(route('homepage'))
            ->assertSee('Tu cuenta está suspendida')
            ->assertSee('data-appeal-status="PENDING"', false);
    }

    public function test_la_moderacion_de_demo_no_deshace_lo_resuelto_al_volver_a_sembrar(): void
    {
        $this->seed();
        Report::query()->update(['status' => 'REJECTED']);
        Appeal::query()->update(['status' => 'REJECTED']);

        $this->seed();

        $this->assertSame(0, Report::pending()->count());
        $this->assertSame(0, Appeal::pending()->count());
        $this->assertSame(7, Report::count());
        $this->assertSame(3, Appeal::count());
        $this->assertSame(5, Sanction::count());
    }

    public function test_el_historial_de_moderacion_no_reporta_otra_cosa_si_se_borra_lo_reportado(): void
    {
        $this->seed();
        $antes = Report::count();

        // Un moderador acepta un reporte borrando el contenido: con él se van sus reportes
        Report::pending()->get()->each(fn (Report $reporte) => $reporte->reportable?->delete());
        $this->assertLessThan($antes, Report::count());
        $despues = Report::count();

        $this->seed();

        $this->assertSame($despues, Report::count(), 'Volver a sembrar no debe reportar otro contenido en su lugar.');
    }

    public function test_no_vota_ni_comenta_en_nombre_de_usuarios_reales(): void
    {
        $real = User::factory()->create();
        $postReal = Post::create([
            'title' => 'Post de un usuario real',
            'content' => 'x',
            'user_id' => $real->id,
            'creation_date' => now(),
        ]);

        $this->seed();

        $this->assertSame(0, $real->votes()->count() + $real->comments()->count());
        $this->assertSame(0, $postReal->votes()->count() + $postReal->comments()->count());
    }

    public function test_no_falla_si_el_admin_ya_existe(): void
    {
        User::factory()->admin()->create(['email' => 'admin@admin.com', 'username' => 'admin']);

        $this->seed();

        $this->assertSame(1, User::where('email', 'admin@admin.com')->count());
    }

    // ——— La cantera (CanteraSeeder). Al final de la clase: el test de
    // reproducibilidad de la comunidad es sensible a lo que se siembra antes en el mismo proceso ———

    public function test_la_cantera_pone_a_prueba_las_funciones_del_rediseno(): void
    {
        $this->seed();

        $cantera = User::where('email', 'like', '%@'.CanteraSeeder::DOMINIO)->pluck('id');
        $this->assertCount(CanteraSeeder::cuentas(), $cantera);
        $posts = Post::forCards()->whereIn('user_id', $cantera)->get();

        // Tipos «Qué buscas» repartidos y plazas solo en «Faltan jugadores»
        $this->assertEqualsCanonicalizing(array_keys(Post::KINDS), $posts->pluck('kind')->unique()->values()->all());
        $this->assertTrue($posts->where('kind', '!=', Post::KIND_SIGNUPS)->every(fn ($p) => $p->slots === null));

        // Convocatorias: alguna completa y alguna a medias, nunca por encima de sus plazas
        $convocatorias = $posts->where('kind', Post::KIND_SIGNUPS);
        $this->assertTrue($convocatorias->every(fn ($p) => $p->signups_count <= $p->slots));
        $this->assertTrue($convocatorias->contains(fn ($p) => $p->slotsLeft() === 0));
        $this->assertTrue($convocatorias->contains(fn ($p) => $p->slotsLeft() > 0 && $p->signups_count > 0));

        // «Resultado verificado» y confirmaciones solo en crónicas; verified_at donde hay 3 o más
        $this->assertGreaterThanOrEqual(3, $posts->filter->isVerified()->count());
        $this->assertTrue($posts->where('kind', '!=', Post::DEFAULT_KIND)->every(fn ($p) => $p->confirmations_count === 0));
        $this->assertTrue($posts->filter->isVerified()->every(fn ($p) => $p->verified_at !== null));
        $this->assertTrue($posts->filter(fn ($p) => $p->confirmations_count > 0 && $p->confirmations_count < Post::CONFIRMATIONS_TO_VERIFY)->isNotEmpty());

        // Menciones, destacados (uno por post como mucho) y seguidores (también de marcos y ana)
        $this->assertGreaterThan(0, DB::table('mentions')->where('mentionable_type', 'POST')->count());
        $this->assertGreaterThan(0, DB::table('mentions')->where('mentionable_type', 'COMMENT')->count());
        $this->assertGreaterThanOrEqual(3, Comment::whereNotNull('pinned_at')->count());
        $this->assertSame(0, Comment::whereNotNull('pinned_at')->groupBy('post_id')->havingRaw('COUNT(*) > 1')->count());
        $this->assertGreaterThan(0, DB::table('follows')->where('follower_id', User::where('email', 'marcos@subelo.test')->value('id'))->count());

        // Nada a uno mismo y ningún aviso generado por la siembra
        $this->assertSame(0, DB::table('follows')->whereColumn('follower_id', 'followed_id')->count());
        $this->assertSame(0, DB::table('post_signups')->join('posts', 'posts.post_id', '=', 'post_signups.post_id')->whereColumn('posts.user_id', 'post_signups.user_id')->count());
        $this->assertSame(0, DB::table('notifications')->whereIn('notifiable_id', $cantera)->count());

        // Las cuentas nuevas entran con la contraseña de demo
        $this->assertTrue(Hash::check(UserSeeder::DEMO_PASSWORD, User::whereIn('id', $cantera)->first()->password));
    }

    public function test_la_cantera_no_se_siembra_dos_veces(): void
    {
        $this->seed();
        $posts = Post::count();
        $seguidores = DB::table('follows')->count();

        $this->seed(CanteraSeeder::class);

        $this->assertSame($posts, Post::count());
        $this->assertSame($seguidores, DB::table('follows')->count());
    }

    public function test_las_convocatorias_de_la_cantera_piden_lo_que_dice_su_titulo(): void
    {
        $convocatorias = array_filter(
            (require database_path('seeders/data/cantera.php'))['posts'],
            fn (array $post) => $post['kind'] === Post::KIND_SIGNUPS,
        );

        $this->assertNotEmpty($convocatorias);
        foreach ($convocatorias as $post) {
            $this->assertMatchesRegularExpression('/(?:faltan|buscamos) (\d+)/iu', $post['titulo']);
            preg_match('/(?:faltan|buscamos) (\d+)/iu', $post['titulo'], $cifra);
            $this->assertSame((int) $cifra[1], $post['plazas'], $post['titulo']);
            $this->assertLessThanOrEqual($post['plazas'], $post['apuntados'], $post['titulo']);
        }
    }

    public function test_la_cantera_siembra_hilos_hasta_el_ultimo_nivel(): void
    {
        $this->seed(CanteraSeeder::class);

        $respuestas = Comment::whereNotNull('parent_id')->get();
        $this->assertGreaterThan(0, $respuestas->count());
        $this->assertTrue($respuestas->every(fn (Comment $c) => $c->post_id === $c->parent->post_id));
        $this->assertSame(Comment::MAX_DEPTH, $respuestas->max(fn (Comment $c) => $c->depth()));
        $this->assertSame(0, Comment::whereNotNull('parent_id')->whereNotNull('pinned_at')->count());
    }

    public function test_la_cantera_completa_los_hilos_de_una_base_sembrada_antes_sin_duplicar(): void
    {
        $this->seed(CanteraSeeder::class);
        $respuestas = Comment::whereNotNull('parent_id')->count();
        $comentarios = Comment::count();

        // Una base sembrada antes de los hilos: sin respuestas (y un comentario borrado desde la web)
        Comment::whereNotNull('parent_id')->delete();
        $borrado = Comment::whereHas('post', fn ($q) => $q->where('title', '¿Por 3 o por 4? Abrimos el debate'))
            ->orderBy('comment_id')->first();
        $borrado->delete();

        $this->seed(CanteraSeeder::class);
        $completados = Comment::count();
        $this->seed(CanteraSeeder::class);

        // Vuelven las respuestas (menos la que colgaba del borrado), sin rehacer el borrado ni duplicar
        $this->assertSame($completados, Comment::count());
        $this->assertSame($comentarios - 2, $completados);
        $this->assertSame($respuestas - 1, Comment::whereNotNull('parent_id')->count());
        $this->assertNull(Comment::where('user_id', $borrado->user_id)->where('content', $borrado->content)->first());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_las_convocatorias_de_la_cantera_tienen_fecha_y_lugar(): void
    {
        $this->seed(CanteraSeeder::class);

        $convocatorias = Post::where('kind', Post::KIND_SIGNUPS)->get();
        $this->assertCount(4, $convocatorias);
        $this->assertTrue($convocatorias->every(fn (Post $post) => $post->match_at !== null && filled($post->location)));
        // Tres por jugar y una ya jugada (fechas relativas al momento de sembrar)
        $this->assertSame(3, $convocatorias->filter(fn (Post $post) => $post->match_at->isFuture())->count());
        $this->assertSame(1, $convocatorias->filter(fn (Post $post) => $post->isPlayed())->count());
        $this->assertSame(0, DB::table('notifications')->count());
    }

    public function test_la_cantera_da_fecha_a_las_convocatorias_de_una_base_sembrada_antes(): void
    {
        $this->seed(CanteraSeeder::class);
        $posts = Post::count();

        // Base sembrada antes del calendario: convocatorias sin fecha; una ya tenía otra fecha a mano
        Post::where('kind', Post::KIND_SIGNUPS)->update(['match_at' => null, 'location' => null]);
        $mano = Post::where('kind', Post::KIND_SIGNUPS)->orderBy('post_id')->first();
        $mano->forceFill(['match_at' => now()->addMonth()->startOfHour(), 'location' => 'Puesto a mano'])->save();

        $this->seed(CanteraSeeder::class);

        $this->assertSame($posts, Post::count());
        $this->assertSame(0, Post::where('kind', Post::KIND_SIGNUPS)->whereNull('match_at')->count());
        $this->assertSame('Puesto a mano', $mano->fresh()->location);
    }

    public function test_la_cantera_siembra_encuestas_abiertas_cerradas_y_sin_votos(): void
    {
        $this->seed();

        $encuestas = Poll::with('options')->withCount('votes')->get();
        $this->assertCount(7 + LigaNacionalSeeder::encuestas(), $encuestas);
        $this->assertSame(1, $encuestas->filter->isClosed()->count());
        $this->assertSame(1, $encuestas->where('votes_count', 0)->count());
        $this->assertTrue($encuestas->every(fn (Poll $poll) => $poll->options->count() >= Poll::MIN_OPTIONS
            && $poll->options->count() <= Poll::MAX_OPTIONS));
        // Repartidas por los cuatro tipos de post (crónica, debate, faltan jugadores y busco rival)
        $tipos = Post::whereIn('post_id', $encuestas->pluck('post_id'))->pluck('kind')->unique()->values()->all();
        $this->assertEqualsCanonicalizing(array_keys(Post::KINDS), $tipos);

        // Solo votan cuentas de demo (cantera y liga), una vez por encuesta, y sin avisos
        $votantes = User::whereIn('id', DB::table('poll_votes')->pluck('user_id'))->pluck('email');
        $this->assertTrue($votantes->every(fn (string $email) => str_ends_with($email, '@'.CanteraSeeder::DOMINIO)
            || str_ends_with($email, '@'.LigaNacionalSeeder::DOMINIO)));
        $this->assertSame(0, DB::table('notifications')->where('type', 'like', '%Poll%')->count());
    }

    public function test_la_cantera_completa_las_encuestas_de_una_base_sembrada_antes_sin_duplicar(): void
    {
        $this->seed(CanteraSeeder::class);
        $votos = DB::table('poll_votes')->count();

        // Base sembrada antes de ampliar encuestas: conserva una existente y faltan las demás
        $quedaUna = Poll::orderBy('id')->first();
        Poll::whereKeyNot($quedaUna->id)->get()->each->delete();

        $this->seed(CanteraSeeder::class);
        $this->seed(CanteraSeeder::class);

        $this->assertSame(7, Poll::count());
        $this->assertSame($votos, DB::table('poll_votes')->count());
        $this->assertTrue(Poll::whereKey($quedaUna->id)->exists());
    }

    public function test_la_demo_deja_cerradas_las_dos_temporadas_anteriores_con_su_podio_real(): void
    {
        $this->seed();

        $anterior = Temporada::actual()->anterior();
        $esperadas = [$anterior->anterior()->slug(), $anterior->slug()];
        $temporadas = Season::closed()->with('results')->orderBy('starts_at')->get();

        $this->assertSame($esperadas, $temporadas->map(fn (Season $s) => $s->temporada()->slug())->all());
        // El podio guardado es el de la consulta de temporadas (votos reales de ese mes)
        foreach ($temporadas as $season) {
            $this->assertSame(
                Temporadas::ranking($season->temporada(), 3)->pluck('id')->all(),
                $season->results->pluck('user_id')->all(),
            );
        }
        $this->assertGreaterThan(0, SeasonResult::count());
        // Sin avisos y sin repetir al volver a sembrar
        $this->assertSame(0, DB::table('notifications')->where('type', SeasonTrophy::class)->count());

        $resultados = SeasonResult::count();
        $this->seed(CanteraSeeder::class);
        $this->assertSame(2, Season::count());
        $this->assertSame($resultados, SeasonResult::count());
    }

    public function test_la_liga_nacional_siembra_actividad_coherente_por_espana_y_es_idempotente(): void
    {
        $this->seed();

        // Ninguna cuenta de demo queda sin provincia
        $this->assertSame(0, User::whereNull('province_id')->count());

        $ligaUsers = User::where('email', 'like', '%@'.LigaNacionalSeeder::DOMINIO)->pluck('id');
        $this->assertCount(LigaNacionalSeeder::cuentas(), $ligaUsers);

        $postsLiga = Post::with('province')->withCount('comments')->whereIn('user_id', $ligaUsers)->get();
        $this->assertCount(LigaNacionalSeeder::posts(), $postsLiga);

        // Todos los títulos de la liga son distintos y ninguno usa la plantilla repetitiva antigua
        $this->assertSame($postsLiga->count(), $postsLiga->pluck('title')->unique()->count());
        foreach ($postsLiga as $post) {
            $this->assertStringNotContainsString('**Lo mejor:**', $post->content);
            $this->assertStringNotContainsString('**Para la próxima:**', $post->content);
        }

        // Toda convocatoria y busco-rival tiene provincia; hay debates generales sin provincia («Toda España»)
        $this->assertSame(0, $postsLiga->whereIn('kind', Post::KINDS_REQUIRING_PROVINCE)->whereNull('province_id')->count());
        $generales = $postsLiga->whereNull('province_id');
        $this->assertCount(4, $generales);
        $this->assertTrue($generales->every(fn (Post $p) => $p->kind === 'debate'));

        // Cada post con provincia nombra su provincia, ciudad o instalación local
        $catalogo = require database_path('seeders/data/liga_nacional.php');
        foreach ($postsLiga->whereNotNull('province_id') as $post) {
            $info = $catalogo[$post->province->name] ?? null;
            $this->assertNotNull($info);
            $texto = $post->title.' '.$post->content;
            $coherente = str_contains($texto, $post->province->name)
                || collect($info['sitios'])->contains(function (string $s) use ($texto): bool {
                    $partes = array_map('trim', explode(',', $s));

                    return str_contains($texto, $s)
                        || str_contains($texto, $partes[0])
                        || (isset($partes[1]) && str_contains($texto, $partes[1]));
                });
            $this->assertTrue($coherente, "Texto incoherente en {$post->province->name}: {$post->title}");
        }

        // Debates calientes (6-10) con 10-30 comentarios, hilos hasta nivel 3 y menciones @usuario
        $debatesCalientes = $postsLiga->where('kind', 'debate')->filter(fn (Post $p) => $p->comments_count >= 10 && $p->comments_count <= 30);
        $this->assertGreaterThanOrEqual(6, $debatesCalientes->count());
        $this->assertLessThanOrEqual(10, $debatesCalientes->count());

        $idsCalientes = $debatesCalientes->pluck('post_id');
        $hayNivel3 = Comment::whereIn('post_id', $idsCalientes)
            ->whereNotNull('parent_id')
            ->whereHas('parent', fn ($q) => $q->whereNotNull('parent_id'))
            ->exists();
        $this->assertTrue($hayNivel3, 'Debe haber hilos de nivel 3 en los debates calientes.');
        $this->assertTrue(Comment::whereIn('post_id', $idsCalientes)->where('content', 'like', '%@%')->exists());

        // Variedad en crónicas: unas animadas (≥ 5 comentarios) y otras tranquilas (0-2)
        $cronicas = $postsLiga->where('kind', 'cronica');
        $this->assertGreaterThanOrEqual(10, $cronicas->filter(fn (Post $p) => $p->comments_count >= 5)->count());
        $this->assertGreaterThanOrEqual(10, $cronicas->filter(fn (Post $p) => $p->comments_count <= 2)->count());
        $this->assertGreaterThan(0, $cronicas->filter(fn (Post $p) => $p->comments_count === 0)->count());

        // Las 17 comunidades autónomas tienen actividad en el mapa (y se conserva contraste de tonos)
        $cifras = Mapa::cifras();
        $provsConActividad = collect($cifras)->pluck(0)->unique();
        $comunidadesActivas = Province::whereIn('id', $provsConActividad)->pluck('community')->unique();
        $this->assertGreaterThanOrEqual(17, $comunidadesActivas->count());
        $this->assertGreaterThanOrEqual(45, $provsConActividad->count());

        // Cero avisos generados a cuentas de la liga y volver a sembrar no duplica nada
        $this->assertSame(0, DB::table('notifications')->whereIn('notifiable_id', $ligaUsers)->count());
        $antes = $this->contar();
        $this->seed(LigaNacionalSeeder::class);
        $this->assertSame($antes, $this->contar());
    }

    public function test_un_debate_con_muchos_comentarios_en_hilos_no_lanza_consultas_n_mas_1(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor, ['kind' => 'debate', 'title' => 'Debate de rendimiento con hilos']);

        $anadirHilo = function (int $bloque) use ($post): void {
            $u1 = User::factory()->create();
            $u2 = User::factory()->create();
            $u3 = User::factory()->create();

            $raiz = $this->comentarioDe($u1, $post, ['content' => "Opinión principal {$bloque}"]);
            $n2 = $this->comentarioDe($u2, $post, ['parent_id' => $raiz->comment_id, 'content' => "Réplica {$bloque}"]);
            $this->comentarioDe($u3, $post, ['parent_id' => $n2->comment_id, 'content' => "Respuesta nivel 3 {$bloque}"]);
            $this->votoDe($u2, $raiz);
            $this->votoDe($u3, $n2);
        };

        // 3 comentarios iniciales → crece a 27 comentarios con hilos de 3 niveles y votos
        $anadirHilo(1);

        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('post.show', $post->post_id))->assertOk(),
            function () use ($anadirHilo): void {
                foreach (range(2, 9) as $b) {
                    $anadirHilo($b);
                }
            },
            maximo: 12,
        );
    }
}
