<?php

namespace Tests\Feature;

use App\Actions\Follows\FollowUser;
use App\Livewire\PostFilters;
use App\Livewire\PostList;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Models\Vote;
use App\Support\ParaTi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Pestaña «Para ti» del Inicio: afinidad por deporte, gente seguida, arranque en frío y rendimiento
class ParaTiTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function crearDeporte(string $nombre): Category
    {
        return Category::firstOrCreate(['name' => $nombre]);
    }

    private function postEn(User $autor, Category $deporte, array $atributos = []): Post
    {
        return $this->postDe($autor, ['category_id' => $deporte->category_id] + $atributos);
    }

    private function votarPost(User $votante, Post $post, int $valor = 1): void
    {
        Vote::create([
            'user_id' => $votante->id,
            'object_id' => $post->post_id,
            'type' => 'POST',
            'value' => $valor,
            'vote_date' => now(),
        ]);
    }

    public function test_pesos_de_afinidad_top_tres_y_desempate_por_category_id(): void
    {
        $lector = User::factory()->create();
        $otro = User::factory()->create();

        $futbol = $this->crearDeporte('fútbol');
        $basket = $this->crearDeporte('baloncesto');
        $tenis = $this->crearDeporte('tenis');
        $padel = $this->crearDeporte('pádel');
        $voley = $this->crearDeporte('voleibol');

        // basket: 2 posts propios = 6 pts
        $this->postEn($lector, $basket);
        $this->postEn($lector, $basket);

        // tenis: 2 comentarios en posts ajenos (4 pts) + 1 voto positivo (1 pt) = 5 pts
        $postTenis = $this->postEn($otro, $tenis);
        $this->comentarioDe($lector, $postTenis);
        $this->comentarioDe($lector, $postTenis);
        $this->votarPost($lector, $postTenis, 1);

        // futbol y padel empatan a 3 pts (1 post propio cada uno): desempata menor category_id (futbol)
        $this->postEn($lector, $futbol);
        $this->postEn($lector, $padel);

        // voley: 1 voto positivo = 1 pt (queda fuera del top 3)
        $this->votarPost($lector, $this->postEn($otro, $voley), 1);

        $deportes = ParaTi::deportesDe($lector);

        $this->assertCount(ParaTi::MAX_DEPORTES, $deportes);
        $this->assertSame(
            [$basket->category_id, $tenis->category_id, $futbol->category_id],
            array_column($deportes, 'category_id'),
        );
        $this->assertSame([6, 5, 3], array_column($deportes, 'puntos'));
        $this->assertSame(['baloncesto', 'tenis', 'fútbol'], array_column($deportes, 'nombre'));
    }

    public function test_autovotos_votos_negativos_y_votos_a_comentarios_no_suman_afinidad(): void
    {
        $lector = User::factory()->create();
        $otro = User::factory()->create();

        $futbol = $this->crearDeporte('fútbol');
        $basket = $this->crearDeporte('baloncesto');
        $tenis = $this->crearDeporte('tenis');

        // Autovoto sobre post propio en fútbol: solo cuentan los 3 pts del post, no +1 del voto
        $propio = $this->postEn($lector, $futbol);
        $this->votarPost($lector, $propio, 1);

        // Voto negativo sobre post ajeno en baloncesto: 0 pts
        $this->votarPost($lector, $this->postEn($otro, $basket), -1);

        // Voto positivo a un comentario en tenis: 0 pts (solo votos a POSTS)
        $postTenis = $this->postEn($otro, $tenis);
        $comentarioAjeno = $this->comentarioDe($otro, $postTenis);
        $this->votoDe($lector, $comentarioAjeno);

        $deportes = ParaTi::deportesDe($lector);

        $this->assertCount(1, $deportes);
        $this->assertSame($futbol->category_id, $deportes[0]['category_id']);
        $this->assertSame(ParaTi::PESO_POST, $deportes[0]['puntos']);
    }

    public function test_arranque_en_frio_muestra_todo_con_aviso_y_sin_mvp(): void
    {
        $lector = User::factory()->create();
        $otro = User::factory()->create();
        $futbol = $this->crearDeporte('fútbol');
        $tenis = $this->crearDeporte('tenis');

        // Solo 1 voto positivo (1 pt < 5) y sin seguidos -> arranque en frío
        $p1 = $this->postEn($otro, $futbol, ['title' => 'Partido en El Soto']);
        $p2 = $this->postEn($otro, $tenis, ['title' => 'Final de tenis local']);
        $this->votarPost($lector, $p1, 1);

        Livewire::actingAs($lector)
            ->test(PostList::class, ['feed' => ParaTi::FEED])
            ->assertSee('Aún no sabemos qué deportes te gustan. Vota, comenta o sigue a gente y esta pestaña se adaptará a ti.')
            ->assertSee('Partido en El Soto')
            ->assertSee('Final de tenis local')
            ->assertViewHas('mvp', null);
    }

    public function test_con_afinidad_muestra_deportes_y_seguidos_sin_propios_respetando_orden_y_filtros(): void
    {
        $lector = User::factory()->create();
        $seguido = User::factory()->create();
        $extrano = User::factory()->create();

        $basket = $this->crearDeporte('baloncesto');
        $tenis = $this->crearDeporte('tenis');
        $voley = $this->crearDeporte('voleibol');

        // 2 posts propios en basket (6 pts >= 5) -> sale del arranque en frío
        $this->postEn($lector, $basket, ['title' => 'Mi propio post de basket']);
        $this->postEn($lector, $basket, ['title' => 'Otro propio de basket']);

        // Sigue a $seguido (publica en vóley, fuera de sus deportes, pero debe salir por seguido)
        app(FollowUser::class)->follow($lector, $seguido);

        $ajenoBasketAntiguo = $this->postEn($extrano, $basket, [
            'title' => 'Crónica basket muy votada',
            'creation_date' => now()->subDays(2),
        ]);
        $this->votarPost(User::factory()->create(), $ajenoBasketAntiguo, 1);
        $this->votarPost(User::factory()->create(), $ajenoBasketAntiguo, 1);

        $deSeguidoReciente = $this->postEn($seguido, $voley, [
            'title' => 'Crónica reciente del seguido',
            'creation_date' => now()->subMinutes(5),
        ]);

        // Post de un extraño en tenis (ni deporte afín ni seguido): NO debe aparecer
        $this->postEn($extrano, $tenis, ['title' => 'Post ajeno de tenis excluido']);

        $lista = Livewire::actingAs($lector)
            ->test(PostList::class, ['feed' => ParaTi::FEED])
            ->assertDontSee('Basado en tus deportes')
            ->assertSee('Crónica basket muy votada')
            ->assertSee('Crónica reciente del seguido')
            ->assertDontSee('Mi propio post de basket')
            ->assertDontSee('Post ajeno de tenis excluido')
            ->assertViewHas('mvp', null);

        // Orden por votos (predeterminado): el muy votado va primero
        $htmlVotos = $lista->html();
        $this->assertLessThan(
            strpos($htmlVotos, 'Crónica reciente del seguido'),
            strpos($htmlVotos, 'Crónica basket muy votada'),
        );

        // Orden por más recientes: el del seguido va primero
        $htmlRecientes = $lista->set('sort', 'recent')->html();
        $this->assertLessThan(
            strpos($htmlRecientes, 'Crónica basket muy votada'),
            strpos($htmlRecientes, 'Crónica reciente del seguido'),
        );

        // Los filtros existentes (búsqueda / deporte) siguen funcionando dentro de «Para ti»
        $lista->set('search', 'seguido')
            ->assertSee('Crónica reciente del seguido')
            ->assertDontSee('Crónica basket muy votada');
    }

    public function test_visitante_y_valores_inventados_en_feed_ven_todos(): void
    {
        $autor = User::factory()->create();
        $this->postEn($autor, $this->crearDeporte('fútbol'), ['title' => 'Crónica pública']);

        // Visitante con ?feed=para-ti ve todo y no ve pestañas
        $this->get(route('homepage', ['feed' => ParaTi::FEED]))
            ->assertOk()
            ->assertSee('Crónica pública')
            ->assertDontSee('Qué crónicas ver');

        Livewire::test(PostFilters::class)->call('setFeed', ParaTi::FEED)->assertSet('feed', '');

        // Usuario autenticado con valor inventado en feed cae en «Todos» ('')
        $lector = User::factory()->create();
        Livewire::actingAs($lector)
            ->test(PostList::class, ['feed' => 'tendencia'])
            ->assertSet('feed', '')
            ->assertSee('Crónica pública');

        Livewire::actingAs($lector)
            ->test(PostFilters::class)
            ->call('setFeed', 'inventado')
            ->assertSet('feed', '');
    }

    public function test_estados_vacios_de_para_ti_con_y_sin_filtros(): void
    {
        $lector = User::factory()->create();
        $basket = $this->crearDeporte('baloncesto');

        // 2 posts propios en basket (6 pts), pero ningún post ajeno en basket -> vacío sin filtros
        $this->postEn($lector, $basket);
        $this->postEn($lector, $basket);

        Livewire::actingAs($lector)
            ->test(PostList::class, ['feed' => ParaTi::FEED])
            ->assertSee('Todavía no hay nada nuevo de tus deportes')
            ->assertSee('Ver todos los posts')
            ->assertSee(route('homepage'), false);

        // Con un filtro que no deja resultados -> mensaje propio con botón Limpiar filtros
        Livewire::actingAs($lector)
            ->test(PostList::class, ['feed' => ParaTi::FEED, 'search' => 'inexistente-xyz'])
            ->assertSee('Ningún post encaja con esos filtros')
            ->assertSee('Limpiar filtros');

        // Limpiar filtros desde PostFilters mantiene la pestaña «Para ti»
        Livewire::actingAs($lector)
            ->test(PostFilters::class, ['feed' => ParaTi::FEED])
            ->set('search', 'inexistente-xyz')
            ->call('resetFilters')
            ->assertSet('feed', ParaTi::FEED)
            ->assertSet('search', '');
    }

    public function test_orden_de_pestanas_en_html_es_todos_para_ti_siguiendo(): void
    {
        $lector = User::factory()->create();

        $html = $this->actingAs($lector)
            ->get(route('homepage'))
            ->assertOk()
            ->getContent();

        $posTodos = strpos($html, 'setFeed(\'\')');
        $posParaTi = strpos($html, 'setFeed(\'para-ti\')');
        $posSiguiendo = strpos($html, 'setFeed(\'following\')');

        $this->assertNotFalse($posTodos);
        $this->assertNotFalse($posParaTi);
        $this->assertNotFalse($posSiguiendo);
        $this->assertLessThan($posParaTi, $posTodos);
        $this->assertLessThan($posSiguiendo, $posParaTi);
    }

    public function test_para_ti_no_lanza_mas_consultas_con_mas_posts_e_interacciones(): void
    {
        $lector = User::factory()->create();
        $futbol = $this->crearDeporte('fútbol');
        $basket = $this->crearDeporte('baloncesto');
        $tenis = $this->crearDeporte('tenis');

        // Base inicial: 2 posts propios (6 pts), 1 seguido y 2 posts ajenos
        $this->postEn($lector, $futbol);
        $this->postEn($lector, $futbol);
        $seguido = User::factory()->create();
        app(FollowUser::class)->follow($lector, $seguido);
        $this->postEn($seguido, $basket);
        $this->postEn(User::factory()->create(), $futbol);

        $this->assertConsultasNoCrecen(
            fn () => Livewire::actingAs($lector)->test(PostList::class, ['feed' => ParaTi::FEED])->assertOk(),
            function () use ($lector, $futbol, $basket, $tenis) {
                for ($i = 0; $i < 8; $i++) {
                    $autor = User::factory()->create();
                    app(FollowUser::class)->follow($lector, $autor);
                    $post = $this->postEn($autor, $i % 2 === 0 ? $basket : $tenis, ['title' => "Post carga {$i}"]);
                    $this->comentarioDe($lector, $post);
                    $this->votarPost($lector, $post, 1);
                }
                $this->postEn($lector, $futbol);
            },
            maximo: 10,
        );
    }
}
