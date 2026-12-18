<?php

namespace Tests\Feature;

use App\Livewire\EditPost;
use App\Livewire\SendPost;
use App\Livewire\UpdateProvinceForm;
use App\Models\Category;
use App\Models\Post;
use App\Models\Province;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CiudadesDemoSeeder;
use Database\Seeders\ProvinceSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Provincias (antes ciudades): la lista, la del perfil, la de cada post, el registro y la demo
class ProvinciasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function id(string $nombre): int
    {
        return Province::where('name', $nombre)->value('id');
    }

    private function vecinoDe(?string $provincia, array $datos = []): User
    {
        $usuario = User::factory()->create($datos);
        if ($provincia) {
            $usuario->forceFill(['province_id' => $this->id($provincia)])->save();
        }

        return $usuario;
    }

    // ——— La lista ———

    public function test_hay_52_provincias_con_su_codigo_comunidad_y_otros_nombres_y_el_seeder_es_idempotente(): void
    {
        $this->assertSame(52, Province::count());
        $this->seed(ProvinceSeeder::class);
        $this->assertSame(52, Province::count());

        $asturias = Province::where('code', '33')->sole();
        $this->assertSame(['Asturias', 'asturias', 'Asturias'], [$asturias->name, $asturias->slug, $asturias->community]);
        $this->assertStringContainsString('Gijón', $asturias->aliases);
        $this->assertSame('comunidad-de-madrid', str(Province::where('name', 'Madrid')->value('community'))->slug()->toString());
        $this->assertTrue(Province::whereIn('name', ['Ceuta', 'Melilla', 'Santa Cruz de Tenerife', 'Las Palmas'])->count() === 4);
        $this->assertFalse(Schema::hasTable('cities'));
    }

    public function test_la_lista_va_en_cache_y_ordenada_sin_tildes(): void
    {
        Province::todas();
        $this->assertSame(0, $this->contarConsultas(fn () => [Province::todas(), Province::opciones(), Province::deSlug('cadiz')]));

        $nombres = array_values(Province::opciones());
        $this->assertSame('Álava', $nombres[0]);
        $this->assertSame('Albacete', $nombres[1]);
        $this->assertSame('Zaragoza', end($nombres));
        $this->assertSame(route('mapa').'#/andalucia/cadiz', Province::deSlug('cadiz')->urlMapa());
    }

    // ——— «Tu provincia» en los ajustes ———

    public function test_cada_cual_elige_y_quita_su_provincia(): void
    {
        $usuario = $this->vecinoDe(null);

        Livewire::actingAs($usuario)->test(UpdateProvinceForm::class)
            ->assertSet('province_id', '')
            ->set('province_id', (string) $this->id('Cádiz'))
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('saved');
        $this->assertSame($this->id('Cádiz'), $usuario->fresh()->province_id);

        Livewire::actingAs($usuario->fresh())->test(UpdateProvinceForm::class)
            ->assertSet('province_id', (string) $this->id('Cádiz'))
            ->set('province_id', '')
            ->call('guardar');
        $this->assertNull($usuario->fresh()->province_id);
    }

    public function test_no_se_puede_elegir_una_provincia_que_no_esta_en_la_lista_ni_sin_sesion(): void
    {
        Livewire::test(UpdateProvinceForm::class)->set('province_id', (string) $this->id('Cádiz'))->call('guardar')->assertForbidden();

        $usuario = $this->vecinoDe(null);
        Livewire::actingAs($usuario)->test(UpdateProvinceForm::class)
            ->set('province_id', '999999')
            ->call('guardar')
            ->assertHasErrors('province_id');
        $this->assertNull($usuario->fresh()->province_id);
    }

    public function test_la_pagina_de_ajustes_ensena_tu_provincia(): void
    {
        $this->actingAs($this->vecinoDe('Cádiz'))
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Tu provincia')
            ->assertSee('id="provincia"', false)
            ->assertSee('Si vives en un pueblo, elige su provincia.');
    }

    // ——— Registro ———

    private function registrar(array $datos = [])
    {
        return $this->post(route('register'), $datos + [
            'name' => 'Nueva', 'username' => 'nueva', 'email' => 'nueva@ejemplo.test',
            'password' => 'una-contraseña-larga-9', 'password_confirmation' => 'una-contraseña-larga-9', 'terms' => 'on',
        ]);
    }

    public function test_al_registrarse_se_puede_elegir_provincia_y_es_opcional(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('Provincia (opcional)')->assertSee('<option value="'.$this->id('Cádiz').'"', false);

        $this->registrar(['province_id' => (string) $this->id('Cádiz')])->assertSessionHasNoErrors();
        $this->assertSame($this->id('Cádiz'), User::where('username', 'nueva')->value('province_id'));

        auth()->logout();
        $this->registrar(['username' => 'otra', 'email' => 'otra@ejemplo.test', 'province_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull(User::where('username', 'otra')->value('province_id'));
    }

    public function test_al_registrarse_no_vale_una_provincia_inventada(): void
    {
        $this->registrar(['province_id' => '999999'])->assertSessionHasErrors('province_id');
        $this->assertFalse(User::where('username', 'nueva')->exists());
    }

    // ——— Perfil público ———

    public function test_el_perfil_publico_ensena_la_provincia_y_si_es_la_tuya(): void
    {
        $this->vecinoDe('Cádiz', ['username' => 'rocio']);

        // Visitante: la provincia, sin más
        $this->get(route('users.show', 'rocio'))->assertOk()->assertSee('Cádiz')->assertDontSee('De tu provincia');
        $this->actingAs($this->vecinoDe('Cádiz'))->get(route('users.show', 'rocio'))->assertSee('De tu provincia');
        $this->actingAs($this->vecinoDe('Sevilla'))->get(route('users.show', 'rocio'))->assertDontSee('De tu provincia')->assertDontSee('km de ti');
        $this->actingAs(User::where('username', 'rocio')->sole())->get(route('users.show', 'rocio'))->assertDontSee('De tu provincia');
    }

    public function test_un_perfil_sin_provincia_no_ensena_ninguna_y_al_dueno_se_le_invita(): void
    {
        $usuario = $this->vecinoDe(null, ['username' => 'sinprovincia']);

        $this->actingAs($this->vecinoDe('Madrid'))->get(route('users.show', 'sinprovincia'))->assertOk()
            ->assertDontSee('cover-city', false)->assertDontSee('Elige tu provincia');
        $this->actingAs($usuario)->get(route('users.show', 'sinprovincia'))
            ->assertSee('Elige tu provincia')
            ->assertSee(route('profile.show').'#provincia', false);
    }

    // ——— Provincia de los posts ———

    private function publicar(User $autor, string $tipo = Post::KIND_SIGNUPS)
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-26 18:00', 'Europe/Madrid'));

        return Livewire::actingAs($autor)->test(SendPost::class)
            ->set('form.category_id', Category::firstOrCreate(['name' => 'fútbol'])->category_id)
            ->set('form.kind', $tipo)
            ->set('form.slots', 4)
            ->set('form.match_at', '2026-11-29T20:00')
            ->set('form.location', 'Pista 2, Vejer')
            ->set('form.title', 'Faltan 4 para el domingo')
            ->set('form.content', 'Fútbol 7.');
    }

    public function test_todos_los_tipos_guardan_provincia_por_defecto_la_del_autor_y_editable(): void
    {
        $autor = $this->vecinoDe('Cádiz');

        $this->publicar($autor, 'cronica')
            ->assertSet('form.province_id', (string) $this->id('Cádiz'))
            ->set('form.province_id', (string) $this->id('Málaga'))
            ->call('sendPost')
            ->assertHasNoErrors();
        $this->assertSame($this->id('Málaga'), Post::sole()->province_id);

        foreach (['debate', 'busco-rival', Post::KIND_SIGNUPS] as $tipo) {
            $this->publicar($autor, $tipo)->call('sendPost')->assertHasNoErrors();
        }
        $this->assertSame(3, Post::where('province_id', $this->id('Cádiz'))->count());
    }

    public function test_la_provincia_es_obligatoria_en_faltan_jugadores_y_busco_rival_y_opcional_en_el_resto(): void
    {
        $autor = $this->vecinoDe(null);

        $this->publicar($autor, Post::KIND_SIGNUPS)->call('sendPost')->assertHasErrors(['form.province_id' => 'required']);
        $this->publicar($autor, Post::KIND_RIVAL)->call('sendPost')->assertHasErrors(['form.province_id' => 'required']);
        $this->publicar($autor)->set('form.province_id', '999999')->call('sendPost')->assertHasErrors(['form.province_id' => 'in']);
        $this->assertSame(0, Post::count());

        $this->publicar($autor, 'cronica')->call('sendPost')->assertHasNoErrors();
        $this->publicar($autor, 'debate')->call('sendPost')->assertHasNoErrors();
        $this->assertSame(2, Post::whereNull('province_id')->count());
    }

    public function test_el_formulario_usa_toda_espana_y_avisa_amablemente_si_el_autor_no_tiene_provincia(): void
    {
        $sinProv = $this->vecinoDe(null);
        $conProv = $this->vecinoDe('Cádiz');

        Livewire::actingAs($sinProv)->test(SendPost::class)
            ->assertSee('Toda España / sin lugar concreto')
            ->assertDontSee('>Sin provincia<', false)
            ->assertSee(route('profile.show').'#provincia', false)
            ->assertSee('se rellenará sola cada vez que publiques');

        Livewire::actingAs($conProv)->test(SendPost::class)
            ->assertSee('Toda España / sin lugar concreto')
            ->assertDontSee('se rellenará sola cada vez que publiques');

        $post = $this->postDe($sinProv, ['kind' => 'cronica']);
        Livewire::actingAs($sinProv)->test(EditPost::class, ['post' => $post])
            ->assertSee('Toda España / sin lugar concreto')
            ->assertSee(route('profile.show').'#provincia', false);
    }

    public function test_un_faltan_jugadores_o_busco_rival_publicado_sin_provincia_se_edita_igual_pero_la_puesta_no_se_quita(): void
    {
        $autor = $this->vecinoDe(null);

        foreach ([Post::KIND_SIGNUPS => ['slots' => 4], Post::KIND_RIVAL => []] as $tipo => $extra) {
            $post = $this->postDe($autor, ['kind' => $tipo] + $extra);

            Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
                ->set('form.title', 'Título corregido '.$tipo)
                ->call('save')
                ->assertHasNoErrors()
                ->set('form.province_id', (string) $this->id('Cádiz'))
                ->call('save')
                ->assertHasNoErrors();
            $this->assertSame($this->id('Cádiz'), $post->fresh()->province_id);

            Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post->fresh()])
                ->set('form.province_id', '')
                ->call('save')
                ->assertHasErrors(['form.province_id' => 'required']);
        }
    }

    public function test_si_el_autor_se_muda_sus_posts_se_quedan_donde_se_publicaron(): void
    {
        $autor = $this->vecinoDe('Cádiz');
        $this->publicar($autor, 'cronica')->call('sendPost');

        $autor->forceFill(['province_id' => $this->id('Lugo')])->save();

        $this->assertSame($this->id('Cádiz'), Post::sole()->province_id);
    }

    public function test_al_editar_se_cambia_la_provincia(): void
    {
        $autor = $this->vecinoDe('Cádiz');
        $post = $this->postDe($autor, ['kind' => 'debate', 'province_id' => $this->id('Cádiz')]);

        Livewire::actingAs($autor)->test(EditPost::class, ['post' => $post])
            ->assertSet('form.province_id', (string) $this->id('Cádiz'))
            ->set('form.province_id', (string) $this->id('Huelva'))
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($this->id('Huelva'), $post->fresh()->province_id);
    }

    public function test_el_post_ensena_su_provincia_y_enlaza_al_mapa_en_todos_los_tipos(): void
    {
        $autor = $this->vecinoDe('Madrid');
        foreach (['cronica', 'debate', 'busco-rival'] as $tipo) {
            $post = $this->postDe($autor, ['kind' => $tipo, 'province_id' => $this->id('Santa Cruz de Tenerife')]);
            $this->get(route('post.show', $post->post_id))->assertOk()
                ->assertSee('Santa Cruz de Tenerife')
                ->assertSee(route('mapa').'#/canarias/santa-cruz-de-tenerife', false);
        }

        // Sin provincia propia no enseña ninguna (ni la de su autor)
        $sin = $this->postDe($autor, ['kind' => 'debate']);
        $this->get(route('post.show', $sin->post_id))->assertOk()->assertDontSee('Ver en el mapa');
    }

    // ——— Demo ———

    public function test_la_demo_reparte_cuentas_y_posts_por_espana_con_convocatorias_futuras_sin_duplicar(): void
    {
        $this->seed([CategorySeeder::class, UserSeeder::class, CiudadesDemoSeeder::class]);

        $convocatorias = Post::whereHas('user', fn ($q) => $q->where('email', 'like', '%@'.CiudadesDemoSeeder::DOMINIO))->get();
        $this->assertCount(CiudadesDemoSeeder::posts(), $convocatorias);
        $this->assertTrue($convocatorias->every(fn (Post $p) => $p->kind === Post::KIND_SIGNUPS && $p->province_id && $p->match_at->isFuture()));
        $this->assertGreaterThanOrEqual(12, $convocatorias->pluck('province_id')->unique()->count());
        $this->assertTrue($convocatorias->every(fn (Post $p) => $p->signups()->count() <= $p->slots
            && ! $p->signups()->where('user_id', $p->user_id)->exists()));

        // Todas las cuentas de demo y sus posts tienen provincia; marcos y ana, de la misma
        $this->assertSame(0, User::whereNull('province_id')->count());
        $this->assertSame(0, Post::whereNull('province_id')->count());
        $this->assertSame('Madrid', User::where('username', 'marcos_basket')->sole()->provincia()->name);
        $this->assertSame('Madrid', User::where('username', 'ana_tenis')->sole()->provincia()->name);

        $antes = [User::count(), Post::count(), User::pluck('province_id', 'id')->all(), Post::pluck('province_id', 'post_id')->all()];
        $this->seed(CiudadesDemoSeeder::class);
        $this->assertSame($antes, [User::count(), Post::count(), User::pluck('province_id', 'id')->all(), Post::pluck('province_id', 'post_id')->all()]);
    }

    public function test_la_demo_no_toca_cuentas_reales_ni_sus_posts(): void
    {
        $real = User::factory()->create(['email' => 'alguien@gmail.example']);
        $post = $this->postDe($real);

        $this->seed(CiudadesDemoSeeder::class);

        $this->assertNull($real->fresh()->province_id);
        $this->assertNull($post->fresh()->province_id);
    }

    public function test_los_partidos_de_demo_caen_en_el_dia_que_dice_su_titulo(): void
    {
        $this->seed([CategorySeeder::class, UserSeeder::class, CiudadesDemoSeeder::class]);

        foreach (CiudadesDemoSeeder::DIA_DEL_TITULO as $username => $dia) {
            $post = Post::whereRelation('user', 'username', $username)->sole();
            $this->assertSame($dia, $post->match_at->dayOfWeek, $username);
            $this->assertTrue($post->match_at->isFuture(), $username);
        }
    }
}
