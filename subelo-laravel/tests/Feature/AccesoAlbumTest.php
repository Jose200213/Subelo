<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\AlbumAcceso;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// Pantallas de acceso con la página del álbum: dos páginas reales con
// pestañas, tu cromo (solo el usuario, nunca el nombre real), cromos ficticios sin consultas,
// temporada calculada y cada error junto a su campo
class AccesoAlbumTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_y_registro_son_dos_paginas_con_pestanas_enlazadas(): void
    {
        $login = $this->get(route('login'))->assertOk()->getContent();
        $registro = $this->get(route('register'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<nav class="acceso-tabs" aria-label="Acceso" data-actual="login">/', $login);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('login'), '/').'" class="acceso-tab"\s+aria-current="page"\s*>Iniciar sesión<\/a>/u', $login);
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('register'), '/').'" class="acceso-tab"\s+aria-current="page"\s*>Crear cuenta<\/a>/u', $registro);

        // Títulos, botón y enlaces para cambiar de página bajo el formulario
        $this->assertStringContainsString('Vuelve al campo', $login);
        $this->assertStringContainsString('Ficha por Súbelo', $registro);
        $this->assertMatchesRegularExpression('/<span data-acceso-texto>\s*Crear cuenta\s*<\/span>/u', $registro);
        $this->assertStringNotContainsString('Registrarse', $registro);
        $this->assertMatchesRegularExpression('/¿Aún no tienes cuenta\?\s*<a href="'.preg_quote(route('register'), '/').'"/u', $login);
        $this->assertMatchesRegularExpression('/¿Ya tienes cuenta\?\s*<a href="'.preg_quote(route('login'), '/').'"/u', $registro);
    }

    public function test_el_album_es_decorativo_y_el_cromo_del_login_esta_boca_abajo(): void
    {
        $login = $this->get(route('login'))->getContent();

        $this->assertStringContainsString('<aside class="acceso-album-col" aria-hidden="true">', $login);
        $this->assertMatchesRegularExpression('/data-acceso-tuyo\s+data-cara="dorso"/', $login);
        $this->assertStringContainsString('acceso-cromo-dorso', $login);
        $this->assertStringContainsString('Tu cromo sigue en su sitio.', $login);

        // Sin líneas de campo, sin escalera de niveles y sin textos de prueba del boceto
        foreach (['pitch-lines', 'Así sube tu cromo', 'Pág. 14', 'testbar', 'Boceto'] as $fuera) {
            $this->assertStringNotContainsString($fuera, $login);
        }
    }

    public function test_el_cromo_del_registro_lleva_el_usuario_nunca_el_nombre_real(): void
    {
        User::factory()->create(['username' => 'repetido']);

        $html = $this->followingRedirects()
            ->from(route('register'))
            ->post(route('register'), [
                'name' => 'Nombre Muy Secreto',
                'username' => 'repetido',
                'email' => 'nueva@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
            ])
            ->assertOk()
            ->getContent();

        $album = substr($html, strpos($html, '<aside class="acceso-album-col"'));
        $this->assertMatchesRegularExpression('/data-acceso-nombre style="--largo: 8">repetido<\/span>/', $album);
        $this->assertStringNotContainsString('Nombre Muy Secreto', $album);

        // Nivel de salida y puntos, sin números de hueco que parezcan datos reales
        $this->assertStringContainsString('Debutante', $album);
        $this->assertMatchesRegularExpression('/<span class="score">0<\/span> puntos/', $album);
        $this->assertStringContainsString('Hay un hueco con tu nombre.', $album);

        // Tras un error la página no repite la presentación del álbum
        $this->assertDoesNotMatchRegularExpression('/class="acceso-album"[^>]*data-entrada/', $html);
    }

    public function test_cada_error_sale_junto_a_su_campo_y_lo_marca(): void
    {
        User::factory()->create(['username' => 'repetido', 'email' => 'usada@example.com']);

        $html = $this->followingRedirects()
            ->from(route('register'))
            ->post(route('register'), [
                'name' => '',
                'username' => 'repetido',
                'email' => 'usada@example.com',
                'password' => 'password',
                'password_confirmation' => 'distinta1',
            ])
            ->getContent();

        foreach (['name', 'username', 'email', 'password'] as $campo) {
            $this->assertMatchesRegularExpression("/<p class=\"[^\"]*acceso-error[^\"]*\" id=\"{$campo}-error\" role=\"alert\">/", $html, "Falta el error de {$campo} junto al campo.");
        }
        $this->assertMatchesRegularExpression('/id="username"[^>]*aria-describedby="username-help username-error"[^>]*aria-invalid="true"/', $html);
        // Las dos contraseñas apuntan al mismo error (Fortify lo pone en «password»)
        $this->assertSame(2, preg_match_all('/aria-invalid="true" aria-describedby="password-error"/', $html));
        $this->assertStringNotContainsString('notice-danger', $html, 'Ningún error del registro va al resumen.');

        // Login: el fallo de credenciales va bajo el correo, no en un resumen
        $login = $this->followingRedirects()
            ->from(route('login'))
            ->post(route('login'), ['email' => 'nadie@example.com', 'password' => 'mala'])
            ->getContent();

        $this->assertMatchesRegularExpression('/id="email-error" role="alert">.*?'.preg_quote(e(__('auth.failed')), '/').'/s', $login);
        $this->assertStringNotContainsString('notice-danger', $login);
    }

    public function test_la_temporada_se_calcula_sola_y_los_cromos_no_consultan_la_base(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-03-15 12:00', 'Europe/Madrid'));

        DB::enableQueryLog();
        $html = Blade::render('<x-acceso.album modo="register" usuario="ana" />');
        $this->assertSame([], DB::getQueryLog(), 'La página del álbum no debe consultar la base de datos.');

        $this->assertStringContainsString('Temporada de marzo', $html);
        $this->assertStringContainsString('>2027<', $html);

        // Cromos ficticios y fijos: ninguno es una cuenta de la base
        $usuarios = array_filter(array_column(AlbumAcceso::cromos(), 'usuario'));
        $this->assertNotEmpty($usuarios);
        foreach ($usuarios as $usuario) {
            $this->assertStringContainsString(">{$usuario}<", $html);
        }
    }

    public function test_los_huecos_rodean_al_tuyo_sin_pisarse(): void
    {
        $ocupados = [];

        foreach (AlbumAcceso::cromos() as $hueco) {
            $sitio = $hueco['columna'].'-'.$hueco['fila'];

            $this->assertNotContains($sitio, $ocupados, "Dos huecos en {$sitio}.");
            $this->assertContains($hueco['fila'], [1, 2, 3, 4]);
            $this->assertContains($hueco['columna'], [0, 1, 2, 3, 4, 5]);
            // Tu cromo ocupa las columnas 2-3 y las filas 2-3
            $this->assertFalse(
                in_array($hueco['columna'], [2, 3], true) && in_array($hueco['fila'], [2, 3], true),
                "El hueco {$sitio} pisa el tuyo."
            );
            // Las columnas 0 y 5 solo salen en la rejilla ancha
            $this->assertSame(in_array($hueco['columna'], [0, 5], true), $hueco['ancho']);

            $ocupados[] = $sitio;
        }

        // La rejilla de 4 columnas queda completa: 16 casillas = 12 huecos + tu cromo (4)
        $this->assertCount(12, array_filter(AlbumAcceso::cromos(), fn ($h) => ! $h['ancho']));
    }

    public function test_las_demas_pantallas_usan_la_version_sencilla(): void
    {
        $usuario = User::factory()->create();

        $html = $this->actingAs($usuario)->get(route('password.confirm'))->assertOk()->getContent();

        $this->assertStringContainsString('data-acceso="sencillo"', $html);
        $this->assertStringNotContainsString('acceso-tabs', $html);
        $this->assertStringNotContainsString('acceso-mini', $html);
        $this->assertStringContainsString('acceso-cromo-dorso', $html);
        $this->assertStringContainsString('Confirma tu contraseña', $html);
    }

    public function test_el_movimiento_del_acceso_respeta_el_movimiento_reducido_y_el_js_va_aparte(): void
    {
        $css = $this->cssDeApp();
        $inicio = strpos($css, '@media (prefers-reduced-motion: no-preference)');
        $fin = strrpos($css, '@media (prefers-reduced-motion: reduce)');
        $bloque = substr($css, $inicio, $fin - $inicio);
        $fuera = substr($css, 0, $inicio).substr($css, $fin);

        foreach (['acceso-papel', 'acceso-hueco-in', 'acceso-tuyo-in', 'acceso-voltear', 'acceso-pegar'] as $animacion) {
            $this->assertStringContainsString("@keyframes {$animacion}", $bloque);
            $this->assertDoesNotMatchRegularExpression("/animation:[^;]*\\b{$animacion}\\b/", $fuera);
        }

        // Las entradas no pasan de 400 ms
        preg_match_all('/animation: acceso-(?:hueco-in|tuyo-in|voltear|pegar) (\d+)ms/', $css, $duraciones);
        $this->assertNotEmpty($duraciones[1]);
        $this->assertLessThanOrEqual(400, max(array_map('intval', $duraciones[1])));

        $reducido = substr($css, $fin);
        foreach (['.acceso-hueco', '.acceso-cromo-volteo', '.acceso-cromo-alza'] as $selector) {
            $this->assertStringContainsString($selector, $reducido);
        }

        // El código del acceso solo se descarga en sus pantallas
        $this->assertStringContainsString("import('./acceso')", file_get_contents(resource_path('js/app.js')));
    }
}
