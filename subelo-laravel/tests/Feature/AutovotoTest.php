<?php

namespace Tests\Feature;

use App\Livewire\VoteButton;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;
use App\Notifications\LevelUp;
use App\Support\Reputacion;
use App\Support\ResumenJornada;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\TestCase;

// Votar lo propio se puede y el marcador lo cuenta (también «Más votados»), pero ese voto no
// suma reputación: ni puntos, ni nivel, ni ranking, ni medallas, ni MVP, ni Resumen de la jornada,
// ni avisos de subida de nivel. Autovoto = votes.user_id es el autor de lo votado.
class AutovotoTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function votar(User $votante, $item)
    {
        return Livewire::actingAs($votante)->test(VoteButton::class, ['item' => $item])->call('voteItem');
    }

    private function medallas(User $user): array
    {
        return array_column(Reputacion::de($user)->medallas(), 'obtenida', 'slug');
    }

    // ——— Se guarda y el marcador lo cuenta ———

    public function test_el_autovoto_a_un_post_se_guarda_y_sube_el_marcador_sin_avisar(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);

        $this->votar($autor, $post)
            ->assertSet('hasVoted', true)
            ->assertSet('votesCount', 1);

        $this->assertSame(1, $post->votes()->count());
        $this->assertSame(1, (int) Post::forCards()->find($post->post_id)->votes_count);
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_el_autovoto_a_un_comentario_se_guarda_y_sube_el_marcador_sin_avisar(): void
    {
        $autor = User::factory()->create();
        $comentario = $this->comentarioDe($autor, $this->postDe(User::factory()->create()));

        $this->votar($autor, $comentario)
            ->assertSet('hasVoted', true)
            ->assertSet('votesCount', 1);

        $this->assertSame(1, $comentario->votes()->count());
        $this->assertSame(0, $autor->notifications()->count());
    }

    public function test_mas_votados_sigue_contando_el_autovoto(): void
    {
        $autor = User::factory()->create();
        $propio = $this->postDe($autor, ['title' => 'Con autovoto']);
        $this->votoDe($autor, $propio);
        $this->votoDe(User::factory()->create(), $propio);
        $rival = $this->postDe(User::factory()->create(), ['title' => 'Un voto ajeno']);
        $this->votoDe(User::factory()->create(), $rival);

        $orden = Post::query()->orderByVotes()->get();

        $this->assertSame($propio->post_id, $orden->first()->post_id);
        $this->assertSame(2, (int) $orden->first()->total_votes);
    }

    // ——— No suma reputación ———

    public function test_el_autovoto_en_un_post_y_en_un_comentario_no_suma_puntos(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->votar($autor, $post);
        $this->votar($autor, $this->comentarioDe($autor, $post));

        $this->assertSame(0, Reputacion::de($autor)->puntos);
        $this->assertSame([$autor->id => 0], Reputacion::puntosDe([$autor->id]));
        $this->assertSame(0, $autor->votesReceivedCount());
        $this->assertSame('debutante', Reputacion::de($autor)->nivel()['slug']);
    }

    public function test_los_votos_de_otras_personas_si_suman_en_posts_y_comentarios(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->votar(User::factory()->create(), $post);
        $this->votar(User::factory()->create(), $this->comentarioDe($autor, $post));

        $this->assertSame(2, Reputacion::de($autor)->puntos);
        $this->assertSame(2, $autor->votesReceivedCount());
    }

    public function test_un_autovoto_mas_un_voto_ajeno_cuenta_un_solo_punto(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->votoDe($autor, $post);
        $this->votoDe(User::factory()->create(), $post);

        $this->assertSame(1, Reputacion::de($autor)->puntos);
        $this->assertSame([$autor->id => 1], Reputacion::puntosDe([$autor->id]));
        $this->assertSame(1, (int) Reputacion::ranking()->firstWhere('id', $autor->id)?->puntos);
        // El marcador visible sí cuenta los dos
        $this->assertSame(2, (int) Post::forCards()->find($post->post_id)->votes_count);
    }

    public function test_los_autovotos_ya_guardados_dejan_de_contar_sin_borrarse(): void
    {
        // Votos propios guardados antes de la regla, directamente en la tabla
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $comentario = $this->comentarioDe($autor, $post);
        $this->votoDe($autor, $post);
        $this->votoDe($autor, $comentario);

        $this->assertSame(0, Reputacion::de($autor)->puntos);
        $this->assertSame(2, Vote::where('user_id', $autor->id)->count());
        $this->assertSame(1, (int) Post::forCards()->find($post->post_id)->votes_count);
        $this->assertSame(1, $comentario->votes()->count());
    }

    // ——— Ranking ———

    public function test_el_autovoto_no_mete_en_el_ranking(): void
    {
        $soloSeVota = User::factory()->create(['username' => 'se_vota_solo']);
        $this->votoDe($soloSeVota, $this->postDe($soloSeVota));
        $this->votoDe($soloSeVota, $this->comentarioDe($soloSeVota, $this->postDe(User::factory()->create())));

        $this->assertNull(Reputacion::ranking()->firstWhere('username', 'se_vota_solo'));
        $this->get(route('ranking'))->assertOk()->assertDontSee('se_vota_solo');
    }

    public function test_los_votos_ajenos_si_meten_en_el_ranking(): void
    {
        $votado = User::factory()->create(['username' => 'votado_por_otros']);
        $this->votoDe(User::factory()->create(), $this->postDe($votado));

        $this->assertSame(1, Reputacion::ranking()->firstWhere('username', 'votado_por_otros')?->puntos);
        $this->get(route('ranking', ['vista' => 'historico']))->assertOk()
            ->assertSee('votado_por_otros')
            ->assertSee('Cada voto de otra persona a un post o un comentario suma uno.');

        // La temporada (vista por defecto) tampoco cuenta el autovoto, y lo dice
        $this->get(route('ranking'))->assertOk()
            ->assertSee('votado_por_otros')
            ->assertSee('suman los votos de otras personas recibidos este mes');
    }

    // ——— Medalla «Primer voto recibido» ———

    public function test_el_autovoto_no_da_la_medalla_de_primer_voto(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->votoDe($autor, $post);
        $this->votoDe($autor, $this->comentarioDe($autor, $post));

        $this->assertFalse($this->medallas($autor)['primer-voto']);
    }

    public function test_un_voto_ajeno_si_da_la_medalla_de_primer_voto(): void
    {
        $autor = User::factory()->create();
        $this->votoDe(User::factory()->create(), $this->postDe($autor));

        $this->assertTrue($this->medallas($autor)['primer-voto']);
    }

    // ——— MVP de la semana ———

    public function test_el_autovoto_no_cuenta_para_el_mvp_de_la_semana(): void
    {
        $autor = User::factory()->create();
        $this->votoDe($autor, $this->postDe($autor, ['title' => 'Votado por su autor']));

        $this->assertNull(Post::mvpOfWeek());
    }

    public function test_en_el_mvp_solo_cuentan_los_votos_ajenos(): void
    {
        // Autovoto + 1 ajeno = 1 voto de semana: pierde contra un rival con 2 ajenos
        $autor = User::factory()->create();
        $propio = $this->postDe($autor, ['title' => 'Votado por su autor']);
        $this->votoDe($autor, $propio);
        $this->votoDe(User::factory()->create(), $propio);

        $rival = $this->postDe(User::factory()->create(), ['title' => 'Votado por otros']);
        $this->votoDe(User::factory()->create(), $rival)->forceFill(['vote_date' => now()->subDay()])->save();
        $this->votoDe(User::factory()->create(), $rival)->forceFill(['vote_date' => now()->subDay()])->save();

        $mvp = Post::mvpOfWeek();
        $this->assertSame($rival->post_id, $mvp->post_id);
        $this->assertSame(2, (int) $mvp->week_votes);
    }

    // ——— Resumen de la jornada (la figura) ———

    public function test_el_autovoto_en_posts_y_comentarios_no_cuenta_para_el_resumen(): void
    {
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        $this->votoDe($autor, $post);
        $this->votoDe($autor, $this->comentarioDe($autor, $post));

        $resumen = ResumenJornada::calcular();

        $this->assertNull($resumen->mvp);
        $this->assertNull($resumen->figura);
    }

    public function test_en_la_figura_solo_cuentan_los_votos_ajenos_a_posts_y_comentarios(): void
    {
        // Muchos autovotos no ganan a dos votos ajenos (uno a un post y otro a un comentario)
        $seVota = User::factory()->create(['username' => 'se_vota']);
        foreach (range(1, 3) as $i) {
            $suyo = $this->postDe($seVota);
            $this->votoDe($seVota, $suyo);
            $this->votoDe($seVota, $this->comentarioDe($seVota, $suyo));
        }
        $this->votoDe(User::factory()->create(), $this->postDe($seVota));

        $figura = User::factory()->create(['username' => 'la_figura']);
        $this->votoDe(User::factory()->create(), $this->postDe($figura));
        $this->votoDe(User::factory()->create(), $this->comentarioDe($figura, $this->postDe(User::factory()->create())));

        $resumen = ResumenJornada::calcular();

        $this->assertSame('la_figura', $resumen->figura?->username);
        $this->assertSame(2, (int) $resumen->figura->week_points);
    }

    // ——— Avisos de subida de nivel ———

    public function test_el_autovoto_no_lanza_aviso_de_subida_de_nivel(): void
    {
        // Ya tiene los 10 puntos de Suplente (votos ajenos guardados sin pasar por el botón y sin
        // aviso): si el autovoto llamara a NotifyLevelUp, este creería que acaba de cruzar el umbral
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        foreach (User::factory()->count(10)->create() as $votante) {
            $this->votoDe($votante, $post);
        }

        $this->votar($autor, $post);
        $this->votar($autor, $this->comentarioDe($autor, $post));

        $this->assertSame(0, $autor->notifications()->where('type', LevelUp::class)->count());
    }

    public function test_un_voto_ajeno_que_cruza_el_umbral_si_avisa(): void
    {
        // Nueve votos ajenos y un autovoto: el autovoto no adelanta el aviso, el décimo ajeno sí
        $autor = User::factory()->create();
        $post = $this->postDe($autor);
        foreach (User::factory()->count(9)->create() as $votante) {
            $this->votoDe($votante, $post);
        }

        $this->votar($autor, $post);
        $this->assertSame(0, $autor->notifications()->where('type', LevelUp::class)->count());

        $this->votar(User::factory()->create(), $post);
        $aviso = $autor->notifications()->where('type', LevelUp::class)->sole();
        $this->assertSame('suplente', $aviso->data['level']);
        $this->assertSame(10, $aviso->data['points']);
    }
}
