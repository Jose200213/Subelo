<?php

namespace Tests\Feature;

use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostSignup;
use App\Models\Province;
use App\Models\Sanction;
use App\Models\User;
use App\Support\Mapa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// La página «Mapa», sus cifras agregadas por provincia y la hoja de cada provincia
class MapaTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function id(string $provincia): int
    {
        return Province::where('name', $provincia)->value('id');
    }

    private function vecinoDe(?string $provincia, array $datos = []): User
    {
        $usuario = User::factory()->create($datos);
        if ($provincia) {
            $usuario->forceFill(['province_id' => $this->id($provincia)])->save();
        }

        return $usuario;
    }

    // Como el formulario: el post se publica en la provincia de su autor salvo que se diga otra
    protected function postDe(User $autor, array $datos = []): Post
    {
        return Post::create($datos + [
            'title' => 'Post de prueba',
            'content' => 'Contenido',
            'category_id' => Category::firstOrCreate(['name' => 'fútbol'])->category_id,
            'user_id' => $autor->id,
            'creation_date' => now(),
            'province_id' => $autor->province_id,
        ]);
    }

    private function convocatoria(User $autor, array $datos = []): Post
    {
        return $this->postDe($autor, $datos + [
            'title' => 'Convocatoria', 'kind' => Post::KIND_SIGNUPS, 'slots' => 4,
            'match_at' => now()->addDays(2), 'location' => 'Calle Falsa 123',
        ]);
    }

    private function apuntar(Post $post, int $cuantos): void
    {
        foreach (range(1, $cuantos) as $i) {
            PostSignup::create(['post_id' => $post->post_id, 'user_id' => User::factory()->create()->id]);
        }
    }

    /** @return array<string, int> tipo => [n, libres] de una provincia, sumando deportes */
    private function cifrasDe(string $provincia): array
    {
        $suma = [];
        foreach (Mapa::cifras() as [$id, , $tipo, $n, $libres]) {
            if ($id === $this->id($provincia)) {
                $suma[$tipo] = [($suma[$tipo][0] ?? 0) + $n, ($suma[$tipo][1] ?? 0) + $libres];
            }
        }

        return $suma;
    }

    public function test_la_pagina_es_publica_y_trae_los_datos_del_mapa(): void
    {
        $this->convocatoria($this->vecinoDe('Asturias'));

        $this->get(route('mapa'))
            ->assertOk()
            ->assertSee('data-mapa', false)
            ->assertSee('Dónde se juega')
            ->assertSee('id="mapa-datos"', false)
            ->assertSee('Instituto Geográfico Nacional')
            ->assertSee('https://creativecommons.org/licenses/by/4.0/deed.es', false)
            ->assertSee('contornos simplificados')
            ->assertSee(route('mapa.provincia', '__provincia__'), false)
            ->assertDontSee('id="mi-provincia"', false);

        // En el menú principal y en la búsqueda rápida
        $this->get(route('homepage'))->assertSee('href="'.route('mapa').'"', false);
    }

    public function test_mi_provincia_sale_con_la_del_perfil_y_sin_ella_invita_a_elegirla(): void
    {
        $this->actingAs($this->vecinoDe('Asturias'))->get(route('mapa'))
            ->assertSee('id="mi-provincia"', false)
            ->assertSee('"miProvincia":"asturias"', false);

        $this->actingAs($this->vecinoDe(null))->get(route('mapa'))
            ->assertDontSee('id="mi-provincia"', false)
            ->assertSee('Elegir mi provincia');
    }

    public function test_cuenta_solo_convocatorias_con_sitio_y_sin_jugar_y_suma_sus_plazas_libres(): void
    {
        $autor = $this->vecinoDe('Asturias');
        $abierta = $this->convocatoria($autor, ['slots' => 5]);
        $this->apuntar($abierta, 2);                                                      // 3 libres
        $this->apuntar($this->convocatoria($autor, ['slots' => 2]), 2);                   // llena
        $this->convocatoria($autor, ['match_at' => now()->subHour()]);                    // ya jugada
        $this->convocatoria($autor, ['match_at' => null, 'location' => null]);            // sin fecha, reciente: cuenta
        $this->convocatoria($autor, ['match_at' => null, 'location' => null, 'creation_date' => now()->subDays(Mapa::DIAS_ABIERTO + 1)]);

        $this->assertSame([2, 3 + 4], $this->cifrasDe('Asturias')['c']);
    }

    public function test_retos_y_lecturas_tienen_su_ventana_de_dias(): void
    {
        $autor = $this->vecinoDe('Vizcaya');
        $this->postDe($autor, ['kind' => 'busco-rival']);
        $this->postDe($autor, ['kind' => 'busco-rival', 'creation_date' => now()->subDays(Mapa::DIAS_ABIERTO + 1)]);
        $this->postDe($autor, ['kind' => 'cronica']);
        $this->postDe($autor, ['kind' => 'debate', 'creation_date' => now()->subDays(Mapa::DIAS_LEER - 1)]);
        $this->postDe($autor, ['kind' => 'cronica', 'creation_date' => now()->subDays(Mapa::DIAS_LEER + 1)]);

        $cifras = $this->cifrasDe('Vizcaya');
        $this->assertSame(1, $cifras['r'][0]);
        $this->assertSame(2, $cifras['l'][0]);
    }

    public function test_cuenta_la_provincia_del_post_no_la_de_su_autor_y_sin_provincia_no_cuenta(): void
    {
        $deAsturias = $this->vecinoDe('Asturias');
        $this->convocatoria($deAsturias, ['province_id' => $this->id('Cantabria')]);
        $this->postDe($deAsturias, ['kind' => 'busco-rival']);
        $this->postDe($deAsturias, ['kind' => 'busco-rival', 'province_id' => null]);
        $this->postDe($this->vecinoDe(null), ['kind' => 'busco-rival']);

        $this->assertSame(1, $this->cifrasDe('Cantabria')['c'][0]);
        $this->assertArrayNotHasKey('c', $this->cifrasDe('Asturias'));
        $this->assertSame(1, $this->cifrasDe('Asturias')['r'][0]);
        $this->assertSame(2, collect(Mapa::cifras())->sum(fn ($f) => $f[3]));
    }

    public function test_el_mapa_no_lleva_datos_personales_ni_posts_sueltos(): void
    {
        $autor = $this->vecinoDe('Asturias', ['username' => 'nacho_secreto', 'email' => 'nacho@ejemplo.test']);
        $this->convocatoria($autor, ['title' => 'Título que no debe salir', 'location' => 'Calle Falsa 123']);

        $html = $this->get(route('mapa'))->assertOk()->getContent();
        preg_match('#<script type="application/json" id="mapa-datos">(.*?)</script>#s', $html, $json);

        $this->assertNotEmpty($json[1] ?? null);
        foreach (['nacho_secreto', 'nacho@ejemplo.test', 'Título que no debe salir', 'Calle Falsa'] as $dato) {
            $this->assertStringNotContainsString($dato, $json[1]);
        }
        $datos = json_decode($json[1], true);
        $this->assertSame(['provincias', 'deportes', 'cifras', 'miProvincia', 'dias'], array_keys($datos));
        // Las 52, con su código del INE (une cada una con sus límites en espana.js)
        $this->assertCount(52, $datos['provincias']);
        $this->assertContains([$this->id('Cádiz'), '11', 'Cádiz', 'cadiz', Province::find($this->id('Cádiz'))->aliases], $datos['provincias']);
    }

    public function test_la_hoja_de_una_provincia_pinta_sus_posts_por_pestana_y_deporte(): void
    {
        $autor = $this->vecinoDe('Asturias');
        $padel = Category::firstOrCreate(['name' => 'pádel']);
        $this->convocatoria($autor, ['title' => 'Fútbol 7 el jueves']);
        $this->postDe($autor, ['title' => 'Reto de pádel', 'kind' => 'busco-rival', 'category_id' => $padel->category_id]);
        $this->postDe($autor, ['title' => 'Crónica del sábado']);
        $this->postDe($this->vecinoDe('Cantabria'), ['title' => 'Crónica de Cantabria']);

        $this->get(route('mapa.provincia', ['slug' => 'asturias']))
            ->assertOk()
            ->assertSee('Fútbol 7 el jueves')
            ->assertSee('Reto de pádel')
            ->assertSee(route('post.show', Post::where('title', 'Fútbol 7 el jueves')->value('post_id')), false)
            ->assertSee('0 de 4 apuntados')
            ->assertDontSee('Crónica del sábado')
            ->assertDontSee('Calle Falsa');

        $this->get(route('mapa.provincia', ['slug' => 'asturias', 'pestana' => 'leer']))
            ->assertSee('Crónica del sábado')
            ->assertDontSee('Fútbol 7 el jueves')
            ->assertDontSee('Crónica de Cantabria');

        $this->get(route('mapa.provincia', ['slug' => 'asturias', 'deporte' => 'padel']))
            ->assertSee('Reto de pádel')
            ->assertDontSee('Fútbol 7 el jueves');

        $this->get(route('mapa.provincia', ['slug' => 'no-existe']))->assertNotFound();
        $this->assertContains('throttle:60,1', app('router')->getRoutes()->getByName('mapa.provincia')->middleware());
    }

    /** Los contadores de cada fila son los de verdad, no ceros */
    public function test_la_hoja_cuenta_apuntados_y_comentarios(): void
    {
        $autor = $this->vecinoDe('Asturias');
        $this->apuntar($this->convocatoria($autor, ['title' => 'Faltan tres', 'slots' => 4]), 1);
        $cronica = $this->postDe($autor, ['title' => 'Crónica comentada']);
        $this->comentarioDe($autor, $cronica);
        $this->comentarioDe($autor, $cronica);

        $this->get(route('mapa.provincia', ['slug' => 'asturias']))->assertSee('1 de 4 apuntados');
        $this->get(route('mapa.provincia', ['slug' => 'asturias', 'pestana' => 'leer']))->assertSee('2 comentarios');
    }

    public function test_la_hoja_escapa_lo_que_escribe_la_gente(): void
    {
        $this->postDe($this->vecinoDe('Asturias'), ['title' => '<script>alert(1)</script>', 'kind' => 'busco-rival']);

        $this->get(route('mapa.provincia', ['slug' => 'asturias']))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_sin_posts_la_hoja_lo_dice(): void
    {
        $this->get(route('mapa.provincia', ['slug' => 'toledo']))
            ->assertOk()
            ->assertSee('Ahora nadie busca gente en Toledo');
    }

    public function test_el_mapa_y_la_hoja_no_lanzan_mas_consultas_con_mas_posts(): void
    {
        $publicar = function (int $cuantos) {
            foreach (range(1, $cuantos) as $i) {
                $autor = $this->vecinoDe($i % 2 ? 'Asturias' : 'Vizcaya');
                $this->apuntar($this->convocatoria($autor, ['title' => "Convocatoria {$i}"]), 1);
                $this->postDe($autor, ['title' => "Reto {$i}", 'kind' => 'busco-rival']);
                $this->comentarioDe($this->vecinoDe('Asturias'), $this->postDe($autor, ['title' => "Crónica {$i}"]));
            }
        };
        $publicar(2);

        $this->assertConsultasNoCrecen(fn () => $this->get(route('mapa'))->assertOk(), fn () => $publicar(6), maximo: 6);
        $this->assertConsultasNoCrecen(
            fn () => $this->get(route('mapa.provincia', ['slug' => 'asturias']))->assertOk(),
            fn () => $publicar(6),
            maximo: 8,
        );
    }

    public function test_publicar_en_una_provincia_abre_el_formulario_con_su_tipo_y_su_provincia(): void
    {
        $usuario = $this->vecinoDe('Madrid');

        // «Para jugar» → Faltan jugadores; «Para leer» → Crónica
        Livewire::withQueryParams(['publicar' => Post::KIND_SIGNUPS, 'provincia' => 'asturias'])
            ->actingAs($usuario)
            ->test(SendPost::class)
            ->assertSet('sendingPost', true)
            ->assertSet('form.kind', Post::KIND_SIGNUPS)
            ->assertSet('form.province_id', (string) $this->id('Asturias'));
        Livewire::withQueryParams(['publicar' => 'cronica', 'provincia' => 'cadiz'])
            ->actingAs($usuario)
            ->test(SendPost::class)
            ->assertSet('form.kind', 'cronica')
            ->assertSet('form.province_id', (string) $this->id('Cádiz'));

        // Provincia que no existe: se queda la suya; tipo que no existe: no se abre
        Livewire::withQueryParams(['publicar' => 'cronica', 'provincia' => 'atlantida'])
            ->actingAs($usuario)
            ->test(SendPost::class)
            ->assertSet('form.province_id', (string) $this->id('Madrid'));
        Livewire::withQueryParams(['publicar' => 'otra-cosa', 'provincia' => 'cadiz'])
            ->actingAs($usuario)
            ->test(SendPost::class)
            ->assertSet('sendingPost', false);

        // Suspendido: no se abre
        Sanction::create(['user_id' => $usuario->id, 'moderator_id' => User::factory()->create()->id, 'sanction_type' => 'SUSPENSION', 'reason' => 'Prueba', 'expires_at' => now()->addDay()]);
        Livewire::withQueryParams(['publicar' => Post::KIND_SIGNUPS, 'provincia' => 'asturias'])
            ->actingAs($usuario->fresh())
            ->test(SendPost::class)
            ->assertSet('sendingPost', false);
    }

    public function test_el_asistente_flotante_sale_en_el_mapa_con_sesion_y_sigue_oculto_en_mensajes(): void
    {
        config(['ayudante.gemini.key' => 'clave-mapa-test-NO-REAL']);
        $usuario = $this->vecinoDe('Asturias');

        $this->get(route('mapa'))->assertOk()->assertDontSee('Abrir el asistente de Súbelo');
        $this->actingAs($usuario)->get(route('mapa'))->assertOk()
            ->assertSee('Abrir el asistente de Súbelo')
            ->assertSee('Mi provincia');
        $this->actingAs($this->vecinoDe(null))->get(route('mapa'))->assertOk()
            ->assertSee('Elegir mi provincia')
            ->assertSee(route('profile.show').'#provincia', false);
        $this->actingAs($usuario)->get(route('messages.index'))->assertOk()->assertDontSee('Abrir el asistente de Súbelo');
    }
}
