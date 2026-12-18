<?php

namespace Tests\Feature;

use App\Livewire\PostList;
use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use App\Support\Cercania;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// La pestaña «Cerca de ti» del Inicio: lo publicado en tu provincia
class CercaniaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function id(string $provincia): int
    {
        return Province::where('name', $provincia)->value('id');
    }

    private function vecinoDe(string $provincia, array $datos = []): User
    {
        $usuario = User::factory()->create($datos);
        $usuario->forceFill(['province_id' => $this->id($provincia)])->save();

        return $usuario;
    }

    // Un post publicado en una provincia (por defecto, la de su autor, como el formulario)
    private function postEn(User $autor, ?string $provincia, string $titulo, array $datos = []): Post
    {
        return $this->postDe($autor, $datos + [
            'title' => $titulo,
            'province_id' => $provincia ? $this->id($provincia) : null,
        ]);
    }

    private function cerca(User $lector)
    {
        return Livewire::actingAs($lector)->test(PostList::class, ['feed' => Cercania::FEED]);
    }

    public function test_cerca_de_ti_ensena_lo_publicado_en_tu_provincia(): void
    {
        $lector = $this->vecinoDe('Cádiz');
        $deCadiz = $this->vecinoDe('Cádiz');
        $deSevilla = $this->vecinoDe('Sevilla');

        $this->postEn($deCadiz, 'Cádiz', 'Crónica en Cádiz');
        $this->postEn($deSevilla, 'Cádiz', 'Convocatoria en Cádiz de alguien de Sevilla', ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);
        $this->postEn($deCadiz, 'Sevilla', 'Crónica en Sevilla de alguien de Cádiz');
        $this->postEn($deCadiz, null, 'Debate sin provincia');

        $this->cerca($lector)
            ->assertSee('Crónica en Cádiz')
            ->assertSee('Convocatoria en Cádiz de alguien de Sevilla')
            ->assertDontSee('Crónica en Sevilla de alguien de Cádiz')
            ->assertDontSee('Debate sin provincia')
            ->assertSee('Lo que se publica en Cádiz.')
            ->assertSee('Cambiar de provincia');
    }

    public function test_cerca_de_ti_respeta_los_filtros_y_no_pinta_mvp_ni_podio(): void
    {
        $lector = $this->vecinoDe('Madrid');
        $autor = $this->vecinoDe('Madrid');
        $this->postEn($autor, 'Madrid', 'Crónica de Madrid');
        $this->postEn($autor, 'Madrid', 'Convocatoria de Madrid', ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);

        $this->cerca($lector)
            ->set('kind', Post::KIND_SIGNUPS)
            ->assertSee('Convocatoria de Madrid')
            ->assertDontSee('Crónica de Madrid')
            ->assertDontSee('is-ranked')
            ->assertViewHas('mvp', null);
    }

    public function test_sin_provincia_invita_a_elegirla_sin_consultar_posts(): void
    {
        $lector = User::factory()->create();
        $this->postEn($this->vecinoDe('Madrid'), 'Madrid', 'Crónica de Madrid');

        // Calentamos la caché de provincias para medir exactamente lo que lanza PostList
        Province::todas();
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->cerca($lector)
            ->assertSee('Elige tu provincia')
            ->assertSee(route('profile.show').'#provincia', false)
            ->assertDontSee('Crónica de Madrid');

        $consultasAPosts = collect(DB::getQueryLog())
            ->pluck('query')
            ->filter(fn (string $sql) => (bool) preg_match('/\bfrom\s+[`"]?posts[`"]?/i', $sql));

        DB::disableQueryLog();

        $this->assertCount(0, $consultasAPosts, 'Sin provincia no debe lanzar consultas sobre posts.');
    }

    public function test_sin_nada_en_tu_provincia_lo_dice(): void
    {
        $this->postEn($this->vecinoDe('Barcelona'), 'Barcelona', 'Crónica de Barcelona');

        $this->cerca($this->vecinoDe('Santa Cruz de Tenerife'))
            ->assertSee('Todavía no hay nada en Santa Cruz de Tenerife')
            ->assertDontSee('Crónica de Barcelona');
    }

    public function test_un_visitante_con_feed_cerca_ve_todos_los_posts(): void
    {
        $this->postEn($this->vecinoDe('Barcelona'), 'Barcelona', 'Crónica de Barcelona');

        Livewire::test(PostList::class, ['feed' => Cercania::FEED])
            ->assertSet('feed', '')
            ->assertSee('Crónica de Barcelona');
    }

    public function test_la_pestana_va_entre_para_ti_y_siguiendo(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('homepage'))->assertOk()->getContent();

        $paraTi = strpos($html, "setFeed('para-ti')");
        $cerca = strpos($html, "setFeed('cerca')");
        $siguiendo = strpos($html, "setFeed('following')");

        $this->assertNotFalse($cerca);
        $this->assertLessThan($cerca, $paraTi);
        $this->assertLessThan($siguiendo, $cerca);
    }

    public function test_cerca_de_ti_no_lanza_mas_consultas_con_mas_posts(): void
    {
        $lector = $this->vecinoDe('Madrid');
        $publicar = function (int $cuantos) {
            foreach (range(1, $cuantos) as $i) {
                $autor = $this->vecinoDe($i % 2 ? 'Madrid' : 'Toledo');
                $post = $this->postEn($autor, 'Madrid', "Post {$i}");
                $this->comentarioDe($this->vecinoDe('Madrid'), $post);
                $this->votoDe($this->vecinoDe('Toledo'), $post);
                $this->postEn($autor, 'Madrid', "Convocatoria {$i}", ['kind' => Post::KIND_SIGNUPS, 'slots' => 4]);
            }
        };
        $publicar(2);

        $this->assertConsultasNoCrecen(
            fn () => $this->cerca($lector)->assertOk(),
            fn () => $publicar(6),
            maximo: 8,
        );
    }
}
