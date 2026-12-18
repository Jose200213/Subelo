<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Jetstream;
use Tests\CreaContenido;
use Tests\TestCase;

// Microdetalles (+1 al votar, fundido del tema y carteles de bienvenida)
class MicrodetallesTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    private function css(): string
    {
        return $this->cssDeApp();
    }

    private function js(string $archivo): string
    {
        return file_get_contents(resource_path("js/{$archivo}"));
    }

    public function test_iniciar_sesion_da_la_bienvenida(): void
    {
        $usuario = User::factory()->create(['username' => 'la_capitana']);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHas('flash.banner', 'De vuelta en el campo, @la_capitana.')
            ->assertSessionHas('flash.bannerStyle', 'success');
    }

    public function test_registrarse_es_un_nuevo_fichaje(): void
    {
        $this->post('/register', [
            'name' => 'Nueva',
            'username' => 'nuevo_fichaje',
            'email' => 'nuevo@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        ])->assertSessionHas('flash.banner', fn ($mensaje) => str_starts_with($mensaje, 'Nuevo fichaje: bienvenido a Súbelo, @nuevo_fichaje.'));

        $this->assertFalse(session()->has('subelo.nuevo_fichaje'));
    }

    public function test_el_mas_uno_flota_solo_con_transform_y_opacity(): void
    {
        $js = $this->js('interacciones.js');

        $this->assertStringContainsString('floatPlusOne(board)', $js);
        $this->assertMatchesRegularExpression("/plus\\.textContent = '\\+1'/", $js);
        // Va dentro de bumpScore, que no hace nada con movimiento reducido
        $this->assertLessThan(strpos($js, 'floatPlusOne(board)'), strpos($js, 'if (reduceMotion())'));
        $this->assertStringContainsString('.vote-plus {', $this->css());
    }

    public function test_el_tema_se_funde_300_ms_solo_al_cambiarlo(): void
    {
        $css = $this->css();

        $this->assertMatchesRegularExpression('/::view-transition-new\(root\) \{\s*animation-duration: 300ms;/', $css);
        // Respaldo sin View Transitions: solo mientras dura el cambio, y solo color, fondo y borde
        $this->assertStringContainsString(':root[data-theme-fading] *', $css);
        $this->assertStringContainsString("root.setAttribute('data-theme-fading', '')", $this->js('app.js'));
    }

    public function test_el_confeti_no_se_lanza_con_movimiento_reducido(): void
    {
        $js = $this->js('interacciones.js');
        $inicio = strpos($js, 'window.confetti = ');

        $this->assertNotFalse($inicio);
        $this->assertStringContainsString("prefers-reduced-motion: reduce)').matches", substr($js, $inicio, 200));
    }
}
