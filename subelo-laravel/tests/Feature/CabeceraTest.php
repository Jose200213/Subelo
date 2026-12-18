<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CabeceraTest extends TestCase
{
    use RefreshDatabase;

    /** El panel va en el menú del avatar y en el del móvil, no entre los enlaces de la cabecera */
    public function test_cada_rol_ve_su_panel_en_los_menus_y_no_en_la_barra(): void
    {
        $casos = [
            'ADMIN' => ['admin-panel', 'moderation-panel'],
            'MODERATOR' => ['moderation-panel', 'admin-panel'],
        ];

        foreach ($casos as $rol => [$suyo, $ajeno]) {
            $menu = $this->menuDe($rol);

            $this->assertSame(2, substr_count($menu, 'href="'.route($suyo).'"'), $rol);
            $this->assertStringNotContainsString(route($ajeno), $menu);
            $this->assertDoesNotMatchRegularExpression('/<a[^>]*class="[^"]*nav-link[^"]*"[^>]*panel/', $menu);
        }
    }

    public function test_quien_no_modera_no_ve_ningun_panel(): void
    {
        $menu = $this->menuDe('USER');

        $this->assertStringNotContainsString(route('admin-panel'), $menu);
        $this->assertStringNotContainsString(route('moderation-panel'), $menu);
    }

    /** La cabecera de una página cualquiera, vista por una cuenta con ese rol */
    private function menuDe(string $rol): string
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $rol])->save();

        $html = $this->actingAs($user)->get(route('ranking'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<header[^>]*site-header.*?<\/header>/s', $html, $cabecera));

        return $cabecera[0];
    }
}
