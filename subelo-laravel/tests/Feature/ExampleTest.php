<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreaContenido;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use CreaContenido;
    use RefreshDatabase;

    /**
     * La portada es pública: un visitante la ve con sus posts, sin iniciar sesión.
     */
    public function test_la_portada_se_ve_sin_sesion_y_muestra_posts(): void
    {
        $this->postDe(User::factory()->create(), ['title' => 'Derbi del domingo']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Derbi del domingo');
    }
}
