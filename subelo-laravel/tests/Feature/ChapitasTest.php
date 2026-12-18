<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Support\Actividad;
use App\Support\Chapitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\CreaContenido;
use Tests\CuentaConsultas;
use Tests\TestCase;

// Chapitas del perfil (racha, cronista, recién llegado)
class ChapitasTest extends TestCase
{
    use CreaContenido;
    use CuentaConsultas;
    use RefreshDatabase;

    private function veterano(): User
    {
        return User::factory()->create(['registration_date' => now()->subYear()]);
    }

    private function slugs(User $user): array
    {
        return array_column(Chapitas::de($user, Actividad::de($user)), 'slug');
    }

    // ——— Racha ———

    public function test_la_racha_cuenta_semanas_seguidas_hasta_la_actual(): void
    {
        $hoy = Carbon::parse('2026-11-18'); // miércoles
        $actividad = new Actividad([
            '2026-11-16' => 1, // esta semana
            '2026-11-12' => 2, // la anterior
            '2026-11-03' => 1, // la de antes
            '2026-10-20' => 1, // hueco de una semana: aquí se corta
        ], $hoy);

        $this->assertSame(3, $actividad->racha());
    }

    public function test_si_esta_semana_aun_no_hay_nada_la_racha_sigue_desde_la_anterior(): void
    {
        $hoy = Carbon::parse('2026-11-16'); // lunes, sin actividad todavía
        $actividad = new Actividad(['2026-11-14' => 1, '2026-11-04' => 1], $hoy);

        $this->assertSame(2, $actividad->racha());
        $this->assertSame(0, (new Actividad(['2026-10-01' => 1], $hoy))->racha());
    }

    public function test_la_chapita_de_racha_necesita_dos_semanas(): void
    {
        $usuario = $this->veterano();
        $this->postDe($usuario, ['creation_date' => now()]);
        $this->assertNotContains('racha', $this->slugs($usuario));

        $this->postDe($usuario, ['creation_date' => now()->subWeek()]);
        $this->assertContains('racha', $this->slugs($usuario));
    }

    // ——— Cronista ———

    public function test_cronista_del_deporte_con_mas_posts_desde_tres(): void
    {
        $usuario = $this->veterano();
        $padel = Category::firstOrCreate(['name' => 'pádel']);
        $tenis = Category::firstOrCreate(['name' => 'tenis']);
        foreach (range(1, 2) as $i) {
            $this->postDe($usuario, ['category_id' => $padel->category_id, 'creation_date' => now()->subMonths(3)]);
        }
        $this->assertNotContains('cronista', $this->slugs($usuario));

        $this->postDe($usuario, ['category_id' => $padel->category_id, 'creation_date' => now()->subMonths(3)]);
        $this->postDe($usuario, ['category_id' => $tenis->category_id, 'creation_date' => now()->subMonths(3)]);

        // Un modelo recién leído (el anterior ya guarda la columna calculada en la primera llamada)
        $usuario = $usuario->fresh();
        $cronista = collect(Chapitas::de($usuario, Actividad::de($usuario)))->firstWhere('slug', 'cronista');
        $this->assertSame('Cronista de pádel', $cronista['nombre']);
        $this->assertStringContainsString('3 de pádel', $cronista['titulo']);
    }

    public function test_a_igualdad_gana_el_deporte_de_la_cronica_mas_reciente(): void
    {
        $usuario = $this->veterano();
        $futbol = Category::firstOrCreate(['name' => 'fútbol']);
        $running = Category::firstOrCreate(['name' => 'running']);
        foreach (range(1, 3) as $i) {
            $this->postDe($usuario, ['category_id' => $futbol->category_id, 'creation_date' => now()->subMonths(4)]);
            $this->postDe($usuario, ['category_id' => $running->category_id, 'creation_date' => now()->subMonths(3)]);
        }

        $cronista = collect(Chapitas::de($usuario, Actividad::de($usuario)))->firstWhere('slug', 'cronista');
        $this->assertSame('Cronista de running', $cronista['nombre']);
    }

    // ——— Recién llegado ———

    public function test_recien_llegado_el_primer_mes(): void
    {
        $nuevo = User::factory()->create(['registration_date' => now()->subDays(5)]);
        $this->assertContains('recien-llegado', $this->slugs($nuevo));

        $this->assertNotContains('recien-llegado', $this->slugs($this->veterano()));
    }

    // ——— Perfil ———

    public function test_el_perfil_las_ensena_con_su_explicacion(): void
    {
        $usuario = User::factory()->create(['username' => 'la_nueva', 'registration_date' => now()->subDays(2)]);

        $this->get(route('users.show', 'la_nueva'))
            ->assertOk()
            ->assertSeeHtml('data-chapita="recien-llegado"')
            ->assertSee('Se unió a Súbelo hace menos de 30 días.');

        $this->get(route('users.show', $this->veterano()->username))
            ->assertOk()
            ->assertDontSeeHtml('data-chapita=');
    }

    public function test_como_mucho_tres_y_sin_consultas_propias_en_el_perfil(): void
    {
        $usuario = User::factory()->create(['registration_date' => now()->subDays(3)]);
        foreach (range(0, 3) as $semana) {
            $this->postDe($usuario, ['creation_date' => now()->subWeeks($semana)]);
        }

        $this->assertSame(['racha', 'cronista', 'recien-llegado'], $this->slugs($usuario));

        // Con las columnas cargadas junto al usuario (como en el perfil), no consulta nada
        $cargado = User::whereKey($usuario->id)->select('users.*')->addSelect(Chapitas::columnas())->first();
        $actividad = Actividad::de($cargado);
        $this->assertSame(0, $this->contarConsultas(fn () => Chapitas::de($cargado, $actividad)));
    }
}
